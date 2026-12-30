$(document).ready(function () {
    // Setiap modal profil memuat form dari server, lalu memuat ulang halaman setelah berhasil disimpan
    ['UbahIdentitasProfil', 'UbahFotoProfil', 'UbahPasswordProfil'].forEach(function (nama) {
        FormAjax.modal({ modal: '#Modal' + nama, target: '#Form' + nama, url: '_Page/MyProfile/Form' + nama + '.php', notifikasi: '#Notifikasi' + nama });
        FormAjax.form({ form: '#Proses' + nama, url: '_Page/MyProfile/Proses' + nama + '.php', notifikasi: '#Notifikasi' + nama, berhasil: function () {
            location.reload();
        } });
    });
});
