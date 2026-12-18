<?php
// confirmation.php

require_once '../config/config.php';

// Cek apakah ada order_id di URL (dari halaman my-account)
$order_id_from_url = $_GET['order_id'] ?? null;
$booking = null;

// ===================================================================
// 1. LOGIKA PENGAMBILAN DATA (Mengutamakan URL/Riwayat)
// ===================================================================

if ($order_id_from_url) {
    // KASUS 1: Data diambil dari Database (Dari Riwayat Pesanan)
    try {
        // A. Ambil detail Pemesanan, Perjalanan, dan Armada
        $sql = "SELECT 
                    p.id_pemesanan, p.total_bayar, 
                    perj.rute_awal, perj.kota_tujuan, perj.tgl_berangkat, perj.waktu_berangkat, 
                    perj.durasi_menit, /* <-- Kolom durasi_menit harus ada di sini */
                    arm.jenis_kendaraan
                FROM pemesanan p
                JOIN perjalanan perj ON p.id_perjalanan = perj.id_perjalanan
                JOIN armada arm ON perj.id_armada = arm.id_armada
                WHERE p.id_pemesanan = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$order_id_from_url]);
        $order_data = $stmt->fetch(PDO::FETCH_ASSOC);

        // B. Ambil detail Tiket (Penumpang dan Kursi)
        $sql_passengers = "SELECT nama_penumpang AS name, no_telp_penumpang AS phone, no_kursi AS seat 
                           FROM tiket WHERE id_pemesanan = ?";
        $stmt_passengers = $pdo->prepare($sql_passengers);
        $stmt_passengers->execute([$order_id_from_url]);
        $passengers_data = $stmt_passengers->fetchAll(PDO::FETCH_ASSOC);

        if (!$order_data || empty($passengers_data)) {
            throw new Exception("Detail pesanan tidak ditemukan.");
        }

        // Susun ulang data ke format yang dibutuhkan tampilan
        $booking = [
            'journey_details' => $order_data,
            'passengers_data' => $passengers_data,
            'booking_details' => [
                'id_pemesanan'   => $order_data['id_pemesanan'],
                'total_bayar'    => $order_data['total_bayar'],
                'payment_method' => 'Lunas (Riwayat)',
            ]
        ];

    } catch (Exception $e) {
        error_log("Confirmation DB Error (Riwayat): " . $e->getMessage());
        header('Location: my-account.php?tab=orders');
        exit;
    }
    
} elseif (isset($_SESSION['booking_confirmation'])) {
    // KASUS 2: Data ada di Session (Baru Selesai Bayar)
    $booking = $_SESSION['booking_confirmation'];
    unset($_SESSION['booking_confirmation']); 
}


// ===================================================================
// 2. VALIDASI AKHIR DAN INISIALISASI
// ===================================================================
if (!$booking) {
    header('Location: my-account.php?tab=orders');
    exit;
}

// Inisialisasi variabel tampilan
$journey = $booking['journey_details'];
$details = $booking['booking_details'];
$passengers = $booking['passengers_data'];
$bus_type = $journey['jenis_kendaraan'] ?? 'Executive';
$ticket_id = $details['id_pemesanan'];
$payment_method = $details['payment_method'] ?? 'Online Payment';

// --- PERBAIKAN LOGIKA WAKTU KEDATANGAN ---
$duration_minutes = $journey['durasi_menit'] ?? 0;
// Menggunakan waktu keberangkatan dari DB untuk perhitungan timestamp
$departure_datetime = strtotime($journey['tgl_berangkat'] . ' ' . $journey['waktu_berangkat']); 

// Hitung waktu kedatangan (dengan memperhitungkan perubahan hari)
$arrival_datetime = $departure_datetime + ($duration_minutes * 60);

$arrival_time = date('H:i', $arrival_datetime);
$date_arrival = date('d M Y', $arrival_datetime);
// ------------------------------------------

include '../includes/header.php';
?>

<div class="container my-5">
    <div class="text-center mb-5 print-hide"> 
        <div class="mb-4">
            <i class="bi bi-check-circle-fill text-success" style="font-size: 5rem;"></i>
        </div>
        <h2 class="mb-3">E-Ticket Anda</h2>
        <p class="lead text-muted">Berikut adalah detail perjalanan Anda.</p>
    </div>

    <div class="row justify-content-center">
        <div class="col-lg-8 mb-4">
            <div class="card shadow-lg ticket-card">
                
                <div class="card-header bg-white d-flex justify-content-between align-items-center border-bottom border-secondary-subtle">
                    <h5 class="mb-0 text-muted"><i class="bi bi-ticket-perforated-fill text-primary"></i> E-Ticket Perjalanan</h5>
                    <h5 class="mb-0 text-primary fw-bold"><i class="bi bi-bus-front"></i> DayTrans</h5>
                </div>
                
                <div class="card-body p-4">
                    
                    <div class="row mb-4 pb-3 border-bottom">
                        
                        <div class="col-md-4 mb-3 mb-md-0">
                            <small class="text-muted d-block">Nomor Pesanan</small>
                            <h5 class="mb-0"><?php echo $ticket_id; ?></h5>
                        </div>
                        
                        <div class="col-md-4 mb-3 mb-md-0 text-md-center">
                            <small class="text-muted d-block">Metode Pembayaran</small>
                            <h5 class="mb-0 fw-bold"><?php echo htmlspecialchars($payment_method); ?></h5>
                        </div>

                        <div class="col-md-4 mb-3 mb-md-0 text-md-end">
                            <small class="text-muted d-block">Status</small>
                            <span class="badge bg-success">Lunas</span>
                        </div>
                    </div>

                    <div class="journey-details bg-white py-3 mb-4 print-hide">
                        <div class="row text-center">
                            <div class="col-5 text-start">
                                <small class="text-muted d-block fw-bold">Keberangkatan</small>
                                <h4 class="mb-0 text-dark fw-bold"><?php echo htmlspecialchars($journey['rute_awal']); ?></h4>
                                <small class="text-muted"><?php echo date('d M Y', strtotime($journey['tgl_berangkat'])); ?> | <?php echo date('H:i', strtotime($journey['waktu_berangkat'])); ?></small>
                            </div>

                            <div class="col-2 d-flex align-items-center justify-content-center">
                                <i class="bi bi-arrow-right-circle-fill text-primary" style="font-size: 1.5rem;"></i>
                            </div>

                            <div class="col-5 text-end">
                                <small class="text-muted d-block fw-bold">Tujuan</small>
                                <h4 class="mb-0 text-dark fw-bold"><?php echo htmlspecialchars($journey['kota_tujuan']); ?></h4>
                                <small class="text-muted"><?php echo $date_arrival; ?> | <?php echo $arrival_time; ?></small> </div>
                        </div>
                    </div>
                    
                    <div class="journey-details bg-white py-3 mb-4 print-only print-flex-route">
                        <div class="text-start print-route-item">
                            <small class="text-muted d-block fw-bold small">Keberangkatan</small>
                            <h4 class="mb-0 text-dark fw-bold print-h4-size"><?php echo htmlspecialchars($journey['rute_awal']); ?></h4>
                            <small class="text-muted print-small-size"><?php echo date('d M Y', strtotime($journey['tgl_berangkat'])); ?> | <?php echo date('H:i', strtotime($journey['waktu_berangkat'])); ?></small>
                        </div>

                        <div class="mx-3 panah print-route-arrow">
                            <i class="bi bi-arrow-right-circle-fill text-primary" style="font-size: 1.5rem;"></i>
                        </div>

                        <div class="text-end print-route-item">
                            <small class="text-muted d-block fw-bold small">Tujuan</small>
                            <h4 class="mb-0 text-dark fw-bold print-h4-size"><?php echo htmlspecialchars($journey['kota_tujuan']); ?></h4>
                            <small class="text-muted print-small-size"><?php echo $date_arrival; ?> | <?php echo $arrival_time; ?></small> </div>
                    </div>
                    
                    <hr class="my-3">

                    <div class="row mb-4 print-flex-details">
                        <div class="col-md-4 print-detail-item">
                            <small class="text-muted d-block small">Tipe Bus</small>
                            <p class="fw-bold mb-0 print-p-size"><?php echo htmlspecialchars($bus_type); ?></p>
                        </div>
                        <div class="col-md-4 print-detail-item">
                            <small class="text-muted d-block small">Nomor Kursi</small>
                            <p class="fw-bold mb-0 print-p-size"><?php echo implode(', ', array_column($passengers, 'seat')); ?></p>
                        </div>
                        <div class="col-md-4 print-detail-item text-md-end">
                            <small class="text-muted d-block small">Total Pembayaran</small>
                            <h5 class="fw-bold text-primary mb-0 print-h5-size"><?php echo formatRupiah($details['total_bayar']); ?></h5>
                        </div>
                    </div>
                    
                    <hr class="my-3">

                    <h5 class="mb-3">Detail Penumpang</h5>
                    <?php foreach ($passengers as $passenger): ?>
                    <div class="passenger-info border rounded p-3 mb-3 print-flex-passenger">
                        <div class="row g-2 w-100">
                            <div class="col-md-3 print-passenger-item">
                                <small class="text-muted d-block small">Nama Penumpang</small>
                                <p class="mb-0 fw-bold print-p-size"><?php echo htmlspecialchars($passenger['name']); ?></p>
                            </div>
                            <div class="col-md-3 print-passenger-item">
                                <small class="text-muted d-block small">No. Telepon</small>
                                <p class="mb-0 print-p-size"><?php echo htmlspecialchars($passenger['phone']); ?></p>
                            </div>
                            <div class="col-md-2 print-passenger-item">
                                <small class="text-muted d-block small">Kursi</small>
                                <p class="fw-bold mb-0 text-primary print-p-size"><?php echo htmlspecialchars($passenger['seat']); ?></p>
                            </div>
                            <div class="col-md-4 print-passenger-item text-md-end">
                                <small class="text-muted d-block small">Status</small>
                                <span class="badge bg-success print-badge-size">Lunas</span>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>

                    <div class="mt-4 pt-3 border-top print-hide">
                        <div class="d-flex justify-content-between align-items-center">
                            <div class="d-grid gap-2 d-md-flex">
                                <button onclick="window.print()" class="btn btn-primary btn-sm">
                                    <i class="bi bi-printer"></i> Cetak Tiket
                                </button>
                                <a href="<?= BASE_URL ?>index.php" class="btn btn-outline-secondary btn-sm">
                                    <i class="bi bi-house"></i> Kembali
                                </a>
                            </div>

                            <p class="mb-0 text-muted small fw-bold">
                                <i class="bi bi-bus-front"></i> DayTrans
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    /* ======================================================= */
    /* STYLING UMUM */
    /* ======================================================= */
    body { background-color: #f8f9fa; }
    .ticket-card { border: none; border-radius: 0.5rem; }
    .passenger-info { background-color: #f8f9fa; }
    .journey-details h4 { font-size: 1.5rem; }
    
    /* Default tampilan di layar: Tampilkan WEB, Sembunyikan CETAK */
    .print-only { display: none; }
    .print-hide { display: block; }


    /* ======================================================= */
    /* ATURAN CETAK (MEDIA PRINT) - Final dan Paling Stabil */
    /* ======================================================= */
    @media print {
        /* FONT SIZES RINGKAS */
        .print-h4-size { font-size: 1.2rem !important; }
        .print-h5-size { font-size: 1rem !important; }
        .print-p-size, .print-small-size { font-size: 0.75rem !important; }
        .print-badge-size { font-size: 0.6rem !important; }

        /* HIDE: Sembunyikan elemen WEB */
        .print-hide, 
        body > nav, /* Sembunyikan Navbar */
        footer, footer *, /* Sembunyikan Footer Aplikasi */
        .text-center.mb-5 /* Sembunyikan pesan sukses di atas tiket */
        { 
            display: none !important; 
        }

        /* KHUSUS: Sembunyikan Tombol dan Link Aksi di Dalam Tiket */
        .d-grid, 
        .d-md-flex, 
        button, 
        a.btn {
             display: none !important;
        }

        /* SHOW: Tampilkan elemen CETAK */
        .print-only { 
            display: block !important; 
        }
        
        /* 1. KELOMPOK RUTE: BUAT SEJAJAR (MEMAKSA flex) */
        .print-flex-route {
            display: flex !important;
            align-items: center;
            justify-content: space-between;
            width: 100%;
            margin: 0 !important;
            padding: 0 !important;
        }
        .print-flex-route > div {
            max-width: none !important;
            width: 33.33%;
            padding: 0 10px;
        }
        .print-route-item {
            text-align: left !important;
        }
        .print-route-item:last-child {
            text-align: right !important;
        }
        .print-route-arrow {
             text-align: center !important;
             width: 10%;
        }


        /* Layout Flexing untuk Cetak (Tambahan untuk memastikan kerapihan) */
        .print-flex-details { display: flex !important; justify-content: space-between; margin-bottom: 5px !important; }
        .print-detail-item { flex: 1; max-width: none !important; padding: 0 10px; text-align: left !important; }
        .print-detail-item:last-child { text-align: right !important; }

        .print-flex-passenger { display: flex !important; align-items: center; border: 1px solid #ddd !important; padding: 8px !important; margin-bottom: 5px !important; }
        .print-flex-passenger .row { margin: 0 !important; width: 100%; }
        .card-body, .card-header { padding: 10px 15px !important; }
        
        /* ATURAN UMUM TIKET */
        .row.justify-content-center > .col-lg-8 {
            width: 100% !important;
            flex: 0 0 100%;
            max-width: 100%;
            padding: 0;
            margin: 0;
        }
        .ticket-card {
            box-shadow: none !important;
            border: none !important;
            margin: 0 !important;
            padding: 0 !important;
            width: 100%;
        }

        /* Reset body untuk cetak */
        body {
            background-color: #fff !important;
            margin: 0 !important;
            padding: 0 !important;
        }
    }
</style>

<script>
    // Fungsi lama yang tidak digunakan di alur database baru ini dihilangkan
</script>

<?php include '../includes/footer.php'; ?>