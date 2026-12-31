<?php
    session_start();
    include "../../_Config/Connection.php";
    include "../../_Config/GlobalFunction.php";

    $SessionIdAkses = $_SESSION["id_akses"] ?? "";
    $SessionLoginToken = $_SESSION["login_token"] ?? "";

    if (!empty($SessionIdAkses) && !empty($SessionLoginToken)) {
        $stmt = $Conn->prepare("DELETE FROM akses_login WHERE id_akses = ? AND token = ?");
        if ($stmt !== false) {
            $stmt->bind_param("is", $SessionIdAkses, $SessionLoginToken);
            $stmt->execute();
            $SesiDihapus = $stmt->affected_rows > 0;
            $stmt->close();

            // Dicatat hanya jika sesinya masih berlaku, sehingga membuka ulang halaman ini tidak menambah log
            if ($SesiDihapus) {
                addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Akses', 'Logout');
            }
        }
    }

    session_unset();
    session_destroy();
    header('Location:../../Login.php');
    exit;
?>
