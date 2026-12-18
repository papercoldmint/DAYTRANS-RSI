<?php
// FILE: dashboard_cs.php
// Dashboard Khusus untuk Staf Jabatan: Customer Service

// Mencegah caching
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

// Session & Database Connection
require_once '../config/config.php';

// =================================================================
// 1. CEK OTENTIKASI & OTORISASI
// =================================================================
$user_role = $_SESSION['user_role'] ?? 'Guest';
$user_departemen_session = $_SESSION['departemen'] ?? '';
$user_jabatan_session = $_SESSION['jabatan'] ?? '';

$user_departemen_upper = strtoupper(trim($user_departemen_session));
$is_valid_cs_dept = ($user_departemen_upper === 'CUSTOMER_SERVICE' || $user_departemen_upper === 'CS');
$is_cs_staff = (strtolower($user_role) === 'staf' && $is_valid_cs_dept);

if (!isLoggedIn() || !$is_cs_staff) {
    header("Location: index_cs.php");
    exit();
}

// =================================================================
// 1.5. PROSES FORM TANGGAPAN (JIKA ADA POST REQUEST)
// =================================================================
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $keluhan_id = $_POST['keluhan_id'] ?? null;
    $status_baru = $_POST['status_penanganan'] ?? null;
    $solusi = trim($_POST['tanggapan'] ?? '');

    if (!empty($keluhan_id) && !empty($status_baru)) {
        try {
            $sql = "UPDATE keluhan 
                    SET status_penanganan = ?, solusi = ? 
                    WHERE id_keluhan = ?";

            $stmt = $pdo->prepare($sql);
            $stmt->execute([$status_baru, $solusi, $keluhan_id]);

            header("Location: dashboard_cs.php?filter=" . $status_baru . "&update=sukses");
            exit(); 

        } catch (PDOException $e) {
            error_log("Gagal update tanggapan (ID: $keluhan_id): " . $e->getMessage());
            header("Location: dashboard_cs.php?error=dbfail");
            exit();
        }
    } else {
        header("Location: dashboard_cs.php?error=datakurang");
        exit();
    }
}

// =================================================================
// 2. AMBIL DATA USER DARI SESSION
// =================================================================
$username = htmlspecialchars($_SESSION['user_name'] ?? 'CS Admin');
$role = htmlspecialchars(ucfirst($user_role));
$user_jabatan = htmlspecialchars($user_jabatan_session);
$user_initial = strtoupper(substr($username, 0, 1));

// =================================================================
// 3. LOGIKA DAN QUERY DATA STATISTIK
// =================================================================
function getKeluhanCount($pdo, $status) {
    $sql = "SELECT COUNT(id_keluhan) FROM keluhan WHERE status_penanganan = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$status]);
    return $stmt->fetchColumn();
}

try {
    $keluhan_baru = getKeluhanCount($pdo, 'baru');
    $keluhan_proses = getKeluhanCount($pdo, 'diproses');
    $keluhan_selesai = getKeluhanCount($pdo, 'selesai');
    $keluhan_total_antrian = $keluhan_baru + $keluhan_proses;
} catch (PDOException $e) {
    error_log("Error Query Statistik: " . $e->getMessage());
    $keluhan_baru = $keluhan_proses = $keluhan_selesai = $keluhan_total_antrian = 0;
}

// =================================================================
// 4. QUERY DAFTAR KELUHAN
// =================================================================
$filter = $_GET['filter'] ?? 'semua';
$where_clause = "";
$params = [];

if ($filter !== 'semua') {
    if (in_array(strtolower($filter), ['baru', 'diproses', 'selesai'])) {
        $where_clause = "WHERE k.status_penanganan = ?";
        $params[] = strtolower($filter);
    }
}

$query_keluhan = "SELECT 
                    k.id_keluhan, k.id_customer, k.deskripsi, k.tgl_keluhan, k.status_penanganan,
                    k.solusi, 
                    c.nama 
                FROM 
                    keluhan k
                LEFT JOIN 
                    customer c ON k.id_customer = c.id_customer
                $where_clause
                ORDER BY k.tgl_keluhan DESC";

try {
    $stmt_keluhan = $pdo->prepare($query_keluhan);
    $stmt_keluhan->execute($params);
    $result_keluhan = $stmt_keluhan->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error Query Daftar Keluhan: " . $e->getMessage());
    $result_keluhan = [];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="Content-Security-Policy" content="script-src 'self' https://cdn.jsdelivr.net 'unsafe-eval' https://unpkg.com;">
    <title>DayTrans - Customer Service</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <script src="https://unpkg.com/lucide@latest"></script>
    
    <style>
        :root { 
            --primary-color: #2563eb; 
            --primary-dark: #1e40af; 
        }
        
        body {
            background-color: #f8f9fa;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        }
        
        .navbar-brand { 
            font-weight: 700; 
            font-size: 1.5rem; 
            color: var(--primary-color) !important; 
        }
        
        .btn-primary { 
            background-color: var(--primary-color); 
            border-color: var(--primary-color); 
        }
        
        .btn-primary:hover { 
            background-color: var(--primary-dark); 
            border-color: var(--primary-dark); 
        }
        
        .navbar {
            box-shadow: 0 2px 4px rgba(0,0,0,0.08);
        }
        
        .content-wrapper {
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            padding: 2rem;
            margin-top: 1.5rem;
        }
        
        .stats-card {
            border-radius: 12px;
            border: 1px solid #e9ecef;
            transition: transform 0.2s, box-shadow 0.2s;
        }

        .stats-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }

        .stats-icon {
            width: 48px;
            height: 48px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .keluhan-item {
            border: 1px solid #e9ecef;
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1rem;
            transition: box-shadow 0.2s;
        }

        .keluhan-item:hover {
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }

        .welcome-banner {
            background: linear-gradient(135deg, #2563eb 0%, #1e40af 100%);
            border-radius: 12px;
            padding: 1.5rem;
            color: white;
            margin-bottom: 1.5rem;
        }

        .filter-btn {
            margin-right: 0.5rem;
            margin-bottom: 0.5rem;
        }

        .btn-notif {
            width: 40px;
            height: 40px;
            padding: 0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            position: relative;
            border: 1px solid var(--primary-color);
            background-color: white;
            color: var(--primary-color);
        }
        
        .btn-notif:hover {
            background-color: var(--primary-color);
            color: white;
            border-color: var(--primary-color);
        }
        
        .badge-notif {
            position: absolute;
            top: -2px;
            right: -2px;
            padding: 0.25em 0.5em;
            font-size: 0.65rem;
            background-color: #dc3545;
            border-radius: 10px;
            border: 2px solid white;
        }

        .dropdown-menu {
            border: 1px solid #dee2e6;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }

        .dropdown-item:hover {
            background-color: #f8f9fa;
        }
    </style>
</head>
<body>
    <!-- Main Navigation Bar -->
    <nav class="navbar navbar-expand-lg navbar-light bg-white sticky-top">
        <div class="container">
            <a class="navbar-brand" href="dashboard_cs.php">
                <i class="bi bi-bus-front"></i> DayTrans
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto align-items-center">
                    <?php if (isLoggedIn()): ?>
                    <!-- Dropdown User -->
                    <li class="nav-item dropdown">
                        <button class="btn btn-outline-primary dropdown-toggle" type="button" id="userDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-person-circle"></i> 
                            <span class="d-none d-md-inline"><?php echo htmlspecialchars(getUserName($pdo)); ?></span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userDropdown">
                            <li>
                                <a class="dropdown-item text-danger" href="../logout.php">
                                    <i class="bi bi-box-arrow-right me-2"></i>Keluar
                                </a>
                            </li>
                        </ul>
                    </li>
                    <?php else: ?>
                    <li class="nav-item">
                        <a href="login.php" class="btn btn-primary">
                            <i class="bi bi-box-arrow-in-right"></i> Masuk
                        </a>
                    </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <main class="container pb-5">
        <div class="content-wrapper">
            <!-- Alert Messages -->
            <?php if (isset($_GET['update']) && $_GET['update'] == 'sukses'): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <strong>Sukses!</strong> Tanggapan telah berhasil disimpan.
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <?php if (isset($_GET['error'])): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <strong>Gagal!</strong> Terjadi kesalahan. Data tidak tersimpan (<?php echo htmlspecialchars($_GET['error']); ?>).
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Welcome Banner -->
            <div class="welcome-banner">
                <h2 class="mb-2">Selamat Datang, <?php echo $username; ?>!</h2>
                <p class="mb-0">Anda masuk sebagai <?php echo $role; ?>. Ada <strong><?php echo $keluhan_baru; ?> keluhan baru</strong> yang perlu ditangani.</p>
            </div>

            <!-- Statistics Cards -->
            <div class="row g-3 mb-4">
                <!-- Keluhan Baru -->
                <div class="col-md-3 col-sm-6">
                    <div class="card stats-card border-0 shadow-sm">
                        <div class="card-body">
                            <div class="d-flex align-items-center justify-content-between mb-3">
                                <div class="stats-icon bg-danger bg-opacity-10">
                                    <i class="bi bi-file-text text-danger fs-4"></i>
                                </div>
                                <span class="badge bg-danger">Baru</span>
                            </div>
                            <h6 class="text-muted mb-1">Keluhan Baru</h6>
                            <h2 class="fw-bold mb-0"><?php echo $keluhan_baru; ?></h2>
                        </div>
                    </div>
                </div>

                <!-- Sedang Diproses -->
                <div class="col-md-3 col-sm-6">
                    <div class="card stats-card border-0 shadow-sm">
                        <div class="card-body">
                            <div class="d-flex align-items-center justify-content-between mb-3">
                                <div class="stats-icon bg-warning bg-opacity-10">
                                    <i class="bi bi-clock text-warning fs-4"></i>
                                </div>
                                <span class="badge bg-warning text-dark">Proses</span>
                            </div>
                            <h6 class="text-muted mb-1">Sedang Diproses</h6>
                            <h2 class="fw-bold mb-0"><?php echo $keluhan_proses; ?></h2>
                        </div>
                    </div>
                </div>

                <!-- Total Selesai -->
                <div class="col-md-3 col-sm-6">
                    <div class="card stats-card border-0 shadow-sm">
                        <div class="card-body">
                            <div class="d-flex align-items-center justify-content-between mb-3">
                                <div class="stats-icon bg-success bg-opacity-10">
                                    <i class="bi bi-check-circle text-success fs-4"></i>
                                </div>
                                <span class="badge bg-success">Selesai</span>
                            </div>
                            <h6 class="text-muted mb-1">Total Selesai</h6>
                            <h2 class="fw-bold mb-0"><?php echo $keluhan_selesai; ?></h2>
                        </div>
                    </div>
                </div>

                <!-- Total Antrian -->
                <div class="col-md-3 col-sm-6">
                    <div class="card stats-card border-0 shadow-sm">
                        <div class="card-body">
                            <div class="d-flex align-items-center justify-content-between mb-3">
                                <div class="stats-icon" style="background-color: rgba(147, 51, 234, 0.1);">
                                    <i class="bi bi-list" style="color: rgb(147, 51, 234);"></i>
                                </div>
                                <span class="badge" style="background-color: rgb(147, 51, 234);">Total</span>
                            </div>
                            <h6 class="text-muted mb-1">Total Antrian</h6>
                            <h2 class="fw-bold mb-0"><?php echo $keluhan_total_antrian; ?></h2>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Daftar Keluhan -->
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-bottom">
                    <h5 class="mb-3">Daftar Keluhan Pelanggan</h5>
                    <div>
                        <?php
                        $filters = ['semua', 'baru', 'diproses', 'selesai'];
                        foreach ($filters as $f):
                            $isActive = ($filter == $f);
                            $btnClass = $isActive ? 'btn-primary' : 'btn-outline-primary';
                        ?>
                        <a href="?filter=<?php echo $f; ?>" class="btn <?php echo $btnClass; ?> filter-btn">
                            <?php echo ucfirst($f); ?>
                        </a>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="card-body" id="keluhan-list">
    <?php if (empty($result_keluhan)): ?>
        <div class="text-center py-5">
            <i class="bi bi-inbox fs-1 text-muted mb-3"></i>
            <h5 class="text-muted">Tidak Ada Laporan</h5>
            <p class="text-muted">Saat ini tidak ada keluhan pelanggan dalam status '<?php echo htmlspecialchars(ucfirst($filter)); ?>'.</p>
        </div>
    <?php else: ?>
        <?php foreach ($result_keluhan as $keluhan): ?>
        <div class="keluhan-item">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <div>
                    <h6 class="mb-1 fw-semibold">Keluhan dari: <?php echo htmlspecialchars($keluhan['nama'] ?? 'Customer Dihapus'); ?></h6>
                    <small class="text-muted">ID Keluhan: <?php echo htmlspecialchars($keluhan['id_keluhan']); ?></small>
                </div>
                <?php
                    $badgeClass = 'success';
                    if ($keluhan['status_penanganan'] == 'baru') {
                        $badgeClass = 'danger';
                    } elseif ($keluhan['status_penanganan'] == 'diproses') {
                        $badgeClass = 'warning text-dark';
                    }
                ?>
                <span class="badge bg-<?php echo $badgeClass; ?>">
                    <?php echo htmlspecialchars(ucfirst($keluhan['status_penanganan'])); ?>
                </span>
            </div>
            <p class="text-muted small mb-2 fst-italic">
                "<?php echo htmlspecialchars(substr($keluhan['deskripsi'], 0, 150)); ?>..."
            </p>
            <div class="d-flex justify-content-between align-items-center">
                <small class="text-muted">
                    <i class="bi bi-calendar3 me-1"></i>
                    Tanggal: <?php echo date('d M Y', strtotime($keluhan['tgl_keluhan'])); ?>
                </small>
                <!-- Tombol dengan data-bs-toggle dan data-bs-target -->
                <button 
                    type="button"
                    class="btn btn-sm btn-outline-primary"
                    data-bs-toggle="modal"
                    data-bs-target="#modalDetail<?php echo $keluhan['id_keluhan']; ?>">
                    <i class="bi bi-eye me-1"></i>Lihat Detail
                </button>
            </div>
        </div>

        <!-- Modal untuk setiap keluhan -->
        <div class="modal fade" id="modalDetail<?php echo $keluhan['id_keluhan']; ?>" tabindex="-1" aria-labelledby="modalDetailLabel<?php echo $keluhan['id_keluhan']; ?>" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header">
                        <div>
                            <h5 class="modal-title" id="modalDetailLabel<?php echo $keluhan['id_keluhan']; ?>">Detail Keluhan</h5>
                            <small class="text-muted">ID: <?php echo $keluhan['id_keluhan']; ?></small>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <!-- Status Badge -->
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <h6 class="mb-0">"<?php echo htmlspecialchars(substr($keluhan['deskripsi'], 0, 50)); ?>..."</h6>
                            <?php
                                $modalBadgeClass = 'success';
                                if ($keluhan['status_penanganan'] == 'baru') {
                                    $modalBadgeClass = 'danger';
                                } elseif ($keluhan['status_penanganan'] == 'diproses') {
                                    $modalBadgeClass = 'warning text-dark';
                                }
                            ?>
                            <span class="badge bg-<?php echo $modalBadgeClass; ?>">
                                <?php echo htmlspecialchars(ucfirst($keluhan['status_penanganan'])); ?>
                            </span>
                        </div>

                        <!-- Info Pelanggan -->
                        <div class="card bg-light mb-3">
                            <div class="card-body">
                                <h6 class="card-subtitle mb-3 text-muted">Informasi Pelanggan</h6>
                                <div class="row">
                                    <div class="col-md-6 mb-2">
                                        <small class="text-muted d-block">Nama Pelanggan</small>
                                        <div class="d-flex align-items-center">
                                            <i class="bi bi-person me-2"></i>
                                            <span><?php echo htmlspecialchars($keluhan['nama'] ?? 'Customer Dihapus'); ?></span>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <small class="text-muted d-block">Waktu Laporan</small>
                                        <div class="d-flex align-items-center">
                                            <i class="bi bi-calendar3 me-2"></i>
                                            <span>
                                                <?php 
                                                    $tgl_keluhan = new DateTime($keluhan['tgl_keluhan']);
                                                    echo $tgl_keluhan->format('d F Y H:i');
                                                ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Deskripsi Keluhan -->
                        <div class="mb-3">
                            <h6 class="mb-2">Deskripsi Keluhan</h6>
                            <div class="card bg-light">
                                <div class="card-body">
                                    <p class="mb-0"><?php echo htmlspecialchars($keluhan['deskripsi']); ?></p>
                                </div>
                            </div>
                        </div>

                        <!-- Form Tanggapan -->
                        <form action="dashboard_cs.php" method="POST">
                            <input type="hidden" name="keluhan_id" value="<?php echo $keluhan['id_keluhan']; ?>">

                            <div class="mb-3">
                                <label for="form-status<?php echo $keluhan['id_keluhan']; ?>" class="form-label fw-semibold">Update Status</label>
                                <select name="status_penanganan" id="form-status<?php echo $keluhan['id_keluhan']; ?>" class="form-select">
                                    <option value="baru" <?php echo $keluhan['status_penanganan'] == 'baru' ? 'selected' : ''; ?>>Baru</option>
                                    <option value="diproses" <?php echo $keluhan['status_penanganan'] == 'diproses' ? 'selected' : ''; ?>>Sedang Diproses</option>
                                    <option value="selesai" <?php echo $keluhan['status_penanganan'] == 'selesai' ? 'selected' : ''; ?>>Selesai</option>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label for="form-tanggapan<?php echo $keluhan['id_keluhan']; ?>" class="form-label fw-semibold">Tanggapan & Solusi</label>
                                <textarea
                                    name="tanggapan"
                                    id="form-tanggapan<?php echo $keluhan['id_keluhan']; ?>"
                                    rows="5"
                                    placeholder="Tulis tanggapan atau solusi untuk keluhan ini..."
                                    class="form-control"
                                ><?php echo htmlspecialchars($keluhan['solusi'] ?? ''); ?></textarea>
                            </div>

                            <div class="d-flex justify-content-end gap-2 pt-3 border-top">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                                    Batal
                                </button>
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-send me-1"></i>
                                    Kirim Tanggapan
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
    // Hanya untuk Lucide icons saja
    document.addEventListener('DOMContentLoaded', function() {
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
        
        // Event listener untuk dropdown user
        const userDropdown = document.getElementById('userDropdown');
        if (userDropdown) {
            userDropdown.addEventListener('shown.bs.dropdown', function () {
                if (typeof lucide !== 'undefined') {
                    lucide.createIcons();
                }
            });
        }
    });
</script>
</body>
</html>