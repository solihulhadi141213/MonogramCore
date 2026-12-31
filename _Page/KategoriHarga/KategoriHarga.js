$(document).ready(function () {
    var folder = '_Page/KategoriHarga/';

    // Tampilkan daftar kategori harga beserta filter dan pagination
    var muatTabel = FormAjax.tabel({ target: '#TabelKategoriHarga', url: folder + 'TabelKategoriHarga.php' });

    // Hubungkan modal dengan isinya
    FormAjax.modal({ modal: '#ModalDetailKategoriHarga', target: '#FormDetailKategoriHarga', url: folder + 'FormDetailKategoriHarga.php', kunci: 'id_barang_kategori_harga' });
    FormAjax.modal({ modal: '#ModalTambahKategoriHarga', target: '#FormTambahKategoriHarga', url: folder + 'FormTambahKategoriHarga.php', notifikasi: '#NotifikasiTambahKategoriHarga' });
    FormAjax.modal({ modal: '#ModalEditKategoriHarga', target: '#FormEditKategoriHarga', url: folder + 'FormEditKategoriHarga.php', kunci: 'id_barang_kategori_harga', notifikasi: '#NotifikasiEditKategoriHarga' });
    FormAjax.modal({ modal: '#ModalHapusKategoriHarga', target: '#FormHapusKategoriHarga', url: folder + 'FormHapusKategoriHarga.php', kunci: 'id_barang_kategori_harga', notifikasi: '#NotifikasiHapusKategoriHarga' });

    // Proses tambah, edit, dan hapus
    FormAjax.form({ form: '#ProsesTambahKategoriHarga', url: folder + 'ProsesTambahKategoriHarga.php', notifikasi: '#NotifikasiTambahKategoriHarga', berhasil: function () {
        $('#ModalTambahKategoriHarga').modal('hide');
        FormAjax.toast('Kategori harga berhasil ditambahkan.');
        muatTabel(1);
    } });
    FormAjax.form({ form: '#ProsesEditKategoriHarga', url: folder + 'ProsesEditKategoriHarga.php', notifikasi: '#NotifikasiEditKategoriHarga', berhasil: function () {
        $('#ModalEditKategoriHarga').modal('hide');
        FormAjax.toast('Kategori harga berhasil diperbarui.');
        muatTabel();
    } });
    FormAjax.form({ form: '#ProsesHapusKategoriHarga', url: folder + 'ProsesHapusKategoriHarga.php', notifikasi: '#NotifikasiHapusKategoriHarga', berhasil: function () {
        $('#ModalHapusKategoriHarga').modal('hide');
        FormAjax.toast('Kategori harga berhasil dihapus.');
        muatTabel();
    } });
});
