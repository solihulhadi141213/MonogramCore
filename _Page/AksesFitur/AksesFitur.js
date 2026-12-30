$(document).ready(function () {
    var folder = '_Page/AksesFitur/';

    // Tampilkan daftar fitur beserta filter dan pagination
    var muatTabel = FormAjax.tabel({ target: '#MenampilkanTabelFitur', url: folder + 'TabelAksesFitur.php', urlFilter: folder + 'FormFilter.php' });

    // Hubungkan modal dengan isinya
    FormAjax.modal({ modal: '#ModalDetailFitur', target: '#FormDetailFitur', url: folder + 'FormDetailFitur.php', kunci: 'id_akses_fitur' });
    FormAjax.modal({ modal: '#ModalEditFitur', target: '#FormEditFitur', url: folder + 'FormEditFitur.php', kunci: 'id_akses_fitur', notifikasi: '#NotifikasiEditFitur' });
    FormAjax.modal({ modal: '#ModalHapusFitur', target: '#FormHapusFitur', url: folder + 'FormHapusFitur.php', kunci: 'id_akses_fitur', notifikasi: '#NotifikasiHapusFitur' });

    // Isi kode dengan karakter acak pada form tambah dan edit
    $(document).on('click', '.generate-kode', function () {
        var karakter = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
        var kode = '';
        for (var i = 0; i < 19; i++) {
            kode += karakter.charAt(Math.floor(Math.random() * karakter.length));
        }
        $(this).closest('.input-group').find('input').val(kode);
    });

    // Proses tambah, edit, dan hapus
    FormAjax.form({ form: '#ProsesTambahFitur', url: folder + 'ProsesTambahFitur.php', notifikasi: '#NotifikasiTambahFitur', berhasil: function () {
        FormAjax.reset('#ProsesTambahFitur');
        $('#ModalTambahFitur').modal('hide');
        FormAjax.toast('Fitur berhasil ditambahkan.');
        muatTabel(1);
    } });
    FormAjax.form({ form: '#ProsesEditFitur', url: folder + 'ProsesEditFitur.php', notifikasi: '#NotifikasiEditFitur', berhasil: function () {
        $('#ModalEditFitur').modal('hide');
        FormAjax.toast('Fitur berhasil diperbarui.');
        muatTabel();
    } });
    FormAjax.form({ form: '#ProsesHapusFitur', url: folder + 'ProsesHapusFitur.php', notifikasi: '#NotifikasiHapusFitur', berhasil: function () {
        $('#ModalHapusFitur').modal('hide');
        FormAjax.toast('Fitur berhasil dihapus.');
        muatTabel();
    } });
});
