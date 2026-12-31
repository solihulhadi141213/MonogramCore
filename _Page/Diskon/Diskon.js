$(document).ready(function () {
    var folder = '_Page/Diskon/';

    // Tampilkan daftar diskon beserta filter dan pagination
    var muatTabel = FormAjax.tabel({ target: '#TabelDiskon', url: folder + 'TabelDiskon.php' });

    // Hubungkan modal dengan isinya
    FormAjax.modal({ modal: '#ModalDetailDiskon', target: '#FormDetailDiskon', url: folder + 'FormDetailDiskon.php', kunci: 'id_barang_diskon' });
    FormAjax.modal({ modal: '#ModalTambahDiskon', target: '#FormTambahDiskon', url: folder + 'FormTambahDiskon.php', notifikasi: '#NotifikasiTambahDiskon' });
    FormAjax.modal({ modal: '#ModalEditDiskon', target: '#FormEditDiskon', url: folder + 'FormEditDiskon.php', kunci: 'id_barang_diskon', notifikasi: '#NotifikasiEditDiskon' });
    FormAjax.modal({ modal: '#ModalHapusDiskon', target: '#FormHapusDiskon', url: folder + 'FormHapusDiskon.php', kunci: 'id_barang_diskon', notifikasi: '#NotifikasiHapusDiskon' });

    // Proses tambah, edit, dan hapus
    FormAjax.form({ form: '#ProsesTambahDiskon', url: folder + 'ProsesTambahDiskon.php', notifikasi: '#NotifikasiTambahDiskon', berhasil: function () {
        $('#ModalTambahDiskon').modal('hide');
        FormAjax.toast('Diskon berhasil ditambahkan.');
        muatTabel(1);
    } });
    FormAjax.form({ form: '#ProsesEditDiskon', url: folder + 'ProsesEditDiskon.php', notifikasi: '#NotifikasiEditDiskon', berhasil: function () {
        $('#ModalEditDiskon').modal('hide');
        FormAjax.toast('Diskon berhasil diperbarui.');
        muatTabel();
    } });
    FormAjax.form({ form: '#ProsesHapusDiskon', url: folder + 'ProsesHapusDiskon.php', notifikasi: '#NotifikasiHapusDiskon', berhasil: function () {
        $('#ModalHapusDiskon').modal('hide');
        FormAjax.toast('Diskon berhasil dihapus.');
        muatTabel();
    } });

    // Hitung ulang harga setelah diskon saat barang atau persennya berubah
    var permintaan = null;
    function muatPratinjau() {
        var form = $(this).closest('form');
        if (permintaan) {
            permintaan.abort();
        }
        permintaan = $.post(folder + 'PratinjauDiskon.php', {
            id_barang: form.find('[name="id_barang"]').val(),
            diskon: form.find('[name="diskon"]').val()
        }, function (data) {
            form.find('.pratinjau-diskon').html(data);
        });
    }
    $('#ProsesTambahDiskon, #ProsesEditDiskon').on('change', '[name="id_barang"]', muatPratinjau).on('input', '[name="diskon"]', muatPratinjau);

    // Diskon massal: hanya pilihan yang sedang tampil yang aktif dan ikut terkirim
    FormAjax.modal({ modal: '#ModalDiskonMassal', target: '#FormDiskonMassal', url: folder + 'FormDiskonMassal.php', notifikasi: '#NotifikasiDiskonMassal' });
    $('#ProsesDiskonMassal').on('change', '#SumberDiskon', function () {
        var sumber = $(this).val();
        $('#ProsesDiskonMassal .sumber-diskon').each(function () {
            var aktif = $(this).data('sumber') === sumber;
            $(this).toggleClass('d-none', !aktif).find('select').prop('disabled', !aktif);
        });
    });

    // Hasil tetap tampil pada modal agar barang yang dilewati dapat dibaca; daftar dimuat ulang setelah modal ditutup
    FormAjax.form({ form: '#ProsesDiskonMassal', url: folder + 'ProsesDiskonMassal.php', notifikasi: '#NotifikasiDiskonMassal', berhasil: $.noop });
    $('#ModalDiskonMassal').on('hidden.bs.modal', function () {
        muatTabel(1);
    });
});
