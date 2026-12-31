$(document).ready(function () {
    var folder = '_Page/Barang/';

    // Tampilkan daftar barang beserta filter dan pagination
    var muatTabel = FormAjax.tabel({ target: '#TabelBarang', url: folder + 'TabelBarang.php' });

    // Hubungkan modal dengan isinya
    FormAjax.modal({ modal: '#ModalDetailBarang', target: '#FormDetailBarang', url: folder + 'FormDetailBarang.php', kunci: 'id_barang' });
    FormAjax.modal({ modal: '#ModalTambahBarang', target: '#FormTambahBarang', url: folder + 'FormTambahBarang.php', notifikasi: '#NotifikasiTambahBarang' });
    FormAjax.modal({ modal: '#ModalEditBarang', target: '#FormEditBarang', url: folder + 'FormEditBarang.php', kunci: 'id_barang', notifikasi: '#NotifikasiEditBarang' });
    FormAjax.modal({ modal: '#ModalHapusBarang', target: '#FormHapusBarang', url: folder + 'FormHapusBarang.php', kunci: 'id_barang', notifikasi: '#NotifikasiHapusBarang' });

    // Proses tambah, edit, dan hapus
    FormAjax.form({ form: '#ProsesTambahBarang', url: folder + 'ProsesTambahBarang.php', notifikasi: '#NotifikasiTambahBarang', berhasil: function () {
        $('#ModalTambahBarang').modal('hide');
        FormAjax.toast('Barang berhasil ditambahkan.');
        muatTabel(1);
    } });
    FormAjax.form({ form: '#ProsesEditBarang', url: folder + 'ProsesEditBarang.php', notifikasi: '#NotifikasiEditBarang', berhasil: function () {
        $('#ModalEditBarang').modal('hide');
        FormAjax.toast('Barang berhasil diperbarui.');
        muatTabel();
    } });
    FormAjax.form({ form: '#ProsesHapusBarang', url: folder + 'ProsesHapusBarang.php', notifikasi: '#NotifikasiHapusBarang', berhasil: function () {
        $('#ModalHapusBarang').modal('hide');
        FormAjax.toast('Barang berhasil dihapus.');
        muatTabel();
    } });
});
