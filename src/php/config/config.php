<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

define('BASE_URL', 'http://localhost/daytrans/src/php/');

$db_host = 'localhost'; 
$db_name = 'rsi'; 
$db_user = 'root'; 
$db_pass = 'password@123';   
$charset = 'utf8mb4';     

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, 
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,     
    PDO::ATTR_EMULATE_PREPARES   => false,                  
];

$dsn = "mysql:host=$db_host;dbname=$db_name;charset=$charset";

try {
    $pdo = new PDO($dsn, $db_user, $db_pass, $options);
} catch (\PDOException $e) {
    error_log("Koneksi ke database gagal: " . $e->getMessage());
    die("Tidak dapat terhubung ke database. Silakan coba lagi nanti.");
}

$cities = [
    'Jakarta',
    'Bandung',
    'Surabaya',
    'Yogyakarta',
    'Semarang',
    'Malang',
    'Solo',
    'Denpasar'
];
function formatRupiah($number) {
    if (!is_numeric($number)) {
        return 'Rp 0';
    }
    return 'Rp ' . number_format($number, 0, ',', '.');
}

function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
}

function getUserName($pdo) {
    // Pastikan user sudah login
    if (!isLoggedIn()) {
        return 'Guest';
    }

    // 1. Cek apakah yang login adalah CUSTOMER
    if (isset($_SESSION['customer_id'])) {
        try {
            $stmt = $pdo->prepare("SELECT nama FROM customer WHERE id_customer = ?");
            $stmt->execute([$_SESSION['customer_id']]);
            $user = $stmt->fetch();
            return $user ? $user['nama'] : 'Guest'; // Jika user ditemukan, kembalikan nama
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return 'Guest'; // Jika ada error, kembalikan Guest
        }
    }

    // 2. Jika bukan customer, cek apakah yang login adalah STAF
    // Perhatikan: saya menggunakan asumsi session staf adalah 'id_staf'
    if (isset($_SESSION['id_staf'])) {
        try {
            // Query ke tabel 'staf' menggunakan 'id_staf'
            $stmt = $pdo->prepare("SELECT nama FROM staf WHERE id_staf = ?");
            $stmt->execute([$_SESSION['id_staf']]);
            $user = $stmt->fetch();
            return $user ? $user['nama'] : 'Guest'; // Jika staf ditemukan, kembalikan nama
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return 'Guest'; // Jika ada error, kembalikan Guest
        }
    }
    
    // Jika tidak ada session customer maupun staf
    return 'Guest';
}

// Contoh di config/config.php
define('MIDTRANS_CLIENT_KEY', 'Mid-client-tm-dnHmEK48c6Oas'); // <-- Kunci ini yang dibutuhkan
define('MIDTRANS_SERVER_KEY', 'YOUR_MIDTRANS_SERVER_KEY');
define('MIDTRANS_IS_PRODUCTION', false);

?>