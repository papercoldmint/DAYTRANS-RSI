<?php
// FILE: pages/reports_op.php

// -----------------------------------------------------------------
// 1. TANGANI REQUEST AJAX DI SINI (Tidak ada perubahan, sudah benar)
// -----------------------------------------------------------------
// Variabel $pdo sudah tersedia dari index.php

// A. Logika untuk 'get_keluhan_detail.php' (via GET)
if (isset($_GET['action']) && $_GET['action'] === 'get_detail') {
    header('Content-Type: application/json');
    $response = ['success' => false, 'message' => 'ID Keluhan tidak ditemukan'];
    
    if (isset($_GET['id'])) {
        try {
            $stmt = $pdo->prepare("
                SELECT k.*, c.nama as nama_customer 
                FROM keluhan k 
                LEFT JOIN customer c ON k.id_customer = c.id_customer 
                WHERE k.id_keluhan = ?
            ");
            $stmt->execute([$_GET['id']]);
            $keluhan = $stmt->fetch();

            if ($keluhan) {
                $response = ['success' => true, 'data' => $keluhan];
            } else {
                $response['message'] = 'Data keluhan tidak ditemukan';
            }
        } catch (PDOException $e) {
            $response['message'] = 'Error Database: ' . $e->getMessage();
        }
    }
    
    echo json_encode($response);
    exit(); // PENTING
}

// B. Logika untuk 'update_keluhan_status.php' (via POST)
if (isset($_POST['action']) && $_POST['action'] === 'update_status') {
    header('Content-Type: application/json');
    $response = ['success' => false, 'message' => 'Data tidak lengkap'];
    
    $id_keluhan = $_POST['id_keluhan'] ?? null;
    $status = $_POST['status'] ?? null;

    if ($id_keluhan && $status) {
        try {
            $stmt = $pdo->prepare("UPDATE keluhan SET status_penanganan = ? WHERE id_keluhan = ?");
            $stmt->execute([$status, $id_keluhan]);

            if ($stmt->rowCount() > 0) {
                $response = ['success' => true, 'message' => 'Status berhasil diupdate'];
            } else {
                $response['message'] = 'Gagal mengupdate status atau tidak ada perubahan';
            }
        } catch (PDOException $e) {
            $response['message'] = 'Error Database: ' . $e->getMessage();
        }
    }
    
    echo json_encode($response);
    exit(); // PENTING
}

// -----------------------------------------------------------------
// 2. RENDER HTML (Dikonversi ke Bootstrap)
// -----------------------------------------------------------------
?>
<div class="mb-4">
    <h2 class="fw-bold text-dark mb-1">Laporan Masalah</h2>
    <p class="text-muted">Kelola laporan masalah dari pengemudi dan customer</p>
</div>

<div class="card shadow-sm border-0">
    <div class="card-body">
        <h5 class="card-title fw-bold text-dark mb-3">Daftar Laporan Masalah</h5>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>ID Keluhan</th>
                        <th>Customer</th>
                        <th>Tanggal</th>
                        <th>Deskripsi</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    try {
                        $stmt = $pdo->prepare("
                            SELECT k.*, c.nama as nama_customer 
                            FROM keluhan k 
                            LEFT JOIN customer c ON k.id_customer = c.id_customer 
                            ORDER BY k.tgl_keluhan DESC
                        ");
                        $stmt->execute();
                        $reports = $stmt->fetchAll();

                        if (count($reports) > 0) {
                            foreach ($reports as $report) {
                                $status_text = $report['status_penanganan'] ?? 'Baru';
                                $status_class = 'bg-warning-subtle text-warning-emphasis'; // Default (Diproses)
                                if ($status_text == 'Selesai') {
                                    $status_class = 'bg-success-subtle text-success-emphasis';
                                } else if ($status_text == 'Baru') {
                                    $status_class = 'bg-danger-subtle text-danger-emphasis';
                                }
                                
                                $deskripsi = $report['deskripsi'] ?? 'Tidak ada deskripsi';
                                if (strlen($deskripsi) > 100) {
                                    $deskripsi = substr($deskripsi, 0, 100) . '...';
                                }
                                
                                echo '
                                <tr>
                                    <td class="fw-semibold">' . htmlspecialchars($report['id_keluhan'] ?? 'N/A') . '</td>
                                    <td>
                                        <div>' . htmlspecialchars($report['nama_customer'] ?? 'Unknown') . '</div>
                                        <small class="text-muted">ID: ' . htmlspecialchars($report['id_customer'] ?? 'N/A') . '</small>
                                    </td>
                                    <td>' . htmlspecialchars($report['tgl_keluhan'] ?? 'N/A') . '</td>
                                    <td style="max-width: 300px;">' . htmlspecialchars($deskripsi) . '</td>
                                    <td><span class="badge rounded-pill ' . $status_class . '">' . htmlspecialchars($status_text) . '</span></td>
                                    <td>
                                        <div class="d-flex gap-2">
                                            <button onclick="openReportDetail(' . $report['id_keluhan'] . ')" class="btn btn-outline-secondary btn-sm">
                                                <i class="fas fa-eye"></i> Detail
                                            </button>
                                            <button onclick="updateStatus(' . $report['id_keluhan'] . ')" class="btn btn-outline-primary btn-sm">
                                                <i class="fas fa-edit"></i> Update
                                            </button>
                                        </div>
                                    </td>
                                </tr>';
                            }
                        } else {
                            echo '<tr><td colspan="6" class="text-center text-muted p-4">Tidak ada laporan masalah</td></tr>';
                        }
                    } catch (PDOException $e) {
                        echo '<tr><td colspan="6" class="text-center text-danger p-4">Error: ' . $e->getMessage() . '</td></tr>';
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
function openReportDetail(id) {
    // AJAX untuk mengambil detail keluhan
    fetch('?tab=reports_op&action=get_detail&id=' + id) // Pastikan ?tab=reports_op
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const keluhan = data.data;
                alert('Detail Keluhan:\n\n' +
                    'ID: ' + keluhan.id_keluhan + '\n' +
                    'Customer: ' + keluhan.nama_customer + '\n' +
                    'Tanggal: ' + keluhan.tgl_keluhan + '\n' +
                    'Deskripsi: ' + keluhan.deskripsi + '\n' +
                    'Solusi: ' + (keluhan.solusi || 'Belum ada solusi') + '\n' +
                    'Status: ' + keluhan.status_penanganan);
            } else {
                alert('Error mengambil detail keluhan');
            }
        })
        .catch(error => {
            alert('Error: ' + error);
        });
}

function updateStatus(id) {
    const newStatus = prompt('Update status:\nBaru\nDiproses\nSelesai', 'Diproses');
    if (newStatus) {
        fetch('?tab=reports_op', { // Pastikan ?tab=reports_op
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'action=update_status&id_keluhan=' + id + '&status=' + newStatus
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showToast('Status berhasil diupdate', 'success');
                setTimeout(() => location.reload(), 1000);
            } else {
                showToast('Error: ' + data.message, 'error');
            }
        })
        .catch(error => {
            showToast('Error: ' + error, 'error');
        });
    }
}
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>