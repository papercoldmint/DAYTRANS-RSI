<?php
require_once 'config/config.php';

if (isLoggedIn()) {
    header("Location: index.php");
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Email dan password harus diisi.';
    } else {
        try {
            $sql_akun = "SELECT id_akun, email, password, peran FROM akun WHERE email = ?";
            $stmt_akun = $pdo->prepare($sql_akun);
            $stmt_akun->execute([$email]);
            $user_akun = $stmt_akun->fetch();

            if ($user_akun && password_verify($password, $user_akun['password'])) {
                $_SESSION['logged_in'] = true;
                $_SESSION['user_id'] = $user_akun['id_akun'];
                $_SESSION['user_role'] = $user_akun['peran'];
                $_SESSION['user_email'] = $user_akun['email'];

                $peran = $user_akun['peran'];
                $id_akun = $user_akun['id_akun'];
                $redirect_page = 'index.php';

                if ($peran === 'customer') {
                    $sql_detail = "SELECT id_customer, nama, no_telp FROM customer WHERE id_akun = ?";
                    $stmt_detail = $pdo->prepare($sql_detail);
                    $stmt_detail->execute([$id_akun]);
                    $detail = $stmt_detail->fetch();

                    if ($detail) {
                        $_SESSION['customer_id'] = $detail['id_customer'];
                        $_SESSION['user_name'] = $detail['nama'];
                        $_SESSION['user_phone'] = $detail['no_telp'];
                    }
                    $redirect_page = 'index.php';

                } else if ($peran === 'staf') {
                    $sql_detail = "SELECT id_staf, nama, jabatan, Departemen FROM staf WHERE id_akun = ?";
                    $stmt_detail = $pdo->prepare($sql_detail);
                    $stmt_detail->execute([$id_akun]);
                    $detail = $stmt_detail->fetch();

                    $departemen_staf = 'umum';
                    if ($detail) {
                        $_SESSION['id_staf'] = $detail['id_staf'];
                        $_SESSION['user_name'] = $detail['nama'];
                        $_SESSION['jabatan'] = $detail['jabatan'];
                        $_SESSION['departemen'] = $detail['Departemen'];
                        $departemen_staf = $detail['Departemen'];
                    }

                    switch (strtolower(trim($departemen_staf))) {
                        case 'customer_service':
                        case 'cs':
                            $redirect_page = 'index_cs.php';
                            break;
                        case 'operasional':
                            $redirect_page = 'index_op.php';
                            break;
                        case 'keuangan':
                            $redirect_page = 'index_keu.php';
                            break;
                        default:
                            $redirect_page = 'dashboard_staf.php';
                    }
                
                } else if ($peran === 'pengemudi') {
                    $redirect_page = 'dashboard_pengemudi.php'; 
                } else {
                    $redirect_page = 'index.php';
                }

                $final_redirect = $redirect_page;
                if ($peran === 'customer' && isset($_GET['redirect'])) {
                    $final_redirect = $_GET['redirect'];
                }

                header('Location: ' . $final_redirect);
                exit;
                
            } else {
                $error = 'Email atau password yang Anda masukkan salah.';
            }

        } catch (PDOException $e) {
            $error = 'Terjadi kesalahan pada sistem. Silakan coba lagi nanti.';
        }
    }
}

include 'includes/header.php';
?>

<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card shadow-lg">
                <div class="card-body p-5">
                    <div class="text-center mb-4">
                        <h3 class="mb-2">Masuk ke Akun Anda</h3>
                        <p class="text-muted">Silakan masuk untuk melanjutkan</p>
                    </div>

                    <?php if (!empty($error)): ?>
                    <div class="alert alert-danger" role="alert">
                        <i class="bi bi-exclamation-triangle"></i> <?php echo $error; ?>
                    </div>
                    <?php endif; ?>

                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control" placeholder="nama@email.com" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Password</label>
                            <input type="password" name="password" class="form-control" placeholder="Masukkan password" required>
                        </div>

                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" id="remember">
                            <label class="form-check-label" for="remember">Ingat saya</label>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 mb-3">
                            <i class="bi bi-box-arrow-in-right"></i> Masuk
                        </button>

                        <div class="text-center">
                            <a href="#" class="text-decoration-none">Lupa password?</a>
                        </div>
                    </form>

                    <hr class="my-4">

                    <div class="text-center">
                        <p class="mb-3">Atau masuk dengan</p>
                        <div class="d-grid gap-2">
                            <button class="btn btn-outline-danger">
                                <i class="bi bi-google"></i> Google
                            </button>
                            <button class="btn btn-outline-primary">
                                <i class="bi bi-facebook"></i> Facebook
                            </button>
                        </div>
                    </div>

                    <hr class="my-4">

                    <div class="text-center">
                        <p class="mb-0">Belum punya akun? <a href="register.php" class="text-decoration-none">Daftar sekarang</a></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>