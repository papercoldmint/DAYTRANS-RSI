<?php
require_once '../config/config.php';
require_once __DIR__ . '/../vendor/autoload.php';// Asumsi: Midtrans PHP Library sudah di-include (misalnya di config.php jika menggunakan Composer autoloader)
// use Midtrans\Config; 
// use Midtrans\Snap;

// Catatan: Pastikan Anda telah mendefinisikan kunci Midtrans di tempat lain, contoh:
// define('MIDTRANS_SERVER_KEY', 'SB-Mid-server-...');
// define('MIDTRANS_IS_PRODUCTION', false);

// Cek apakah user sudah login
if (!function_exists('isLoggedIn') || !isLoggedIn()) {
    $_SESSION['error_message'] = 'Sesi berakhir. Silakan masuk kembali.';
    header('Location: ' . BASE_URL . 'login.php?redirect=index.php');
    exit;
}

// ===================================================================
// 2 & 3. VALIDASI DAN AMBIL DATA JOURNEY
// ===================================================================

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . 'index.php');
    exit;
}

$id_perjalanan = $_POST['id_perjalanan'] ?? null;
$selected_seats_str = $_POST['selected_seats'] ?? '';
$passenger_names = $_POST['passenger_name'] ?? [];
$passenger_phones = $_POST['passenger_phone'] ?? [];

$selected_seats = !empty($selected_seats_str) ? explode(',', $selected_seats_str) : [];
$id_customer_logged_in = $_SESSION['customer_id'] ?? 1; 

try {
    $stmt_journey = $pdo->prepare(
        "SELECT harga, rute_awal, kota_tujuan, tgl_berangkat, waktu_berangkat, durasi_menit, arm.jenis_kendaraan
         FROM perjalanan perj
         JOIN armada arm ON perj.id_armada = arm.id_armada
         WHERE perj.id_perjalanan = ?"
    );
    $stmt_journey->execute([$id_perjalanan]);
    $journey = $stmt_journey->fetch(PDO::FETCH_ASSOC);

    if (!$journey) {
        throw new Exception("Perjalanan tidak ditemukan.");
    }
} catch (Exception $e) {
    $_SESSION['error_message'] = 'Terjadi kesalahan saat memproses data perjalanan.';
    header('Location: ' . BASE_URL . 'index.php');
    exit;
}

if (!$id_perjalanan || empty($selected_seats) || count($selected_seats) !== count($passenger_names)) {
    $_SESSION['error_message'] = 'Data tidak lengkap. Silakan ulangi proses pemesanan.';
    header('Location: ' . BASE_URL . 'Pages/seat-selection.php?id_perjalanan=' . $id_perjalanan);
    exit;
}

// ===================================================================
// 4. SIAPKAN DATA & MULAI TRANSAKSI DB (STATUS PENDING)
// ===================================================================
$total_price = count($selected_seats) * $journey['harga'];
$passengers_data = [];

for ($i = 0; $i < count($selected_seats); $i++) {
    $passengers_data[] = [
        'name'  => htmlspecialchars(trim($passenger_names[$i])),
        'phone' => htmlspecialchars(trim($passenger_phones[$i])),
        'seat'  => $selected_seats[$i]
    ];
}

$snap_token = null; // Inisialisasi token

try {
    $pdo->beginTransaction();

    // --- 5.1. LAYER PEMESANAN (Status PENDING) ---
    // Mencatat pesanan sebagai PENDING, karena pembayaran belum dilakukan
    $sql_booking = "INSERT INTO pemesanan (id_customer, id_perjalanan, tgl_pesan, total_bayar, status_pemesanan) 
                    VALUES (?, ?, NOW(), ?, 'Pending')"; 
    $stmt_booking = $pdo->prepare($sql_booking);
    $stmt_booking->execute([$id_customer_logged_in, $id_perjalanan, $total_price]);
    $id_pemesanan = $pdo->lastInsertId();

    // --- 5.2. LAYER TIKET ---
    $sql_ticket = "INSERT INTO tiket (id_pemesanan, nama_penumpang, no_telp_penumpang, no_kursi, tgl_terbit, status_pembayaran) 
                    VALUES (?, ?, ?, ?, NOW(), 'Pending')"; // Status Tiket juga Pending
    $stmt_ticket = $pdo->prepare($sql_ticket);

    foreach ($passengers_data as $passenger) {
        $stmt_ticket->execute([
            $id_pemesanan,
            $passenger['name'],
            $passenger['phone'],
            $passenger['seat']
        ]);
    }
    
    // TIDAK ADA INSERT KE PEMBAYARAN DAN LAPORAN KEUANGAN SEMENTARA WAKTU INI
    // Kedua tabel tersebut akan diisi oleh Webhook Midtrans.
    
    $pdo->commit();

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $_SESSION['error_message'] = 'Gagal menyimpan pesanan awal.';
    error_log("Database Transaction Error: " . $e->getMessage()); 
    header('Location: ' . BASE_URL . 'Pages/seat-selection.php?id_perjalanan=' . $id_perjalanan);
    exit;
}

// ===================================================================
// 6. GENERATE SNAP TOKEN MIDTRANS
// ===================================================================

// Pastikan Anda telah mengkonfigurasi Midtrans\Config sebelumnya
\Midtrans\Config::$serverKey = MIDTRANS_SERVER_KEY;
\Midtrans\Config::$isProduction = MIDTRANS_IS_PRODUCTION;

try {
    $transaction_details = [
        'order_id' => $id_pemesanan, // Menggunakan ID Pemesanan DB
        'gross_amount' => $total_price,
    ];

    $customer_details = [
        'first_name' => $passengers_data[0]['name'], 
        'email' => $_SESSION['user_email'] ?? 'customer@example.com',
        'phone' => $passengers_data[0]['phone'],
    ];

    // payment.php (sekitar baris 113)

    $item_details = [
        [
            'id' => 'TICKET-' . $id_pemesanan,
            'price' => $total_price,
            'quantity' => 1, // Jika Anda menjual tiket sebagai satu item total
            'name' => "Tiket {$journey['rute_awal']} ke {$journey['kota_tujuan']}"
        ]
    ];

    $snap_params = [
        'transaction_details' => $transaction_details,
        'customer_details' => $customer_details,
        'item_details' => $item_details, // <-- TAMBAHKAN BARIS INI
        'callbacks' => [
            // URL PENTING: Untuk menerima notifikasi sukses/gagal Midtrans
            'finish' => 'http://localhost/daytrans/midtrans_finish.php?order_id=' . $id_pemesanan, 
        ]
    ];

    $snap_token = \Midtrans\Snap::getSnapToken($snap_params);

} catch (\Exception $e) {
    $_SESSION['error_message'] = 'Gagal membuat sesi pembayaran: ' . $e->getMessage();
    header('Location: ' . BASE_URL . 'pages/my-account.php?tab=orders');
    exit;
}

// ===================================================================
// 7. ARAHKAN KE HALAMAN CHECKOUT UNTUK MENAMPILKAN SNAP
// ===================================================================

// Anda perlu membuat file checkout.php untuk menampilkan pop-up Midtrans
header('Location: ' . BASE_URL . 'midtrans_pay_view.php?token=' . $snap_token . '&order_id=' . $id_pemesanan);
exit;
