$(document).ready(function () {
    var folder = '_Page/SettingGoogle/';

    // Tampilkan daftar kredensial Google beserta filter dan pagination
    var muatTabel = FormAjax.tabel({ target: '#TabelSettingGoogle', url: folder + 'TabelSettingGoogle.php' });

    // Hubungkan modal dengan isinya
    FormAjax.modal({ modal: '#ModalDetailSettingGoogle', target: '#FormDetailSettingGoogle', url: folder + 'FormDetailSettingGoogle.php', kunci: 'id_setting_google' });
    FormAjax.modal({ modal: '#ModalTambahSettingGoogle', target: '#FormTambahSettingGoogle', url: folder + 'FormTambahSettingGoogle.php', notifikasi: '#NotifikasiTambahSettingGoogle' });
    FormAjax.modal({ modal: '#ModalEditSettingGoogle', target: '#FormEditSettingGoogle', url: folder + 'FormEditSettingGoogle.php', kunci: 'id_setting_google', notifikasi: '#NotifikasiEditSettingGoogle' });
    FormAjax.modal({ modal: '#ModalHapusSettingGoogle', target: '#FormHapusSettingGoogle', url: folder + 'FormHapusSettingGoogle.php', kunci: 'id_setting_google', notifikasi: '#NotifikasiHapusSettingGoogle' });

    // Proses tambah, edit, dan hapus
    FormAjax.form({ form: '#ProsesTambahSettingGoogle', url: folder + 'ProsesTambahSettingGoogle.php', notifikasi: '#NotifikasiTambahSettingGoogle', berhasil: function () {
        $('#ModalTambahSettingGoogle').modal('hide');
        FormAjax.toast('Kredensial Google berhasil ditambahkan.');
        muatTabel(1);
    } });
    FormAjax.form({ form: '#ProsesEditSettingGoogle', url: folder + 'ProsesEditSettingGoogle.php', notifikasi: '#NotifikasiEditSettingGoogle', berhasil: function () {
        $('#ModalEditSettingGoogle').modal('hide');
        FormAjax.toast('Kredensial Google berhasil diperbarui.');
        muatTabel();
    } });
    FormAjax.form({ form: '#ProsesHapusSettingGoogle', url: folder + 'ProsesHapusSettingGoogle.php', notifikasi: '#NotifikasiHapusSettingGoogle', berhasil: function () {
        $('#ModalHapusSettingGoogle').modal('hide');
        FormAjax.toast('Kredensial Google berhasil dihapus.');
        muatTabel();
    } });

    // Kata kunci status dipilih dari daftar, kolom lain diketik
    $('#keyword_by').on('change', function () {
        $('#FormFilter').html('<label for="keyword">Kata Kunci</label>' + (this.value === 'status'
            ? '<select name="keyword" id="keyword" class="form-control"><option value="1">Aktif</option><option value="0">Tidak Aktif</option></select>'
            : '<input type="text" name="keyword" id="keyword" class="form-control">'));
    });

    // Tampilkan atau sembunyikan client secret pada modal detail
    $(document).on('click', '#TombolLihatSecret', function () {
        var tombol = $(this);
        var target = $('#ClientSecretTampil');
        function ubahTombol(terbuka) {
            var label = (terbuka ? 'Sembunyikan' : 'Tampilkan') + ' Client Secret';
            tombol.data('terbuka', terbuka).attr({ title: label, 'aria-label': label }).find('i').attr('class', terbuka ? 'bi bi-eye-slash' : 'bi bi-eye');
        }
        if (tombol.data('terbuka')) {
            target.text('********');
            ubahTombol(false);
            return;
        }
        tombol.prop('disabled', true);
        $.post(folder + 'ProsesLihatClientSecret.php', { id_setting_google: tombol.data('id'), csrf_token: tombol.data('csrf') }).done(function (data) {
            target.html(data);
            ubahTombol(true);
        }).fail(function (xhr) {
            target.html(xhr.responseText || '<small class="text-danger">Terjadi kesalahan koneksi ke server.</small>');
        }).always(function () {
            tombol.prop('disabled', false);
        });
    });
});
