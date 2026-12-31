$(document).ready(function () {
    var folder = '_Page/Pembelian/';

    // Tampilkan daftar pembelian dan retur beserta filter dan pagination
    var muatTabel = FormAjax.tabel({ target: '#TabelPembelian', url: folder + 'TabelPembelian.php' });

    // Hubungkan modal dengan isinya
    FormAjax.modal({ modal: '#ModalDetailPembelian', target: '#FormDetailPembelian', url: folder + 'FormDetailPembelian.php', kunci: 'id_transaksi' });
    FormAjax.modal({ modal: '#ModalDetailSupplier', target: '#FormDetailSupplier', url: '_Page/Supplier/FormDetailSupplier.php', kunci: 'id_supplier' });

    // Muat isi halaman detail; permintaan lama dibatalkan agar isinya tidak tertukar
    var permintaan = null;
    function muatDetail(id) {
        var target = $('#DetailPembelian').html('Loading...');
        permintaan = $.post(folder + 'DetailPembelian.php', { id_transaksi: id }).done(function (data) {
            target.html(data);
        }).fail(function (xhr, status) {
            if (status !== 'abort') {
                target.html(xhr.responseText || '<div class="alert alert-danger mb-0"><small>Terjadi kesalahan koneksi ke server.</small></div>');
            }
        });
    }

    // Tampilkan halaman sesuai alamat browser: daftar atau detail
    function tampilkanHalaman() {
        if (permintaan) {
            permintaan.abort();
        }
        var alamat = new URLSearchParams(window.location.search);
        var id = alamat.get('detail');
        var halaman = '#HalamanDaftarPembelian';
        if (/^\d+$/.test(id || '') && $('#HalamanDetailPembelian').length) {
            halaman = '#HalamanDetailPembelian';
            muatDetail(id);
        }
        $('.halaman-pembelian').addClass('d-none');
        $(halaman).removeClass('d-none');
        window.scrollTo(0, 0);
    }

    // Berpindah halaman tanpa memuat ulang; alamat ikut berubah agar tombol Kembali pada browser berfungsi
    function bukaHalaman(parameter) {
        window.history.pushState(null, '', 'index.php?Page=Pembelian' + parameter);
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
    $(document).on('click', '.buka-detail-pembelian', function () {
        bukaHalaman('&detail=' + $(this).data('id'));
    });
    $('#LihatSelengkapnya').on('click', function () {
        var id = $('#IdDetailPembelian').val();
        if (id) {
            $('#ModalDetailPembelian').modal('hide');
            bukaHalaman('&detail=' + id);
        }
    });
    $('.kembali-ke-daftar').on('click', function (e) {
        e.preventDefault();
        bukaHalaman('');
    });

    // Alamat yang memuat ID transaksi langsung membuka halaman detail
    tampilkanHalaman();
});
