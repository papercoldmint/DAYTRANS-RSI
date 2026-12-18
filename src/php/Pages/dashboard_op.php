<?php
// File ini di-include oleh index.php, jadi memiliki akses ke $pdo, $stats, $today
?>

<div class="mb-4">
    <h2 class="fw-bold text-dark-custom mb-2">Dashboard</h2>
    <p class="text-muted-custom mb-0">Ringkasan status dan aktivitas operasional hari ini - <?php echo date('d M Y'); ?></p>
</div>

<!-- Stats Cards -->
<div class="row g-4 mb-4">
    <!-- Jadwal Aktif -->
    <div class="col-12 col-md-6 col-lg-4">
        <div class="stat-card bg-gradient-blue" style="border-left: 4px solid #3b82f6 !important;">
            <div class="d-flex justify-content-between align-items-start mb-3" style="padding: 8px 12px;">
                <h6 class="stat-label mb-0">Jadwal Aktif Hari Ini</h6>
                <div class="stat-icon text-primary">
                    <i class="fas fa-calendar"></i>
                </div>
            </div>
            <div class="stat-value" style="padding: 0 12px 8px 12px;"><?php echo $stats['active_schedules']; ?></div>
            <p class="stat-detail mb-0" style="padding: 0 12px 12px 12px;">Tanggal: <?php echo date('d M Y'); ?></p>
        </div>
    </div>

    <!-- Pemasukan -->
    <div class="col-12 col-md-6 col-lg-4">
        <div class="stat-card bg-gradient-green" style="border-left: 4px solid #10b981 !important;">
            <div class="d-flex justify-content-between align-items-start mb-3" style="padding: 8px 12px;">
                <h6 class="stat-label mb-0">Pemasukan Hari Ini</h6>
                <div class="stat-icon text-success">
                    <i class="fas fa-money-bill-wave"></i>
                </div>
            </div>
            <div class="stat-value" style="padding: 0 12px 8px 12px;">Rp <?php echo number_format($stats['today_income'], 0, ',', '.'); ?></div>
            <p class="stat-detail mb-0" style="padding: 0 12px 12px 12px;">Total pembayaran sukses</p>
        </div>
    </div>

    <!-- Laporan Belum Selesai -->
    <div class="col-12 col-md-6 col-lg-4">
        <div class="stat-card bg-gradient-amber" style="border-left: 4px solid #f59e0b !important;">
            <div class="d-flex justify-content-between align-items-start mb-3" style="padding: 8px 12px;">
                <h6 class="stat-label mb-0">Laporan Belum Selesai</h6>
                <div class="stat-icon text-warning">
                    <i class="fas fa-exclamation-circle"></i>
                </div>
            </div>
            <div class="stat-value" style="padding: 0 12px 8px 12px;"><?php echo $stats['pending_reports']; ?></div>
            <p class="stat-detail mb-0" style="padding: 0 12px 12px 12px;">Perlu perhatian</p>
        </div>
    </div>
</div>

<!-- Two Column Layout -->
<div class="row g-4 mb-4">
    <!-- Jadwal Hari Ini -->
    <div class="col-12 col-lg-6">
        <div class="content-wrapper" style="padding: 20px;">
            <div class="d-flex align-items-center mb-4">
                <i class="fas fa-calendar text-primary me-2"></i>
                <h5 class="section-title mb-0">Jadwal Hari Ini</h5>
            </div>
            <div>
                <?php
                try {
                    $stmt = $pdo->prepare("
                        SELECT p.*, pg.nama as nama_pengemudi, a.jenis_kendaraan 
                        FROM perjalanan p 
                        JOIN pengemudi pg ON p.id_pengemudi = pg.id_pengemudi 
                        JOIN armada a ON p.id_armada = a.id_armada 
                        WHERE p.tgl_berangkat = ? 
                        ORDER BY p.waktu_berangkat 
                        LIMIT 5
                    ");
                    $stmt->execute([$today]);
                    $today_schedules = $stmt->fetchAll();

                    if (count($today_schedules) > 0) {
                        foreach ($today_schedules as $schedule) {
                            echo '
                            <div class="schedule-item mb-3 p-3" style="border-radius: 8px; background: #f8fafc;">
                                <div class="d-flex gap-3">
                                    <div class="item-icon blue">
                                        <i class="fas fa-bus"></i>
                                    </div>
                                    <div class="flex-grow-1">
                                        <div class="d-flex align-items-center gap-2 mb-2">
                                            <span class="fw-semibold text-dark-custom">' . htmlspecialchars($schedule['id_perjalanan']) . '</span>
                                            <span class="badge badge-active">Aktif</span>
                                        </div>
                                        <p class="mb-2">' . htmlspecialchars($schedule['kota_tujuan']) . '</p>
                                        <p class="text-muted-custom small mb-0">' . htmlspecialchars($schedule['nama_pengemudi']) . ' • ' . htmlspecialchars($schedule['waktu_berangkat']) . '</p>
                                    </div>
                                </div>
                            </div>';
                        }
                    } else {
                        echo '<div class="text-center text-muted py-4">
                                <i class="bi bi-calendar-x fs-1 d-block mb-2"></i>
                                <p class="mb-0">Tidak ada jadwal untuk hari ini</p>
                              </div>';
                    }
                } catch (PDOException $e) {
                    echo '<div class="alert alert-danger mb-0">
                            <i class="bi bi-exclamation-triangle me-2"></i>Error loading schedules
                          </div>';
                }
                ?>
            </div>
        </div>
    </div>

    <!-- Laporan Masalah Terbaru -->
    <div class="col-12 col-lg-6">
        <div class="content-wrapper" style="padding: 20px;">
            <div class="d-flex align-items-center mb-4">
                <i class="fas fa-exclamation-circle text-danger me-2"></i>
                <h5 class="section-title mb-0">Laporan Masalah Terbaru</h5>
            </div>
            <div>
                <?php
                try {
                    $stmt = $pdo->prepare("
                        SELECT * FROM keluhan 
                        WHERE status_penanganan != 'Selesai'
                        ORDER BY tgl_keluhan DESC 
                        LIMIT 3
                    ");
                    $stmt->execute();
                    $recent_reports = $stmt->fetchAll();

                    if (count($recent_reports) > 0) {
                        foreach ($recent_reports as $report) {
                            $status_text = $report['status_penanganan'] ?? 'Baru';
                            
                            // Badge class based on status
                            $badge_class = 'badge-warning';
                            if ($status_text == 'Baru') {
                                $badge_class = 'badge-new';
                            } elseif ($status_text == 'Diproses') {
                                $badge_class = 'badge-process';
                            }

                            echo '
                            <div class="report-item mb-3 p-3" style="border-radius: 8px; background: #fef2f2;">
                                <div class="d-flex gap-3">
                                    <div class="item-icon red">
                                        <i class="fas fa-exclamation-circle"></i>
                                    </div>
                                    <div class="flex-grow-1">
                                        <div class="d-flex align-items-center gap-2 mb-2">
                                            <span class="fw-semibold text-dark-custom">' . htmlspecialchars($report['id_keluhan']) . '</span>
                                            <span class="badge ' . $badge_class . '">' . htmlspecialchars($status_text) . '</span>
                                        </div>
                                        <p class="mb-2">' . htmlspecialchars(strlen($report['deskripsi']) > 50 ? substr($report['deskripsi'], 0, 50) . '...' : $report['deskripsi']) . '</p>
                                        <p class="text-muted-custom small mb-0">ID Cust: ' . htmlspecialchars($report['id_customer']) . ' • ' . htmlspecialchars($report['tgl_keluhan']) . '</p>
                                    </div>
                                </div>
                            </div>';
                        }
                    } else {
                        echo '<div class="text-center text-muted py-4">
                                <i class="bi bi-check-circle fs-1 d-block mb-2"></i>
                                <p class="mb-0">Tidak ada laporan masalah</p>
                              </div>';
                    }
                } catch (PDOException $e) {
                    echo '<div class="alert alert-danger mb-0">
                            <i class="bi bi-exclamation-triangle me-2"></i>Error loading reports
                          </div>';
                }
                ?>
            </div>
        </div>
    </div>
</div>

<!-- Jadwal Mendatang Table -->
<div class="content-wrapper" style="padding: 20px;">
    <h5 class="section-title mb-4">Jadwal Mendatang</h5>
    <div class="table-responsive">
        <table class="table table-custom table-hover">
            <thead>
                <tr>
                    <th style="padding: 12px;">ID Jadwal</th>
                    <th style="padding: 12px;">Rute</th>
                    <th style="padding: 12px;">Tanggal</th>
                    <th style="padding: 12px;">Waktu</th>
                    <th style="padding: 12px;">Pengemudi</th>
                    <th style="padding: 12px;">Armada</th>
                </tr>
            </thead>
            <tbody>
                <?php
                try {
                    $stmt = $pdo->prepare("
                        SELECT p.*, pg.nama as nama_pengemudi, a.jenis_kendaraan 
                        FROM perjalanan p 
                        JOIN pengemudi pg ON p.id_pengemudi = pg.id_pengemudi 
                        JOIN armada a ON p.id_armada = a.id_armada 
                        WHERE p.tgl_berangkat >= ? 
                        ORDER BY p.tgl_berangkat, p.waktu_berangkat 
                        LIMIT 10
                    ");
                    $stmt->execute([$today]);
                    $upcoming_schedules = $stmt->fetchAll();

                    if (count($upcoming_schedules) > 0) {
                        foreach ($upcoming_schedules as $schedule) {
                            echo '
                            <tr>
                                <td style="padding: 12px;" class="fw-semibold">' . htmlspecialchars($schedule['id_perjalanan']) . '</td>
                                <td style="padding: 12px;">' . htmlspecialchars($schedule['kota_tujuan']) . '</td>
                                <td style="padding: 12px;">' . htmlspecialchars($schedule['tgl_berangkat']) . '</td>
                                <td style="padding: 12px;">' . htmlspecialchars($schedule['waktu_berangkat']) . '</td>
                                <td style="padding: 12px;">' . htmlspecialchars($schedule['nama_pengemudi']) . '</td>
                                <td style="padding: 12px;">' . htmlspecialchars($schedule['jenis_kendaraan']) . '</td>
                            </tr>';
                        }
                    } else {
                        echo '<tr>
                                <td colspan="6" class="text-center text-muted py-4">
                                    <i class="bi bi-inbox fs-3 d-block mb-2"></i>
                                    Tidak ada jadwal mendatang
                                </td>
                              </tr>';
                    }
                } catch (PDOException $e) {
                    echo '<tr>
                            <td colspan="6" class="text-center py-4">
                                <div class="alert alert-danger mb-0">
                                    <i class="bi bi-exclamation-triangle me-2"></i>Error loading schedules
                                </div>
                            </td>
                          </tr>';
                }
                ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>