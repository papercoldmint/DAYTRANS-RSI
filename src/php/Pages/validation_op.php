<?php
// FILE: pages/validation_op.php

// -----------------------------------------------------------------
// 1. HANDLE FORM SUBMISSIONS - NON AJAX VERSION
// -----------------------------------------------------------------
$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (isset($_POST['action']) && $_POST['action'] === 'load_passengers') {
            // Handle loading passengers - just set the selected journey
            $selected_journey = $_POST['id_perjalanan'] ?? null;
        }
        
    } catch (PDOException $e) {
        $error_message = 'Error database: ' . $e->getMessage();
    }
}

// Get selected journey from POST or set to null
$selected_journey = $selected_journey ?? null;
?>

<!-- ----------------------------------------------------------------- -->
<!-- 2. RENDER HTML -->
<!-- ----------------------------------------------------------------- -->
<div class="mb-4">
    <h2 class="fw-bold text-dark mb-1">Validasi Penumpang</h2>
    <p class="text-muted">Validasi data penumpang berdasarkan perjalanan yang dipilih</p>
</div>

<?php if ($success_message): ?>
<div class="alert alert-success alert-dismissible fade show" role="alert">
    <?= htmlspecialchars($success_message) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<?php if ($error_message): ?>
<div class="alert alert-danger alert-dismissible fade show" role="alert">
    <?= htmlspecialchars($error_message) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- Card Pilih Perjalanan -->
<div class="card shadow-sm border-0 mb-4">
    <div class="card-body">
        <h5 class="card-title fw-bold text-dark mb-3">Pilih Jadwal Perjalanan</h5>
        
        <form method="POST" class="row">
            <div class="col-md-6">
                <div class="mb-0">
                    <label for="select_journey" class="form-label fw-semibold">Pilih Perjalanan</label>
                    <select class="form-select" id="select_journey" name="id_perjalanan" required>
                        <option value="">-- Pilih Perjalanan --</option>
                        <?php
                        try {
                            $stmt = $pdo->prepare("
                                SELECT 
                                    p.id_perjalanan,
                                    p.rute_awal,
                                    p.kota_tujuan,
                                    p.tgl_berangkat,
                                    p.waktu_berangkat,
                                    a.nomor_polisi,
                                    a.jenis_kendaraan
                                FROM perjalanan p
                                LEFT JOIN armada a ON p.id_armada = a.id_armada
                                WHERE p.tgl_berangkat >= CURDATE()
                                ORDER BY p.tgl_berangkat ASC, p.waktu_berangkat ASC
                            ");
                            $stmt->execute();
                            $journeys = $stmt->fetchAll();
                            
                            foreach ($journeys as $journey) {
                                $routeInfo = htmlspecialchars($journey['rute_awal']) . ' → ' . htmlspecialchars($journey['kota_tujuan']);
                                $dateTime = htmlspecialchars($journey['tgl_berangkat'] . ' ' . $journey['waktu_berangkat']);
                                $selected = ($selected_journey == $journey['id_perjalanan']) ? 'selected' : '';
                                
                                echo '<option value="' . $journey['id_perjalanan'] . '" ' . $selected . '>';
                                echo $routeInfo . ' - ' . $dateTime;
                                if ($journey['nomor_polisi']) {
                                    echo ' [' . htmlspecialchars($journey['jenis_kendaraan'] . ' - ' . $journey['nomor_polisi']) . ']';
                                }
                                echo '</option>';
                            }
                        } catch (PDOException $e) {
                            echo '<option value="">Error loading journeys</option>';
                        }
                        ?>
                    </select>
                </div>
            </div>
            <div class="col-md-3">
                <div class="d-flex align-items-end h-100">
                    <input type="hidden" name="action" value="load_passengers">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-users me-2"></i>Tampilkan Penumpang
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<?php if ($selected_journey): ?>
<!-- Card Daftar Penumpang -->
<div class="card shadow-sm border-0">
    <div class="card-body">
        <?php
        // Get journey info for the header
        $journey_info = null;
        try {
            $stmt = $pdo->prepare("
                SELECT 
                    p.rute_awal,
                    p.kota_tujuan,
                    p.tgl_berangkat,
                    p.waktu_berangkat,
                    a.nomor_polisi,
                    a.jenis_kendaraan,
                    pg.nama as nama_pengemudi
                FROM perjalanan p
                LEFT JOIN armada a ON p.id_armada = a.id_armada
                LEFT JOIN pengemudi pg ON p.id_pengemudi = pg.id_pengemudi
                WHERE p.id_perjalanan = ?
            ");
            $stmt->execute([$selected_journey]);
            $journey_info = $stmt->fetch();
        } catch (PDOException $e) {
            $error_message = 'Error loading journey info: ' . $e->getMessage();
        }
        ?>
        
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h5 class="card-title fw-bold text-dark mb-0">Daftar Penumpang</h5>
                <?php if ($journey_info): ?>
                <p class="text-muted mb-0">
                    <?= htmlspecialchars($journey_info['rute_awal']) ?> → <?= htmlspecialchars($journey_info['kota_tujuan']) ?> 
                    | <?= htmlspecialchars($journey_info['tgl_berangkat'] . ' ' . $journey_info['waktu_berangkat']) ?>
                </p>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>ID Tiket</th>
                        <th>No Kursi</th>
                        <th>Nama Penumpang</th>
                        <th>No Telepon</th>
                        <th>Status Pembayaran</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    try {
                        // QUERY YANG DIPERBAIKI: Ambil status pembayaran dari tabel pembayaran
                        $stmt = $pdo->prepare("
                            SELECT 
                                t.id_tiket,
                                t.no_kursi,
                                t.nama_penumpang,
                                t.no_telp_penumpang,
                                pm.id_pemesanan,
                                c.nama as nama_customer,
                                pb.status_transaksi as status_pembayaran,
                                pb.tgl_pembayaran
                            FROM tiket t
                            JOIN pemesanan pm ON t.id_pemesanan = pm.id_pemesanan
                            JOIN customer c ON pm.id_customer = c.id_customer
                            LEFT JOIN pembayaran pb ON pm.id_pemesanan = pb.id_pemesanan
                            WHERE pm.id_perjalanan = ? 
                            AND pm.status_pemesanan = 'confirmed'
                            ORDER BY t.no_kursi
                        ");
                        $stmt->execute([$selected_journey]);
                        $passengers = $stmt->fetchAll();

                        if (count($passengers) > 0) {
                            foreach ($passengers as $passenger) {
                                // Tentukan class dan text untuk status pembayaran
                                $statusClass = '';
                                $statusText = '';
                                
                                switch ($passenger['status_pembayaran']) {
                                    case 'Success':
                                        $statusClass = 'bg-success-subtle text-success-emphasis';
                                        $statusText = 'Lunas';
                                        break;
                                    case 'Pending':
                                        $statusClass = 'bg-warning-subtle text-warning-emphasis';
                                        $statusText = 'Menunggu';
                                        break;
                                    case 'Failed':
                                        $statusClass = 'bg-danger-subtle text-danger-emphasis';
                                        $statusText = 'Gagal';
                                        break;
                                    default:
                                        $statusClass = 'bg-secondary-subtle text-secondary-emphasis';
                                        $statusText = 'Belum Bayar';
                                        break;
                                }
                                
                                echo '
                                <tr>
                                    <td class="fw-semibold">' . htmlspecialchars($passenger['id_tiket']) . '</td>
                                    <td>
                                        <span class="badge bg-primary">' . htmlspecialchars($passenger['no_kursi']) . '</span>
                                    </td>
                                    <td>
                                        <div class="fw-semibold">' . htmlspecialchars($passenger['nama_penumpang']) . '</div>
                                        <small class="text-muted">Pemesan: ' . htmlspecialchars($passenger['nama_customer']) . '</small>
                                    </td>
                                    <td>' . htmlspecialchars($passenger['no_telp_penumpang']) . '</td>
                                    <td>
                                        <span class="badge rounded-pill ' . $statusClass . '">' . $statusText . '</span>
                                        ' . ($passenger['tgl_pembayaran'] ? '<br><small class="text-muted">' . htmlspecialchars($passenger['tgl_pembayaran']) . '</small>' : '') . '
                                    </td>
                                </tr>';
                            }
                        } else {
                            echo '<tr><td colspan="5" class="text-center text-muted p-4">Tidak ada penumpang untuk perjalanan ini</td></tr>';
                        }
                    } catch (PDOException $e) {
                        echo '<tr><td colspan="5" class="text-center text-danger p-4">Error loading passengers: ' . $e->getMessage() . '</td></tr>';
                    }
                    ?>
                </tbody>
            </table>
        </div>
        
        <!-- Journey Information -->
        <?php if ($journey_info && count($passengers) > 0): ?>
        <div class="mt-3 p-3 bg-light rounded">
            <div class="row">
                <div class="col-md-4">
                    <strong>Rute:</strong><br>
                    <?= htmlspecialchars($journey_info['rute_awal']) ?> → <?= htmlspecialchars($journey_info['kota_tujuan']) ?>
                </div>
                <div class="col-md-4">
                    <strong>Jadwal:</strong><br>
                    <?= htmlspecialchars($journey_info['tgl_berangkat'] . ' ' . $journey_info['waktu_berangkat']) ?>
                </div>
                <div class="col-md-4">
                    <strong>Armada:</strong><br>
                    <?= htmlspecialchars($journey_info['jenis_kendaraan'] ?? 'N/A') ?> 
                    (<?= htmlspecialchars($journey_info['nomor_polisi'] ?? 'N/A') ?>)
                </div>
            </div>
            <div class="row mt-2">
                <div class="col-md-4">
                    <strong>Pengemudi:</strong><br>
                    <?= htmlspecialchars($journey_info['nama_pengemudi'] ?? 'N/A') ?>
                </div>
                <div class="col-md-4">
                    <strong>Total Penumpang:</strong><br>
                    <?= count($passengers) ?> orang
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>