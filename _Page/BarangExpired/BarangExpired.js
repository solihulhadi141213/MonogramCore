$(document).ready(function () {
    var folder = '_Page/BarangExpired/';

    // Tampilkan daftar kode batch beserta filter dan pagination
    var muatTabel = FormAjax.tabel({ target: '#TabelKodeBatch', url: folder + 'TabelKodeBatch.php' });

    // Data tetap tersimpan; pengguna hanya diingatkan jika total batch melebihi stok
    function tampilPeringatan(pesan) {
        if (pesan) {
            Swal.fire({ icon: 'warning', title: 'Periksa Stok', text: pesan, confirmButtonText: 'Mengerti' });
        }
    }

    // Hubungkan modal dengan isinya
    FormAjax.modal({ modal: '#ModalDetailKodeBatch', target: '#FormDetailKodeBatch', url: folder + 'FormDetailKodeBatch.php', kunci: 'id_barang_bacth' });
    FormAjax.modal({ modal: '#ModalTambahKodeBatch', target: '#FormTambahKodeBatch', url: folder + 'FormTambahKodeBatch.php', notifikasi: '#NotifikasiTambahKodeBatch' });
    FormAjax.modal({ modal: '#ModalEditKodeBatch', target: '#FormEditKodeBatch', url: folder + 'FormEditKodeBatch.php', kunci: 'id_barang_bacth', notifikasi: '#NotifikasiEditKodeBatch' });
    FormAjax.modal({ modal: '#ModalHapusKodeBatch', target: '#FormHapusKodeBatch', url: folder + 'FormHapusKodeBatch.php', kunci: 'id_barang_bacth', notifikasi: '#NotifikasiHapusKodeBatch' });

    // Proses tambah, edit, dan hapus
    FormAjax.form({ form: '#ProsesTambahKodeBatch', url: folder + 'ProsesTambahKodeBatch.php', notifikasi: '#NotifikasiTambahKodeBatch', berhasil: function (peringatan) {
        $('#ModalTambahKodeBatch').modal('hide');
        FormAjax.toast('Kode batch berhasil ditambahkan.');
        tampilPeringatan(peringatan);
        muatTabel(1);
    } });
    FormAjax.form({ form: '#ProsesEditKodeBatch', url: folder + 'ProsesEditKodeBatch.php', notifikasi: '#NotifikasiEditKodeBatch', berhasil: function (peringatan) {
        $('#ModalEditKodeBatch').modal('hide');
        FormAjax.toast('Kode batch berhasil diperbarui.');
        tampilPeringatan(peringatan);
        muatTabel();
    } });
    FormAjax.form({ form: '#ProsesHapusKodeBatch', url: folder + 'ProsesHapusKodeBatch.php', notifikasi: '#NotifikasiHapusKodeBatch', berhasil: function () {
        $('#ModalHapusKodeBatch').modal('hide');
        FormAjax.toast('Kode batch berhasil dihapus.');
        muatTabel();
    } });

    // Tutup modal setelah file export dikirim pada tab baru
    FormAjax.modal({ modal: '#ModalExportKodeBatch', target: '#FormExportKodeBatch', url: folder + 'FormExportKodeBatch.php' });
    $('#ProsesExportKodeBatch').on('submit', function () {
        $('#ModalExportKodeBatch').modal('hide');
    });

    // Hasil import tetap tampil pada modal; daftar dimuat ulang setelah modal ditutup
    FormAjax.form({ form: '#ProsesImportKodeBatch', url: folder + 'ProsesImportKodeBatch.php', notifikasi: '#NotifikasiImportKodeBatch', berhasil: $.noop });
    $('#ModalImportKodeBatch').on('hidden.bs.modal', function () {
        FormAjax.reset('#ProsesImportKodeBatch');
        $('#NotifikasiImportKodeBatch').html('');
        muatTabel(1);
    });
});
