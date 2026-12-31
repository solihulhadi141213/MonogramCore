$(document).ready(function () {
    var folder = '_Page/Kas/';

    // Tampilkan daftar kas beserta filter dan pagination
    var muatTabel = FormAjax.tabel({ target: '#TabelKas', url: folder + 'TabelKas.php' });

    // Hubungkan modal dengan isinya
    FormAjax.modal({ modal: '#ModalDetailKas', target: '#FormDetailKas', url: folder + 'FormDetailKas.php', kunci: 'id_kas' });
    FormAjax.modal({ modal: '#ModalTambahKas', target: '#FormTambahKas', url: folder + 'FormTambahKas.php', notifikasi: '#NotifikasiTambahKas' });
    FormAjax.modal({ modal: '#ModalEditKas', target: '#FormEditKas', url: folder + 'FormEditKas.php', kunci: 'id_kas', notifikasi: '#NotifikasiEditKas' });
    FormAjax.modal({ modal: '#ModalHapusKas', target: '#FormHapusKas', url: folder + 'FormHapusKas.php', kunci: 'id_kas', notifikasi: '#NotifikasiHapusKas' });
    FormAjax.modal({ modal: '#ModalExportKas', target: '#FormExportKas', url: folder + 'FormExportKas.php' });

    // Proses tambah, edit, dan hapus
    FormAjax.form({ form: '#ProsesTambahKas', url: folder + 'ProsesTambahKas.php', notifikasi: '#NotifikasiTambahKas', berhasil: function () {
        $('#ModalTambahKas').modal('hide');
        FormAjax.toast('Kas berhasil ditambahkan.');
        muatTabel(1);
    } });
    FormAjax.form({ form: '#ProsesEditKas', url: folder + 'ProsesEditKas.php', notifikasi: '#NotifikasiEditKas', berhasil: function () {
        $('#ModalEditKas').modal('hide');
        FormAjax.toast('Kas berhasil diperbarui.');
        muatTabel();
    } });
    FormAjax.form({ form: '#ProsesHapusKas', url: folder + 'ProsesHapusKas.php', notifikasi: '#NotifikasiHapusKas', berhasil: function () {
        $('#ModalHapusKas').modal('hide');
        FormAjax.toast('Kas berhasil dihapus.');
        muatTabel();
    } });

    // Sembunyikan tombol hapus jika kas sudah dipakai pada transaksi
    $(document).on('ajaxComplete', function (e, xhr, permintaan) {
        if (permintaan.url === folder + 'FormHapusKas.php') {
            $('#ModalHapusKas button[type="submit"]').toggleClass('d-none', $('#FormHapusKas .tolak-hapus').length > 0);
        }
    });

    // Tutup modal export setelah unduhan dikirim
    $('#ProsesExportKas').on('submit', function () {
        $('#ModalExportKas').modal('hide');
    });
});
