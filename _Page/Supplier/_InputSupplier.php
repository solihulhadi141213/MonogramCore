<?php
    // Berkas pendukung: validasi input supplier untuk proses tambah dan edit.
    // Pemanggil mengisi $id_supplier (0 saat tambah) agar data sendiri tidak dianggap duplikat.
    if (!function_exists('PesanGagal')) {
        http_response_code(404);
        exit;
    }
    include "_FungsiSupplier.php";
    [$DataInput, $ErrorInput] = PeriksaSupplier($_POST);
    if (!empty($ErrorInput)) {
        PesanGagal(implode('. ', $ErrorInput) . '.');
    }
    if (SupplierSudahAda($Conn, $DataInput, $id_supplier)) {
        PesanGagal('Supplier dengan nama, kontak, dan email tersebut sudah terdaftar.');
    }
?>
