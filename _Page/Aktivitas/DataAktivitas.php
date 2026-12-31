<?php
    // Mengirim data grafik beserta daftar periode, user, dan kategori (JSON); hanya membaca data
    $KodeIzin = 'Log Aktivitas';
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiAktivitas.php";
    $waktu = AmbilWaktuLog();
    if (strlen($waktu) > 7) {
        PesanGagal('Periode tidak valid.');
    }

    // Tahunan dibagi menjadi 12 bulan, sedangkan bulanan dibagi menjadi tanggal 1 sampai akhir bulan
    $tahunan = strlen($waktu) === 4;
    $banyak  = $tahunan ? 12 : (int)(new DateTime($waktu . '-01'))->format('t');

    try {
        // Seluruh query membaca data pada saat yang sama agar jumlah pada setiap card tidak berbeda
        $Conn->begin_transaction(MYSQLI_TRANS_START_WITH_CONSISTENT_SNAPSHOT);

        // Batas setiap bulan atau tanggal mengikuti zona waktu user
        $periode = [];
        $stmt = $Conn->prepare("SELECT COUNT(*) AS jumlah, COUNT(DISTINCT id_akses) AS user FROM log WHERE datetime_log >= ? AND datetime_log < ?");
        for ($i = 1; $i <= $banyak; $i++) {
            $bagian = sprintf('%s-%02d', $waktu, $i);
            $stmt->execute(RentangUtc($bagian));
            $data = $stmt->get_result()->fetch_assoc();
            $periode[] = [
                'waktu'  => $bagian,
                'label'  => $tahunan ? NAMA_BULAN_LOG[$i - 1] : TeksWaktuLog($bagian),
                'sumbu'  => $tahunan ? substr(NAMA_BULAN_LOG[$i - 1], 0, 3) : (string)$i,
                'user'   => (int)$data['user'],
                'jumlah' => (int)$data['jumlah']
            ];
        }
        $stmt->close();

        // User tanpa aktivitas tetap ditampilkan pada urutan paling bawah
        $rentang = RentangUtc($waktu);
        $stmt = $Conn->prepare("SELECT a.id_akses AS id, a.nama_akses AS nama, a.email_akses AS email, COALESCE(j.jumlah, 0) AS jumlah
            FROM akses a
            LEFT JOIN (SELECT id_akses, COUNT(*) AS jumlah FROM log WHERE datetime_log >= ? AND datetime_log < ? GROUP BY id_akses) j ON j.id_akses = a.id_akses
            ORDER BY jumlah DESC, a.nama_akses ASC, a.id_akses ASC");
        $stmt->execute($rentang);
        $user = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        // Jumlah jenis aktivitas dihitung dari deskripsi yang berbeda
        $stmt = $Conn->prepare("SELECT kategori_log AS nama, COUNT(DISTINCT deskripsi_log) AS jenis, COUNT(*) AS jumlah
            FROM log WHERE datetime_log >= ? AND datetime_log < ? GROUP BY kategori_log ORDER BY jumlah DESC, nama ASC");
        $stmt->execute($rentang);
        $kategori = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        $Conn->commit();
    } catch (Throwable $e) {
        $Conn->rollback();
        PesanErrorServer('Data log aktivitas', $e);
    }

    header('Content-Type: application/json');
    echo json_encode([
        'waktu'    => $waktu,
        'label'    => ($tahunan ? 'Periode Tahun ' : 'Periode ') . TeksWaktuLog($waktu),
        'periode'  => $periode,
        'user'     => $user,
        'kategori' => $kategori
    ]);
?>
