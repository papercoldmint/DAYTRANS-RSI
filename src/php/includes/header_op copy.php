<?php
// File ini (header_op.php) dipanggil oleh index_op.php
// Pastikan variabel $activeTab, $username, dan $stats sudah ada dari index_op.php

// Inisialisasi variabel jika belum ada (untuk keamanan)
$activeTab = $activeTab ?? 'dashboard';
$username = $username ?? 'Admin';
$stats = $stats ?? ['pending_reports' => 0];
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta http-equiv="Content-Security-Policy"
        content="script-src 'self' https://cdn.jsdelivr.net 'unsafe-eval' 'unsafe-inline' https://cdnjs.cloudflare.com;">

    <title>DayTrans - Sistem Operator</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        /* --- Kustomisasi Warna Sesuai header_keu.php --- */
        :root {
            --primary-color: #2563eb;
            --primary-dark: #1e40af;
            --success-color: #16a34a;
            --success-dark: #15803d;
        }

        body {
            background-color: #f8f9fa;
        }

        .navbar-brand {
            font-weight: 700;
            font-size: 1.5rem;
            color: var(--primary-color) !important;
        }

        /* --- Akhir Kustomisasi Warna --- */


        /* --- Kustomisasi Tampilan Header (Sesuai Gambar Anda) --- */
        .nav-link {
            font-weight: 500;
            color: #6c757d;
            transition: color 0.3s ease;
            /* Memberi padding agar garis bawah tidak terlalu lebar */
            padding-left: 0.75rem !important;
            padding-right: 0.75rem !important;
        }

        .nav-link:hover {
            color: var(--primary-color);
        }

        /* Class baru untuk link yang aktif (sesuai gambar) */
        .nav-link.active-underline {
            color: var(--primary-color) !important;
            font-weight: 500;
            position: relative;
        }

        /* Garis bawahnya */
        .nav-link.active-underline::after {
            content: '';
            position: absolute;
            bottom: -1px;
            /* Posisikan pas di bawah navbar */
            left: 0.75rem;
            /* Sesuaikan dengan padding nav-link */
            right: 0.75rem;
            /* Sesuaikan dengan padding nav-link */
            height: 4px;
            /* Ketebalan garis */
            background-color: var(--primary-color);
            border-radius: 2px;
        }

        /* --- Akhir Kustomisasi Tampilan Header --- */


        /* --- Style Tombol & Konten (dari header_keu.php) --- */
        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }

        .btn-primary:hover {
            background-color: var(--primary-dark);
            border-color: var(--primary-dark);
        }

        .navbar {
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.08);
        }

        .dropdown-toggle {
            border-color: var(--primary-color);
            color: var(--primary-color);
        }

        .dropdown-toggle:hover {
            background-color: var(--primary-color);
            color: white;
        }

        /* Wrapper untuk konten halaman */
        .content-wrapper {
            background-color: white;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
            padding: 1.5rem;
            border: 1px solid #e9ecef;
        }

        /* Badge notifikasi untuk laporan */
        .badge-notification {
            background-color: #dc2626;
            color: white;
            font-size: 0.7rem;
            padding: 0.2rem 0.5rem;
            border-radius: 10px;
            margin-left: 0.25rem;
            vertical-align: super;
        }
    </style>
</head>

<body>

    <nav class="navbar navbar-expand-lg navbar-light bg-white sticky-top">
        <div class="container">
            <a class="navbar-brand" href="index_op.php?tab=dashboard">
                <i class="bi bi-bus-front"></i> DayTrans
            </a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto align-items-center">

                    <li class="nav-item">
                        <a class="nav-link <?php echo ($activeTab === 'dashboard') ? 'active-underline' : ''; ?>"
                            href="index_op.php?tab=dashboard">
                            <i class="bi bi-speedometer2 me-1"></i>Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo ($activeTab === 'jadwal' || $activeTab === 'add_schedule_op') ? 'active-underline' : ''; ?>"
                            href="index_op.php?tab=jadwal">
                            <i class="bi bi-calendar-check me-1"></i>Jadwal & Manifest
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo ($activeTab === 'validasi') ? 'active-underline' : ''; ?>"
                            href="index_op.php?tab=validasi">
                            <i class="bi bi-person-check me-1"></i>Validasi Penumpang
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo ($activeTab === 'laporan') ? 'active-underline' : ''; ?>"
                            href="index_op.php?tab=laporan">
                            <i class="bi bi-file-earmark-bar-graph me-1"></i>Laporan
                        </a>
                    </li>
                    <li class="nav-item dropdown ms-lg-3 mt-2 mt-lg-0">
                        <button class="btn btn-outline-primary dropdown-toggle d-flex align-items-center" type="button"
                            id="userDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-person-circle me-2"></i>
                            <?php echo htmlspecialchars($username); ?>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userDropdown">
                            <li><a class="dropdown-item text-danger" href="logout.php"><i
                                        class="bi bi-box-arrow-right me-2"></i>Keluar</a></li>
                        </ul>
                    </li>
                    <li class="nav-item dropdown ms-lg-3 mt-2 mt-lg-0">
                        <button class="btn btn-outline-primary dropdown-toggle d-flex align-items-center" type="button"
                            id="userDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-person-circle me-2"></i>
                            <?php echo htmlspecialchars($username); ?>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userDropdown">
                            <li><a class="dropdown-item text-danger" href="logout.php"><i
                                        class="bi bi-box-arrow-right me-2"></i>Keluar</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <main class="container py-4">