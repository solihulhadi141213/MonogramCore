//=======================================
// Function
//=======================================
// Menampilkan notifikasi sukses dengan komponen Bootstrap Toast.
function showEmailToast(message) {
    var container = $('#EmailToastContainer');
    if (!container.length) {
        container = $('<div>', {
            id: 'EmailToastContainer',
            class: 'toast-container position-fixed top-0 end-0 p-3'
        }).css('z-index', 1090).appendTo('body');
    }
    var toast = $('<div>', {
        class: 'toast align-items-center text-bg-success border-0',
        role: 'status',
        'aria-live': 'polite',
        'aria-atomic': 'true'
    }).append(
        $('<div>', { class: 'd-flex' }).append(
            $('<div>', { class: 'toast-body' }).text(message),
            $('<button>', {
                type: 'button',
                class: 'btn-close btn-close-white me-2 m-auto',
                'data-bs-dismiss': 'toast',
                'aria-label': 'Tutup'
            })
        )
    );
    toast.on('hidden.bs.toast', function () {
        $(this).remove();
    });
    container.append(toast);
    bootstrap.Toast.getOrCreateInstance(toast[0], { delay: 3000 }).show();
}

// Mengambil pesan kesalahan dari server, termasuk penolakan sesi dan izin.
function pesanGagalEmail(xhr) {
    return xhr.responseText || '<small class="text-danger">Terjadi kesalahan koneksi ke server.</small>';
}

// Memuat daftar pengaturan beserta metadata pagination.
function loadSettingEmail() {
    var target = $('#TabelSettingEmail');
    if (!target.length) {
        return;
    }
    target.addClass('anggota-data-transition is-blurred');
    $.ajax({
        type   : 'POST',
        url    : '_Page/SettingService/TabelSettingEmail.php',
        data   : $('#ProsesFilter').serialize(),
        success: function (data, textStatus, xhr) {
            var totalPages = parseInt(xhr.getResponseHeader('X-Page-Count'), 10) || 1;
            var currentPage = parseInt(xhr.getResponseHeader('X-Current-Page'), 10) || 1;
            target.html(data);
            $('#page').val(currentPage);
            $('#page_info').text('Page ' + currentPage + ' Of ' + totalPages);
            $('#prev_button').prop('disabled', currentPage <= 1);
            $('#next_button').prop('disabled', currentPage >= totalPages);
        },
        error: function (xhr) {
            target.html(xhr.responseText || '<tr><td colspan="6" class="text-center text-danger">Terjadi kesalahan koneksi ke server.</td></tr>');
        },
        complete: function () {
            target.removeClass('is-blurred');
        }
    });
}

// Memuat isi modal detail, edit, atau hapus berdasarkan ID pada tombol pemicu.
function muatModalEmail(modal, target, url, notifikasi) {
    $(modal).on('show.bs.modal', function (e) {
        $(target).html('Loading...');
        $(notifikasi).html('');
        $.ajax({
            type   : 'POST',
            url    : '_Page/SettingService/' + url,
            data   : { id_setting_email_gateway: $(e.relatedTarget).data('id') },
            success: function (data) {
                $(target).html(data);
            },
            error: function (xhr) {
                $(target).html(pesanGagalEmail(xhr));
            }
        });
    });
}

// Mengirim form proses, mencegah pengiriman ganda, dan menampilkan hasilnya.
function kirimFormEmail(form, url, notifikasi, setelahSukses) {
    $(form).on('submit', function (e) {
        e.preventDefault();
        var tombol = $(form).find('button[type="submit"]').prop('disabled', true);
        $(notifikasi).html('<div class="spinner-border text-secondary" role="status"><span class="visually-hidden">Memproses</span></div>');
        $.ajax({
            type   : 'POST',
            url    : '_Page/SettingService/' + url,
            data   : $(form).serialize(),
            success: function (data) {
                $(notifikasi).html(data);
                if (setelahSukses && $(notifikasi).find('[id$="Berhasil"]').html() === 'Success') {
                    $(notifikasi).html('');
                    setelahSukses();
                }
            },
            error: function (xhr) {
                $(notifikasi).html(pesanGagalEmail(xhr));
            },
            complete: function () {
                tombol.prop('disabled', false);
            }
        });
    });
}

//=======================================
// Event
//=======================================
$(document).ready(function () {
    // Tampilkan data pertama kali.
    loadSettingEmail();

    // Terapkan filter dari halaman pertama.
    $('#ProsesFilter').on('submit', function (e) {
        e.preventDefault();
        $('#page').val('1');
        loadSettingEmail();
        $('#ModalFilter').modal('hide');
    });

    // Sesuaikan input kata kunci dengan dasar pencarian lalu fokuskan.
    $('#keyword_by').on('change', function () {
        $.post('_Page/SettingService/FormFilter.php', { keyword_by: $(this).val() }, function (data) {
            $('#FormFilter').html(data);
            $('#keyword').trigger('focus');
        });
    });
    $('#ModalFilter').on('shown.bs.modal', function () {
        $('#keyword').trigger('focus');
    });

    // Pindah halaman daftar.
    $('#prev_button, #next_button').on('click', function () {
        var langkah = this.id === 'next_button' ? 1 : -1;
        $('#page').val(parseInt($('#page').val(), 10) + langkah);
        loadSettingEmail();
    });

    // Hubungkan modal dengan isi formnya.
    muatModalEmail('#ModalDetailEmail', '#FormDetailEmail', 'FormDetailEmail.php', '');
    muatModalEmail('#ModalEditEmail', '#FormEditEmail', 'FormEditEmail.php', '#NotifikasiEditEmail');
    muatModalEmail('#ModalHapusEmail', '#FormHapusEmail', 'FormHapusEmail.php', '#NotifikasiHapusEmail');

    // Bersihkan isi modal saat ditutup agar password tidak tertinggal di halaman.
    $('#ModalDetailEmail, #ModalEditEmail').on('hidden.bs.modal', function () {
        $('#FormDetailEmail, #FormEditEmail').html('');
    });

    // Tampilkan atau sembunyikan password pada modal detail.
    $(document).on('click', '#TombolLihatPassword', function () {
        var tombol = $(this);
        var target = $('#PasswordEmailTampil');
        if (tombol.data('terbuka')) {
            target.text('********');
            tombol.data('terbuka', false).attr({ title: 'Tampilkan Password', 'aria-label': 'Tampilkan Password' }).find('i').attr('class', 'bi bi-eye');
            return;
        }
        $.ajax({
            type   : 'POST',
            url    : '_Page/SettingService/ProsesLihatPassword.php',
            data   : { id_setting_email_gateway: tombol.data('id'), csrf_token: $('#FormDetailEmail').data('csrf') },
            success: function (data) {
                target.html(data);
                tombol.data('terbuka', true).attr({ title: 'Sembunyikan Password', 'aria-label': 'Sembunyikan Password' }).find('i').attr('class', 'bi bi-eye-slash');
            },
            error: function (xhr) {
                target.html(pesanGagalEmail(xhr));
            }
        });
    });

    // Proses tambah, edit, hapus, dan uji kirim email.
    kirimFormEmail('#ProsesTambahEmail', 'ProsesTambahEmail.php', '#NotifikasiTambahEmail', function () {
        $('#ProsesTambahEmail')[0].reset();
        $('#page').val('1');
        $('#ModalTambahEmail').modal('hide');
        showEmailToast('Pengaturan email berhasil ditambahkan.');
        loadSettingEmail();
    });
    kirimFormEmail('#ProsesEditEmail', 'ProsesEditEmail.php', '#NotifikasiEditEmail', function () {
        $('#ModalEditEmail').modal('hide');
        showEmailToast('Pengaturan email berhasil diperbarui.');
        loadSettingEmail();
    });
    kirimFormEmail('#ProsesHapusEmail', 'ProsesHapusEmail.php', '#NotifikasiHapusEmail', function () {
        $('#ModalHapusEmail').modal('hide');
        showEmailToast('Pengaturan email berhasil dihapus.');
        loadSettingEmail();
    });
    kirimFormEmail('#ProsesUjiEmail', 'ProsesTestSendEmail.php', '#NotifikasiUjiEmail', null);
});
