<?php
    // Validasi sesi dan izin membuka detail supplier
    $KodeIzin = 'Detail Supplier';
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiSupplier.php";

    // Menghitung total transaksi supplier; $kolom dan $syarat hanya berasal dari kode program
    function TotalTransaksiSupplier($Conn, $id_supplier, $kolom, $syarat) {
        $stmt = $Conn->prepare("SELECT COALESCE(SUM({$kolom}), 0) AS total FROM transaksi WHERE id_supplier = ? " . $syarat);
        $stmt->bind_param("i", $id_supplier);
        $stmt->execute();
        $total = (float)$stmt->get_result()->fetch_assoc()['total'];
        $stmt->close();
        return $total;
    }

    // Susun data; nilai teks diamankan karena langsung ditampilkan sebagai HTML
    header('Content-Type: application/json; charset=utf-8');
    $id_supplier  = is_string($_POST['id_supplier'] ?? null) ? (int)$_POST['id_supplier'] : 0;
    $DataSupplier = AmbilBaris($Conn, 'supplier', 'id_supplier', (string)$id_supplier);
    if (empty($DataSupplier)) {
        echo json_encode(["status" => "Error", "message" => "Data supplier tidak ditemukan."]);
        exit;
    }
    $dataset = ["id_supplier" => $id_supplier];
    foreach (array_keys(KOLOM_SUPPLIER) as $kolom) {
        $dataset[$kolom] = NilaiSupplier($DataSupplier[$kolom]);
    }
    // Rekening diringkas dalam satu baris: bank, nomor, dan nama pemilik
    $dataset['rekening'] = $dataset['rekening_nomor'] === '-' ? '-' : $dataset['rekening_bank'] . ' ' . $dataset['rekening_nomor'] . ($dataset['rekening_an'] === '-' ? '' : ' a.n. ' . $dataset['rekening_an']);
    $total = [
        "jumlah_transaksi"        => TotalTransaksiSupplier($Conn, $id_supplier, 'jumlah', "AND kategori_transaksi = 'Pembelian'"),
        "jumlah_transaksi_kredit" => TotalTransaksiSupplier($Conn, $id_supplier, 'selisih', "AND status = 'Utang'"),
        "jumlah_transaksi_retur"  => TotalTransaksiSupplier($Conn, $id_supplier, 'jumlah', "AND kategori_transaksi = 'Retur Pembelian'")
    ];
    foreach ($total as $kunci => $nilai) {
        $dataset[$kunci] = $nilai;
        $dataset[$kunci . '_format'] = 'Rp ' . number_format($nilai, 0, ',', '.');
    }
    echo json_encode(["status" => "Success", "message" => "Data Ditemukan", "dataset" => $dataset]);
?>
