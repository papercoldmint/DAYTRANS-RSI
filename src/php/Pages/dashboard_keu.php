<?php
// Fetch recent transactions from database
$recentTransactions = []; // Inisialisasi array
try {
    // Panggil variabel $pdo dari scope global (dari index_keu.php)
    global $pdo; 
    
    $sql = "SELECT 
                d.id_laporan_detail,
                d.id_pembayaran,
                d.Tanggal_Transaksi,
                d.Jenis_Transaksi,
                d.Jumlah,
                d.Keterangan,
                p.Nomor_Polisi
            FROM laporan_keuangan_detail d
            LEFT JOIN pembayaran p ON d.id_pembayaran = p.id_pembayaran
            ORDER BY d.Tanggal_Transaksi DESC, d.id_laporan_detail DESC
            LIMIT 5";
    
    // GUNAKAN $pdo (bukan $mysqli)
    $stmt = $pdo->query($sql);
    
    if ($stmt) {
        // Ambil semua data menggunakan PDO
        $recentTransactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (PDOException $e) { // Gunakan PDOException
    // Biarkan $recentTransactions kosong jika terjadi error
    // Anda bisa menambahkan error logging di sini jika perlu
    // error_log($e->getMessage());
}
?>

<!-- Container with Margin -->
<div class="container-fluid px-4">

<!-- Header Section -->
<div class="row mb-4">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h2 class="mb-1 fw-bold">Dashboard Keuangan</h2>
                <p class="text-muted mb-0">Ringkasan data keuangan dan transaksi</p>
            </div>
            <div>
                <small class="text-muted">
                    <i class="bi bi-calendar3 me-1"></i>
                    <?php echo date('d F Y'); ?>
                </small>
            </div>
        </div>
    </div>
</div>

<!-- Statistics Cards -->
<!-- Variabel $totalPemasukan, $totalPengeluaran, $selisih, $totalTransaksi diambil dari index_keu.php -->
<div class="row g-4 mb-4">
    <div class="col-xl-3 col-md-6">
        <div class="card stat-card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div>
                        <p class="text-success mb-1 text-uppercase small fw-semibold">Total Pemasukan</p>
                        <h3 class="mb-0 text-success fw-bold"><?php echo formatRupiah($totalPemasukan); ?></h3>
                    </div>
                    <div class="stat-icon bg-success bg-opacity-10 rounded-3 p-3">
                        <i class="bi bi-arrow-up-circle-fill text-success fs-4"></i>
                    </div>
                </div>
                <small class="text-muted">
                    <i class="bi bi-clock-history me-1"></i>Semua periode
                </small>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6">
        <div class="card stat-card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div>
                        <p class="text-danger mb-1 text-uppercase small fw-semibold">Total Pengeluaran</p>
                        <h3 class="mb-0 text-danger fw-bold"><?php echo formatRupiah($totalPengeluaran); ?></h3>
                    </div>
                    <div class="stat-icon bg-danger bg-opacity-10 rounded-3 p-3">
                        <i class="bi bi-arrow-down-circle-fill text-danger fs-4"></i>
                    </div>
                </div>
                <small class="text-muted">
                    <i class="bi bi-clock-history me-1"></i>Semua periode
                </small>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6">
        <div class="card stat-card border-0 shadow-sm h-100">
            <div class="card-body">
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
                        <i class="bi bi-calculator-fill <?php echo $selisih >= 0 ? 'text-info' : 'text-warning'; ?> fs-4"></i>
                    </div>
                </div>
                <small class="text-muted">
                    <i class="bi bi-graph-up me-1"></i><?php echo $selisih >= 0 ? 'Laba' : 'Rugi'; ?>
                </small>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6">
        <div class="card stat-card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div>
                        <p class="text-primary mb-1 text-uppercase small fw-semibold">Total Transaksi</p>
                        <h3 class="mb-0 text-primary fw-bold"><?php echo number_format($totalTransaksi); ?></h3>
                    </div>
                    <div class="stat-icon bg-primary bg-opacity-10 rounded-3 p-3">
                        <i class="bi bi-receipt text-primary fs-4"></i>
                    </div>
                </div>
                <small class="text-muted">
                    <i class="bi bi-database me-1"></i>Data tersimpan
                </small>
            </div>
        </div>
    </div>
</div>

<!-- Quick Actions -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <h5 class="card-title mb-4 fw-bold">
                    <i class="bi text-warning me-2"></i>Aksi Cepat
                </h5>
                <div class="row g-3">
                    <div class="col-lg-4 col-md-6">
                        <button type="button" class="btn btn-primary w-100 py-2 d-flex align-items-center justify-content-center" 
                                data-bs-toggle="modal" data-bs-target="#tarikDataModal">
                            <i class="bi bi-file-earmark-plus fs-5 me-2"></i>
                            <span>Buat Laporan Baru</span>
                        </button>
                    </div>
                    <div class="col-lg-4 col-md-6">
                        <button type="button" class="btn btn-success w-100 py-2 d-flex align-items-center justify-content-center" 
                                data-bs-toggle="modal" data-bs-target="#inputTransaksiModal">
                            <i class="bi bi-plus-circle fs-5 me-2"></i>
                            <span>Input Transaksi Manual</span>
                        </button>
                    </div>
                    <div class="col-lg-4 col-md-6">
                        <a href="?tab=arsip" class="btn btn-outline-secondary w-100 py-2 d-flex align-items-center justify-content-center">
                            <i class="bi bi-archive fs-5 me-2"></i>
                            <span>Lihat Arsip Laporan</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Recent Transactions Table -->
<div class="row">
    <div class="col-12">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-bottom py-3">
                <div class="d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 fw-bold">
                        <i class="bi bi-clock-history text-primary me-2"></i>Transaksi Terbaru
                    </h5>
                    <span class="badge bg-light text-dark">5 Terakhir</span>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="px-4 py-3">ID Transaksi</th>
                                <th class="py-3">Tanggal</th>
                                <th class="py-3">Jenis</th>
                                <th class="py-3">Keterangan</th>
                                <th class="text-end px-4 py-3">Jumlah</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($recentTransactions)) : ?>
                                <tr>
                                    <td colspan="5" class="text-center py-5">
                                        <div class="text-muted">
                                            <i class="bi bi-inbox fs-1 d-block mb-3 opacity-50"></i>
                                            <p class="mb-0">Belum ada transaksi terbaru</p>
                                            <small>Mulai tambahkan transaksi untuk melihat data di sini</small>
                                        </div>
                                    </td>
                                </tr>
                            <?php else : ?>
                                <?php foreach ($recentTransactions as $transaction) : ?>
                                    <tr>
                                        <td class="px-4">
                                            <span class="badge bg-light text-dark font-monospace">
                                                #<?php echo htmlspecialchars($transaction['id_laporan_detail']); ?>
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
                                                <?php echo htmlspecialchars($transaction['Jenis_Transaksi']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div>
                                                <div class="fw-medium"><?php echo htmlspecialchars($transaction['Keterangan']); ?></div>
                                                <?php if (!empty($transaction['Nomor_Polisi']) && $transaction['Nomor_Polisi'] !== '-') : ?>
                                                    <small class="text-muted">
                                                        <i class="bi bi-truck me-1"></i>
                                                        <?php echo htmlspecialchars($transaction['Nomor_Polisi']); ?>
                                                    </small>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td class="text-end px-4">
                                            <span class="fw-bold text-<?php echo strtolower($transaction['Jenis_Transaksi']) === 'pemasukan' ? 'success' : 'danger'; ?>">
                                                <?php echo formatRupiah($transaction['Jumlah']); ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php if (!empty($recentTransactions)) : ?>
            <div class="card-footer bg-white border-top text-center py-3">
                <a href="?tab=transaksi" class="text-decoration-none">
                    Lihat Semua Transaksi <i class="bi bi-arrow-right ms-1"></i>
                </a>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Modal: Tarik Data -->
<!-- Form ini akan ditangani oleh index_keu.php (action=tarik_data) -->
<div class="modal fade" id="tarikDataModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form method="POST">
                <input type="hidden" name="action" value="tarik_data">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">
                        <i class="bi bi-file-earmark-plus me-2"></i>Tarik Data Transaksi
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <p class="text-muted mb-4">Pilih rentang tanggal untuk membuat laporan keuangan</p>
                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="tarik-tanggal-mulai">
                            <i class="bi bi-calendar-event text-primary me-1"></i>Tanggal Mulai
                        </label>
                        <input type="date" name="tanggal_mulai" id="tarik-tanggal-mulai" class="form-control form-control-lg" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="tarik-tanggal-akhir">
                            <i class="bi bi-calendar-check text-primary me-1"></i>Tanggal Akhir
                        </label>
                        <input type="date" name="tanggal_akhir" id="tarik-tanggal-akhir" class="form-control form-control-lg" required>
                    </div>
                    <div class="alert alert-info d-flex align-items-start mb-0">
                        <i class="bi bi-info-circle-fill me-2 mt-1"></i>
                        <small>Data transaksi akan difilter sesuai rentang tanggal yang dipilih</small>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">
                        <i class="bi bi-x-lg me-1"></i>Batal
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-download me-1"></i>Tarik Data
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Input Transaksi -->
<!-- Form ini akan ditangani oleh index_keu.php (action=input_transaksi) -->
<div class="modal fade" id="inputTransaksiModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form method="POST">
                <input type="hidden" name="action" value="input_transaksi">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title">
                        <i class="bi bi-plus-circle me-2"></i>Input Transaksi Manual
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <p class="text-muted mb-4">Lengkapi form di bawah untuk menambahkan transaksi baru</p>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-control-sm form-label fw-semibold" for="input-tanggal">
                                <i class="bi bi-calendar3 text-success me-1"></i>Tanggal Transaksi <span class="text-danger">*</span>
                            </label>
                            <input type="date" name="tanggal" id="input-tanggal" class="form-control form-control" value="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-control-sm form-label fw-semibold" for="input-jenis">
                                <i class="bi bi-tag text-success me-1"></i>Jenis Transaksi <span class="text-danger">*</span>
                            </label>
                            <select name="jenis" id="input-jenis" class="form-control form-select form-select" required>
                                <option value="">-- Pilih Jenis --</option>
                                <option value="Pemasukan">Pemasukan</option>
                                <option value="Pengeluaran">Pengeluaran</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class=" form-control-sm form-label fw-semibold" for="input-jumlah">
                                <i class="bi bi-cash-stack text-success me-1"></i>Jumlah (Rp) <span class="text-danger">*</span>
                            </label>
                            <input type="number" name="jumlah" id="input-jumlah" class="form-control form-control" placeholder="Contoh: 500000" min="0" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-control-sm form-label fw-semibold" for="input-id-pembayaran">
                                <i class="bi bi-receipt text-success me-1"></i>ID Pembayaran
                            </label>
                            <input type="number" name="id_pembayaran" id="input-id-pembayaran" class="form-control" placeholder="Contoh: 12345">
                            <small class="text-muted">Opsional - kosongkan jika tidak ada</small>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold" for="input-keterangan">
                                <i class="bi bi-card-text text-success me-1"></i>Keterangan <span class="text-danger">*</span>
                            </label>
                            <textarea name="keterangan" id="input-keterangan" class="form-control" rows="4" placeholder="Deskripsi detail transaksi..." required></textarea>
                        </div>
                    </div>
                    <div class="alert alert-warning d-flex align-items-start mt-3 mb-0">
                        <i class="bi bi-exclamation-triangle-fill me-2 mt-1"></i>
                        <small>Pastikan data yang diinput sudah benar. Transaksi yang tersimpan tidak dapat diedit.</small>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">
                        <i class="bi bi-x-lg me-1"></i>Batal
                    </button>
                    <button type="submit" class="btn btn-success">
                        <i class="bi bi-save me-1"></i>Simpan Transaksi
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
.stat-card {
    transition: transform 0.2s, box-shadow 0.2s;
}

.stat-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 0.5rem 1.5rem rgba(0, 0, 0, 0.1) !important;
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
    background-color: rgba(0, 0, 0, 0.02);
}

.btn {
    transition: all 0.2s;
}

.btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 0.25rem 0.75rem rgba(0, 0, 0, 0.1);
}

.modal-content {
    border-radius: 15px;
    overflow: hidden;
}

.badge {
    font-weight: 500;
    letter-spacing: 0.3px;
}

.font-monospace {
    font-family: 'Courier New', monospace;
    font-size: 0.85rem;
}
</style>

</div> <!-- End Container -->