<?php
// FILE: index_cs.php
// Halaman Login Khusus Customer Service

// Mencegah caching
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

// Session & Database Connection
require_once 'config/config.php';

// Redirect jika sudah login
if (isLoggedIn()) {
    $user_role = $_SESSION['user_role'] ?? 'Guest';
    $user_departemen_session = $_SESSION['departemen'] ?? '';
    
    $user_departemen_upper = strtoupper(trim($user_departemen_session));
    $is_valid_cs_dept = ($user_departemen_upper === 'CUSTOMER_SERVICE' || $user_departemen_upper === 'CS');
    $is_cs_staff = (strtolower($user_role) === 'staf' && $is_valid_cs_dept);
    
    if ($is_cs_staff) {
        header("Location: pages/dashboard_cs.php");
        exit();
    }
}

// PROSES LOGIN
$error_message = '';
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['login'])) {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    try {
        $sql = "SELECT u.*, d.nama_departemen, j.nama_jabatan 
                FROM users u 
                LEFT JOIN departemen d ON u.id_departemen = d.id_departemen 
                LEFT JOIN jabatan j ON u.id_jabatan = j.id_jabatan 
                WHERE u.username = ? AND u.status_aktif = 'aktif'";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['password'])) {
            // Cek apakah user adalah Staf Customer Service
            $user_departemen_upper = strtoupper(trim($user['nama_departemen']));
            $is_valid_cs_dept = ($user_departemen_upper === 'CUSTOMER_SERVICE' || $user_departemen_upper === 'CS');
            $is_cs_staff = (strtolower($user['user_role']) === 'staf' && $is_valid_cs_dept);
            
            if ($is_cs_staff) {
                // Set session
                $_SESSION['user_id'] = $user['id_user'];
                $_SESSION['user_name'] = $user['username'];
                $_SESSION['user_role'] = $user['user_role'];
                $_SESSION['departemen'] = $user['nama_departemen'];
                $_SESSION['jabatan'] = $user['nama_jabatan'];
                $_SESSION['logged_in'] = true;

                header("Location: pages/dashboard_cs.php");
                exit();
            } else {
                $error_message = "Akses ditolak. Hanya untuk Staf Customer Service.";
            }
        } else {
            $error_message = "Username atau password salah!";
        }
    } catch (PDOException $e) {
        error_log("Login error: " . $e->getMessage());
        $error_message = "Terjadi kesalahan sistem. Silakan coba lagi.";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Customer Service</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
        }
        .login-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        .login-header {
            background: linear-gradient(135deg, #2563eb 0%, #1e40af 100%);
            border-radius: 15px 15px 0 0;
            padding: 2rem;
            color: white;
            text-align: center;
        }
        .form-control:focus {
            border-color: #2563eb;
            box-shadow: 0 0 0 0.2rem rgba(37, 99, 235, 0.25);
        }
        .btn-login {
            background: linear-gradient(135deg, #2563eb 0%, #1e40af 100%);
            border: none;
            padding: 0.75rem;
            font-weight: 600;
        }
        .btn-login:hover {
            background: linear-gradient(135deg, #1e40af 0%, #1e3a8a 100%);
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-5">
                <div class="card login-card">
                    <div class="login-header">
                        <h2><i class="bi bi-headset me-2"></i>Customer Service</h2>
                        <p class="mb-0">Sistem Manajemen Keluhan Pelanggan</p>
                    </div>
                    
                    <div class="card-body p-4">
                        <?php if ($error_message): ?>
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                <?php echo htmlspecialchars($error_message); ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>

                        <form method="POST" action="">
                            <div class="mb-3">
                                <label for="username" class="form-label">Username</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-person"></i></span>
                                    <input type="text" class="form-control" id="username" name="username" 
                                           placeholder="Masukkan username" required autofocus>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="password" class="form-label">Password</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-lock"></i></span>
                                    <input type="password" class="form-control" id="password" name="password" 
                                           placeholder="Masukkan password" required>
                                </div>
                            </div>
                            
                            <div class="d-grid mb-3">
                                <button type="submit" name="login" class="btn btn-login btn-lg">
                                    <i class="bi bi-box-arrow-in-right me-2"></i>Login
                                </button>
                            </div>
                        </form>
                        
                        <div class="text-center">
                            <small class="text-muted">
                                Hanya untuk karyawan bagian Customer Service
                            </small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>