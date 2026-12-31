$(document).ready(function () {
    var folder = '_Page/MutasiKas/';

    // Tampilkan daftar mutasi beserta filter dan pagination
    var muatTabel = FormAjax.tabel({ target: '#TabelMutasiKas', url: folder + 'TabelMutasiKas.php' });

    // Hubungkan modal dengan isinya
    FormAjax.modal({ modal: '#ModalDetailMutasiKas', target: '#FormDetailMutasiKas', url: folder + 'FormDetailMutasiKas.php', kunci: 'id_transaksi' });
    FormAjax.modal({ modal: '#ModalTambahMutasiKas', target: '#FormTambahMutasiKas', url: folder + 'FormTambahMutasiKas.php', notifikasi: '#NotifikasiTambahMutasiKas' });

    // Proses tambah
    FormAjax.form({ form: '#ProsesTambahMutasiKas', url: folder + 'ProsesTambahMutasiKas.php', notifikasi: '#NotifikasiTambahMutasiKas', berhasil: function () {
        $('#ModalTambahMutasiKas').modal('hide');
        FormAjax.toast('Mutasi kas berhasil disimpan.');
        muatTabel(1);
    } });

    // Tampilkan rekening dan jumlah kas yang dipilih; jawaban lama diabaikan jika pilihan sudah berganti
    $('#ProsesTambahMutasiKas').on('change', '.pilih-kas', function () {
        var pilihan = $(this);
        var id = pilihan.val();
        var target = pilihan.siblings('.detail-kas').html('');
        if (!id) {
            return;
        }
        $.post(folder + 'DetailKasMutasi.php', { id_kas: id }).done(function (data) {
            if (pilihan.val() === id) {
                target.html(data);
            }
        }).fail(function () {
            if (pilihan.val() === id) {
                target.html('<small class="text-danger">Jumlah kas gagal dimuat.</small>');
            }
        });
    });

    // Saldo awal hanya membutuhkan kas tujuan dan nominal; input yang disembunyikan tidak ikut terkirim
    $('#ProsesTambahMutasiKas').on('change', '.pilih-saldo-awal', function () {
        var saldoAwal = this.checked;
        var form = $(this).closest('form');
        form.find('.bagian-mutasi').toggleClass('d-none', saldoAwal).find('select, input').prop('disabled', saldoAwal);
        form.find('.bagian-saldo-awal').toggleClass('d-none', !saldoAwal).find('select').prop('disabled', !saldoAwal);
    });
});
