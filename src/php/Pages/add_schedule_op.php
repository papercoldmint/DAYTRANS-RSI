<?php
// FILE: pages/add_schedule_op.php
// File ini di-include oleh index.php, jadi memiliki akses ke $pdo

// Ambil data pengemudi dan armada yang tersedia dari database
try {
    $stmt_pengemudi = $pdo->query("SELECT id_pengemudi, nama, no_lisensi_mengemudi FROM pengemudi WHERE status_tugas = 'Tersedia'");
    $pengemudi_list = $stmt_pengemudi->fetchAll();
    $stmt_armada = $pdo->query("SELECT id_armada, jenis_kendaraan, nomor_polisi, kapasitas_kursi FROM armada WHERE status = 'Tersedia'");
    $armada_list = $stmt_armada->fetchAll();
} catch (PDOException $e) {
    $pengemudi_list = [];
    $armada_list = [];
}

$form_message = '';
$form_message_type = '';

// Proses form tambah jadwal
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Pastikan form di-submit ke halaman yang benar, misal ?tab=add_schedule_op
    if (isset($_POST['rute_awal'])) { 
        $rute_awal = $_POST['rute_awal'];
        $kota_tujuan = $_POST['kota_tujuan'];
        $tgl_berangkat = $_POST['tgl_berangkat'];
        $waktu_berangkat = $_POST['waktu_berangkat'];
        $durasi_menit = $_POST['durasi_menit'];
        $harga = $_POST['harga'];
        $id_pengemudi = $_POST['id_pengemudi'];
        $id_armada = $_POST['id_armada'];

        try {
            $stmt = $pdo->prepare("
                INSERT INTO perjalanan 
                (rute_awal, kota_tujuan, tgl_berangkat, waktu_berangkat, durasi_menit, harga, id_pengemudi, id_armada) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            
            $stmt->execute([
                $rute_awal, $kota_tujuan, $tgl_berangkat, $waktu_berangkat, 
                $durasi_menit, $harga, $id_pengemudi, $id_armada
            ]);

            $form_message = 'Jadwal berhasil ditambahkan! <a href="?tab=jadwal" class="alert-link">Lihat Daftar Jadwal</a>';
            $form_message_type = 'success';

        } catch (PDOException $e) {
            $form_message = 'Error: ' . $e->getMessage();
            $form_message_type = 'error';
        }
    }
}
?>

<div class="mb-4">
    <h2 class="fw-bold text-dark mb-1">Tambah Jadwal Perjalanan</h2>
    <p class="text-muted">Buat jadwal perjalanan baru</p>
</div>

<div class="card shadow-sm border-0">
    <div class="card-body p-4">
        <?php
        // Tampilkan pesan sukses atau error (versi Bootstrap)
        if ($form_message && $form_message_type === 'success') {
            echo '<div class="alert alert-success">' . $form_message . '</div>';
        }
        if ($form_message && $form_message_type === 'error') {
            echo '<div class="alert alert-danger">' . $form_message . '</div>';
        }
        ?>

        <form method="POST" action="?tab=add_schedule_op">
            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label for="rute_awal" class="form-label fw-semibold">Kota Keberangkatan *</label>
                    <input type="text" name="rute_awal" id="rute_awal" required 
                           class="form-control" placeholder="Contoh: Jakarta">
                </div>
                <div class="col-md-6">
                    <label for="kota_tujuan" class="form-label fw-semibold">Kota Tujuan *</label>
                    <input type="text" name="kota_tujuan" id="kota_tujuan" required 
                           class="form-control" placeholder="Contoh: Bandung">
                </div>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label for="tgl_berangkat" class="form-label fw-semibold">Tanggal Berangkat *</label>
                    <input type="date" name="tgl_berangkat" id="tgl_berangkat" required 
                           min="<?php echo date('Y-m-d'); ?>" class="form-control">
                </div>
                <div class="col-md-6">
                    <label for="waktu_berangkat" class="form-label fw-semibold">Waktu Berangkat *</label>
                    <input type="time" name="waktu_berangkat" id="waktu_berangkat" required 
                           class="form-control">
                </div>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label for="durasi_menit" class="form-label fw-semibold">Durasi Perjalanan (menit) *</label>
                    <input type="number" name="durasi_menit" id="durasi_menit" required min="30" max="1440" step="1"
                           class="form-control" placeholder="Contoh: 180 (3 jam)">
                    <div class="form-text">Durasi dalam menit (contoh: 180 menit = 3 jam)</div>
                </div>
                <div class="col-md-6">
                    <label for="harga" class="form-label fw-semibold">Harga Tiket *</label>
                    <input type="number" name="harga" id="harga" required min="0"
                           class="form-control" placeholder="Contoh: 150000">
                </div>
            </div>

            <div class="mb-3">
                <label for="id_pengemudi" class="form-label fw-semibold">Pilih Pengemudi *</label>
                <select name="id_pengemudi" id="id_pengemudi" required class="form-select">
                    <option value="">- Pilih Pengemudi -</option>
                    <?php 
                    if (count($pengemudi_list) > 0) {
                        foreach ($pengemudi_list as $pengemudi): ?>
                            <option value="<?php echo $pengemudi['id_pengemudi']; ?>">
                                <?php echo htmlspecialchars($pengemudi['nama'] . ' - ' . $pengemudi['no_lisensi_mengemudi']); ?>
                            </option>
                        <?php endforeach; 
                    } else {
                        echo '<option value="" disabled>- Tidak ada pengemudi tersedia -</option>';
                    }
                    ?>
                </select>
                <?php if (empty($pengemudi_list)): ?>
                    <small class="text-danger mt-1">Tidak ada pengemudi tersedia. Silakan tambah pengemudi terlebih dahulu.</small>
                <?php endif; ?>
            </div>

            <div class="mb-3">
                <label for="id_armada" class="form-label fw-semibold">Pilih Armada *</label>
                <select name="id_armada" id="id_armada" required class="form-select">
                    <option value="">- Pilih Armada -</option>
                    <?php 
                    if (count($armada_list) > 0) {
                        foreach ($armada_list as $armada): ?>
                            <option value="<?php echo $armada['id_armada']; ?>">
                                <?php echo htmlspecialchars($armada['jenis_kendaraan'] . ' - ' . $armada['nomor_polisi'] . ' (Kapasitas: ' . $armada['kapasitas_kursi'] . ')'); ?>
                            </option>
                        <?php endforeach; 
                    } else {
                        echo '<option value="" disabled>Tidak ada armada tersedia.</option>';
                    }
                    ?>
                </select>
            </div>

            <div class="d-flex gap-2 pt-4 border-top">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save me-2"></i>Simpan Jadwal
                </button>
                <a href="?tab=jadwal" class="btn btn-secondary">
                    <i class="fas fa-times me-2"></i>Batal
                </a>
            </div>
        </form>
    </div>
</div>