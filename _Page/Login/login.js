$(document).ready(function () {
    // Deteksi zona waktu perangkat pengguna
    function getUserTimezone() {
        try {
            var tz = Intl.DateTimeFormat().resolvedOptions().timeZone;
            return tz ? tz : 'Asia/Jakarta';
        } catch (err) {
            return 'Asia/Jakarta';
        }
    }

    if ($('#local_timezone_user').length) {
        $('#local_timezone_user').val(getUserTimezone());
    }

    // Tampilkan masa berlaku tautan reset password sesuai zona waktu perangkat
    var WaktuExpired = new Date($('#WaktuExpiredTautan').attr('data-waktu-utc'));
    if (!isNaN(WaktuExpired)) {
        $('#WaktuExpiredTautan').text(WaktuExpired.toLocaleString('id-ID', {
            day: '2-digit', month: '2-digit', year: 'numeric',
            hour: '2-digit', minute: '2-digit', second: '2-digit',
            timeZone: getUserTimezone(), timeZoneName: 'short'
        }));
    }

    // Tampilkan / sembunyikan password pada form login
    $('#TampilkanPassword2').on('click', function () {
        if ($(this).is(':checked')) {
            $('#password').attr('type', 'text');
        } else {
            $('#password').attr('type', 'password');
        }
    });

    // Login dengan Google membawa zona waktu perangkat
    $('#LoginGoogle').attr('href', function (i, alamat) {
        return alamat + '?zona=' + encodeURIComponent(getUserTimezone());
    });

    // Submit Login
    $('#ProsesLogin').on('submit', function (e) {
        e.preventDefault();
        if ($('#local_timezone_user').length) {
            $('#local_timezone_user').val(getUserTimezone());
        }
        var ProsesLogin = $('#ProsesLogin').serialize();
        var Loading = '<div class="d-flex justify-content-center my-2"><div class="spinner-border text-primary spinner-border-sm me-2" role="status"></div><span>Memproses login...</span></div>';
        $('#NotifikasiLogin').html(Loading);
        $.ajax({
            type: 'POST',
            url: '_Page/Login/ProsesLogin.php',
            data: ProsesLogin,
            success: function (data) {
                $('#NotifikasiLogin').html(data);
                var NotifikasiProsesLoginBerhasil = $('#NotifikasiProsesLoginBerhasil').html();
                if (NotifikasiProsesLoginBerhasil == "Success") {
                    window.location.href = "index.php";
                }
            },
            error: function () {
                $('#NotifikasiLogin').html('<div class="alert alert-danger text-center mb-0">Terjadi kesalahan koneksi ke server.</div>');
            }
        });
    });

    // Proses Kirim Tautan Lupa Password
    $('#ProsesLupaPassword').on('submit', function (e) {
        e.preventDefault();
        var ProsesLupaPassword = $('#ProsesLupaPassword').serialize();
        var Loading = '<div class="d-flex justify-content-center my-2"><div class="spinner-border text-primary spinner-border-sm me-2" role="status"></div><span>Mengirim tautan...</span></div>';
        $('#NotifikasiLupaPassword').html(Loading);
        $.ajax({
            type: 'POST',
            url: '_Page/ResetPassword/ProsesLupaPassword.php',
            data: ProsesLupaPassword,
            success: function (data) {
                $('#NotifikasiLupaPassword').html(data);
                var NotifikasiLupaPasswordBerhasil = $('#NotifikasiLupaPasswordBerhasil').html();
                if (NotifikasiLupaPasswordBerhasil == "Success") {
                    Swal.fire({
                        title: 'Periksa Email Anda',
                        text: 'Jika email terdaftar, tautan reset password akan segera dikirim. Jika belum diterima, periksa folder spam atau coba kembali setelah 1 menit.',
                        icon: 'info',
                        confirmButtonText: 'Tutup'
                    }).then((result) => {
                        if (result.isConfirmed || result.dismiss === Swal.DismissReason.close) {
                            window.location.href = 'Login.php';
                        }
                    });
                }
            },
            error: function () {
                $('#NotifikasiLupaPassword').html('<div class="alert alert-danger text-center mb-0">Terjadi kesalahan koneksi ke server. Silahkan coba kembali.</div>');
            }
        });
    });

    // Tampilkan / sembunyikan password pada form reset password
    $('#TampilkanUbahPassword').on('click', function () {
        if ($(this).is(':checked')) {
            $('#PasswordBaru1').attr('type', 'text');
            $('#PasswordBaru2').attr('type', 'text');
        } else {
            $('#PasswordBaru1').attr('type', 'password');
            $('#PasswordBaru2').attr('type', 'password');
        }
    });

    // Proses Reset Password
    $('#ProsesResetPassword').on('submit', function (e) {
        e.preventDefault();
        var ProsesResetPassword = $('#ProsesResetPassword').serialize();
        var Loading = '<div class="d-flex justify-content-center my-2"><div class="spinner-border text-primary spinner-border-sm me-2" role="status"></div><span>Menyimpan password...</span></div>';
        $('#NotifikasiResetPassword').html(Loading);
        $.ajax({
            type: 'POST',
            url: '_Page/ResetPassword/ProsesResetPassword.php',
            data: ProsesResetPassword,
            success: function (data) {
                $('#NotifikasiResetPassword').html(data);
                var NotifikasiResetPasswordBerhasil = $('#NotifikasiResetPasswordBerhasil').html();
                if (NotifikasiResetPasswordBerhasil == "Success") {
                    Swal.fire({
                        title: 'Ubah Password Berhasil',
                        text: 'Silahkan Login Menggunakan Password Baru Anda',
                        icon: 'success',
                        confirmButtonText: 'Tutup'
                    }).then((result) => {
                        if (result.isConfirmed || result.dismiss === Swal.DismissReason.close) {
                            window.location.href = 'Login.php';
                        }
                    });
                }
            },
            error: function () {
                $('#NotifikasiResetPassword').html('<div class="alert alert-danger text-center mb-0">Terjadi kesalahan koneksi ke server. Silahkan coba kembali.</div>');
            }
        });
    });
});
