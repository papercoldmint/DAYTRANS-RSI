<?php
session_start();

require_once __DIR__ . '/config/config.php';

// =================================================================
// 1. CEK OTENTIKASI & OTORISASI JABATAN
// =================================================================

// Mengambil variabel sesi yang diset oleh login.php
$user_role_session = $_SESSION['user_role'] ?? 'guest';
$user_departemen_session = $_SESSION['departemen'] ?? ''; 

if (!isLoggedIn()) {
    // Jika belum login, arahkan kembali ke login
    header("Location: login.php"); 
    exit();
}

// Otorisasi berdasarkan role dan departemen
$is_authorized = false;

if ($user_role_session === 'staf') {
    // Untuk staf, cek departemen
    $departemen_lower = strtolower(trim($user_departemen_session));
    if ($departemen_lower === 'operasional') {
        $is_authorized = true;
    }
} elseif ($user_role_session === 'pengemudi') {
    // Pengemudi juga diizinkan
    $is_authorized = true;
}

if (!$is_authorized) {
    // Jika tidak authorized, redirect ke login untuk routing ulang
    header("Location: login.php"); 
    exit();
}

// ----------------------------------------------------
// 2. AMBIL DATA USER DARI SESSION
// ----------------------------------------------------
$username = htmlspecialchars($_SESSION['user_name'] ?? 'Operasional Admin');
$role = htmlspecialchars(ucfirst($user_role_session));
$user_departemen = htmlspecialchars($user_departemen_session ?? 'Operasional'); 
$user_initial = strtoupper(substr($username, 0, 1)); 

// Tentukan halaman aktif berdasarkan parameter tab
$activeTab = $_GET['tab'] ?? 'dashboard';

// Mapping tab ke page file
$tab_to_page = [
    'dashboard' => 'dashboard_op',
    'jadwal' => 'schedule_op',
    'validasi' => 'validation_op',
    'add_schedule_op' => 'add_schedule_op',
    'laporan' => 'reports_op',
    'settings' => 'settings_op'
];

$page = $tab_to_page[$activeTab] ?? 'dashboard_op';

// Data statistik untuk dashboard (DIPERLUKAN DI BANYAK TEMPAT)
$today = date('Y-m-d');
$stats = [];

try {
    // Jumlah jadwal aktif hari ini
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM perjalanan WHERE tgl_berangkat = ?");
    $stmt->execute([$today]);
    $stats['active_schedules'] = $stmt->fetch()['total'];

    // Jumlah penumpang tervalidasi hari ini
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM pemesanan WHERE status_pemesanan = 'confirmed' AND DATE(tgl_pesan) = ?");
    $stmt->execute([$today]);
    $stats['validated_passengers'] = $stmt->fetch()['total'];

    // Jumlah laporan belum selesai (dari tabel keluhan)
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM keluhan WHERE status_penanganan != 'Selesai'");
    $stmt->execute();
    $stats['pending_reports'] = $stmt->fetch()['total'];

    // Total pemasukan hari ini
    $stmt = $pdo->prepare("SELECT SUM(jumlah_bayar) as total FROM pembayaran WHERE DATE(tgl_pembayaran) = ? AND status_transaksi = 'success'");
    $stmt->execute([$today]);
    $stats['today_income'] = $stmt->fetch()['total'] ?? 0;

} catch (PDOException $e) {
    // Fallback values jika query error
    $stats = [
        'active_schedules' => 0,
        'validated_passengers' => 0, 
        'pending_reports' => 0,
        'today_income' => 0
    ];
}

// Include header dengan navigasi Bootstrap
require_once __DIR__ . '/includes/header_op.php';
?>

<!-- Welcome Banner dengan gradient -->
<div class="content-wrapper" style="background: linear-gradient(135deg, #16a34a 0%, #15803d 100%); color: white; margin-top: 0; border: none;">
    <div class="row align-items-center">
        <div class="col-md-8">
            <h2 class="mb-2" style="font-weight: 600;">Selamat Datang, <?php echo htmlspecialchars($username); ?>! 👋</h2>
            <p class="mb-0" style="opacity: 0.95; font-size: 0.95rem;">
                Anda masuk sebagai <strong><?php echo htmlspecialchars(ucfirst($user_role_session)); ?></strong> 
                (Departemen: <?php echo htmlspecialchars($user_departemen_session); ?>). 
                Ada <strong><?php echo $stats['pending_reports']; ?> laporan pending</strong> hari ini.
            </p>
        </div>
        <div class="col-md-4 text-md-end mt-3 mt-md-0">
            <div style="font-size: 4rem; opacity: 0.2;">
                <i class="bi bi-bus-front"></i>
            </div>
        </div>
    </div>
</div>

<!-- Main Content Area -->
<div class="content-wrapper">
    <?php
    $page_file = __DIR__ . "/pages/{$page}.php";

    // Whitelist halaman yang diizinkan untuk keamanan
    $allowed_pages = [
        'dashboard_op',
        'schedule_op',
        'validation_op',
        'reports_op',
        'add_schedule_op',
        'settings_op'
    ];

    // Muat file halaman jika ada dan diizinkan
    if (in_array($page, $allowed_pages) && file_exists($page_file)) {
        // Variabel $pdo, $stats, $today akan tersedia di dalam file yang di-include
        require $page_file;
    } else {
        // Jika halaman tidak ditemukan, tampilkan dashboard sebagai default
        $default_page = __DIR__ . '/pages/dashboard_op.php';
        if (file_exists($default_page)) {
            require $default_page;
        } else {
            echo '<div class="alert alert-warning"><i class="bi bi-exclamation-triangle me-2"></i>Halaman tidak ditemukan.</div>';
        }
    }
    ?>
</div>

<!-- Toast Notification -->
<div id="toast" style="position: fixed; bottom: 1.5rem; right: 1.5rem; background: white; border: 1px solid #e2e8f0; border-radius: 12px; padding: 1rem 1.5rem; box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15); display: none; align-items: center; gap: 0.75rem; z-index: 9999; min-width: 300px;">
    <i id="toast-icon" class="bi bi-check-circle-fill text-success" style="font-size: 1.5rem;"></i>
    <span id="toast-message" style="flex: 1; font-size: 0.9rem;"></span>
    <button onclick="document.getElementById('toast').style.display='none'" style="background: none; border: none; color: #94a3b8; cursor: pointer; font-size: 1.2rem; padding: 0; margin-left: 0.5rem;">×</button>
</div>

<style>
    /* Toast animation */
    @keyframes slideInRight {
        from {
            transform: translateX(120%);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }
    
    #toast.show {
        display: flex !important;
        animation: slideInRight 0.3s ease-out;
    }
</style>

<script>
    // Toast notification function
    function showToast(message, type = 'success') {
        const toast = document.getElementById('toast');
        const icon = document.getElementById('toast-icon');
        const messageEl = document.getElementById('toast-message');

        // Set icon based on type
        const iconClasses = {
            'success': 'bi bi-check-circle-fill text-success',
            'error': 'bi bi-x-circle-fill text-danger',
            'warning': 'bi bi-exclamation-circle-fill text-warning',
            'info': 'bi bi-info-circle-fill text-primary'
        };

        icon.className = iconClasses[type] || iconClasses['success'];
        messageEl.textContent = message;
        
        // Show toast
        toast.classList.add('show');
        toast.style.display = 'flex';

        // Auto hide after 4 seconds
        setTimeout(() => {
            toast.classList.remove('show');
            setTimeout(() => {
                toast.style.display = 'none';
            }, 300);
        }, 4000);
    }

    // Check for success/error messages in URL params
    document.addEventListener('DOMContentLoaded', function() {
        const urlParams = new URLSearchParams(window.location.search);
        const successMsg = urlParams.get('success');
        const errorMsg = urlParams.get('error');
        
        if (successMsg) {
            showToast(decodeURIComponent(successMsg), 'success');
        } else if (errorMsg) {
            showToast(decodeURIComponent(errorMsg), 'error');
        }
    });
</script>