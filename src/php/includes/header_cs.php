<?php
// Sertakan file konfigurasi untuk memulai session dan mendapatkan fungsi-fungsi penting.
require_once __DIR__ . '/../config/config.php';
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

        .notif-item {
            padding: 0.75rem 1rem;
            border-bottom: 1px solid #f0f0f0;
        }

        .notif-item:last-child {
            border-bottom: none;
        }

        .notif-item:hover {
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
        
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Initialize Lucide icons
        document.addEventListener('DOMContentLoaded', function() {
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
        });

        // Re-initialize icons when dropdown is shown
        document.getElementById('notifDropdown')?.addEventListener('shown.bs.dropdown', function () {
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
        });

        document.getElementById('userDropdown')?.addEventListener('shown.bs.dropdown', function () {
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
        });
    </script>