$(document).ready(function () {
    var folder = '_Page/Barang/';

    // Tampilkan daftar barang beserta filter dan pagination
    var muatTabel = FormAjax.tabel({ target: '#TabelBarang', url: folder + 'TabelBarang.php' });

    // Hubungkan modal dengan isinya
    FormAjax.modal({ modal: '#ModalDetailBarang', target: '#FormDetailBarang', url: folder + 'FormDetailBarang.php', kunci: 'id_barang' });
    FormAjax.modal({ modal: '#ModalTambahBarang', target: '#FormTambahBarang', url: folder + 'FormTambahBarang.php', notifikasi: '#NotifikasiTambahBarang' });
    FormAjax.modal({ modal: '#ModalEditBarang', target: '#FormEditBarang', url: folder + 'FormEditBarang.php', kunci: 'id_barang', notifikasi: '#NotifikasiEditBarang' });
    FormAjax.modal({ modal: '#ModalHapusBarang', target: '#FormHapusBarang', url: folder + 'FormHapusBarang.php', kunci: 'id_barang', notifikasi: '#NotifikasiHapusBarang' });
    FormAjax.modal({ modal: '#ModalCetakLabel', target: '#FormCetakLabel', url: folder + 'FormCetakLabel.php', kunci: 'id_barang' });
    FormAjax.modal({ modal: '#ModalBatchBarang', target: '#DaftarBatchBarang', url: folder + 'TabelBatchBarang.php', kunci: 'id_barang' });
    FormAjax.modal({ modal: '#ModalExportBarang', target: '#FormExportBarang', url: folder + 'FormExportBarang.php' });

    // Pindah halaman pada daftar kode batch barang
    $('#ModalBatchBarang').on('click', '.halaman-batch', function () {
        $.post(folder + 'TabelBatchBarang.php', { id_barang: $(this).data('id'), page: $(this).data('page') }, function (data) {
            $('#DaftarBatchBarang').html(data);
        }).fail(function (xhr) {
            $('#DaftarBatchBarang').html(xhr.responseText || '<div class="alert alert-danger mb-0"><small>Terjadi kesalahan koneksi ke server.</small></div>');
        });
    });

    // Tutup modal setelah PDF label atau file export dikirim pada tab baru
    $('#ProsesCetakLabel, #ProsesExportBarang').on('submit', function () {
        $(this).closest('.modal').modal('hide');
    });

    // Hasil import tetap tampil pada modal; daftar dimuat ulang setelah modal ditutup
    FormAjax.form({ form: '#ProsesImportBarang', url: folder + 'ProsesImportBarang.php', notifikasi: '#NotifikasiImportBarang', berhasil: $.noop });
    $('#ModalImportBarang').on('hidden.bs.modal', function () {
        FormAjax.reset('#ProsesImportBarang');
        $('#NotifikasiImportBarang').html('');
        muatTabel(1);
    });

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
