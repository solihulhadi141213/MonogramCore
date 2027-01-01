// Dipakai bersama oleh setiap halaman yang memiliki modal riwayat transaksi
$(function () {
    var modal = $('#ModalRiwayat');
    if (!modal.length) {
        return;
    }
    var folder = '_Page/Riwayat/';
    var form = $('#ProsesExportRiwayat');
    var gagalKoneksi = '<div class="alert alert-danger mb-0"><small>Terjadi kesalahan koneksi ke server.</small></div>';
    var angka = new Intl.NumberFormat('id-ID');
    var batasExcel = 5000;
    var permintaanKartu = null;

    // Pesan server berupa HTML yang sudah aman; selain itu tampilkan pesan koneksi
    function pesanGagal(xhr) {
        return (xhr.responseText || '').indexOf('<div class="alert') === 0 ? xhr.responseText : gagalKoneksi;
    }

    // Setiap tab menyimpan posisi bacanya sendiri dan mengambil baris berikutnya saat digulir
    var daftarTab = modal.find('[data-tab]').map(function () {
        var tombol = $(this);
        var panel = $(tombol.data('bs-target'));
        var status = panel.find('.status-riwayat');
        var tab = { nama: tombol.data('tab'), jumlah: null, permintaan: null, posisi: '', nomor: 0, selesai: true };

        var pengamat = new IntersectionObserver(function (daftar) {
            if (daftar[0].isIntersecting && !status.find('button').length) {
                tab.muat();
            }
        }, { root: panel.find('.area-riwayat')[0], rootMargin: '0px 0px 80px 0px' });

        // Mengosongkan tab; $aktif menentukan apakah data boleh diambil
        tab.ulang = function (aktif) {
            pengamat.disconnect();
            if (tab.permintaan) {
                tab.permintaan.abort();
            }
            $.extend(tab, { jumlah: null, permintaan: null, posisi: '', nomor: 0, selesai: !aktif });
            panel.find('tbody, .status-riwayat').empty();
            panel.find('.area-riwayat').scrollTop(0);
            tombol.find('.jumlah-riwayat').empty();
        };

        tab.muat = function () {
            if (tab.permintaan || tab.selesai) {
                return;
            }
            status.html('<small class="text-muted">Loading...</small>');
            var data = { halaman: form.find('[name="halaman"]').val(), id: form.find('[name="id"]').val(), tab: tab.nama, posisi: tab.posisi, nomor: tab.nomor };
            tab.permintaan = $.ajax({ type: 'POST', url: folder + 'TabelRiwayat.php', data: data, dataType: 'json' }).done(function (hasil) {
                tab.permintaan = null;
                panel.find('tbody').append(hasil.html);
                if (hasil.jumlah !== undefined) {
                    tab.jumlah = hasil.jumlah;
                    tombol.find('.jumlah-riwayat').text(angka.format(hasil.jumlah));
                    periksaExport();
                }
                tab.posisi = hasil.posisi;
                tab.nomor = hasil.nomor;
                tab.selesai = tab.posisi === '';
                status.html(tab.selesai ? '<small class="text-muted">' + (tab.nomor ? 'Semua data sudah ditampilkan.' : 'Belum ada transaksi.') + '</small>' : '');
                // Pengamatan dimulai ulang karena bagian bawah tabel mungkin masih terlihat
                pengamat.disconnect();
                if (!tab.selesai) {
                    pengamat.observe(status[0]);
                }
            }).fail(function (xhr, sebab) {
                if (sebab !== 'abort') {
                    tab.permintaan = null;
                    status.html(pesanGagal(xhr)).append('<button type="button" class="btn btn-sm btn-outline-dark mt-2"><i class="bi bi-arrow-repeat"></i> Coba Lagi</button>');
                }
            });
        };
        status.on('click', 'button', tab.muat);
        return tab;
    }).get();

    // Export dibuka setelah jumlah data setiap tab diketahui
    function periksaExport() {
        if (daftarTab.some(function (tab) { return tab.jumlah === null; })) {
            return;
        }
        var total = daftarTab.reduce(function (jumlah, tab) { return jumlah + tab.jumlah; }, 0);
        $('#ButtonExportRiwayat').prop('disabled', total === 0);
        $('#InfoExportRiwayat').text(total > batasExcel ? 'Karena datanya banyak, export berupa file CSV berisi tab yang sedang dibuka.' : '');
    }

    // Judul dan kartu ringkasan
    function muatKartu() {
        permintaanKartu = $.ajax({ type: 'POST', url: folder + 'DataRiwayat.php', data: { halaman: form.find('[name="halaman"]').val(), id: form.find('[name="id"]').val() }, dataType: 'json' }).done(function (hasil) {
            $('#JudulRiwayat').text(hasil.judul);
            $('#KartuRiwayat').html(hasil.kartu);
        }).fail(function (xhr, sebab) {
            if (sebab !== 'abort') {
                $('#KartuRiwayat').html($('<div class="col-12"></div>').html(pesanGagal(xhr)));
            }
        });
    }

    modal.on('show.bs.modal', function (e) {
        if (e.target !== this) {
            return;
        }
        form.find('[name="id"]').val($(e.relatedTarget).data('id'));
        $('#JudulRiwayat').text($('#JudulRiwayat').data('awal'));
        $('#KartuRiwayat').html('<div class="col-12 text-center"><small class="text-muted">Loading...</small></div>');
        $('#ButtonExportRiwayat').prop('disabled', true);
        $('#InfoExportRiwayat').empty();
        bootstrap.Tab.getOrCreateInstance(modal.find('[data-tab]')[0]).show();
        muatKartu();
        daftarTab.forEach(function (tab) {
            tab.ulang(true);
            tab.muat();
        });
    });
    modal.on('hidden.bs.modal', function (e) {
        if (e.target !== this) {
            return;
        }
        if (permintaanKartu) {
            permintaanKartu.abort();
        }
        daftarTab.forEach(function (tab) {
            tab.ulang(false);
        });
    });

    // Tab yang sedang dibuka ikut dikirim saat export
    modal.on('shown.bs.tab', '[data-tab]', function () {
        form.find('[name="tab"]').val($(this).data('tab'));
    });
});
