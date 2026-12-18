<?php
require_once '../config/config.php';

$id_perjalanan = $_GET['id_perjalanan'] ?? null;
if (!is_numeric($id_perjalanan)) {
    header('Location: index.php');
    exit();
}

$search_params = $_SESSION['search_params'] ?? [];
$passengers = $search_params['passengers'] ?? 1;

try {
    $sql_journey = "SELECT 
                        perj.id_perjalanan, perj.rute_awal, perj.kota_tujuan, perj.tgl_berangkat, 
                        perj.waktu_berangkat, perj.harga, perj.durasi_menit,
                        arm.jenis_kendaraan, arm.kapasitas_kursi
                    FROM perjalanan AS perj
                    JOIN armada AS arm ON perj.id_armada = arm.id_armada
                    WHERE perj.id_perjalanan = ?";
    $stmt_journey = $pdo->prepare($sql_journey);
    $stmt_journey->execute([$id_perjalanan]);
    $journey = $stmt_journey->fetch();

    if (!$journey) {
        header('Location: index.php');
        exit();
    }

    $sql_booked = "SELECT t.no_kursi FROM tiket t 
                   JOIN pemesanan p ON t.id_pemesanan = p.id_pemesanan 
                   WHERE p.id_perjalanan = ? AND p.status_pemesanan IN ('Pending', 'Confirmed')";
    $stmt_booked = $pdo->prepare($sql_booked);
    $stmt_booked->execute([$id_perjalanan]);
    $booked_seats = $stmt_booked->fetchAll(PDO::FETCH_COLUMN);

} catch (PDOException $e) {
    die("Error: Tidak dapat mengambil data perjalanan. " . $e->getMessage());
}

include '../includes/header.php';
?>

<div class="container my-5">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?= BASE_URL ?>index.php">Beranda</a></li>
            <li class="breadcrumb-item"><a href="<?= BASE_URL ?>Pages/search.php?<?php echo http_build_query($search_params); ?>">Hasil Pencarian</a></li>
            <li class="breadcrumb-item active">Pilih Kursi</li>
        </ol>
    </nav>

    <h2 class="mb-4">Pilih Kursi dan Isi Data Penumpang</h2>

    <div class="row">
        <div class="col-lg-8 mb-4">
            <div class="card">
                <div class="card-header bg-white">
                    <h5 class="mb-0"><i class="bi bi-grid-3x3"></i> Denah Bus - <?php echo htmlspecialchars($journey['jenis_kendaraan']); ?></h5>
                </div>
                <div class="card-body">
                    <div class="d-flex gap-4 mb-4 flex-wrap">
                        <div class="d-flex align-items-center"><div class="seat-legend available"></div><small class="ms-2">Tersedia</small></div>
                        <div class="d-flex align-items-center"><div class="seat-legend selected"></div><small class="ms-2">Dipilih</small></div>
                        <div class="d-flex align-items-center"><div class="seat-legend occupied"></div><small class="ms-2">Terisi</small></div>
                    </div>

                    <div class="bus-layout">
                        <div class="text-center mb-3"><div class="driver-seat"><i class="bi bi-steering-wheel"></i> Supir</div></div>
                        
                        <div class="seats-grid">
                            <?php
                            $kapasitas_total = $journey['kapasitas_kursi'];
                            $kolom_per_baris = 4;
                            $gang_setelah_kolom = 2;
                            $label_baris = range('A', 'Z');
                            
                            $kursi_dibuat = 0;
                            $index_baris = 0;

                            while ($kursi_dibuat < $kapasitas_total) {
                                echo '<div class="seat-row">';
                                for ($k = 1; $k <= $kolom_per_baris; $k++) {

                                    if ($k == $gang_setelah_kolom + 1) {
                                        echo '<div class="aisle"></div>';
                                    }

                                    if ($kursi_dibuat < $kapasitas_total) {
                                        $nomor_kursi = $label_baris[$index_baris] . $k;
                                        $isOccupied = in_array($nomor_kursi, $booked_seats);
                                        
                                        echo '<div class="seat ' . ($isOccupied ? 'occupied' : 'available') . '" data-seat="' . $nomor_kursi . '">';
                                        echo '<i class="bi bi-square"></i>';
                                        echo '<small class="seat-number">' . $nomor_kursi . '</small>';
                                        echo '</div>';
    
                                        $kursi_dibuat++;
                                    } else {
                                        echo '<div class="seat-placeholder"></div>';
                                    }
                                }
                                echo '</div>';
                                $index_baris++;
                            }
                            ?>
                        </div>
                        </div>
                    <div class="mt-3 text-muted"><small><i class="bi bi-info-circle"></i> Pilih <?php echo $passengers; ?> kursi untuk melanjutkan</small></div>
                </div>
            </div>

            <div class="card mt-4">
                <div class="card-header bg-white"><h5 class="mb-0"><i class="bi bi-person"></i> Data Penumpang</h5></div>
                <div class="card-body">
                    <form id="passengerForm" action="<?= BASE_URL ?>Pages/payment.php" method="POST">
                        <input type="hidden" name="id_perjalanan" value="<?php echo $id_perjalanan; ?>">
                        <input type="hidden" name="passengers" value="<?php echo $passengers; ?>">
                        <input type="hidden" name="selected_seats" id="selectedSeatsInput" value="">
                        <div id="passengerForms"></div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card sticky-top" style="top: 200px; z-index: 10;"> 
                <div class="card-header bg-primary text-white"><h5 class="mb-0">Ringkasan Pemesanan</h5></div>
                <div class="card-body">
                    <div class="mb-3"><small class="text-muted">Rute</small><p class="mb-0 fw-bold"><?php echo htmlspecialchars($journey['rute_awal']); ?> → <?php echo htmlspecialchars($journey['kota_tujuan']); ?></p></div>
                    <div class="mb-3"><small class="text-muted">Tanggal</small><p class="mb-0"><?php echo date('d M Y', strtotime($journey['tgl_berangkat'])); ?></p></div>
                    <div class="mb-3"><small class="text-muted">Waktu Keberangkatan</small><p class="mb-0"><?php echo date('H:i', strtotime($journey['waktu_berangkat'])); ?></p></div>
                    <div class="mb-3"><small class="text-muted">Tipe Bus</small><p class="mb-0"><?php echo htmlspecialchars($journey['jenis_kendaraan']); ?></p></div>
                    <hr>
                    <div class="mb-3"><small class="text-muted">Kursi Dipilih</small><p class="mb-0" id="selectedSeatsDisplay">-</p></div>
                    <div class="mb-3"><small class="text-muted">Jumlah Penumpang</small><p class="mb-0"><span id="selectedCount">0</span> / <?php echo $passengers; ?> orang</p></div>
                    <hr>
                    <div class="mb-3"><div class="d-flex justify-content-between"><span>Harga per kursi</span><span><?php echo formatRupiah($journey['harga']); ?></span></div></div>
                    <div class="mb-3"><div class="d-flex justify-content-between fw-bold"><span>Total</span><span class="text-primary" id="totalPrice"><?php echo formatRupiah(0); ?></span></div></div>
                    <button type="submit" form="passengerForm" id="continueBtn" class="btn btn-primary w-100" disabled><i class="bi bi-arrow-right-circle"></i> Lanjut ke Pembayaran</button>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    .seat-placeholder { width: 50px; height: 50px; }
    .seat-legend { width: 30px; height: 30px; border-radius: 4px; border: 2px solid #ddd; }
    .seat-legend.available { background-color: #fff; border-color: #2563eb; }
    .seat-legend.selected { background-color: #2563eb; border-color: #2563eb; }
    .seat-legend.occupied { background-color: #e5e7eb; border-color: #9ca3af; }
    .driver-seat { display: inline-block; padding: 10px 20px; background-color: #f3f4f6; border-radius: 8px; border: 2px solid #d1d5db; }
    .bus-layout { max-width: 400px; margin: 0 auto; padding: 20px; background: #f8f9fa; border-radius: 20px; border: 3px solid #dee2e6; }
    .seats-grid { display: flex; flex-direction: column; gap: 10px; }
    .seat-row { display: flex; gap: 10px; justify-content: center; align-items: center; }
    .seat { width: 50px; height: 50px; display: flex; flex-direction: column; align-items: center; justify-content: center; border-radius: 8px; cursor: pointer; transition: all 0.3s; border: 2px solid; }
    .seat.available { background-color: #fff; border-color: #2563eb; color: #2563eb; }
    .seat.available:hover { background-color: #dbeafe; transform: scale(1.05); }
    .seat.selected { background-color: #2563eb; border-color: #1e40af; color: #fff; transform: scale(1.05); }
    .seat.occupied { background-color: #e5e7eb; border-color: #9ca3af; color: #6b7280; cursor: not-allowed; }
    .seat i { font-size: 1.2rem; }
    .seat-number { font-size: 0.7rem; font-weight: bold; }
    .aisle { width: 30px; }
</style>

<script>
    const maxPassengers = <?php echo $passengers; ?>;
    const pricePerSeat = <?php echo $journey['harga']; ?>;
    const selectedSeats = [];

    document.querySelectorAll('.seat.available').forEach(seat => {
        seat.addEventListener('click', function() {
            const seatNumber = this.dataset.seat;
            
            if (this.classList.contains('selected')) {
                this.classList.remove('selected');
                const index = selectedSeats.indexOf(seatNumber);
                if (index > -1) selectedSeats.splice(index, 1);
            } else {
                if (selectedSeats.length < maxPassengers) {
                    this.classList.add('selected');
                    selectedSeats.push(seatNumber);
                } else {
                    alert('Anda hanya bisa memilih ' + maxPassengers + ' kursi.');
                }
            }
            updateSummary();
        });
    });

    function updateSummary() {
        const count = selectedSeats.length;
        const total = count * pricePerSeat;
        
        document.getElementById('selectedCount').textContent = count;
        document.getElementById('selectedSeatsDisplay').textContent = count > 0 ? selectedSeats.join(', ') : '-';
        document.getElementById('totalPrice').textContent = 'Rp ' + total.toLocaleString('id-ID');
        document.getElementById('selectedSeatsInput').value = selectedSeats.join(',');
        
        const formsContainer = document.getElementById('passengerForms');
        formsContainer.innerHTML = '';
        
        if (count > 0) {
            selectedSeats.forEach((seat, index) => {
               const formHtml = `
                    <div class="mb-4 p-3 border rounded">
                        <h6 class="mb-3">Penumpang ${index + 1} - Kursi ${seat}</h6>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Nama Lengkap</label>
                                <input type="text" class="form-control" name="passenger_name[]" required placeholder="Sesuai KTP/Identitas">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">No. Telepon</label>
                                <input type="tel" class="form-control" name="passenger_phone[]" required placeholder="Contoh: 08123456789">
                            </div>
                        </div>
                    </div>`;
                formsContainer.innerHTML += formHtml;
            });
        }
        
        document.getElementById('continueBtn').disabled = count !== maxPassengers;
    }
</script>

<?php include '../includes/footer.php'; ?>