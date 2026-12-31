$(document).ready(function () {
    var folder = '_Page/Penjualan/';

    // Tampilkan daftar penjualan dan retur beserta filter dan pagination
    var muatTabel = FormAjax.tabel({ target: '#TabelPenjualan', url: folder + 'TabelPenjualan.php' });

    // Hubungkan modal dengan isinya
    FormAjax.modal({ modal: '#ModalDetailPenjualan', target: '#FormDetailPenjualan', url: folder + 'FormDetailPenjualan.php', kunci: 'id_transaksi' });
    FormAjax.modal({ modal: '#ModalDetailAnggota', target: '#FormDetailAnggota', url: '_Page/Anggota/FormDetailAnggota.php', kunci: 'id_anggota' });
    FormAjax.modal({ modal: '#ModalPengaturanPenjualan', target: '#FormPengaturanPenjualan', url: folder + 'FormPengaturanPenjualan.php', notifikasi: '#NotifikasiPengaturanPenjualan' });

    // Simpan PPN bawaan
    FormAjax.form({ form: '#ProsesPengaturanPenjualan', url: folder + 'ProsesPengaturanPenjualan.php', notifikasi: '#NotifikasiPengaturanPenjualan', berhasil: function () {
        $('#ModalPengaturanPenjualan').modal('hide');
        FormAjax.toast('Pengaturan PPN berhasil disimpan.');
    } });

    // Muat isi halaman detail; permintaan lama dibatalkan agar isinya tidak tertukar
    var permintaan = null;
    function muatDetail(id) {
        var target = $('#DetailPenjualan').html('Loading...');
        permintaan = $.post(folder + 'DetailPenjualan.php', { id_transaksi: id }).done(function (data) {
            target.html(data);
        }).fail(function (xhr, status) {
            if (status !== 'abort') {
                target.html(xhr.responseText || '<div class="alert alert-danger mb-0"><small>Terjadi kesalahan koneksi ke server.</small></div>');
            }
        });
    }

    // Tampilkan halaman sesuai alamat browser: daftar, atau detail jika terdapat parameter detail
    function tampilkanHalaman() {
        if (permintaan) {
            permintaan.abort();
        }
        var id = new URLSearchParams(window.location.search).get('detail');
        var detail = /^\d+$/.test(id || '') && $('#HalamanDetailPenjualan').length > 0;
        $('.halaman-penjualan').addClass('d-none');
        $(detail ? '#HalamanDetailPenjualan' : '#HalamanDaftarPenjualan').removeClass('d-none');
        if (detail) {
            muatDetail(id);
        }
        window.scrollTo(0, 0);
    }

    // Berpindah halaman tanpa memuat ulang; alamat ikut berubah agar tombol Kembali pada browser berfungsi
    function bukaHalaman(parameter) {
        window.history.pushState(null, '', 'index.php?Page=Penjualan' + parameter);
        tampilkanHalaman();
        if (!parameter) {
            muatTabel();
        }
    }
    $(window).on('popstate', function () {
        // Modal yang masih terbuka ditutup agar tidak menghalangi halaman
        $('.modal.show').modal('hide');
        tampilkanHalaman();
        muatTabel();
    });
    $(document).on('click', '.buka-detail-penjualan', function () {
        bukaHalaman('&detail=' + $(this).data('id'));
    });
    $('#LihatSelengkapnya').on('click', function () {
        var id = $('#IdDetailPenjualan').val();
        if (id) {
            $('#ModalDetailPenjualan').modal('hide');
            bukaHalaman('&detail=' + id);
        }
    });
    $('.kembali-ke-daftar').on('click', function (e) {
        e.preventDefault();
        bukaHalaman('');
    });
    tampilkanHalaman();
});
