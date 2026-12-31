<?php
    // Berkas pendukung: konstanta dan fungsi fitur Diskon.
    // Dimuat setelah ../Barang/_FungsiBarang.php.
    if (!function_exists('HargaSetelahDiskon')) {
        http_response_code(404);
        exit;
    }

    // Jumlah maksimal barang yang dipilih satu per satu pada diskon massal
    const MAKSIMAL_BARANG_DISKON = 100;

    // Pilihan sasaran diskon sesuai kolom hanya_untuk_member
    const SASARAN_DISKON = [0 => 'Semua', 1 => 'Member'];

    // Diskon digabung dengan barang agar kode dan nama barang dapat dicari serta diurutkan
    const SUMBER_DISKON = '(SELECT d.*, b.kode_barang, b.nama_barang FROM barang_diskon d JOIN barang b ON b.id_barang = d.id_barang)';

    // Menentukan status dari periode; waktu mulai termasuk periode, sedangkan waktu berakhir tidak
    function StatusDiskon($diskon) {
        $sekarang = WaktuUtc();
        if ($sekarang < $diskon['datetime_start']) {
            return 'Akan Datang';
        }
        return $sekarang < $diskon['datetime_end'] ? 'Berlangsung' : 'Berakhir';
    }

    // Menampilkan status dalam bentuk penanda warna
    function LabelStatusDiskon($diskon) {
        $status = StatusDiskon($diskon);
        $warna  = ['Akan Datang' => 'bg-info text-dark', 'Berlangsung' => 'bg-success', 'Berakhir' => 'bg-secondary'];
        return '<span class="badge ' . $warna[$status] . '">' . $status . '</span>';
    }

    // Membaca isian datetime-local menjadi UTC; mengembalikan null jika tidak valid
    function BacaWaktuDiskon($teks) {
        if (!is_string($teks) || !preg_match('/^20\d{2}-\d{2}-\d{2}T([01]\d|2[0-3]):[0-5]\d$/D', $teks)) {
            return null;
        }
        $waktu = LokalKeUtc(str_replace('T', ' ', $teks) . ':00');
        return $waktu === '' ? null : $waktu;
    }

    // Membaca persen diskon; mengembalikan null jika bukan bilangan bulat 1 sampai 100
    function BacaPersenDiskon($teks) {
        $teks = is_string($teks) ? trim($teks) : '';
        return preg_match('/^([1-9]\d?|100)$/D', $teks) ? (int)$teks : null;
    }

    // Menampilkan harga normal dan harga setelah diskon untuk setiap kategori harga
    function TampilHargaDiskon($Conn, $id_barang, $persen) {
        $daftar = array_filter(HargaPerKategori($Conn, $id_barang), fn($harga) => $harga['harga'] !== null);
        if (!$daftar) {
            echo '<div class="alert alert-warning mb-0"><small>Barang ini belum memiliki harga jual, sehingga harga setelah diskon belum dapat dihitung.</small></div>';
            return;
        }
        echo '
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead>
                        <tr>
                            <td align="left"><b>Kategori Harga</b></td>
                            <td align="right"><b>Harga Normal</b></td>
                            <td align="right"><b>Setelah Diskon</b></td>
                        </tr>
                    </thead>
                    <tbody>
        ';
        foreach ($daftar as $harga) {
            echo '
                        <tr>
                            <td align="left">' . Esc($harga['kategori_harga']) . '</td>
                            <td align="right">' . TampilRupiah($harga['harga']) . '</td>
                            <td align="right">' . TampilRupiah(HargaSetelahDiskon($harga['harga'], $persen)) . '</td>
                        </tr>
            ';
        }
        echo '</tbody></table></div>';
    }

    // Menyimpan diskon untuk satu atau beberapa barang dalam satu transaksi; $id_barang_diskon = 0 berarti data baru
    // Mengembalikan id barang yang dilewati karena periodenya bertumpuk pada sasaran yang sama
    function SimpanDiskon($Conn, $id_barang_diskon, $daftarBarang, $persen, $member, $mulai, $berakhir) {
        // Urutan id disamakan agar dua proses bersamaan tidak saling menunggu
        sort($daftarBarang);
        $bertumpuk = [];
        $Conn->begin_transaction();
        try {
            // Baris barang dikunci agar dua pengguna tidak menyimpan periode yang bertumpuk secara bersamaan
            $kunci = $Conn->prepare("SELECT id_barang FROM barang WHERE id_barang = ? FOR UPDATE");
            $cek   = $Conn->prepare("SELECT 1 FROM barang_diskon WHERE id_barang = ? AND hanya_untuk_member = ? AND id_barang_diskon <> ? AND datetime_start < ? AND datetime_end > ? LIMIT 1");
            if ($id_barang_diskon === 0) {
                $simpan = $Conn->prepare("INSERT INTO barang_diskon (id_barang, diskon, hanya_untuk_member, datetime_start, datetime_end) VALUES (?, ?, ?, ?, ?)");
            } else {
                $simpan = $Conn->prepare("UPDATE barang_diskon SET id_barang = ?, diskon = ?, hanya_untuk_member = ?, datetime_start = ?, datetime_end = ? WHERE id_barang_diskon = ?");
            }
            foreach ($daftarBarang as $id_barang) {
                $kunci->bind_param("i", $id_barang);
                $kunci->execute();
                $kunci->get_result();
                $cek->bind_param("iiiss", $id_barang, $member, $id_barang_diskon, $berakhir, $mulai);
                $cek->execute();
                if ($cek->get_result()->num_rows > 0) {
                    $bertumpuk[] = $id_barang;
                    continue;
                }
                if ($id_barang_diskon === 0) {
                    $simpan->bind_param("iiiss", $id_barang, $persen, $member, $mulai, $berakhir);
                } else {
                    $simpan->bind_param("iiissi", $id_barang, $persen, $member, $mulai, $berakhir, $id_barang_diskon);
                }
                $simpan->execute();
            }
            $Conn->commit();
            return $bertumpuk;
        } catch (Throwable $e) {
            $Conn->rollback();
            throw $e;
        }
    }
?>
