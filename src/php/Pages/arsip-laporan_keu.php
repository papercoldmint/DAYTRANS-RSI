<?php
// Panggil $pdo dari scope global (dari index_keu.php)
global $pdo; 

// ==========================================
// [BERSIH]: LOGIKA HAPUS & DOWNLOAD TELAH DIPINDAHKAN KE index_keu.php
// UNTUK MEMPERBAIKI ERROR "HEADERS ALREADY SENT".
// ==========================================

// ==========================================
// FETCH DATA UNTUK TAMPILAN (DARI DB)
// ==========================================
$reports = [];
$totalLaporan = 0;
$bulanIni = 0;
$tahunIni = 0;

try {
    // 1. Ambil semua master laporan
    $sql_reports = "SELECT 
                        lk.*, 
                        s.nama as nama_staf,
                        COUNT(lkd.id_laporan_detail) as total_transaksi
                    FROM laporan_keuangan lk
                    LEFT JOIN staf s ON lk.id_staf = s.id_staf
                    LEFT JOIN laporan_keuangan_detail lkd ON lk.id_laporan = lkd.id_laporan
                    GROUP BY lk.id_laporan
                    ORDER BY lk.tgl_laporan DESC";
                    
    $stmt_reports = $pdo->query($sql_reports);
    $reports = $stmt_reports->fetchAll(PDO::FETCH_ASSOC);

    // 2. Hitung statistik
    $totalLaporan = count($reports);
    $currentMonth = date('Y-m');
    $currentYear = date('Y');

    foreach ($reports as $report) {
        if (date('Y-m', strtotime($report['tgl_laporan'])) === $currentMonth) {
            $bulanIni++;
        }
        if (date('Y', strtotime($report['tgl_laporan'])) === $currentYear) {
            $tahunIni++;
        }
    }

} catch (Exception $e) {
    // Set pesan error tapi jangan hentikan render halaman
    // Pesan error ini akan ditampilkan oleh index_keu.php
    $_SESSION['error_message'] = "Gagal memuat data arsip: " . $e->getMessage();
}
?>

<div class="container-fluid px-4">

<div class="row mb-4">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div>
                <h2 class="mb-1 fw-bold">
                    <i class="bi bi-archive text-primary me-2"></i>
                    Arsip Laporan
                </h2>
                <p class="text-muted mb-0">Kelola dan lihat laporan keuangan yang telah disimpan</p>
            </div>
            <div class="d-flex gap-2">
                <a href="?tab=dashboard" class="btn btn-primary">
                    <i class="bi bi-plus-circle me-2"></i>Buat Laporan Baru
                </a>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-4 col-md-6">
        <div class="card border-0 shadow-sm stat-card h-100">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div>
                        <p class="text-primary mb-1 text-uppercase small fw-semibold">Total Laporan</p>
                        <h2 class="mb-0 text-primary fw-bold"><?php echo $totalLaporan; ?></h2>
                    </div>
                    <div class="stat-icon bg-primary bg-opacity-10 rounded-3 p-3">
                        <i class="bi bi-file-earmark-text text-primary fs-3"></i>
                    </div>
                </div>
                <small class="text-muted">
                    <i class="bi bi-folder me-1"></i>Semua periode
                </small>
            </div>
        </div>
    </div>
    
    <div class="col-lg-4 col-md-6">
        <div class="card border-0 shadow-sm stat-card h-100">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div>
                        <p class="text-success mb-1 text-uppercase small fw-semibold">Bulan Ini</p>
                        <h2 class="mb-0 text-success fw-bold">
                            <?php echo $bulanIni; ?>
                        </h2>
                    </div>
                    <div class="stat-icon bg-success bg-opacity-10 rounded-3 p-3">
                        <i class="bi bi-calendar-month text-success fs-3"></i>
                    </div>
                </div>
                <small class="text-muted">
                    <i class="bi bi-calendar3 me-1"></i><?php echo date('F Y'); ?>
                </small>
            </div>
        </div>
    </div>
    
    <div class="col-lg-4 col-md-12">
        <div class="card border-0 shadow-sm stat-card h-100">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div>
                        <p class="text-info mb-1 text-uppercase small fw-semibold">Tahun Ini</p>
                        <h2 class="mb-0 text-info fw-bold">
                            <?php echo $tahunIni; ?>
                        </h2>
                    </div>
                    <div class="stat-icon bg-info bg-opacity-10 rounded-3 p-3">
                        <i class="bi bi-calendar-check text-info fs-3"></i>
                    </div>
                </div>
                <small class="text-muted">
                    <i class="bi bi-calendar4-range me-1"></i><?php echo date('Y'); ?>
                </small>
            </div>
        </div>
    </div>
</div>

<?php if (empty($reports)): ?>
    <div class="row">
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-body text-center py-5">
                    <div class="mb-4">
                        <i class="bi bi-archive text-muted" style="font-size: 5rem; opacity: 0.3;"></i>
                    </div>
                    <h4 class="fw-bold mb-3">Belum Ada Laporan Tersimpan</h4>
                    <p class="text-muted mb-4 mx-auto" style="max-width: 500px;">
                        Arsip laporan masih kosong. Mulai buat laporan pertama Anda dengan 
                        menarik data transaksi dari dashboard.
                    </p>
                    <a href="?tab=dashboard" class="btn btn-primary btn-lg">
                        <i class="bi bi-plus-circle me-2"></i>Buat Laporan Pertama
                    </a>
                </div>
            </div>
        </div>
    </div>
<?php else: ?>
    <div class="row mb-4">
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-3">
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0">
                            <i class="bi bi-search text-muted"></i>
                        </span>
                        <input type="text" id="searchReports" class="form-control border-start-0" 
                               placeholder="Cari laporan berdasarkan judul, periode, atau ID...">
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="row g-4" id="reportsList">
        <?php 
        foreach ($reports as $index => $report): 
            $selisih = $report['Total_Pemasukan'] - $report['Total_Pengeluaran'];
        ?>
            <div class="col-12 report-item">
                <div class="card border-0 shadow-sm report-card">
                    <div class="card-body p-4">
                        <div class="row align-items-center">
                            <div class="col-lg-6 col-md-12 mb-3 mb-lg-0">
                                <div class="d-flex align-items-start gap-3">
                                    <div class="report-icon bg-primary bg-opacity-10 rounded-3 p-3">
                                        <i class="bi bi-file-earmark-text text-primary fs-4"></i>
                                    </div>
                                    <div class="flex-grow-1">
                                        <h5 class="mb-2 fw-bold"><?php echo htmlspecialchars($report['Periode_Laporan']); ?></h5>
                                        <div class="mb-2">
                                            <span class="badge bg-light text-dark me-2">
                                                <i class="bi bi-hash"></i>
                                                <?php echo htmlspecialchars($report['id_laporan']); ?>
                                            </span>
                                        </div>
                                        <div class="d-flex flex-wrap gap-3">
                                            <small class="text-muted">
                                                <i class="bi bi-person-circle me-1"></i>
                                                <?php echo htmlspecialchars($report['nama_staf']); ?>
                                            </small>
                                            <small class="text-muted">
                                                <i class="bi bi-clock-history me-1"></i>
                                                <?php echo date('d/m/Y H:i', strtotime($report['tgl_laporan'])); ?>
                                            </small>
                                            <small class="text-muted">
                                                <i class="bi bi-receipt me-1"></i>
                                                <?php echo $report['total_transaksi']; ?> transaksi
                                            </small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-lg-4 col-md-8 mb-3 mb-md-0">
                                <div class="row g-2">
                                    <div class="col-6">
                                        <div class="p-2 bg-light rounded">
                                            <small class="text-muted d-block">Pemasukan</small>
                                            <div class="fw-bold text-success small">
                                                <?php echo formatRupiah($report['Total_Pemasukan']); ?>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="p-2 bg-light rounded">
                                            <small class="text-muted d-block">Pengeluaran</small>
                                            <div class="fw-bold text-danger small">
                                                <?php echo formatRupiah($report['Total_Pengeluaran']); ?>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-12">
                                        <div class="p-2 bg-<?php echo $selisih >= 0 ? 'success' : 'warning'; ?> bg-opacity-10 rounded border border-<?php echo $selisih >= 0 ? 'success' : 'warning'; ?>">
                                            <small class="text-muted d-block">Selisih (<?php echo $selisih >= 0 ? 'Laba' : 'Rugi'; ?>)</small>
                                            <div class="fw-bold text-<?php echo $selisih >= 0 ? 'success' : 'warning'; ?>">
                                                <?php echo formatRupiah(abs($selisih)); ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-lg-2 col-md-4 text-lg-end">
                                <div class="d-flex flex-column gap-2">
                                    <button type="button" class="btn btn-primary btn-sm" 
                                            data-bs-toggle="modal" 
                                            data-bs-target="#detailModal<?php echo $report['id_laporan']; ?>">
                                        <i class="bi bi-eye me-1"></i>Lihat Detail
                                    </button>
                                    <a href="?tab=arsip&action=download&id=<?php echo $report['id_laporan']; ?>" 
                                       class="btn btn-success btn-sm">
                                        <i class="bi bi-download me-1"></i>Download
                                    </a>
                                    <a href="?tab=arsip&action=hapus&id=<?php echo $report['id_laporan']; ?>" 
                                       class="btn btn-outline-danger btn-sm btn-delete">
                                        <i class="bi bi-trash me-1"></i>Hapus
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="modal fade" id="detailModal<?php echo $report['id_laporan']; ?>" tabindex="-1">
                <div class="modal-dialog modal-xl modal-dialog-scrollable">
                    <div class="modal-content">
                        <div class="modal-header bg-primary text-white">
                            <div>
                                <h5 class="modal-title mb-1"><?php echo htmlspecialchars($report['Periode_Laporan']); ?></h5>
                                <small class="opacity-75">
                                    <i class="bi bi-hash"></i> ID: <?php echo htmlspecialchars($report['id_laporan']); ?>
                                </small>
                            </div>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body p-4">
                            <div class="row g-3 mb-4">
                                <div class="col-md-4">
                                    <div class="card border-success border-2">
                                        <div class="card-body text-center p-4">
                                            <h6 class="text-success text-uppercase small fw-semibold mb-2">Total Pemasukan</h6>
                                            <h3 class="text-success mb-0"><?php echo formatRupiah($report['Total_Pemasukan']); ?></h3>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="card border-danger border-2">
                                        <div class="card-body text-center p-4">
                                            <h6 class="text-danger text-uppercase small fw-semibold mb-2">Total Pengeluaran</h6>
                                            <h3 class="text-danger mb-0"><?php echo formatRupiah($report['Total_Pengeluaran']); ?></h3>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="card border-<?php echo $selisih >= 0 ? 'info' : 'warning'; ?> border-2">
                                        <div class="card-body text-center p-4">
                                            <h6 class="text-<?php echo $selisih >= 0 ? 'info' : 'warning'; ?> text-uppercase small fw-semibold mb-2">
                                                Selisih (<?php echo $selisih >= 0 ? 'Laba' : 'Rugi'; ?>)
                                            </h6>
                                            <h3 class="text-<?php echo $selisih >= 0 ? 'info' : 'warning'; ?> mb-0">
                                                <?php echo formatRupiah(abs($selisih)); ?>
                                            </h3>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="card bg-light mb-4">    
                                <div class="card-body">
                                    <h6 class="fw-bold mb-3"><i class="bi bi-info-circle text-primary me-2"></i>Informasi Laporan</h6>
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <small class="text-muted d-block">Judul Laporan</small>
                                            <strong><?php echo htmlspecialchars($report['Periode_Laporan']); ?></strong>
                                        </div>
                                        <div class="col-md-6">
                                            <small class="text-muted d-block">Dibuat oleh</small>
                                            <strong><?php echo htmlspecialchars($report['nama_staf']); ?></strong>
                                        </div>
                                        <div class="col-md-6">
                                            <small class="text-muted d-block">Tanggal dibuat</small>
                                            <strong><?php echo date('d/m/Y H:i:s', strtotime($report['tgl_laporan'])); ?></strong>
                                        </div>
                                        <div class="col-md-6">
                                            <small class="text-muted d-block">Total Transaksi</small>
                                            <strong><?php echo $report['total_transaksi']; ?> transaksi</strong>
                                        </div>
                                        <?php if (!empty($report['Keterangan'])): ?>
                                        <div class="col-12">
                                            <small class="text-muted d-block mb-1">Catatan</small>
                                            <div class="p-3 bg-white rounded border" style="white-space: pre-wrap;"><?php echo htmlspecialchars($report['Keterangan']); ?></div>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            
                            <h6 class="fw-bold mb-3">
                                <i class="bi bi-receipt text-primary me-2"></i>
                                Detail Transaksi (<?php echo $report['total_transaksi']; ?> transaksi)
                            </h6>
                            <div class="table-responsive">
                                <table class="table table-hover align-middle">
                                    <thead class="table-light">
                                        <tr>
                                            <th class="px-3">ID Transaksi</th>
                                            <th>Tanggal</th>
                                            <th>Jenis</th>
                                            <th>Keterangan</th>
                                            <th class="text-end px-3">Jumlah</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        // Ambil detail transaksi (N+1 query, tapi diperlukan untuk modal)
                                        $sql_modal_detail = "SELECT * FROM laporan_keuangan_detail WHERE id_laporan = :id_laporan ORDER BY Tanggal_Transaksi ASC";
                                        $stmt_modal_detail = $pdo->prepare($sql_modal_detail);
                                        $stmt_modal_detail->execute([':id_laporan' => $report['id_laporan']]);
                                        $modal_transactions = $stmt_modal_detail->fetchAll(PDO::FETCH_ASSOC);
                                        
                                        foreach ($modal_transactions as $transaction): 
                                        ?>
                                            <tr>
                                                <td class="px-3">
                                                    <small class="badge bg-light text-dark font-monospace">
                                                        #<?php echo htmlspecialchars($transaction['id_laporan_detail']); ?>
                                                    </small>
                                                </td>
                                                <td>
                                                    <i class="bi bi-calendar3 text-muted me-1"></i>
                                                    <?php echo date('d/m/Y', strtotime($transaction['Tanggal_Transaksi'])); ?>
                                                </td>
                                                <td>
                                                    <span class="badge <?php echo strtolower($transaction['Jenis_Transaksi']) === 'pemasukan' ? 'bg-success' : 'bg-danger'; ?> bg-opacity-10 
                                                          text-<?php echo strtolower($transaction['Jenis_Transaksi']) === 'pemasukan' ? 'success' : 'danger'; ?> px-3 py-2">
                                                        <i class="bi bi-<?php echo strtolower($transaction['Jenis_Transaksi']) === 'pemasukan' ? 'arrow-up' : 'arrow-down'; ?>-circle me-1"></i>
                                                        <?php echo ucfirst(htmlspecialchars($transaction['Jenis_Transaksi'])); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <?php echo htmlspecialchars($transaction['Keterangan']); ?>
                                                </td>
                                                <td class="text-end px-3">
                                                    <span class="fw-bold text-<?php echo strtolower($transaction['Jenis_Transaksi']) === 'pemasukan' ? 'success' : 'danger'; ?>">
                                                        <?php echo formatRupiah($transaction['Jumlah']); ?>
                                                    </span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                        
                                        <?php if (empty($modal_transactions)): ?>
                                            <tr>
                                                <td colspan="5" class="text-center text-muted py-4">
                                                    <i class="bi bi-info-circle me-2"></i>Tidak ada data transaksi detail untuk laporan ini.
                                                </td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <div class="modal-footer bg-light">
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">
                                <i class="bi bi-x-lg me-1"></i>Tutup
                            </button>
                            <a href="?tab=arsip&action=download&id=<?php echo $report['id_laporan']; ?>" class="btn btn-success">
                                <i class="bi bi-download me-2"></i>Download Laporan
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    
    <div id="noResults" class="text-center py-5 d-none">
        <i class="bi bi-search text-muted" style="font-size: 3rem;"></i>
        <h5 class="mt-3">Tidak ada hasil yang ditemukan</h5>
        <p class="text-muted">Coba gunakan kata kunci yang berbeda</p>
    </div>
<?php endif; ?>

</div> <script>
// Pastikan script ini dijalankan setelah jQuery dimuat (jQuery dimuat di index_keu.php)
$(document).ready(function() {
    // Search
    $('#searchReports').on('keyup', function() {
        var value = $(this).val().toLowerCase();
        var visibleCount = 0;
        
        $('.report-item').filter(function() {
            var isVisible = $(this).text().toLowerCase().indexOf(value) > -1;
            $(this).toggle(isVisible);
            if (isVisible) visibleCount++;
        });
        
        $('#noResults').toggleClass('d-none', visibleCount === 0 && value !== '');
    });
    
    // Confirm delete
    $('.btn-delete').on('click', function(e) {
        if (!confirm('Apakah Anda yakin ingin menghapus laporan ini? Tindakan ini akan menghapus laporan dan semua detail transaksinya secara permanen.')) {
            e.preventDefault();
        }
    });
});
</script>

<style>
.stat-card {
    transition: transform 0.2s, box-shadow 0.2s;
}
.stat-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 0.5rem 1.5rem rgba(0, 0, 0, 0.15) !important;
}
.stat-icon,
.report-icon {
    display: inline-flex;
    align-items: center;
    justify-content: center;
}
.report-card {
    transition: all 0.2s;
}
.report-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.1) !important;
}
.input-group-text {
    border-right: 0;
}
#searchReports {
    border-left: 0;
}
#searchReports:focus {
    box-shadow: none;
    border-color: #ced4da;
}
.btn {
    transition: all 0.2s;
}
.btn:hover {
    transform: translateY(-2px);
}
.modal-content {
    border-radius: 15px;
    overflow: hidden;
}
.table-hover tbody tr {
    transition: background-color 0.2s;
}
.table-hover tbody tr:hover {
    background-color: rgba(0, 123, 255, 0.05);
}
.font-monospace {
    font-family: 'Courier New', monospace;
    font-size: 0.85rem;
}
@media (max-width: 768px) {
    .stat-card {
        margin-bottom: 1rem;
    }
    .report-card .row > div {
        text-align: center;
    }
    .report-card .d-flex.flex-column {
        flex-direction: row !important;
        gap: 0.5rem !important;
        justify-content: center;
    }
}

@media print {
    /* Sembunyikan semua elemen yang tidak perlu saat print */
    nav, 
    .btn, 
    .modal, 
    .input-group, 
    .alert, 
    .stat-card,
    .report-card .d-flex.flex-column, /* Sembunyikan tombol aksi */
    .report-icon {
        display: none !important;
    }

    /* Tampilkan konten yang relevan */
    body {
        background-color: white !important;
    }
    .content-wrapper {
        box-shadow: none !important;
        padding: 0 !important;
        margin-top: 0 !important;
    }
    .report-card {
        page-break-inside: avoid;
        box-shadow: none !important;
        border: 1px solid #dee2e6 !important;
        margin-bottom: 1rem;
    }
    .report-card .row > div {
        text-align: left !important; /* Ratakan kiri saat print */
    }
}
</style>