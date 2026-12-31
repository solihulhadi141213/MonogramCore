$(document).ready(function () {
    var folder = '_Page/BiayaOperasional/';

    // Tampilkan daftar biaya operasional beserta filter dan pagination
    var muatTabel = FormAjax.tabel({ target: '#TabelBiayaOperasional', url: folder + 'TabelBiayaOperasional.php' });

    // Hubungkan modal dengan isinya
    FormAjax.modal({ modal: '#ModalDetailBiayaOperasional', target: '#FormDetailBiayaOperasional', url: folder + 'FormDetailBiayaOperasional.php', kunci: 'id_biaya_operasional' });
    FormAjax.modal({ modal: '#ModalTambahBiayaOperasional', target: '#FormTambahBiayaOperasional', url: folder + 'FormTambahBiayaOperasional.php', notifikasi: '#NotifikasiTambahBiayaOperasional' });
    FormAjax.modal({ modal: '#ModalEditBiayaOperasional', target: '#FormEditBiayaOperasional', url: folder + 'FormEditBiayaOperasional.php', kunci: 'id_biaya_operasional', notifikasi: '#NotifikasiEditBiayaOperasional' });
    FormAjax.modal({ modal: '#ModalHapusBiayaOperasional', target: '#FormHapusBiayaOperasional', url: folder + 'FormHapusBiayaOperasional.php', kunci: 'id_biaya_operasional', notifikasi: '#NotifikasiHapusBiayaOperasional' });

    // Proses tambah, edit, dan hapus
    FormAjax.form({ form: '#ProsesTambahBiayaOperasional', url: folder + 'ProsesTambahBiayaOperasional.php', notifikasi: '#NotifikasiTambahBiayaOperasional', berhasil: function () {
        $('#ModalTambahBiayaOperasional').modal('hide');
        FormAjax.toast('Biaya operasional berhasil ditambahkan.');
        muatTabel(1);
    } });
    FormAjax.form({ form: '#ProsesEditBiayaOperasional', url: folder + 'ProsesEditBiayaOperasional.php', notifikasi: '#NotifikasiEditBiayaOperasional', berhasil: function () {
        $('#ModalEditBiayaOperasional').modal('hide');
        FormAjax.toast('Biaya operasional berhasil diperbarui.');
        muatTabel();
    } });
    FormAjax.form({ form: '#ProsesHapusBiayaOperasional', url: folder + 'ProsesHapusBiayaOperasional.php', notifikasi: '#NotifikasiHapusBiayaOperasional', berhasil: function () {
        $('#ModalHapusBiayaOperasional').modal('hide');
        FormAjax.toast('Biaya operasional berhasil dihapus.');
        muatTabel();
    } });
});
