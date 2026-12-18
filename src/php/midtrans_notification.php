<?php
// midtrans_notification.php - Enhanced Debug Version

// 1. ENABLE ERROR LOGGING
ini_set('display_errors', 0); // Jangan tampilkan error ke response
ini_set('log_errors', 1);
error_reporting(E_ALL);

// Log file khusus untuk debugging (pastikan writable)
$log_file = __DIR__ . '/logs/midtrans_webhook.log';
if (!file_exists(__DIR__ . '/logs')) {
    mkdir(__DIR__ . '/logs', 0755, true);
}

function log_debug($message, $data = null) {
    global $log_file;
    $timestamp = date('Y-m-d H:i:s');
    $log_message = "[$timestamp] $message";
    if ($data !== null) {
        $log_message .= "\n" . print_r($data, true);
    }
    $log_message .= "\n" . str_repeat('-', 80) . "\n";
    file_put_contents($log_file, $log_message, FILE_APPEND);
}

log_debug("=== WEBHOOK DIMULAI ===");

// 2. Load Dependencies
require_once 'config/config.php'; 
require_once __DIR__ . '/vendor/autoload.php';

// 3. AMBIL RAW JSON
$json_result = file_get_contents("php://input"); 
log_debug("RAW JSON Received:", $json_result);

$data = json_decode($json_result, true); 

if (empty($data)) {
    log_debug("ERROR: JSON kosong atau gagal decode");
    http_response_code(400); 
    exit("JSON input is empty or failed to decode.");
}

log_debug("Parsed Data:", $data);

// 4. Konfigurasi Midtrans
\Midtrans\Config::$isProduction = MIDTRANS_IS_PRODUCTION;
\Midtrans\Config::$serverKey = MIDTRANS_SERVER_KEY; 

// 5. EXTRACT DATA
$transaction_status = $data['transaction_status'] ?? 'pending';
$order_id = (int)($data['order_id'] ?? 0); 
$gross_amount = (float)($data['gross_amount'] ?? 0); 
$payment_type = $data['payment_type'] ?? 'N/A';
$fraud_status = $data['fraud_status'] ?? 'N/A';
$settlement_time = $data['settlement_time'] ?? date('Y-m-d H:i:s'); 
$date_only = substr($settlement_time, 0, 10);

log_debug("Extracted Variables", [
    'order_id' => $order_id,
    'transaction_status' => $transaction_status,
    'fraud_status' => $fraud_status,
    'gross_amount' => $gross_amount,
    'settlement_time' => $settlement_time,
    'date_only' => $date_only
]);

// Validasi
if ($order_id === 0 || $gross_amount <= 0) {
    log_debug("ERROR: Order ID atau Amount invalid");
    http_response_code(400); 
    exit("Invalid Order ID or Amount received.");
}

// 6. TENTUKAN STATUS
$is_payment_success = false;
$final_db_status = 'Pending'; 

if ($transaction_status == 'capture' && $fraud_status == 'accept') {
    $is_payment_success = true;
    $final_db_status = 'Confirmed';
} else if ($transaction_status == 'settlement') {
    $is_payment_success = true;
    $final_db_status = 'Confirmed';
} else if ($transaction_status == 'expire' || $transaction_status == 'cancel' || $transaction_status == 'deny') {
    $final_db_status = 'Cancelled';
}

log_debug("Payment Success: " . ($is_payment_success ? 'YES' : 'NO'));
log_debug("Final DB Status: " . $final_db_status);

// 7. EKSEKUSI DATABASE
try {
    $pdo->beginTransaction();
    log_debug("Transaction dimulai");
    
    // Cek status saat ini
    $stmt_check = $pdo->prepare("SELECT status_pemesanan FROM pemesanan WHERE id_pemesanan = ?");
    $stmt_check->execute([$order_id]);
    $current_status = $stmt_check->fetchColumn();
    
    log_debug("Current Status Pemesanan: " . ($current_status ?: 'NOT FOUND'));

    if ($current_status === 'Confirmed') {
        $pdo->rollBack();
        log_debug("Status sudah Confirmed, skip processing");
        http_response_code(200);
        exit("Status sudah Confirmed.");
    }

    if ($is_payment_success) {
        log_debug("Processing SUCCESSFUL payment...");
        
        // Cek pembayaran sudah ada?
        $stmt_payment_check = $pdo->prepare("SELECT id_pembayaran FROM pembayaran WHERE id_pemesanan = ?");
        $stmt_payment_check->execute([$order_id]);
        $payment_exists = $stmt_payment_check->fetchColumn();
        
        log_debug("Payment exists check: " . ($payment_exists ?: 'NO'));
        
        if (!$payment_exists) {
            // UPDATE PEMESANAN
            log_debug("Updating pemesanan status...");
            $stmt_update_order = $pdo->prepare("UPDATE pemesanan SET status_pemesanan = 'Confirmed' WHERE id_pemesanan = ?");
            $stmt_update_order->execute([$order_id]);
            log_debug("Pemesanan updated, affected rows: " . $stmt_update_order->rowCount());
            
            // UPDATE TIKET
            log_debug("Updating tiket status...");
            $stmt_update_ticket = $pdo->prepare("UPDATE tiket SET status_pembayaran = 'Lunas' WHERE id_pemesanan = ?");
            $stmt_update_ticket->execute([$order_id]);
            log_debug("Tiket updated, affected rows: " . $stmt_update_ticket->rowCount());

            // INSERT PEMBAYARAN
            log_debug("Inserting pembayaran...");
            $sql_payment = "INSERT INTO pembayaran (id_pemesanan, tgl_pembayaran, jumlah_bayar, metode_pembayaran, status_transaksi)
                            VALUES (?, ?, ?, ?, 'Success')";
            $stmt_payment = $pdo->prepare($sql_payment);
            $stmt_payment->execute([$order_id, $settlement_time, $gross_amount, $payment_type]);
            $id_pembayaran = $pdo->lastInsertId();
            log_debug("Pembayaran inserted, ID: " . $id_pembayaran);
            
            // INSERT LAPORAN DETAIL - TANPA id_laporan (NULL)
            log_debug("Inserting laporan_keuangan_detail tanpa id_laporan...");
            $sql_laporan = "INSERT INTO laporan_keuangan_detail (id_pembayaran, Tanggal_Transaksi, Jenis_Transaksi, Jumlah, Keterangan)
                            VALUES (?, ?, 'Pemasukan', ?, ?)";
            $stmt_laporan = $pdo->prepare($sql_laporan);
            $keterangan = "Pendapatan tiket Midtrans (#{$order_id}) via {$payment_type}";
            
            $stmt_laporan->execute([$id_pembayaran, $date_only, $gross_amount, $keterangan]);
            log_debug("Laporan detail inserted, affected rows: " . $stmt_laporan->rowCount());
        } else {
            log_debug("Payment already exists, skipping insert");
        }
        
        $pdo->commit();
        log_debug("Transaction COMMITTED successfully");

    } else {
        // PAYMENT FAILED/CANCELLED
        log_debug("Processing FAILED/CANCELLED payment...");
        
        $stmt_fail_order = $pdo->prepare("UPDATE pemesanan SET status_pemesanan = ? WHERE id_pemesanan = ?");
        $stmt_fail_order->execute([$final_db_status, $order_id]);
        log_debug("Pemesanan updated to: " . $final_db_status);
        
        $stmt_fail_ticket = $pdo->prepare("UPDATE tiket SET status_pembayaran = 'Batal' WHERE id_pemesanan = ?");
        $stmt_fail_ticket->execute([$order_id]);
        log_debug("Tiket updated to: Batal");

        $pdo->commit();
        log_debug("Transaction COMMITTED (failure case)");
    }

    log_debug("=== WEBHOOK BERHASIL ===");
    http_response_code(200);
    echo "OK";

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
        log_debug("Transaction ROLLED BACK");
    }
    
    log_debug("FATAL ERROR", [
        'message' => $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine(),
        'trace' => $e->getTraceAsString()
    ]);
    
    http_response_code(500); 
    exit("Internal Server Error - Check logs");
}
?>