<?php
// midtrans_pay_view.php - Halaman Tampilan Pop-up Midtrans Snap

// Pastikan Anda telah menerapkan if (session_status() === PHP_SESSION_NONE) { session_start(); } di config.php
require_once 'config/config.php'; 

// Ambil token dan ID pesanan dari URL
$snap_token = $_GET['token'] ?? null;
$order_id = $_GET['order_id'] ?? null;

// Mengambil Kunci Klien Midtrans dari konstanta
$client_key = defined('MIDTRANS_CLIENT_KEY') ? MIDTRANS_CLIENT_KEY : '';
$is_production = defined('MIDTRANS_IS_PRODUCTION') ? MIDTRANS_IS_PRODUCTION : false;
$snap_url = $is_production ? "https://app.midtrans.com/snap/snap.js" : "https://app.sandbox.midtrans.com/snap/snap.js";


if (!$snap_token || !$order_id || empty($client_key)) {
    // Validasi data penting
    $_SESSION['error_message'] = 'Sesi pembayaran tidak valid atau kunci klien hilang.';
    header('Location: my-account.php?tab=orders');
    exit;
}

// FIX CSP HEADER (Untuk mengizinkan skrip Midtrans dan Bootstrap)
header("Content-Security-Policy: script-src 'self' 'unsafe-inline' https://app.sandbox.midtrans.com/ https://app.midtrans.com/ https://cdn.jsdelivr.net/ 'unsafe-eval'");

// Sertakan header HTML Anda
include 'includes/header.php'; 
?>

<div class="container my-5 text-center">
    <h2>Selesaikan Pembayaran</h2>
    <p class="text-muted">Nomor Pesanan Anda: #<?php echo htmlspecialchars($order_id); ?></p>
    <div class="alert alert-info" role="alert">
        Harap klik tombol di bawah. Pop-up akan muncul di layar.
    </div>

    <button id="pay-button" class="btn btn-primary btn-lg mt-3">
        <i class="bi bi-credit-card"></i> Tampilkan Metode Pembayaran
    </button>
</div>

<script src="<?php echo $snap_url; ?>" data-client-key="<?php echo $client_key; ?>"></script>
<script type="text/javascript">
  
  const snapToken = '<?php echo $snap_token; ?>';
  const orderId = '<?php echo $order_id; ?>';

  // Fungsi utama untuk memicu Snap Pop-up
  function triggerSnap() {
    if (!snapToken) return;

    // Panggil Midtrans Snap
    snap.pay(snapToken, {
        
        onClose: function(){
            // Jika ditutup tanpa status sukses/pending, dianggap batal
            alert('Pembayaran dibatalkan atau ditutup. Silakan cek riwayat pesanan Anda.');
            window.location.href = 'my-account.php?tab=orders';
        },
        
        onSuccess: function(result){
            alert("Pembayaran Berhasil! Status akan diperbarui secara otomatis.");
            // Redirect ke halaman konfirmasi
            window.location.href = '<?= BASE_URL ?>Pages/confirmation.php?order_id=' + orderId;
        },
        
        onPending: function(result){
            alert("Pembayaran Menunggu Konfirmasi. Status akan diperbarui segera.");
            window.location.href = '<?= BASE_URL ?>Pages/confirmation.php?order_id=' + orderId;    
        },

        // FIX KRITIS: MENGGANTI onFailure (yang tidak didukung) menjadi onError
        onError: function(result){ 
            alert("Pembayaran Gagal: Terjadi kesalahan pada Midtrans.");
            window.location.href = 'my-account.php?tab=orders';
        }
    });
  }

  // Bind event listener ke tombol manual dan pemicu otomatis
  document.addEventListener("DOMContentLoaded", function() {
    document.getElementById('pay-button').onclick = triggerSnap;
    
    // Memicu triggerSnap 500ms setelah DOM dimuat 
    setTimeout(triggerSnap, 500); 
  });
  
</script>

<?php include 'includes/footer.php'; ?>