<?php
    // Modal hanya disiapkan untuk pengguna yang boleh membuka halaman ini
    if (IjinAksesSaya($Conn, $SessionIdAkses, 'Log Aktivitas') === 'Ada') {
        $MilikLog     = null;
        $UrlExportLog = '_Page/Aktivitas/ProsesExportAktivitas.php';
        include "_Page/Aktivitas/_ModalAktivitas.php";
    }
?>
