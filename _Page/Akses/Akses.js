$(document).ready(function () {
    var folder = '_Page/Akses/';

    // Tampilkan daftar akun beserta filter dan pagination
    var muatTabel = FormAjax.tabel({ target: '#MenampilkanTabelAkses', url: folder + 'TabelAkses.php', urlFilter: folder + 'FormFilter.php' });

    // Modal yang hanya menampilkan informasi
    ['DetailAkses', 'LogAkses'].forEach(function (nama) {
        FormAjax.modal({ modal: '#Modal' + nama, target: '#Form' + nama, url: folder + 'Form' + nama + '.php', kunci: 'id_akses' });
    });

    // Modal dengan form: nama dasar elemen dan file, beserta pesan saat berhasil
    var daftarForm = {
        EditAkses: 'Info akun berhasil diperbarui.',
        EditLevelAkses: 'Level akses berhasil diperbarui.',
        UbahFotoAkses: 'Foto akun berhasil diperbarui.',
        UbahPassword: 'Password akun berhasil diperbarui.',
        UbahIzinAkses: 'Izin akses berhasil diperbarui.',
        HapusAkses: 'Akun berhasil dihapus.'
    };
    $.each(daftarForm, function (nama, pesan) {
        FormAjax.modal({ modal: '#Modal' + nama, target: '#Form' + nama, url: folder + 'Form' + nama + '.php', kunci: 'id_akses', notifikasi: '#Notifikasi' + nama });
        FormAjax.form({ form: '#Proses' + nama, url: folder + 'Proses' + nama + '.php', notifikasi: '#Notifikasi' + nama, berhasil: function () {
            $('#Modal' + nama).modal('hide');
            FormAjax.toast(pesan);
            muatTabel();
        } });
    });

    // Proses tambah akun
    FormAjax.form({ form: '#ProsesTambahAkses', url: folder + 'ProsesTambahAkses.php', notifikasi: '#NotifikasiTambahAkses', berhasil: function () {
        FormAjax.reset('#ProsesTambahAkses');
        $('#ModalTambahAkses').modal('hide');
        FormAjax.toast('Akun berhasil ditambahkan.');
        muatTabel(1);
    } });
});
