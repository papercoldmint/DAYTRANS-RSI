<?php
require_once 'config/config.php';

// ============================================================================
// AUTHENTICATION & AUTHORIZATION CHECK
// ============================================================================

$user_role = $_SESSION['user_role'] ?? 'Guest';
$user_departemen_session = $_SESSION['departemen'] ?? '';
$user_jabatan_session = $_SESSION['jabatan'] ?? '';

$user_departemen_upper = strtoupper(trim($user_departemen_session));
$is_valid_cs_dept = ($user_departemen_upper === 'KEUANGAN'); 
$is_cs_staff = (strtolower($user_role) === 'staf' && $is_valid_cs_dept);

if (!isLoggedIn() || !$is_cs_staff) {
    header("Location: login.php");
    exit();
}

// ============================================================================
// [PERBAIKAN]: SEMUA HANDLER (POST & GET) DIPINDAHKAN KE ATAS
// ============================================================================

// Handle POST Requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    
    // Handle Tarik Data
    if ($_POST['action'] === 'tarik_data') {
        $tanggalMulai = $_POST['tanggal_mulai'];
        $tanggalAkhir = $_POST['tanggal_akhir'];
        
        try {
            $sql = "SELECT 
                        d.id_laporan_detail, d.id_laporan, d.id_pembayaran,
                        d.Tanggal_Transaksi, d.Jenis_Transaksi, d.Jumlah, d.Keterangan
                    FROM laporan_keuangan_detail d
                    LEFT JOIN pembayaran p ON d.id_pembayaran = p.id_pembayaran
                    WHERE d.Tanggal_Transaksi BETWEEN :tanggal_mulai AND :tanggal_akhir
                    ORDER BY d.Tanggal_Transaksi DESC";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':tanggal_mulai' => $tanggalMulai, ':tanggal_akhir' => $tanggalAkhir]);
            $filteredTransactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $_SESSION['selected_transactions'] = $filteredTransactions;
            $_SESSION['filter_config'] = ['tanggal_mulai' => $tanggalMulai, 'tanggal_akhir' => $tanggalAkhir];
            
            if (count($filteredTransactions) > 0) {
                $_SESSION['success_message'] = count($filteredTransactions) . ' transaksi berhasil ditarik.';
                header('Location: index_keu.php?tab=proses');
            } else {
                $_SESSION['error_message'] = 'Tidak ada transaksi ditemukan pada periode tersebut';
                header('Location: index_keu.php?tab=dashboard');
            }
        } catch (PDOException $e) {
            $_SESSION['error_message'] = 'Error: ' . $e->getMessage();
            header('Location: index_keu.php?tab=dashboard');
        }
        exit;
    }
    
    // Handle Input Transaksi Manual
    if ($_POST['action'] === 'input_transaksi') {
        $tanggal = $_POST['tanggal'];
        $jenis = $_POST['jenis'];
        $jumlah = (int)$_POST['jumlah'];
        $id_pembayaran = !empty($_POST['id_pembayaran']) ? $_POST['id_pembayaran'] : null;
        $keterangan = $_POST['keterangan'];
        
        try {
            $pdo->beginTransaction();
            $sql = "INSERT INTO laporan_keuangan_detail 
                    (id_pembayaran, Tanggal_Transaksi, Jenis_Transaksi, Jumlah, Keterangan) 
                    VALUES (:id_pembayaran, :tanggal, :jenis, :jumlah, :keterangan)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':id_pembayaran' => $id_pembayaran, ':tanggal' => $tanggal, ':jenis' => $jenis,
                ':jumlah' => $jumlah, ':keterangan' => $keterangan
            ]);
            $newId = $pdo->lastInsertId();
            $pdo->commit();
            
            $_SESSION['success_message'] = 'Transaksi berhasil ditambahkan dengan ID: ' . $newId;
            header('Location: index_keu.php?tab=dashboard');
        } catch (PDOException $e) {
            $pdo->rollBack();
            $_SESSION['error_message'] = 'Error: ' . $e->getMessage();
            header('Location: index_keu.php?tab=dashboard');
        }
        exit;
    }
    
    // Handle Simpan Laporan
    if ($_POST['action'] === 'simpan_laporan') {
        $judul_laporan_dari_form = $_POST['judul'];
        $catatan_tambahan = $_POST['catatan'] ?? '';
        $id_staf = $_SESSION['id_staf']; 
        
        if (empty($id_staf)) {
            $_SESSION['error_message'] = 'Error: Sesi staf tidak ditemukan. Silakan login ulang.';
            header('Location: index_keu.php?tab=proses');
            exit;
        }

        $filterConfig = $_SESSION['filter_config'] ?? null;
        if (!$filterConfig) {
             $_SESSION['error_message'] = 'Error: Sesi filter tidak ditemukan. Silakan tarik data ulang.';
             header('Location: index_keu.php?tab=proses');
             exit;
        }
        
        $string_periode_tanggal = date('d/m/Y', strtotime($filterConfig['tanggal_mulai'])) . ' s/d ' . 
                                  date('d/m/Y', strtotime($filterConfig['tanggal_akhir']));
        $keterangan_final = "Periode Transaksi: " . $string_periode_tanggal;
        if (!empty($catatan_tambahan)) {
            $keterangan_final .= "\n\nCatatan:\n" . $catatan_tambahan;
        }

        try {
            $pdo->beginTransaction();
            
            $selectedTransactions = $_SESSION['selected_transactions'] ?? [];
            if (empty($selectedTransactions)) {
                throw new Exception("Tidak ada data transaksi di sesi untuk disimpan.");
            }
            
            $totalPemasukan = 0;
            $totalPengeluaran = 0;
            foreach ($selectedTransactions as $trans) {
                if (strtolower($trans['Jenis_Transaksi']) === 'pemasukan') {
                    $totalPemasukan += $trans['Jumlah'];
                } else {
                    $totalPengeluaran += $trans['Jumlah'];
                }
            }
            
            $sql = "INSERT INTO laporan_keuangan 
                    (id_staf, tgl_laporan, Periode_Laporan, Total_Pemasukan, Total_Pengeluaran, Keterangan) 
                    VALUES (:id_staf, NOW(), :periode_laporan, :total_pemasukan, :total_pengeluaran, :keterangan)";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':id_staf' => $id_staf, 
                ':periode_laporan' => $judul_laporan_dari_form,
                ':total_pemasukan' => $totalPemasukan,
                ':total_pengeluaran' => $totalPengeluaran,
                ':keterangan' => $keterangan_final 
            ]);
            
            $id_laporan = $pdo->lastInsertId();
            
            $detailIds = array_column($selectedTransactions, 'id_laporan_detail');
            if (!empty($detailIds)) {
                $placeholders = str_repeat('?,', count($detailIds) - 1) . '?';
                $sql = "UPDATE laporan_keuangan_detail SET id_laporan = ? WHERE id_laporan_detail IN ($placeholders)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute(array_merge([$id_laporan], $detailIds));
            }
            
            $pdo->commit();
            unset($_SESSION['selected_transactions']);
            unset($_SESSION['filter_config']);
            
            $_SESSION['success_message'] = 'Laporan "' . htmlspecialchars($judul_laporan_dari_form) . '" berhasil disimpan dengan ID: ' . $id_laporan;
            header('Location: index_keu.php?tab=arsip');
        } catch (Exception $e) { 
            $pdo->rollBack();
            if (str_contains($e->getMessage(), '1452')) {
                 $_SESSION['error_message'] = 'Error Penyimpanan: ID Staf (' . htmlspecialchars($id_staf) . ') tidak valid. Silakan login ulang.';
            } else {
                 $_SESSION['error_message'] = 'Error: ' . $e->getMessage();
            }
            header('Location: index_keu.php?tab=proses');
        }
        exit;
    }
}

// ============================================================================
// [PERBAIKAN]: LOGIKA GET (HAPUS) DIPINDAHKAN KE ATAS
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action'])) {

    // Hanya proses jika tab adalah 'arsip'
    if (($_GET['tab'] ?? '') === 'arsip') {

        // Handle Hapus Laporan
        if ($_GET['action'] === 'hapus' && isset($_GET['id'])) {
            $id_laporan = (int)$_GET['id'];
            
            $pdo->beginTransaction();
            try {
                // [PERBAIKAN SESUAI PERMINTAAN ANDA]
                // 1. "Hapus" data di kolom id_laporan (set ke NULL) di tabel detail
                $sql_detail = "UPDATE laporan_keuangan_detail SET id_laporan = NULL WHERE id_laporan = :id_laporan";
                $stmt_detail = $pdo->prepare($sql_detail);
                $stmt_detail->execute([':id_laporan' => $id_laporan]);
                
                // 2. Hapus data HANYA di tabel master
                $sql_master = "DELETE FROM laporan_keuangan WHERE id_laporan = :id_laporan";
                $stmt_master = $pdo->prepare($sql_master);
                $stmt_master->execute([':id_laporan' => $id_laporan]);
                
                $pdo->commit();
                $_SESSION['success_message'] = 'Laporan (ID: ' . $id_laporan . ') berhasil dihapus. Transaksi detail tetap tersimpan.';
            } catch (Exception $e) {
                $pdo->rollBack();
                $_SESSION['error_message'] = 'Gagal menghapus laporan: ' . $e->getMessage();
            }
            
            // Redirect kembali ke halaman arsip
            header('Location: index_keu.php?tab=arsip');
            exit;
        }

        // Handle Download Laporan (Dihapus sesuai permintaan)
    }
}


// ============================================================================
// DATA PREPARATION & STATISTICS (untuk Dashboard)
// ============================================================================

try {
    // Get statistics from database
    $sql = "SELECT 
                SUM(CASE WHEN Jenis_Transaksi = 'Pemasukan' THEN Jumlah ELSE 0 END) as total_pemasukan,
                SUM(CASE WHEN Jenis_Transaksi = 'Pengeluaran' THEN Jumlah ELSE 0 END) as total_pengeluaran,
                COUNT(*) as total_transaksi
            FROM laporan_keuangan_detail";
    
    $stmt = $pdo->query($sql);
    $stats = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $totalPemasukan = $stats['total_pemasukan'] ?? 0;
    $totalPengeluaran = $stats['total_pengeluaran'] ?? 0;
    $totalTransaksi = $stats['total_transaksi'] ?? 0;
    
    // Get total reports
    $sql = "SELECT COUNT(*) as total FROM laporan_keuangan";
    $stmt = $pdo->query($sql);
    $totalLaporan = $stmt->fetchColumn();
    
    $selisih = $totalPemasukan - $totalPengeluaran;
    
} catch (PDOException $e) {
    $totalPemasukan = 0;
    $totalPengeluaran = 0;
    $totalTransaksi = 0;
    $totalLaporan = 0;
    $selisih = 0;
}

$activeTab = $_GET['tab'] ?? 'dashboard';

// ============================================================================
// VIEW RENDERING
// ============================================================================

include 'includes/header_keuangan.php';
?>

<?php if (isset($_SESSION['success_message'])): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="bi bi-check-circle-fill me-2"></i>
        <?php echo $_SESSION['success_message']; unset($_SESSION['success_message']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if (isset($_SESSION['error_message'])): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="bi bi-exclamation-triangle-fill me-2"></i>
        <?php echo $_SESSION['error_message']; unset($_SESSION['error_message']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="content-wrapper">
    <?php 
    if ($activeTab === 'dashboard'):
        include 'Pages/dashboard_keu.php';
    elseif ($activeTab === 'proses'):
        include 'Pages/proses-laporan_keu.php'; 
    elseif ($activeTab === 'arsip'):
        include 'Pages/arsip-laporan_keu.php';
    else:
        include 'Pages/dashboard_keu.php';
    endif; 
    ?>
</div>

</main>

<script src="https://code.jquery.com/jquery-3.7.1.min.js" integrity="sha256-o88AwQnZB+VDvE9tvIXrMQaPlFFSUTR+nldQm1LuPXQ=" crossorigin="anonymous"></script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js" integrity="sha384-geWF76RCwLtnZ8qwWowPQNguL3RmwHVBC9FhGdlKrxdiJJigb/j/68SIy3Te4Bkz" crossorigin="anonymous"></script>

</body>
</html>