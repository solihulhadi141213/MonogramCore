<?php
    // Validasi sesi, izin, token CSRF, dan file sebelum membaca data
    $KodeIzin  = 'Import Kode Batch';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    include "../Barang/_FungsiBarang.php";
    include "../Barang/_FungsiExcel.php";
    include "_FungsiKodeBatch.php";
    include "_KolomImport.php";
    $sheet = BukaFileImport('file_batch', 'Data Kode Batch');

    // Pastikan judul kolom tetap sama dengan template
    $nomor = 1;
    foreach (KOLOM_IMPORT_BATCH as [$judul]) {
        if (strcasecmp(TeksSel(NilaiSel($sheet, $nomor++, 1)), $judul) !== 0) {
            PesanGagal('Judul kolom tidak sesuai. Unduh template terbaru dan jangan mengubah nama atau urutan kolom.');
        }
    }

    // Simpan baris yang valid dalam satu transaksi; baris bermasalah dilewati dan dicatat
    $JumlahSimpan = 0;
    $Catatan      = [];
    $BarangImport = [];
    try {
        $Conn->begin_transaction();
        $cekBatch = $Conn->prepare("SELECT 1 FROM barang_bacth WHERE id_barang = ? AND no_batch = ? LIMIT 1");
        $simpan   = $Conn->prepare("INSERT INTO barang_bacth (id_barang, no_batch, expired_date, qty_batch, reminder_date, status) VALUES (?, ?, ?, ?, ?, ?)");
        for ($baris = 2, $akhir = $sheet->getHighestDataRow(); $baris <= $akhir; $baris++) {
            $isi   = [];
            $nomor = 1;
            foreach (KOLOM_IMPORT_BATCH as $nama => $kolom) {
                $isi[$nama] = NilaiSel($sheet, $nomor++, $baris);
            }
            if (implode('', array_map('TeksSel', $isi)) === '') {
                continue;
            }
            $error = [];

            // Barang dicari dari kodenya
            $kode      = TeksSel($isi['kode_barang']);
            $barang    = $kode === '' ? null : AmbilBaris($Conn, 'barang', 'kode_barang', $kode);
            $id_barang = (int)($barang['id_barang'] ?? 0);
            if ($id_barang === 0) {
                $error[] = $kode === '' ? 'Kode barang kosong' : 'Kode barang ' . mb_strimwidth($kode, 0, 53, '...', 'UTF-8') . ' tidak terdaftar';
            }

            // Periksa nomor batch, tanggal, qty, dan status
            $no_batch = TeksSel($isi['no_batch']);
            if ($no_batch === '' || mb_strlen($no_batch, 'UTF-8') > 50 || strpbrk($no_batch, '<>"') !== false) {
                $error[] = 'No batch wajib diisi, maksimal 50 karakter tanpa < > "';
            }
            $expired_date  = TanggalSel($isi['expired_date']);
            $reminder_date = TanggalSel($isi['reminder_date']);
            if ($expired_date === null) {
                $error[] = 'Expired date kosong atau tidak valid';
            }
            if ($reminder_date === null) {
                $error[] = 'Reminder date kosong atau tidak valid';
            }
            if ($expired_date !== null && $reminder_date !== null && $reminder_date > $expired_date) {
                $error[] = 'Reminder date melewati expired date';
            }
            $qty_batch = DesimalSel($isi['qty_batch']);
            if ($qty_batch === null || $qty_batch <= 0) {
                $error[] = 'QTY harus angka lebih dari nol, maksimal dua angka desimal';
            }
            $status = ucfirst(strtolower(TeksSel($isi['status'])));
            if (!in_array($status, STATUS_BATCH, true)) {
                $error[] = 'Status harus salah satu dari ' . implode(', ', STATUS_BATCH);
            }

            // Nomor kembar di dalam file ikut terdeteksi karena baris sebelumnya sudah tersimpan
            if (empty($error)) {
                $cekBatch->bind_param("is", $id_barang, $no_batch);
                $cekBatch->execute();
                if ($cekBatch->get_result()->num_rows > 0) {
                    $error[] = 'No batch ' . $no_batch . ' sudah terdaftar pada barang ' . $kode;
                }
            }
            if (!empty($error)) {
                $Catatan[$baris] = implode('; ', $error);
                continue;
            }
            $simpan->bind_param("isssss", $id_barang, $no_batch, $expired_date, $qty_batch, $reminder_date, $status);
            $simpan->execute();
            $BarangImport[$id_barang] = true;
            $JumlahSimpan++;
        }
        $Conn->commit();
    } catch (Throwable $e) {
        $Conn->rollback();
        // Kode 1062: no batch yang sama disimpan pengguna lain saat import berlangsung
        if ($e->getCode() === 1062) {
            PesanGagal('Salah satu no batch baru saja didaftarkan pengguna lain. Belum ada data yang diimpor, silakan ulangi.');
        }
        PesanErrorServer('Import kode batch', $e);
    }

    // Tampilkan hasil import beserta baris yang perlu diperbaiki
    if ($JumlahSimpan > 0) {
        addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Kode Batch', 'Import Kode Batch');
    }
    TampilHasilImport($JumlahSimpan, 'kode batch', $Catatan);

    // Ingatkan barang yang total batch terdaftarnya melebihi stok
    $Peringatan = array_values(array_filter(array_map(fn($id) => PeringatanStokBatch($Conn, $id), array_keys($BarangImport))));
    if ($Peringatan) {
        echo '<div class="alert alert-info mt-3 mb-0"><small><b>Perlu diperiksa:</b></small><ul class="mb-0 mt-2 ps-3">';
        foreach (array_slice($Peringatan, 0, 20) as $pesan) {
            echo '<li><small>' . Esc($pesan) . '</small></li>';
        }
        echo count($Peringatan) > 20 ? '<li><small>dan ' . (count($Peringatan) - 20) . ' barang lainnya</small></li>' : '';
        echo '</ul></div>';
    }
?>
