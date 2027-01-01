$(document).ready(function () {
    var folder = '_Page/MutasiKas/';

    // Tampilkan daftar mutasi beserta filter dan pagination
    var muatTabel = FormAjax.tabel({ target: '#TabelMutasiKas', url: folder + 'TabelMutasiKas.php' });

    // Hubungkan modal dengan isinya
    FormAjax.modal({ modal: '#ModalDetailMutasiKas', target: '#FormDetailMutasiKas', url: folder + 'FormDetailMutasiKas.php', kunci: 'id_transaksi' });
    FormAjax.modal({ modal: '#ModalTambahMutasiKas', target: '#FormTambahMutasiKas', url: folder + 'FormTambahMutasiKas.php', notifikasi: '#NotifikasiTambahMutasiKas' });
    FormAjax.modal({ modal: '#ModalEditMutasiKas', target: '#FormEditMutasiKas', url: folder + 'FormEditMutasiKas.php', kunci: 'id_transaksi', notifikasi: '#NotifikasiEditMutasiKas' });
    FormAjax.modal({ modal: '#ModalHapusMutasiKas', target: '#FormHapusMutasiKas', url: folder + 'FormHapusMutasiKas.php', kunci: 'id_transaksi', notifikasi: '#NotifikasiHapusMutasiKas' });

    // Alamat dengan parameter detail langsung membuka modal detail, misalnya dari halaman laporan
    var idDetail = new URLSearchParams(window.location.search).get('detail');
    if (/^\d+$/.test(idDetail || '')) {
        $('#ModalDetailMutasiKas').modal('show', $('<a>').attr('data-id', idDetail)[0]);
    }

    // Proses tambah, edit, dan hapus
    FormAjax.form({ form: '#ProsesTambahMutasiKas', url: folder + 'ProsesTambahMutasiKas.php', notifikasi: '#NotifikasiTambahMutasiKas', berhasil: function () {
        $('#ModalTambahMutasiKas').modal('hide');
        FormAjax.toast('Mutasi kas berhasil disimpan.');
        muatTabel(1);
    } });
    FormAjax.form({ form: '#ProsesEditMutasiKas', url: folder + 'ProsesEditMutasiKas.php', notifikasi: '#NotifikasiEditMutasiKas', berhasil: function () {
        $('#ModalEditMutasiKas').modal('hide');
        FormAjax.toast('Mutasi kas berhasil diperbarui.');
        muatTabel();
    } });
    FormAjax.form({ form: '#ProsesHapusMutasiKas', url: folder + 'ProsesHapusMutasiKas.php', notifikasi: '#NotifikasiHapusMutasiKas', berhasil: function () {
        $('#ModalHapusMutasiKas').modal('hide');
        FormAjax.toast('Mutasi kas berhasil dihapus.');
        muatTabel();
    } });

    // Ringkasan export mengikuti filter tabel; tombol export aktif setelah datanya tersedia
    $('#ModalExportMutasiKas').on('show.bs.modal', function () {
        var target = $('#FormExportMutasiKas').html('Loading...');
        var tombol = $('#ProsesExportMutasiKas button[type="submit"]').prop('disabled', true);
        $.post(folder + 'FormExportMutasiKas.php', $('#ProsesFilter').serialize()).done(function (data) {
            target.html(data);
            tombol.prop('disabled', !target.find('input').length);
        }).fail(function (xhr) {
            target.html(xhr.responseText || '<div class="alert alert-danger mb-0"><small>Terjadi kesalahan koneksi ke server.</small></div>');
        });
    });
    $('#ProsesExportMutasiKas').on('submit', function () {
        $('#ModalExportMutasiKas').modal('hide');
    });

    // Tampilkan rekening dan jumlah kas yang dipilih; jawaban lama diabaikan jika pilihan sudah berganti
    $('#ProsesTambahMutasiKas, #ProsesEditMutasiKas').on('change', '.pilih-kas', function () {
        var pilihan = $(this);
        var id = pilihan.val();
        var id_transaksi = pilihan.closest('form').find('[name="id_transaksi"]').val() || '';
        var target = pilihan.siblings('.detail-kas').html('');
        if (!id) {
            return;
        }
        $.post(folder + 'DetailKasMutasi.php', { id_kas: id, id_transaksi: id_transaksi }).done(function (data) {
            if (pilihan.val() === id) {
                target.html(data);
            }
        }).fail(function () {
            if (pilihan.val() === id) {
                target.html('<small class="text-danger">Jumlah kas gagal dimuat.</small>');
            }
        });
    });

    // Simpan persetujuan kas minus pada form karena isi notifikasi dikosongkan saat form dikirim
    $('#ProsesEditMutasiKas').on('change', '.setuju-minus', function () {
        $('#ProsesEditMutasiKas [name="persetujuan"]').val(this.checked ? this.value : '');
    });

    // Saldo awal hanya membutuhkan kas tujuan dan nominal; input yang disembunyikan tidak ikut terkirim
    $('#ProsesTambahMutasiKas').on('change', '.pilih-saldo-awal', function () {
        var saldoAwal = this.checked;
        var form = $(this).closest('form');
        form.find('.bagian-mutasi').toggleClass('d-none', saldoAwal).find('select, input').prop('disabled', saldoAwal);
        form.find('.bagian-saldo-awal').toggleClass('d-none', !saldoAwal).find('select').prop('disabled', !saldoAwal);
    });
});
