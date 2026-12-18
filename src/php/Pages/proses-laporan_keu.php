<?php
// [PERBAIKAN LOGIKA]: Semua logika POST (simpan_laporan) dihapus dari file ini.
// index_keu.php (file induk) sudah menangani semua logika POST.
// File ini sekarang HANYA untuk TAMPILAN (VIEW).

global $pdo; 

// Ambil data transaksi yang sudah ditarik (dari index_keu.php)
$selectedTransactions = $_SESSION['selected_transactions'] ?? [];
$filterConfig = $_SESSION['filter_config'] ?? null;

// Hitung total
$totalPemasukan = 0;
$totalPengeluaran = 0;

foreach ($selectedTransactions as $transaction) {
    // [PERBAIKAN LOGIKA]: Sesuaikan dengan nama kolom dari query di index_keu.php
    if (strtolower($transaction['Jenis_Transaksi']) === 'pemasukan') {
        $totalPemasukan += $transaction['Jumlah'];
    } else {
        $totalPengeluaran += $transaction['Jumlah'];
    }
}

$selisih = $totalPemasukan - $totalPengeluaran;
?>

<!-- Container with Margin -->
<div class="container-fluid px-4">

<!-- Header -->
<div class="row mb-4">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div>
                <h2 class="mb-1 fw-bold">
                    <i class="bi bi-file-earmark-text text-primary me-2"></i>
                    Pengolahan & Pembuatan Laporan
                </h2>
                <?php if ($filterConfig): ?>
                    <p class="text-muted mb-0">
                        <i class="bi bi-calendar-range me-1"></i>
                        <span class="fw-semibold"><?php echo count($selectedTransactions); ?> transaksi</span> dimuat dari periode 
                        <span class="badge bg-light text-dark">
                            <?php echo date('d/m/Y', strtotime($filterConfig['tanggal_mulai'])); ?> 
                            <i class="bi bi-arrow-right mx-1"></i>
                            <?php echo date('d/m/Y', strtotime($filterConfig['tanggal_akhir'])); ?>
                        </span>
                    </p>
                <?php endif; ?>
            </div>
            <a href="?tab=dashboard" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-2"></i>Kembali ke Dashboard
            </a>
        </div>
    </div>
</div>

<!-- Tampilkan Pesan Error jika ada (misal: dari index_keu.php) -->
<?php if (isset($_SESSION['error_message'])): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="bi bi-exclamation-triangle-fill me-2"></i>
        <strong>Error!</strong> <?php echo $_SESSION['error_message']; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    <?php unset($_SESSION['error_message']); ?>
<?php endif; ?>

<?php if (empty($selectedTransactions)): ?>
    <!-- Empty State -->
    <div class="row">
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-body text-center py-5">
                    <div class="mb-4">
                        <i class="bi bi-inbox text-muted" style="font-size: 5rem; opacity: 0.3;"></i>
                    </div>
                    <h4 class="fw-bold mb-3">Belum Ada Data Transaksi</h4>
                    <p class="text-muted mb-4 mx-auto" style="max-width: 500px;">
                        Anda belum menarik data transaksi untuk diproses. Silakan kembali ke Dashboard 
                        dan gunakan tombol <strong>"Buat Laporan Baru"</strong> untuk memulai.
                    </p>
                    <a href="?tab=dashboard" class="btn btn-primary btn-lg">
                        <i class="bi bi-arrow-left me-2"></i>Kembali ke Dashboard
                    </a>
                </div>
            </div>
        </div>
    </div>
<?php else: ?>
    <!-- Form Informasi Laporan -->
    <!-- Form ini akan di-submit ke index_keu.php (karena file ini di-include di sana) -->
    <form method="POST">
        <input type="hidden" name="action" value="simpan_laporan">
        
        <!-- Informasi Laporan Card -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-gradient-primary text-white py-3">
                        <div class="d-flex align-items-center">
                            <i class="bi bi-pencil-square fs-5 me-2"></i>
                            <div>
                                <h5 class="mb-0">Informasi Laporan</h5>
                                <small class="opacity-75">Masukkan detail laporan yang akan dibuat</small>
                            </div>
                        </div>
                    </div>
                    <div class="card-body p-4">
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label fw-semibold" for="judulLaporan">
                                    <i class="bi bi-card-heading text-primary me-1"></i>
                                    Judul Laporan <span class="text-danger">*</span>
                                </label>
                                <input type="text" name="judul" id="judulLaporan" class="form-control form-control-lg" 
                                       placeholder="Contoh: Laporan Keuangan Bulanan - November 2025" required>
                                <small class="text-muted">Akan disimpan di kolom 'Periode_Laporan'</small>
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-semibold" for="catatanLaporan">
                                    <i class="bi bi-chat-left-text text-primary me-1"></i>
                                    Catatan Tambahan
                                </label>
                                <textarea name="catatan" id="catatanLaporan" class="form-control" rows="4" 
                                          placeholder="Tambahkan catatan, analisis, atau keterangan khusus untuk laporan ini..."></textarea>
                                <small class="text-muted">Opsional - Akan digabung dengan rentang tanggal dan disimpan di 'Keterangan'</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Summary Cards -->
        <div class="row g-4 mb-4">
            <div class="col-lg-4 col-md-6">
                <div class="card border-0 shadow-sm h-100 stat-card">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <div>
                                <p class="text-success mb-1 text-uppercase small fw-semibold">Total Pemasukan</p>
                                <h3 class="mb-0 text-success fw-bold"><?php echo formatRupiah($totalPemasukan); ?></h3>
                            </div>
                            <div class="stat-icon bg-success bg-opacity-10 rounded-3 p-3">
                                <i class="bi bi-arrow-up-circle-fill text-success fs-3"></i>
                            </div>
                        </div>
                        <div class="progress" style="height: 6px;">
                            <div class="progress-bar bg-success" role="progressbar" 
                                 style="width: <?php echo $totalPemasukan > 0 ? '100' : '0'; ?>%"></div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-4 col-md-6">
                <div class="card border-0 shadow-sm h-100 stat-card">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <div>
                                <p class="text-danger mb-1 text-uppercase small fw-semibold">Total Pengeluaran</p>
                                <h3 class="mb-0 text-danger fw-bold"><?php echo formatRupiah($totalPengeluaran); ?></h3>
                            </div>
                            <div class="stat-icon bg-danger bg-opacity-10 rounded-3 p-3">
                                <i class="bi bi-arrow-down-circle-fill text-danger fs-3"></i>
                            </div>
                        </div>
                        <div class="progress" style="height: 6px;">
                            <div class="progress-bar bg-danger" role="progressbar" 
                                 style="width: <?php echo $totalPengeluaran > 0 ? '100' : '0'; ?>%"></div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-4 col-md-12">
                <div class="card border-0 shadow-sm h-100 stat-card">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <div>
                                <p class="<?php echo $selisih >= 0 ? 'text-info' : 'text-warning'; ?> mb-1 text-uppercase small fw-semibold">
                                    <?php echo $selisih >= 0 ? 'Laba Bersih' : 'Rugi Bersih'; ?>
                                </p>
                                <h3 class="mb-0 <?php echo $selisih >= 0 ? 'text-info' : 'text-warning'; ?> fw-bold">
                                    <?php echo formatRupiah(abs($selisih)); ?>
                                </h3>
                            </div>
                            <div class="stat-icon <?php echo $selisih >= 0 ? 'bg-info' : 'bg-warning'; ?> bg-opacity-10 rounded-3 p-3">
                                <i class="bi bi-<?php echo $selisih >= 0 ? 'graph-up' : 'graph-down'; ?> text-<?php echo $selisih >= 0 ? 'info' : 'warning'; ?> fs-3"></i>
                            </div>
                        </div>
                        <div class="progress" style="height: 6px;">
                            <div class="progress-bar <?php echo $selisih >= 0 ? 'bg-info' : 'bg-warning'; ?>" 
                                 role="progressbar" style="width: 100%"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Data Table -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white border-bottom py-3">
                        <div class="row align-items-center g-3">
                            <div class="col-lg-6">
                                <h5 class="mb-0 fw-bold">
                                    <i class="bi bi-table text-primary me-2"></i>
                                    Data Transaksi Terpilih
                                </h5>
                                <small class="text-muted">Validasi dan tinjau data sebelum menyimpan laporan</small>
                            </div>
                            <div class="col-lg-6">
                                <div class="input-group">
                                    <span class="input-group-text bg-white">
                                        <i class="bi bi-search"></i>
                                    </span>
                                    <input type="text" id="searchTable" class="form-control" 
                                           placeholder="Cari berdasarkan ID, tanggal, atau keterangan...">
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive" style="max-height: 500px; overflow-y: auto;">
                            <table class="table table-hover align-middle mb-0" id="transactionTable">
                                <thead class="table-light sticky-top">
                                    <tr>
                                        <th class="px-4 py-3">ID Transaksi</th>
                                        <th class="py-3">Tanggal</th>
                                        <th class="py-3">Jenis</th>
                                        <th class="py-3">Keterangan</th>
                                        <th class="text-end px-4 py-3">Jumlah (Rp)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($selectedTransactions as $index => $transaction): ?>
                                        <tr class="transaction-row">
                                            <td class="px-4">
                                                <span class="badge bg-light text-dark font-monospace">
                                                    <!-- [PERBAIKAN HTML]: Sesuaikan key (dari 'tarik_data') -->
                                                    <?php echo htmlspecialchars($transaction['id_laporan_detail']); ?>
                                                </span>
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
                                                <div>
                                                    <div class="fw-medium"><?php echo htmlspecialchars($transaction['Keterangan']); ?></div>
                                                    <!-- [PERBAIKAN HTML]: Menghapus referensi 'nomorPolisi' -->
                                                </div>
                                            </td>
                                            <td class="text-end px-4">
                                                <span class="fw-bold text-<?php echo strtolower($transaction['Jenis_Transaksi']) === 'pemasukan' ? 'success' : 'danger'; ?>">
                                                    <?php echo formatRupiah($transaction['Jumlah']); ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="card-footer bg-white border-top text-center py-3">
                        <small class="text-muted">
                            <i class="bi bi-info-circle me-1"></i>
                            Menampilkan <span class="fw-bold text-primary" id="visibleCount"><?php echo count($selectedTransactions); ?></span> 
                            dari <span class="fw-bold"><?php echo count($selectedTransactions); ?></span> transaksi
                        </small>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Action Buttons -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card border-0 shadow-sm bg-light">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                            <div>
                                <h6 class="mb-1 fw-bold">Siap untuk menyimpan laporan?</h6>
                                <small class="text-muted">Pastikan semua data sudah benar sebelum menyimpan</small>
                            </div>
                            <div class="d-flex gap-2">
                                <a href="?tab=dashboard" class="btn btn-outline-secondary btn-lg">
                                    <i class="bi bi-x-circle me-2"></i>Batal
                                </a>
                                <button type="submit" class="btn btn-primary btn-lg">
                                    <i class="bi bi-save me-2"></i>Simpan dan Arsipkan Laporan
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
<?php endif; ?>

</div> <!-- End Container -->

<!-- Search Script -->
<script>
// Pastikan script ini dijalankan setelah jQuery dimuat (jQuery dimuat di index_keu.php)
$(document).ready(function() {
    $('#searchTable').on('keyup', function() {
        var value = $(this).val().toLowerCase();
        var visibleCount = 0;
        
        $('#transactionTable tbody tr').filter(function() {
            var isVisible = $(this).text().toLowerCase().indexOf(value) > -1;
            $(this).toggle(isVisible);
            if (isVisible) visibleCount++;
        });
        
        $('#visibleCount').text(visibleCount);
    });
});
</script>

<style>
.bg-gradient-primary {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
}
.stat-card {
    transition: transform 0.2s, box-shadow 0.2s;
}
.stat-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 0.5rem 1.5rem rgba(0, 0, 0, 0.15) !important;
}
.stat-icon {
    display: inline-flex;
    align-items: center;
    justify-content: center;
}
.table-hover tbody tr {
    transition: background-color 0.2s;
}
.table-hover tbody tr:hover {
    background-color: rgba(0, 123, 255, 0.05);
}
.sticky-top {
    position: sticky;
    top: 0;
    z-index: 10;
}
.font-monospace {
    font-family: 'Courier New', monospace;
    font-size: 0.85rem;
}
.btn {
    transition: all 0.2s;
}
.btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 0.25rem 0.75rem rgba(0, 0, 0, 0.1);
}
.input-group-text {
    border-right: 0;
}
#searchTable {
    border-left: 0;
}
#searchTable:focus {
    box-shadow: none;
    border-color: #ced4da;
}
.progress {
    background-color: rgba(0, 0, 0, 0.05);
}
@media (max-width: 768px) {
    .stat-card {
        margin-bottom: 1rem;
    }
    
    .card-header .row {
        text-align: center;
    }
}
</style>