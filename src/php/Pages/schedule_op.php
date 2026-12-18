<?php
// FILE: pages/schedule_op.php
?>

<?php
// Handle delete request - NON AJAX VERSION
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_schedule') {
    try {
        if (!isset($_POST['id_perjalanan']) || empty($_POST['id_perjalanan'])) {
            $error_message = 'ID perjalanan tidak valid';
        } else {
            $id_perjalanan = $_POST['id_perjalanan'];
            
            // Check if schedule exists first
            $checkScheduleStmt = $pdo->prepare("SELECT COUNT(*) as schedule_count FROM perjalanan WHERE id_perjalanan = ?");
            $checkScheduleStmt->execute([$id_perjalanan]);
            $scheduleResult = $checkScheduleStmt->fetch();
            
            if ($scheduleResult['schedule_count'] == 0) {
                $error_message = 'Jadwal tidak ditemukan';
            } else {
                // Check if there are any bookings for this schedule
                $checkBookingStmt = $pdo->prepare("SELECT COUNT(*) as booking_count FROM pemesanan WHERE id_perjalanan = ?");
                $checkBookingStmt->execute([$id_perjalanan]);
                $bookingResult = $checkBookingStmt->fetch();
                
                if ($bookingResult['booking_count'] > 0) {
                    $error_message = 'Tidak dapat menghapus jadwal karena sudah ada ' . $bookingResult['booking_count'] . ' pemesanan';
                } else {
                    // Delete the schedule
                    $deleteStmt = $pdo->prepare("DELETE FROM perjalanan WHERE id_perjalanan = ?");
                    $deleteStmt->execute([$id_perjalanan]);
                    
                    if ($deleteStmt->rowCount() > 0) {
                        $success_message = 'Jadwal berhasil dihapus';
                    } else {
                        $error_message = 'Gagal menghapus jadwal';
                    }
                }
            }
        }
        
    } catch (PDOException $e) {
        $error_message = 'Error database: ' . $e->getMessage();
    } catch (Exception $e) {
        $error_message = 'Error: ' . $e->getMessage();
    }
}
?>

<div class="mb-4">
    <h2 class="fw-bold text-dark mb-1">Kelola Jadwal & Manifest</h2>
    <p class="text-muted">Kelola jadwal perjalanan dan manifest digital</p>
</div>

<?php
// Show success/error messages
if (isset($success_message)) {
    echo '<div class="alert alert-success alert-dismissible fade show" role="alert">
        ' . htmlspecialchars($success_message) . '
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>';
}

if (isset($error_message)) {
    echo '<div class="alert alert-danger alert-dismissible fade show" role="alert">
        ' . htmlspecialchars($error_message) . '
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>';
}
?>

<div class="card shadow-sm border-0 mb-4">
    <div class="card-body">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <h5 class="card-title fw-bold text-dark mb-0">Daftar Jadwal Perjalanan</h5>
            <a href="?tab=add_schedule_op" class="btn btn-primary">
                <i class="fas fa-plus me-2"></i>Tambah Jadwal
            </a>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>ID Jadwal</th>
                        <th>Rute Berangkat</th>
                        <th>Rute Tujuan</th>
                        <th>Tanggal</th>
                        <th>Waktu</th>
                        <th>Pengemudi</th>
                        <th>Armada</th>
                        <th>Harga</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    // Display schedules
                    try {
                        $stmt = $pdo->prepare("
                            SELECT 
                                p.id_perjalanan,
                                p.rute_awal,
                                p.kota_tujuan,
                                p.tgl_berangkat,
                                p.waktu_berangkat,
                                p.harga,
                                pg.nama as nama_pengemudi, 
                                a.jenis_kendaraan, 
                                a.nomor_polisi 
                            FROM perjalanan p 
                            JOIN pengemudi pg ON p.id_pengemudi = pg.id_pengemudi 
                            JOIN armada a ON p.id_armada = a.id_armada 
                            ORDER BY p.tgl_berangkat DESC, p.waktu_berangkat DESC
                        ");
                        $stmt->execute();
                        $schedules = $stmt->fetchAll();

                        if (count($schedules) > 0) {
                            foreach ($schedules as $schedule) {
                                $routeInfo = htmlspecialchars($schedule['rute_awal']) . ' → ' . htmlspecialchars($schedule['kota_tujuan']);
                                echo '
                                <tr id="schedule-' . htmlspecialchars($schedule['id_perjalanan']) . '">
                                    <td class="fw-semibold">' . htmlspecialchars($schedule['id_perjalanan']) . '</td>
                                    <td>' . htmlspecialchars($schedule['rute_awal']) . '</td>
                                    <td>' . htmlspecialchars($schedule['kota_tujuan']) . '</td>
                                    <td>' . htmlspecialchars($schedule['tgl_berangkat']) . '</td>
                                    <td>' . htmlspecialchars($schedule['waktu_berangkat']) . '</td>
                                    <td>' . htmlspecialchars($schedule['nama_pengemudi']) . '</td>
                                    <td>' . htmlspecialchars($schedule['jenis_kendaraan'] . ' (' . $schedule['nomor_polisi'] . ')') . '</td>
                                    <td>Rp ' . number_format($schedule['harga'], 0, ',', '.') . '</td>
                                    <td>
                                        <div class="d-flex gap-2">
                                            <form method="POST" style="display: inline;" onsubmit="return confirm(\'Apakah Anda yakin ingin menghapus jadwal perjalanan ID: ' . $schedule['id_perjalanan'] . '?\\nRute: ' . $routeInfo . '\')">
                                                <input type="hidden" name="action" value="delete_schedule">
                                                <input type="hidden" name="id_perjalanan" value="' . htmlspecialchars($schedule['id_perjalanan']) . '">
                                                <button type="submit" class="btn btn-outline-danger btn-sm" title="Hapus">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>';
                            }
                        } else {
                            echo '<tr><td colspan="9" class="text-center text-muted p-4">Belum ada jadwal perjalanan</td></tr>';
                        }
                    } catch (PDOException $e) {
                        echo '<tr><td colspan="9" class="text-center text-danger p-4">Error loading schedules: ' . $e->getMessage() . '</td></tr>';
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="card shadow-sm border-0">
    <div class="card-body">
        <h5 class="card-title fw-bold text-dark mb-3">Daftar Pemesanan</h5>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>ID Pemesanan</th>
                        <th>Customer</th>
                        <th>Rute Awal</th>
                        <th>Rute Tujuan</th>
                        <th>Tanggal Pesan</th>
                        <th>Total Bayar</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    try {
                        $stmt = $pdo->prepare("
                            SELECT 
                                pm.id_pemesanan,
                                pm.tgl_pesan,
                                pm.total_bayar,
                                pm.status_pemesanan,
                                c.nama as nama_customer, 
                                p.rute_awal,
                                p.kota_tujuan 
                            FROM pemesanan pm 
                            JOIN customer c ON pm.id_customer = c.id_customer 
                            JOIN perjalanan p ON pm.id_perjalanan = p.id_perjalanan 
                            ORDER BY pm.tgl_pesan DESC 
                            LIMIT 10
                        ");
                        $stmt->execute();
                        $bookings = $stmt->fetchAll();

                        if (count($bookings) > 0) {
                            foreach ($bookings as $booking) {
                                $status_text = $booking['status_pemesanan'] ?? 'pending';
                                $status_class = 'bg-warning-subtle text-warning-emphasis';
                                
                                if ($status_text == 'confirmed' || $status_text == 'Confirmed') {
                                    $status_class = 'bg-success-subtle text-success-emphasis';
                                    $status_text = 'Terkonfirmasi';
                                } elseif ($status_text == 'cancelled' || $status_text == 'Cancelled') {
                                    $status_class = 'bg-danger-subtle text-danger-emphasis';
                                    $status_text = 'Dibatalkan';
                                } else {
                                    $status_text = 'Menunggu';
                                }
                                
                                echo '
                                <tr>
                                    <td class="fw-semibold">' . htmlspecialchars($booking['id_pemesanan']) . '</td>
                                    <td>' . htmlspecialchars($booking['nama_customer']) . '</td>
                                    <td>' . htmlspecialchars($booking['rute_awal']) . '</td>
                                    <td>' . htmlspecialchars($booking['kota_tujuan']) . '</td>
                                    <td>' . htmlspecialchars($booking['tgl_pesan']) . '</td>
                                    <td>Rp ' . number_format($booking['total_bayar'], 0, ',', '.') . '</td>
                                    <td><span class="badge rounded-pill ' . $status_class . '">' . $status_text . '</span></td>
                                </tr>';
                            }
                        } else {
                            echo '<tr><td colspan="7" class="text-center text-muted p-4">Belum ada pemesanan</td></tr>';
                        }
                    } catch (PDOException $e) {
                        echo '<tr><td colspan="7" class="text-center text-danger p-4">Error loading bookings: ' . $e->getMessage() . '</td></tr>';
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>