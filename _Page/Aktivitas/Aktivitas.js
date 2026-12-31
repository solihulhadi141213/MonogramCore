// Dipakai bersama oleh halaman Log Aktivitas dan Profil Saya; alamat datanya ada pada atribut #GrafikAktivitas
$(function () {
    if (!$('#GrafikAktivitas').length) {
        return;
    }
    var alamat = $('#GrafikAktivitas').data();
    var gagalKoneksi = '<div class="alert alert-danger mb-0"><small>Terjadi kesalahan koneksi ke server.</small></div>';
    var angka = new Intl.NumberFormat('id-ID');
    var grafik = null;
    var labelPeriode = '';
    var permintaanData = null;

    // Pesan server berupa HTML yang sudah aman; selain itu tampilkan pesan koneksi
    function pesanGagal(xhr) {
        return (xhr.responseText || '').indexOf('<div class="alert') === 0 ? xhr.responseText : gagalKoneksi;
    }

    // Menggambar grafik satu kali, lalu memperbarui isinya saat periode diganti
    function tampilkanGrafik(periode) {
        var data = [{ name: 'Aktivitas', data: periode.map(function (baris) { return baris.jumlah; }) }];
        // Pada layar kecil, tanggal 1-31 ditampilkan sebagian agar tidak bertumpuk
        var jumlahLabel = periode.length > 12 && window.innerWidth < 768 ? 10 : undefined;
        var sumbu = { categories: periode.map(function (baris) { return baris.sumbu; }), tickAmount: jumlahLabel, labels: { rotate: 0 }, tooltip: { enabled: false } };
        if (grafik) {
            grafik.updateOptions({ series: data, xaxis: sumbu });
            return;
        }
        grafik = new ApexCharts(document.querySelector('#GrafikAktivitas'), {
            chart: { type: 'area', height: 350, toolbar: { show: false }, zoom: { enabled: false } },
            colors: ['#285de8'],
            stroke: { curve: 'smooth', width: 2 },
            fill: { type: 'gradient', gradient: { shadeIntensity: 1, opacityFrom: 0.45, opacityTo: 0.08, stops: [0, 90, 100] } },
            series: data,
            xaxis: sumbu,
            yaxis: { min: 0, forceNiceScale: true, title: { text: 'Aktivitas' }, labels: { formatter: function (nilai) { return angka.format(Math.round(nilai)); } } },
            tooltip: { y: { formatter: function (nilai) { return angka.format(nilai); } } },
            dataLabels: { enabled: false }
        });
        grafik.render();
    }

    // Mengisi satu card; setiap baris menyimpan syarat yang dipakai modal tabel dan export
    function tampilkanDaftar(target, daftar, susun) {
        var isi = daftar.map(function (baris) {
            var data = susun(baris);
            return $('<button type="button" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center px-1"></button>')
                .data('syarat', data.syarat)
                .append(
                    $('<span class="me-2 text-break"></span>').append($('<span class="d-block"></span>').text(data.judul), data.keterangan ? $('<small class="text-muted"></small>').text(data.keterangan) : ''),
                    $('<b></b>').text(angka.format(baris.jumlah))
                );
        });
        $(target).empty().append(isi.length ? isi : '<div class="text-center text-muted p-3"><small>Tidak ada aktivitas pada periode ini.</small></div>').add($(target).parent()).scrollTop(0);
    }

    // Memuat grafik dan ketiga card; permintaan lama dibatalkan jika periode diganti lagi
    function muatData() {
        var waktu = $('#FilterTahun').val() + ($('#FilterPeriode').val() === 'Bulanan' ? '-' + $('#FilterBulan').val() : '');
        if (permintaanData) {
            permintaanData.abort();
        }
        $('.label-periode').text('Loading...');
        permintaanData = $.ajax({ type: 'POST', url: alamat.urlData, data: { waktu: waktu }, dataType: 'json' }).done(function (hasil) {
            labelPeriode = hasil.label;
            $('#NotifikasiAktivitas').empty();
            $('.label-periode').text(hasil.label);
            $('.jumlah-log').text(angka.format(hasil.jumlah) + ' aktivitas');
            tampilkanGrafik(hasil.periode);
            tampilkanDaftar('#DaftarPeriode', hasil.periode, function (baris) {
                return { judul: baris.label, keterangan: hasil.user ? angka.format(baris.user) + ' User' : '', syarat: { waktu: baris.waktu, judul: baris.label } };
            });
            if (!hasil.user) {
                return;
            }
            tampilkanDaftar('#DaftarUser', hasil.user, function (baris) {
                return { judul: baris.nama, keterangan: baris.email, syarat: { waktu: hasil.waktu, id_akses: baris.id, judul: baris.nama } };
            });
            tampilkanDaftar('#DaftarKategori', hasil.kategori, function (baris) {
                return { judul: baris.nama, keterangan: angka.format(baris.jenis) + ' Aktivitas', syarat: { waktu: hasil.waktu, kategori: baris.nama, judul: baris.nama } };
            });
        }).fail(function (xhr, status) {
            if (status !== 'abort') {
                $('.label-periode').text(labelPeriode || '-');
                $('#NotifikasiAktivitas').html($('<div class="mb-3"></div>').html(pesanGagal(xhr)));
            }
        });
    }

    // Pilihan bulan hanya tampil pada periode bulanan
    $('#FilterPeriode').on('change', function () {
        $('#BarisFilterBulan').toggleClass('d-none', this.value !== 'Bulanan');
    });
    $('#ProsesFilterAktivitas').on('submit', function () {
        $('#ModalFilter').modal('hide');
        muatData();
    });

    // ---- Tabel log dengan gulir tanpa batas ----
    var formTabel = $('#ProsesExportAktivitas');
    var statusTabel = $('#StatusDaftarAktivitas');
    var permintaanTabel = null;
    var posisi = '';
    var nomor = 0;
    var selesai = true;

    // Mengambil 10 baris berikutnya; dipanggil saat bagian bawah tabel mulai terlihat
    function muatBaris() {
        if (permintaanTabel || selesai) {
            return;
        }
        statusTabel.html('<small class="text-muted">Loading...</small>');
        permintaanTabel = $.ajax({ type: 'POST', url: alamat.urlTabel, data: formTabel.serialize() + '&' + $.param({ posisi: posisi, nomor: nomor }), dataType: 'json' }).done(function (hasil) {
            permintaanTabel = null;
            $('#TabelDaftarAktivitas').append(hasil.html);
            if (hasil.jumlah !== undefined) {
                $('#InfoDaftarAktivitas').text(formTabel.data('info') + ' - ' + angka.format(hasil.jumlah) + ' aktivitas' + (hasil.csv ? '. Karena datanya banyak, export berupa file CSV.' : ''));
                $('#ButtonExportAktivitas').prop('disabled', hasil.jumlah === 0);
            }
            posisi = hasil.posisi;
            nomor = hasil.nomor;
            selesai = posisi === '';
            statusTabel.html(selesai ? '<small class="text-muted">' + (nomor ? 'Semua data sudah ditampilkan.' : 'Tidak ada aktivitas pada periode ini.') + '</small>' : '');
            amatiUlang();
        }).fail(function (xhr, status) {
            if (status !== 'abort') {
                permintaanTabel = null;
                statusTabel.html(pesanGagal(xhr)).append('<button type="button" class="btn btn-sm btn-outline-dark mt-2" id="ButtonMuatUlangAktivitas"><i class="bi bi-arrow-repeat"></i> Coba Lagi</button>');
            }
        });
    }

    // Pengamatan dimulai ulang setelah baris bertambah, karena bagian bawah tabel mungkin masih terlihat
    var pengamat = new IntersectionObserver(function (daftar) {
        if (daftar[0].isIntersecting && !$('#ButtonMuatUlangAktivitas').length) {
            muatBaris();
        }
    }, { root: document.querySelector('#AreaDaftarAktivitas'), rootMargin: '0px 0px 80px 0px' });
    function amatiUlang() {
        pengamat.disconnect();
        if (!selesai) {
            pengamat.observe(statusTabel[0]);
        }
    }

    // Buka tabel sesuai baris card yang dipilih
    $('.daftar-aktivitas').on('click', 'button', function () {
        var syarat = $(this).data('syarat');
        if (permintaanTabel) {
            permintaanTabel.abort();
            permintaanTabel = null;
        }
        $.each(['waktu', 'id_akses', 'kategori'], function (i, nama) {
            formTabel.find('[name="' + nama + '"]').val(syarat[nama] || '');
        });
        formTabel.data('info', labelPeriode);
        $('#JudulDaftarAktivitas').text('Log Aktivitas: ' + syarat.judul);
        $('#InfoDaftarAktivitas').text(labelPeriode);
        $('#ButtonExportAktivitas').prop('disabled', true);
        $('#TabelDaftarAktivitas').empty();
        $('#AreaDaftarAktivitas').scrollTop(0);
        posisi = '';
        nomor = 0;
        selesai = false;
        $('#ModalDaftarAktivitas').modal('show');
        muatBaris();
    });
    statusTabel.on('click', '#ButtonMuatUlangAktivitas', function () {
        muatBaris();
    });
    $('#ModalDaftarAktivitas').on('hidden.bs.modal', function () {
        pengamat.disconnect();
        selesai = true;
    });

    muatData();
});
