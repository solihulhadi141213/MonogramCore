<?php
    // Validasi sesi, izin, token CSRF, dan file sebelum membaca data
    $KodeIzin  = 'Edit Stok Opname';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    include "../Barang/_FungsiBarang.php";
    include "../Barang/_FungsiExcel.php";
    include "_FungsiStokOpname.php";
    $DataSesi = AmbilSesiWajib($Conn);
    WajibSesiBerjalan($DataSesi);
    $id_stok_opename = (int)$DataSesi['id_stok_opename'];
    $sheet = BukaFileImport('file_hitung', 'Hasil Hitung');

    // Pastikan judul kolom tetap sama dengan template
    foreach (KOLOM_IMPORT_HITUNG as $i => $judul) {
        if (strcasecmp(TeksSel(NilaiSel($sheet, $i + 1, 1)), $judul) !== 0) {
            PesanGagal('Judul kolom tidak sesuai. Unduh template terbaru dan jangan mengubah nama atau urutan kolom.');
        }
    }

    // Simpan baris yang valid dalam satu transaksi; baris bermasalah dilewati dan dicatat
    $JumlahSimpan = 0;
    $Catatan      = [];
    $SudahDibaca  = [];
    try {
        // Sesi dikunci selama import agar penghitungan lain menunggu
        $Conn->begin_transaction();
        JalankanQuery($Conn, "SELECT 1 FROM stok_opename WHERE id_stok_opename = ? FOR UPDATE", [$id_stok_opename]);
        for ($baris = 2, $akhir = $sheet->getHighestDataRow(); $baris <= $akhir; $baris++) {
            $kode       = TeksSel(NilaiSel($sheet, 1, $baris));
            $IsiStok    = NilaiSel($sheet, 4, $baris);
            $keterangan = TeksSel(NilaiSel($sheet, 5, $baris));

            // Stock akhir yang kosong berarti barang belum dihitung
            if (TeksSel($IsiStok) === '') {
                if ($keterangan !== '') {
                    $Catatan[$baris] = 'Stock akhir kosong';
                }
                continue;
            }
            $barang = $kode === '' ? null : AmbilBaris($Conn, 'barang', 'kode_barang', $kode);
            if (empty($barang)) {
                $Catatan[$baris] = $kode === '' ? 'Kode barang kosong' : 'Kode barang ' . mb_strimwidth($kode, 0, 53, '...', 'UTF-8') . ' tidak terdaftar';
                continue;
            }
            $id_barang = (int)$barang['id_barang'];
            if (isset($SudahDibaca[$id_barang])) {
                $Catatan[$baris] = 'Kode barang ' . $kode . ' sudah ada pada baris ' . $SudahDibaca[$id_barang];
                continue;
            }
            $SudahDibaca[$id_barang] = $baris;
            $stok_akhir = DesimalSel($IsiStok);
            if ($stok_akhir === null) {
                $Catatan[$baris] = 'Stock akhir harus angka 0 atau lebih, maksimal dua angka desimal';
                continue;
            }
            if (mb_strlen($keterangan, 'UTF-8') > 250 || strpbrk($keterangan, '<>"') !== false) {
                $Catatan[$baris] = 'Keterangan maksimal 250 karakter tanpa < > "';
                continue;
            }

            // Perhitungan dan penyimpanan memakai aturan yang sama dengan form
            [$barang, $lama] = KunciRincian($Conn, $id_stok_opename, $id_barang);
            $gagal = SimpanHasilHitung($Conn, $id_stok_opename, $id_barang, $barang, $lama, $stok_akhir, $keterangan === '' ? null : $keterangan);
            if ($gagal !== '') {
                $Catatan[$baris] = rtrim($gagal, '.');
                continue;
            }
            $JumlahSimpan++;
        }
        $Conn->commit();
    } catch (Throwable $e) {
        $Conn->rollback();
        PesanErrorServer('Import hasil hitung', $e);
    }

    // Tampilkan hasil import beserta baris yang perlu diperbaiki
    if ($JumlahSimpan > 0) {
        addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Stok Opname', 'Import Hasil Hitung Stok Opname');
    }
    TampilHasilImport($JumlahSimpan, 'hasil hitung', $Catatan);
?>
