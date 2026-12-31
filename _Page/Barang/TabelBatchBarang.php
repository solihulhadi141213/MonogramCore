<?php
    // Menampilkan daftar kode batch sebuah barang, 10 data per halaman
    $KodeIzin = 'Daftar Kode Batch';
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiBarang.php";
    $DataBarang = AmbilDataWajib($Conn, 'barang', 'id_barang', 'Barang');
    $id_barang  = (int)$DataBarang['id_barang'];
    $batas      = 10;

    // Hitung jumlah data dan total qty batch yang masih terdaftar
    $stmt = $Conn->prepare("SELECT COUNT(*) AS jumlah, COALESCE(SUM(IF(status = 'Terdaftar', qty_batch, 0)), 0) AS qty FROM barang_bacth WHERE id_barang = ?");
    $stmt->bind_param("i", $id_barang);
    $stmt->execute();
    $ringkasan = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    $jumlahHalaman = max(1, (int)ceil($ringkasan['jumlah'] / $batas));
    $page          = is_scalar($_POST['page'] ?? null) ? min($jumlahHalaman, max(1, (int)$_POST['page'])) : 1;
    $posisi        = ($page - 1) * $batas;

    // Ambil batch pada halaman aktif, yang paling cepat kedaluwarsa didahulukan
    $stmt = $Conn->prepare("SELECT no_batch, qty_batch, expired_date, reminder_date, status FROM barang_bacth WHERE id_barang = ? ORDER BY expired_date ASC, id_barang_bacth ASC LIMIT ?, ?");
    $stmt->bind_param("iii", $id_barang, $posisi, $batas);
    $stmt->execute();
    $daftar = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $satuan = Esc($DataBarang['satuan_barang']);
    BarisDetail('Barang', Esc($DataBarang['kode_barang'] . ' - ' . $DataBarang['nama_barang']));
    BarisDetail('Stok', FormatAngka($DataBarang['stok_barang']) . ' ' . $satuan);
    BarisDetail('Batch Terdaftar', FormatAngka($ringkasan['qty']) . ' ' . $satuan);
?>
<div class="table-responsive">
    <table class="table table-hover align-middle">
        <thead>
            <tr>
                <td align="center"><b>No</b></td>
                <td align="left"><b>No Batch</b></td>
                <td align="right"><b>QTY</b></td>
                <td align="left"><b>Expired Date</b></td>
                <td align="left"><b>Reminder Date</b></td>
                <td align="left"><b>Status</b></td>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($daftar)) { ?>
                <tr><td colspan="6" class="text-center"><span class="text-danger">Belum ada kode batch untuk barang ini</span></td></tr>
            <?php } ?>
            <?php foreach ($daftar as $i => $batch) { ?>
                <tr>
                    <td align="center"><?php echo $posisi + $i + 1; ?></td>
                    <td align="left"><?php echo Esc($batch['no_batch']); ?></td>
                    <td align="right"><?php echo FormatAngka($batch['qty_batch']); ?></td>
                    <td align="left"><?php echo TampilTanggal($batch['expired_date']) . LabelKedaluwarsa($batch); ?></td>
                    <td align="left"><?php echo TampilTanggal($batch['reminder_date']); ?></td>
                    <td align="left"><?php echo Esc($batch['status']); ?></td>
                </tr>
            <?php } ?>
        </tbody>
    </table>
</div>
<div class="row">
    <div class="col-6">
        <small>Page <?php echo $page . ' Of ' . $jumlahHalaman; ?></small>
    </div>
    <div class="col-6 text-end">
        <button type="button" class="btn btn-md btn-info btn-floating halaman-batch" data-id="<?php echo $id_barang; ?>" data-page="<?php echo $page - 1; ?>" title="Halaman Sebelumnya"<?php echo $page <= 1 ? ' disabled' : ''; ?>>
            <i class="bi bi-chevron-left"></i>
        </button>
        <button type="button" class="btn btn-md btn-info btn-floating halaman-batch" data-id="<?php echo $id_barang; ?>" data-page="<?php echo $page + 1; ?>" title="Halaman Berikutnya"<?php echo $page >= $jumlahHalaman ? ' disabled' : ''; ?>>
            <i class="bi bi-chevron-right"></i>
        </button>
    </div>
</div>
