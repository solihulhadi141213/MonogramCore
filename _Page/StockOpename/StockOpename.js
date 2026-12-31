$(document).ready(function () {
    var folder = '_Page/StockOpename/';

    // Tampilkan daftar sesi stok opname beserta filter dan pagination
    var muatTabel = FormAjax.tabel({ target: '#TabelSesiOpname', url: folder + 'TabelSesiOpname.php' });

    // Hubungkan modal dengan isinya
    FormAjax.modal({ modal: '#ModalDetailSesiOpname', target: '#FormDetailSesiOpname', url: folder + 'FormDetailSesiOpname.php', kunci: 'id_stok_opename' });
    FormAjax.modal({ modal: '#ModalTambahSesiOpname', target: '#FormTambahSesiOpname', url: folder + 'FormTambahSesiOpname.php', notifikasi: '#NotifikasiTambahSesiOpname' });
    FormAjax.modal({ modal: '#ModalEditSesiOpname', target: '#FormEditSesiOpname', url: folder + 'FormEditSesiOpname.php', kunci: 'id_stok_opename', notifikasi: '#NotifikasiEditSesiOpname' });
    FormAjax.modal({ modal: '#ModalHapusSesiOpname', target: '#FormHapusSesiOpname', url: folder + 'FormHapusSesiOpname.php', kunci: 'id_stok_opename', notifikasi: '#NotifikasiHapusSesiOpname' });

    // Proses tambah, edit, dan hapus
    FormAjax.form({ form: '#ProsesTambahSesiOpname', url: folder + 'ProsesTambahSesiOpname.php', notifikasi: '#NotifikasiTambahSesiOpname', berhasil: function () {
        $('#ModalTambahSesiOpname').modal('hide');
        FormAjax.toast('Sesi stok opname berhasil ditambahkan.');
        muatTabel(1);
    } });
    FormAjax.form({ form: '#ProsesEditSesiOpname', url: folder + 'ProsesEditSesiOpname.php', notifikasi: '#NotifikasiEditSesiOpname', berhasil: function () {
        $('#ModalEditSesiOpname').modal('hide');
        FormAjax.toast('Sesi stok opname berhasil diperbarui.');
        muatTabel();
    } });
    FormAjax.form({ form: '#ProsesHapusSesiOpname', url: folder + 'ProsesHapusSesiOpname.php', notifikasi: '#NotifikasiHapusSesiOpname', berhasil: function () {
        $('#ModalHapusSesiOpname').modal('hide');
        FormAjax.toast('Sesi stok opname berhasil dihapus.');
        muatTabel();
    } });

    // Bagian daftar sesi dan rincian ditampilkan bergantian tanpa memuat ulang halaman
    function tampilkanBagian(bagian) {
        $('#HalamanSesiOpname, #HalamanRincianOpname').addClass('d-none');
        $(bagian).removeClass('d-none');
        window.scrollTo(0, 0);
    }

    // Buka rincian sesi yang sedang tampil pada modal detail
    $('#LihatSelengkapnya').on('click', function () {
        var id = $('#FormDetailSesiOpname [name="id_stok_opename"]').val();
        if (!id) {
            return;
        }
        $('#ModalDetailSesiOpname').modal('hide');
        $('#DetailSesiOpname').html('Loading...');
        tampilkanBagian('#HalamanRincianOpname');
        $.post(folder + 'DetailSesiOpname.php', { id_stok_opename: id }, function (data) {
            $('#DetailSesiOpname').html(data);
        }).fail(function () {
            $('#DetailSesiOpname').html('<div class="alert alert-danger mb-0"><small>Detail sesi gagal dimuat. Silakan coba kembali.</small></div>');
        });
    });

    // Kembali ke daftar sesi dengan data terbaru
    $('#KembaliKeSesi').on('click', function () {
        tampilkanBagian('#HalamanSesiOpname');
        muatTabel();
    });
});
