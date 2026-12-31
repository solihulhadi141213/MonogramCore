<?php
    // Validasi izin lalu tampilkan detail mutasi dalam empat segmen
    $KodeIzin = 'Detail Mutasi Kas';
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiMutasiKas.php";
    $DataMutasi = AmbilMutasiWajib($Conn);
    $waktu      = fn($nilai) => Esc(UtcKeLokal($nilai, 'd/m/Y H:i T'));

    // Segmen 1: informasi transaksi
    echo '<h6 class="mb-3"><b>Informasi Transaksi</b></h6>';
    BarisDetail('Kode', Esc($DataMutasi['kode_transaksi']));
    BarisDetail('Kategori', Esc($DataMutasi['kategori_transaksi']));
    BarisDetail('Tanggal', $waktu($DataMutasi['datetime_transaksi']));
    BarisDetail('Nominal', TampilJumlahKas($DataMutasi['jumlah']));
    BarisDetail('Biaya Transfer', TampilJumlahKas($DataMutasi['biaya']));
    BarisDetail('Status', '<span class="badge bg-success">' . Esc($DataMutasi['status']) . '</span>');

    // Segmen 2: seluruh uang keluar dan masuk
    echo '<hr><h6 class="mb-3"><b>Transaksi Kas</b></h6>';
    $stmt = $Conn->prepare("SELECT k.nama_kas, tk.arah_kas, tk.nominal, tk.keterangan FROM transaksi_kas tk JOIN kas k ON k.id_kas = tk.id_kas WHERE tk.id_transaksi = ? ORDER BY tk.id_transaksi_kas ASC");
    $stmt->bind_param("i", $DataMutasi['id_transaksi']);
    $stmt->execute();
    foreach ($stmt->get_result() as $catatan) {
        $arah = '<span class="badge ' . ($catatan['arah_kas'] === 'Masuk' ? 'bg-success' : 'bg-danger') . '">' . Esc($catatan['arah_kas']) . '</span>';
        BarisDetail($catatan['nama_kas'], $arah . ' ' . TampilJumlahKas($catatan['nominal']) . (empty($catatan['keterangan']) ? '' : '<br>' . Esc($catatan['keterangan'])));
    }
    $stmt->close();

    // Segmen 3: informasi pembayaran; saldo awal tidak memiliki pembayaran
    echo '<hr><h6 class="mb-3"><b>Pembayaran</b></h6>';
    BarisDetail('Metode', LabelMetode($DataMutasi['metode']));
    BarisDetail('Nominal', $DataMutasi['nominal_bayar'] === null ? '-' : TampilJumlahKas($DataMutasi['nominal_bayar']));

    // Segmen 4: pencatat dan perubahan terakhir
    echo '<hr><h6 class="mb-3"><b>Metadata</b></h6>';
    BarisDetail('Dibuat Oleh', Esc($DataMutasi['CreateByName']));
    BarisDetail('Dibuat Pada', $waktu($DataMutasi['CreateAt']));
    BarisDetail('Diubah Oleh', empty($DataMutasi['UpdateByName']) ? '-' : Esc($DataMutasi['UpdateByName']));
    BarisDetail('Diubah Pada', $waktu($DataMutasi['UpdateAt']));
?>
