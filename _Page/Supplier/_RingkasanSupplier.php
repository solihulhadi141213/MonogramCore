<?php
    // Berkas pendukung: ringkasan supplier untuk modal detail dan konfirmasi hapus.
    if (empty($DataSupplier)) {
        http_response_code(404);
        exit;
    }
    include "_FungsiSupplier.php";
    foreach (KOLOM_SUPPLIER as $kolom => [$label, $maksimal]) {
        BarisDetail($label, NilaiSupplier($DataSupplier[$kolom]));
    }
?>
