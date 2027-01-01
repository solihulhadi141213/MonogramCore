<?php
    // Validasi sesi, izin, token CSRF, dan input
    $KodeIzin  = 'Tambah Dokumentasi';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiDokumentasi.php";
    include "_InputDokumentasi.php";
    $input = AmbilInputDokumentasi(BAGIAN_DOKUMENTASI);

    // Simpan dokumentasi baru dengan ID dan judul yang belum dipakai
    $id = '';
    UbahDokumentasi(function ($daftar) use ($input, &$id) {
        PeriksaJudul($daftar, $input['Judul']);
        do {
            $id = (string)random_int(100000000, 999999999);
        } while (in_array($id, array_column($daftar, 'id'), true));
        $daftar[] = [
            'id'        => $id,
            'Judul'     => $input['Judul'],
            'Kategori'  => $input['Kategori'],
            'Deskripsi' => $input['Deskripsi'],
            'CreateAt'  => $input['CreateAt'],
            'CreatBy'   => $input['CreatBy'],
            'UpdateAt'  => WaktuDokumentasi(),
            'Content'   => []
        ];
        return $daftar;
    });
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Dokumentasi', 'Tambah Dokumentasi');

    // ID baru diteruskan ke JavaScript untuk membuka halaman kelola isi konten
    PesanBerhasil('NotifikasiTambahDokumentasi', $id);
?>
