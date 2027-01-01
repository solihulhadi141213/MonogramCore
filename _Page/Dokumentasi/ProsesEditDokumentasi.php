<?php
    // Validasi sesi, izin, token CSRF, dan input; bagian kosong berarti seluruh data utama
    $KodeIzin  = 'Edit Dokumentasi';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiDokumentasi.php";
    include "_InputDokumentasi.php";
    $input = AmbilInputDokumentasi(BagianDipilih($_POST['bagian'] ?? ''));

    // Perbarui hanya bagian yang dikirim
    UbahDokumentasi(function ($daftar) use ($input) {
        $posisi = PosisiDokumentasi($daftar, $_POST['id'] ?? '');
        if (isset($input['Judul'])) {
            PeriksaJudul($daftar, $input['Judul'], $daftar[$posisi]['id']);
        }
        $daftar[$posisi] = array_merge($daftar[$posisi], $input, ['UpdateAt' => WaktuDokumentasi()]);
        return $daftar;
    });
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Dokumentasi', 'Edit Dokumentasi');
    PesanBerhasil('NotifikasiEditDokumentasi');
?>
