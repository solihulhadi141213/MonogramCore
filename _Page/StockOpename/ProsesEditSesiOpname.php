<?php
    // Validasi sesi, izin, token CSRF, dan input
    $KodeIzin  = 'Edit Stok Opname';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    include "../Barang/_FungsiBarang.php";
    include "_FungsiStokOpname.php";
    $DataSesi = AmbilSesiWajib($Conn);
    WajibSesiBerjalan($DataSesi);
    $id_stok_opename = (int)$DataSesi['id_stok_opename'];
    $tanggal = BacaTanggal($_POST['tanggal'] ?? null);
    if ($tanggal === null) {
        PesanGagal('Tanggal wajib diisi dengan benar.');
    }
    $status = $_POST['status'] ?? '';
    if ($status !== '0' && $status !== '1') {
        PesanGagal('Status sesi tidak valid.');
    }

    // Menyelesaikan sesi memerlukan izin khusus dan minimal satu barang yang sudah dihitung
    if ($status === '1') {
        if (IjinAksesSaya($Conn, $SessionIdAkses, 'Selesaikan Stok Opname') !== 'Ada') {
            http_response_code(403);
            PesanGagal('Maaf, anda tidak memiliki izin menyelesaikan sesi stok opname.');
        }
        if ((int)$DataSesi['jumlah_item'] === 0) {
            PesanGagal('Belum ada barang yang dihitung pada sesi ini, sehingga sesi belum dapat diselesaikan.');
        }
    }

    // Baris sesi dikunci agar status terbaru diperiksa sebelum data diubah
    $terkunci = false;
    try {
        $Conn->begin_transaction();
        $stmt = $Conn->prepare("SELECT status FROM stok_opename WHERE id_stok_opename = ? FOR UPDATE");
        $stmt->bind_param("i", $id_stok_opename);
        $stmt->execute();
        $terbaru = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        $terkunci = empty($terbaru) || (int)$terbaru['status'] === 1;
        if (!$terkunci) {
            $stmt = $Conn->prepare("UPDATE stok_opename SET tanggal = ?, status = ? WHERE id_stok_opename = ?");
            $stmt->bind_param("sii", $tanggal, $status, $id_stok_opename);
            $stmt->execute();
            $stmt->close();
        }
        $Conn->commit();
    } catch (Throwable $e) {
        $Conn->rollback();
        PesanErrorServer('Edit sesi stok opname', $e);
    }
    if ($terkunci) {
        PesanGagal('Sesi stok opname sudah selesai atau dihapus oleh pengguna lain.');
    }
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Stok Opname', $status === '1' ? 'Selesaikan Sesi Stok Opname' : 'Edit Sesi Stok Opname');
    PesanBerhasil('NotifikasiEditSesiOpname');
?>
