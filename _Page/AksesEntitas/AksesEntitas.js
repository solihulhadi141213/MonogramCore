$(document).ready(function () {
    var folder = '_Page/AksesEntitas/';

    // Tampilkan daftar level akses beserta filter dan pagination
    var muatTabel = FormAjax.tabel({ target: '#MenampilkanTabelAksesEntitas', url: folder + 'TabelAksesEntitas.php' });

    // Hubungkan modal dengan isinya
    FormAjax.modal({ modal: '#ModalDetailEntitias', target: '#FormDetailEntitias', url: folder + 'FormDetailEntitias.php', kunci: 'uuid_akses_entitas' });
    FormAjax.modal({ modal: '#ModalEditAksesEntitas', target: '#FormEditAksesEntitas', url: folder + 'FormEditAksesEntitas.php', kunci: 'uuid_akses_entitas', notifikasi: '#NotifikasiEditAksesEntitas' });
    FormAjax.modal({ modal: '#ModalHapusAksesEntitas', target: '#FormHapusAksesEntitas', url: folder + 'FormHapusAksesEntitas.php', kunci: 'uuid_akses_entitas', notifikasi: '#NotifikasiHapusAksesEntitas' });

    // Proses tambah, edit, dan hapus
    FormAjax.form({ form: '#ProsesTambahAksesEntitas', url: folder + 'ProsesTambahAksesEntitas.php', notifikasi: '#NotifikasiTambahAksesEntitas', berhasil: function () {
        FormAjax.reset('#ProsesTambahAksesEntitas');
        $('#ModalTambahAksesEntitas').modal('hide');
        FormAjax.toast('Level akses berhasil ditambahkan.');
        muatTabel(1);
    } });
    FormAjax.form({ form: '#ProsesEditAksesEntitas', url: folder + 'ProsesEditAksesEntitas.php', notifikasi: '#NotifikasiEditAksesEntitas', berhasil: function () {
        $('#ModalEditAksesEntitas').modal('hide');
        FormAjax.toast('Level akses berhasil diperbarui.');
        muatTabel();
    } });
    FormAjax.form({ form: '#ProsesHapusAksesEntitas', url: folder + 'ProsesHapusAksesEntitas.php', notifikasi: '#NotifikasiHapusAksesEntitas', berhasil: function () {
        $('#ModalHapusAksesEntitas').modal('hide');
        FormAjax.toast('Level akses berhasil dihapus.');
        muatTabel();
    } });
});
