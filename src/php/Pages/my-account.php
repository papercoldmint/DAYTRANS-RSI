<?php
// my-account.php

// 1. Sertakan config.php
require_once '../config/config.php';

if (!isLoggedIn()) {
    header('Location: ' . BASE_URL . 'login.php?redirect=my-account.php');
    exit();
}


$active_tab = $_GET['tab'] ?? 'orders';
$customer_id = $_SESSION['customer_id'];
$success_message = '';
$error_message = '';

// =================================================================
// 3. LOGIKA PAGINATION & SORTING SETUP (INISIALISASI AMAN)
//    Menggunakan positional placeholders (?)
// =================================================================
$items_per_page = 5;
$current_page = max(1, (int)($_GET['page'] ?? 1));
$offset = 0; // Inisialisasi $offset
$orders = [];

$total_items = 0; 
$total_pages = 1;
$no_orders_message = ''; 

$filter = $_GET['filter'] ?? 'upcoming';
$today_date = date('Y-m-d');
$today_time = date('H:i:s');


// SQL condition based on filter - NOW USING ?
if ($filter === 'history') {
    // 3 Placeholders: < tanggal, = tanggal, < waktu
    $date_condition = "perj.tgl_berangkat < ? OR (perj.tgl_berangkat = ? AND perj.waktu_berangkat < ?)";
    $order_direction = "DESC"; 
    $no_orders_message = 'Anda belum memiliki riwayat perjalanan.';
} else {
    // 3 Placeholders: >= tanggal, = tanggal, >= waktu
    $date_condition = "perj.tgl_berangkat >= ? OR (perj.tgl_berangkat = ? AND perj.waktu_berangkat >= ?)";
    $order_direction = "ASC";
    $no_orders_message = 'Belum ada perjalanan yang akan datang.';
}


// =================================================================
// 4. LOGIKA UNTUK MENANGANI FORM SUBMISSION (Keluhan) - [SUDAH DIPERBAIKI]
// =================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['submit_complaint'])) {
        $description = $_POST['description'] ?? '';
        
        // Ambil 'order_number' dari form
        $order_number_raw = $_POST['order_number'] ?? null;
        
        // Ubah string kosong menjadi NULL agar aman untuk database INT
        $order_number = (!empty($order_number_raw)) ? (int)$order_number_raw : null; 
        
        // Dapatkan tanggal dan waktu saat ini untuk 'tgl_keluhan'
        $tgl_keluhan_sekarang = date('Y-m-d H:i:s'); // Format DATETIME SQL

        if (!empty($description)) {
            try {
                // SESUAIKAN SQL: Tambahkan kolom id_pemesanan dan tgl_keluhan
                $sql = "INSERT INTO keluhan (id_customer, deskripsi, status_penanganan, id_pemesanan, tgl_keluhan) 
                        VALUES (?, ?, 'Baru', ?, ?)";
                
                $stmt = $pdo->prepare($sql);
                
                // SESUAIKAN EXECUTE: Tambahkan variabel untuk kolom baru
                $stmt->execute([
                    $customer_id,           // 1. id_customer
                    $description,           // 2. deskripsi
                    $order_number,          // 3. id_pemesanan (dari $order_number)
                    $tgl_keluhan_sekarang   // 4. tgl_keluhan
                ]);
                
                $success_message = 'Keluhan Anda berhasil dikirim!';
            } catch (PDOException $e) {
                // Tampilkan pesan error yang lebih spesifik untuk debugging
                $error_message = 'Gagal mengirim keluhan. Error: ' . $e->getMessage();
                error_log($e->getMessage());
            }
        } else {
            $error_message = 'Deskripsi keluhan tidak boleh kosong.';
        }
    }
}


// =================================================================
// 5. MENGAMBIL DATA DARI DATABASE UNTUK DITAMPILKAN
// =================================================================
try {
    // A. Ambil data profil pengguna
    $stmt_user = $pdo->prepare("SELECT * FROM customer WHERE id_customer = ?");
    $stmt_user->execute([$customer_id]);
    $user = $stmt_user->fetch(PDO::FETCH_ASSOC);

    // B. Ambil TOTAL COUNT untuk Pagination
    // 1 Placeholder untuk id_customer + 3 Placeholders dari $date_condition = 4 total ?
    $sql_count = "SELECT COUNT(DISTINCT p.id_pemesanan) 
                  FROM pemesanan p
                  JOIN perjalanan perj ON p.id_perjalanan = perj.id_perjalanan
                  WHERE p.id_customer = ? AND p.status_pemesanan = 'Confirmed' AND ({$date_condition})";
    $stmt_count = $pdo->prepare($sql_count);
    
    // Binding yang harus sesuai urutan munculnya ? di $sql_count
    $count_bindings = [
        $customer_id, // 1. p.id_customer = ?
        $today_date,  // 2. 1st date condition ?
        $today_date,  // 3. 2nd date condition ?
        $today_time,  // 4. time condition ?
    ];

    $stmt_count->execute($count_bindings);
    $total_items = $stmt_count->fetchColumn();
    $total_pages = ceil($total_items / $items_per_page);
    
    // Penyesuaian offset berdasarkan total pages
    if ($total_items > 0) {
        if ($current_page > $total_pages) {
            $current_page = $total_pages;
        }
        $offset = ($current_page - 1) * $items_per_page;
    } else {
        $offset = 0;
    }


    // C. Ambil data pesanan (orders) dengan LIMIT dan OFFSET
    // Total 6 Placeholders: 1 (id_customer) + 3 ($date_condition) + 1 (LIMIT) + 1 (OFFSET)
    $sql_orders = "SELECT p.id_pemesanan, perj.tgl_berangkat, perj.rute_awal, perj.kota_tujuan, perj.waktu_berangkat, perj.id_armada, perj.durasi_menit,
                           p.status_pemesanan, p.total_bayar, 
                           GROUP_CONCAT(t.no_kursi SEPARATOR ', ') AS seats,
                           arm.jenis_kendaraan
                    FROM pemesanan p
                    JOIN perjalanan perj ON p.id_perjalanan = perj.id_perjalanan
                    JOIN armada arm ON perj.id_armada = arm.id_armada
                    LEFT JOIN tiket t ON p.id_pemesanan = t.id_pemesanan
                    WHERE p.id_customer = ? AND p.status_pemesanan = 'Confirmed' AND ({$date_condition})
                    GROUP BY p.id_pemesanan, perj.tgl_berangkat, perj.rute_awal, perj.kota_tujuan, perj.waktu_berangkat, perj.id_armada, p.status_pemesanan, p.total_bayar, arm.jenis_kendaraan, perj.durasi_menit
                    ORDER BY perj.tgl_berangkat {$order_direction}, perj.waktu_berangkat {$order_direction}
                    LIMIT ? OFFSET ?";

    $stmt_orders = $pdo->prepare($sql_orders);
    
    // Binding parameters - urutan harus sama dengan urutan ?
    $order_bindings = [
        $customer_id,        // 1. p.id_customer = ?
        $today_date,         // 2. 1st date condition ?
        $today_date,         // 3. 2nd date condition ?
        $today_time,         // 4. time condition ?
        $items_per_page,     // 5. LIMIT ?
        $offset,             // 6. OFFSET ?
    ];
    
    $stmt_orders->execute($order_bindings);
    $orders = $stmt_orders->fetchAll(PDO::FETCH_ASSOC);


    // D. Ambil data keluhan (complaints)
    $stmt_complaints = $pdo->prepare("SELECT * FROM keluhan WHERE id_customer = ? ORDER BY id_keluhan DESC");
    $stmt_complaints->execute([$customer_id]);
    $complaints = $stmt_complaints->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    // Jika terjadi error SQL, inisialisasi variabel ke nilai aman
    $page_error = "Terjadi kesalahan saat memuat data akun Anda. SQLSTATE[{$e->getCode()}]: {$e->getMessage()}";
    $total_items = 0;
    $total_pages = 1;
    $orders = [];
    $complaints = [];
    error_log($e->getMessage());
}

// Hitung nomor awal urut (untuk penomoran 1, 2, 3...)
$start_index = $offset; 

// Sertakan header
include '../includes/header.php';
?>

<div class="container my-5">
    <h2 class="mb-4">Akun Saya</h2>

    <div class="row">
        <div class="col-lg-3 mb-4">
            <div class="card">
                <div class="card-body">
                    <div class="text-center mb-4 pb-4 border-bottom">
                        <div class="mb-3">
                            <i class="bi bi-person-circle text-primary" style="font-size: 4rem;"></i>
                        </div>
                        <h5 class="mb-1"><?php echo htmlspecialchars(getUserName($pdo)); ?></h5>
                        <small class="text-muted"><?php echo htmlspecialchars($_SESSION['user_email']); ?></small>
                    </div>

                    <nav class="nav flex-column">
                        <a class="nav-link <?php echo $active_tab === 'orders' ? 'active' : ''; ?>" href="my-account.php?tab=orders">
                            <i class="bi bi-ticket-perforated"></i> Pesanan Saya
                        </a>
                        <a class="nav-link <?php echo $active_tab === 'help' ? 'active' : ''; ?>" href="my-account.php?tab=help">
                            <i class="bi bi-chat-dots"></i> Bantuan/Keluhan
                        </a>
                        <a class="nav-link text-danger" href="<?= BASE_URL ?>logout.php">
                            <i class="bi bi-box-arrow-right"></i> Keluar
                        </a>
                    </nav>
                </div>
            </div>
        </div>

        <div class="col-lg-9">
            <?php if (!empty($success_message)): ?>
                <div class="alert alert-success"><?php echo $success_message; ?></div>
            <?php endif; ?>
            <?php if (!empty($error_message)): ?>
                <div class="alert alert-danger"><?php echo $error_message; ?></div>
            <?php endif; ?>
            <?php if (isset($page_error)): ?>
                <div class="alert alert-danger"><?php echo $page_error; ?></div>
            <?php endif; ?>

            <?php if ($active_tab === 'orders'): ?>
                <div class="card">
                    <div class="card-header bg-white"><h5 class="mb-0"><i class="bi bi-ticket-perforated"></i> Pesanan Saya</h5></div>
                    <div class="card-body">
                        
                        <ul class="nav nav-tabs mb-4">
                            <li class="nav-item">
                                <a class="nav-link <?php echo ($filter === 'upcoming') ? 'active' : ''; ?>" 
                                   href="my-account.php?tab=orders&filter=upcoming">Perjalanan Mendatang</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link <?php echo ($filter === 'history') ? 'active' : ''; ?>" 
                                   href="my-account.php?tab=orders&filter=history">Riwayat Perjalanan</a>
                            </li>
                        </ul>
                        
                        <?php if (empty($orders) && $total_items === 0): ?>
                            <div class="text-center py-5">
                                <i class="bi bi-inbox text-muted" style="font-size: 4rem;"></i>
                                <h5 class="mt-3 text-muted"><?php echo $no_orders_message; ?></h5>
                                <a href="<?= BASE_URL ?>index.php#search-widget" class="btn btn-primary mt-3"><i class="bi bi-search"></i> Pesan Tiket Sekarang</a>
                            </div>
                        <?php else: ?>
                            <?php 
                            $index = $start_index; 
                            foreach ($orders as $order): 
                                $index++; 
                                $date_display = date('D, d F Y', strtotime($order['tgl_berangkat']));
                                
                                // Kalkulasi Waktu Kedatangan
                                $duration_minutes = $order['durasi_menit'] ?? 0;
                                $arrival_time_calc = date('H:i', strtotime($order['waktu_berangkat'] . " +{$duration_minutes} minutes"));
                                $time_display = date('H:i', strtotime($order['waktu_berangkat'])) . " - " . $arrival_time_calc;

                                $badge_class = ($filter === 'upcoming') ? 'bg-primary' : 'bg-secondary';
                            ?>
                            <div class="card mb-3 border order-card">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-start mb-3">
                                        <div>
                                            <span class="badge <?php echo $badge_class; ?> me-2 fw-bold order-id-badge"><?php echo $index; ?></span>
                                            <span class="badge bg-info text-dark bus-type-badge"><?php echo htmlspecialchars($order['jenis_kendaraan'] ?? 'Bus'); ?></span>
                                        </div>
                                        <div class="text-end">
                                            <small class="text-muted d-block">Total</small>
                                            <h5 class="mb-0 text-primary fw-bold"><?php echo formatRupiah($order['total_bayar']); ?></h5>
                                        </div>
                                    </div>
                                    
                                    <div class="row order-details-row">
                                        <div class="col-8">
                                            <p class="mb-1 small"><i class="bi bi-calendar"></i> 
                                                <?php echo $date_display; ?>
                                            </p>
                                            <p class="mb-1 small"><i class="bi bi-geo-alt"></i> 
                                                <?php echo htmlspecialchars($order['rute_awal']); ?> → <?php echo htmlspecialchars($order['kota_tujuan']); ?>
                                            </p>
                                            <p class="mb-1 small"><i class="bi bi-clock"></i> 
                                                <?php echo $time_display; ?>
                                            </p>
                                            <p class="mb-0 small"><i class="bi bi-person-workspace"></i> 
                                                Kursi: <?php echo htmlspecialchars($order['seats'] ?? 'N/A'); ?>
                                            </p>
                                        </div>
                                        
                                        <div class="col-4 d-flex align-items-end justify-content-end">
                                            <button type="button" 
                                                    onclick="goToConfirmation(<?php echo $order['id_pemesanan']; ?>)" 
                                                    class="btn btn-primary btn-sm w-100">
                                                <i class="bi bi-eye"></i> Lihat E-Ticket
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                            
                            <?php if ($total_pages > 1): ?>
                            <nav class="mt-4">
                                <ul class="pagination justify-content-center">
                                    <li class="page-item <?php echo ($current_page <= 1) ? 'disabled' : ''; ?>">
                                        <a class="page-link" href="?tab=orders&filter=<?php echo $filter; ?>&page=<?php echo $current_page - 1; ?>">Previous</a>
                                    </li>
                                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                    <li class="page-item <?php echo ($current_page === $i) ? 'active' : ''; ?>">
                                        <a class="page-link" href="?tab=orders&filter=<?php echo $filter; ?>&page=<?php echo $i; ?>"><?php echo $i; ?></a>
                                    </li>
                                    <?php endfor; ?>
                                    <li class="page-item <?php echo ($current_page >= $total_pages) ? 'disabled' : ''; ?>">
                                        <a class="page-link" href="?tab=orders&filter=<?php echo $filter; ?>&page=<?php echo $current_page + 1; ?>">Next</a>
                                    </li>
                                </ul>
                            </nav>
                            <?php endif; ?>

                        <?php endif; ?>
                    </div>
                </div>

            <?php elseif ($active_tab === 'help'): ?>
                <div class="card">
                    <div class="card-header bg-white"><h5 class="mb-0"><i class="bi bi-chat-dots"></i> Bantuan & Keluhan</h5></div>
                    <div class="card-body">
                        <div class="card bg-light mb-4">
                            <div class="card-body">
                                <h6 class="mb-3">Ajukan Keluhan Baru</h6>
                                <form method="POST" action="my-account.php?tab=help">
                                    <input type="hidden" name="submit_complaint" value="1">
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Nomor Pesanan (Opsional)</label>
                                        <input type="text" name="order_number" class="form-control" placeholder="Contoh: ID Pemesanan">
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">Deskripsi Keluhan</label>
                                        <textarea name="description" class="form-control" rows="4" placeholder="Jelaskan keluhan Anda..." required></textarea>
                                    </div>
                                    
                                    <button type="submit" class="btn btn-primary">
                                        <i class="bi bi-send"></i> Kirim Keluhan
                                    </button>
                                </form>
                            </div>
                        </div>
                        
                        <h6 class="mb-3">Riwayat Keluhan</h6>
                        <?php if (empty($complaints)): ?>
                            <p class="text-muted">Anda belum memiliki riwayat keluhan.</p>
                        <?php else: ?>
                            <?php foreach ($complaints as $complaint): 
                                $status_class = match ($complaint['status_penanganan']) {
                                    'Diproses' => 'bg-warning text-dark',
                                    'Selesai' => 'bg-success',
                                    default => 'bg-info',
                                };
                                
                                $complaint_data = htmlspecialchars(json_encode([
                                    'id' => $complaint['id_keluhan'],
                                    'deskripsi' => $complaint['deskripsi'],
                                    'status' => $complaint['status_penanganan'],
                                    'solusi' => $complaint['solusi'] ?? 'Belum ada solusi/jawaban dari tim kami.',
                                    'tanggal' => date('d F Y, H:i', strtotime($complaint['tgl_buat'] ?? $complaint['created_at'] ?? 'now')),
                                ]), ENT_QUOTES, 'UTF-8');
                            ?>
                            <div class="card mb-3">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <div>
                                            <h6 class="mb-0">Keluhan #<?php echo htmlspecialchars($complaint['id_keluhan']); ?></h6>
                                            <p class="text-muted small mb-0"><?php echo date('d F Y, H:i', strtotime($complaint['tgl_buat'] ?? $complaint['created_at'] ?? 'now')); ?></p>
                                        </div>
                                        <span class="badge <?php echo $status_class; ?>"><?php echo htmlspecialchars($complaint['status_penanganan']); ?></span>
                                    </div>
                                    
                                    <p class="mb-3 mt-2"><?php echo htmlspecialchars(substr($complaint['deskripsi'], 0, 100)) . (strlen($complaint['deskripsi']) > 100 ? '...' : ''); ?></p>
                                    
                                    <button type="button" class="btn btn-sm btn-outline-primary" 
                                            data-bs-toggle="modal" 
                                            data-bs-target="#complaintDetailModal"
                                            data-complaint='<?php echo $complaint_data; ?>'
                                            onclick="showComplaintDetail(this)">
                                        <i class="bi bi-eye"></i> Detail Laporan
                                    </button>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="modal fade" id="complaintDetailModal" tabindex="-1" aria-labelledby="complaintDetailModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="complaintDetailModalLabel">Detail Keluhan</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h6 id="modal-complaint-id" class="mb-0"></h6>
            <span id="modal-status-badge" class="badge"></span>
        </div>

        <div class="mb-4">
            <small class="text-muted d-block">Tanggal Pengajuan</small>
            <p id="modal-complaint-date" class="fw-bold"></p>
            
            <small class="text-muted d-block mt-2">Deskripsi Keluhan Anda</small>
            <p id="modal-complaint-description" class="p-3 bg-light rounded"></p>
        </div>

        <div class="card border-primary">
            <div class="card-header bg-primary text-white">
                <h6 class="mb-0">Jawaban / Solusi Tim DayTrans</h6>
            </div>
            <div class="card-body">
                <p id="modal-complaint-solusi" class="mb-0"></p>
            </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
      </div>
    </div>
  </div>
</div>
<style>
.nav-link { color: #374151; padding: 0.75rem 1rem; border-radius: 0.375rem; margin-bottom: 0.25rem; transition: all 0.3s; }
.nav-link:hover { background-color: #f3f4f6; color: #2563eb; }
.nav-link.active { background-color: #e5e7eb; color: #2563eb; font-weight: bold; }
.nav-link i { width: 20px; margin-right: 0.5rem; }

.order-card .order-id-badge { font-size: 0.9rem; padding: 0.4em 0.6em; }
.order-card .bus-type-badge { font-size: 0.8rem; padding: 0.3em 0.5em; }
.order-card .small { font-size: 0.85rem; }
.order-card i { margin-right: 0.4rem; width: 15px; }

.order-details-row { margin-bottom: 1rem; }
</style>

<script>
    function showComplaintDetail(button) {
        const complaintData = JSON.parse(button.getAttribute('data-complaint'));
        const modal = document.getElementById('complaintDetailModal');
        
        let badgeClass;
        switch (complaintData.status) {
            case 'Diproses':
                badgeClass = 'bg-warning text-dark';
                break;
            case 'Selesai':
                badgeClass = 'bg-success';
                break;
            default:
                badgeClass = 'bg-info';
        }
        
        document.getElementById('modal-complaint-id').textContent = 'Keluhan #' + complaintData.id;
        document.getElementById('modal-status-badge').className = 'badge ' + badgeClass;
        document.getElementById('modal-status-badge').textContent = complaintData.status;
        
        document.getElementById('modal-complaint-date').textContent = complaintData.tanggal;
        document.getElementById('modal-complaint-description').textContent = complaintData.deskripsi;
        
        document.getElementById('modal-complaint-solusi').textContent = complaintData.solusi;
        
    }

    const globalComplaintsData = <?php echo json_encode($complaints, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
    
    // FUNGSI JAVASCRIPT BARU UNTUK MEMAKSA NAVIGASI KE CONFIRMATION
    function goToConfirmation(orderId) {
        const targetUrl = '<?= BASE_URL ?>Pages/confirmation.php?order_id=' + orderId;
        window.location.href = targetUrl;
    }
</script>

<?php include '../includes/footer.php'; ?>