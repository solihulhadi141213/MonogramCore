<?php
    // Baris berikutnya untuk satu tab riwayat
    include "_MuatRiwayat.php";
    KirimRincianLaporan($Conn, TabRiwayat($Riwayat, $NamaTab), $SessionIdAkses);
?>
