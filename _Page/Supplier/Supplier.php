<?php
    $IjinAksesSaya = IjinAksesSaya($Conn, $SessionIdAkses, 'Daftar Supplier');
    if ($IjinAksesSaya !== "Ada") {
        include "_Page/Error/NoAccess.php";
    } else {
        $Sub = $_GET['Sub'] ?? "";
        if ($Sub === "DetailSupplier") {
            include "_Page/Supplier/DetailSupplier.php";
        } elseif ($Sub === "Import") {
            include "_Page/Supplier/ImportSupplier.php";
        } else {
            include "_Page/Supplier/SupplierHome.php";
        }
    }
?>
