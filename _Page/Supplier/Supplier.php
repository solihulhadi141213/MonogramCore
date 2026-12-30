<?php
    // Periksa izin membuka daftar atau detail supplier
    $SubDetail = ($_GET['Sub'] ?? '') === 'DetailSupplier';
    if (IjinAksesSaya($Conn, $SessionIdAkses, 'Daftar Supplier') !== 'Ada' || ($SubDetail && IjinAksesSaya($Conn, $SessionIdAkses, 'Detail Supplier') !== 'Ada')) {
        include "_Page/Error/NoAccess.php";
    } elseif ($SubDetail) {
        include "_Page/Supplier/DetailSupplier.php";
    } else {
        include "_Page/Supplier/SupplierHome.php";
    }
?>
