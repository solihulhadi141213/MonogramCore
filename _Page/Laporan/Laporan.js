// Dipakai bersama oleh seluruh halaman laporan; nama laporan ada pada atribut #HalamanLaporan
$(function () {
    if (!$('#HalamanLaporan').length) {
        return;
    }
    var folder = '_Page/Laporan/';
    var laporan = $('#HalamanLaporan').data('laporan');
    var gagalKoneksi = '<div class="alert alert-danger mb-0"><small>Terjadi kesalahan koneksi ke server.</small></div>';
    var angka = new Intl.NumberFormat('id-ID');
    var grafik = null;
    var labelPeriode = '';
    var permintaanData = null;

    // Pesan server berupa HTML yang sudah aman; selain itu tampilkan pesan koneksi
    function pesanGagal(xhr) {
        return (xhr.responseText || '').indexOf('<div class="alert') === 0 ? xhr.responseText : gagalKoneksi;
    }

    // Menyingkat nominal pada sumbu grafik, misalnya 1.500.000 menjadi 1,5 jt
    function singkat(nilai) {
        var satuan = [[1e12, ' T'], [1e9, ' M'], [1e6, ' jt'], [1e3, ' rb']].find(function (isi) { return Math.abs(nilai) >= isi[0]; });
        return satuan ? (nilai / satuan[0]).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + satuan[1] : angka.format(Math.round(nilai));
    }

    // Sumbu nominal selalu memuat angka nol; batas bawah untuk nilai minus dibulatkan agar mudah dibaca
    function sumbuNominal(daftar) {
        var nilai = [].concat.apply([], daftar.map(function (isi) { return isi.data; }));
        var terkecil = Math.min.apply(null, nilai);
        var sumbu = { min: 0, max: undefined, forceNiceScale: true, labels: { formatter: singkat } };
        if (terkecil < 0) {
            var satuan = Math.pow(10, Math.floor(Math.log10(-terkecil))) / 2;
            sumbu.min = -Math.ceil(-terkecil / satuan) * satuan;
            sumbu.max = Math.max.apply(null, nilai) <= 0 ? 0 : undefined;
        }
        return sumbu;
    }

    // Menggambar grafik satu kali, lalu memperbarui isinya saat periode diganti
    function tampilkanGrafik(hasil) {
        // Pada layar kecil, tanggal 1-31 ditampilkan sebagian agar tidak bertumpuk
        var jumlahLabel = hasil.sumbu.length > 12 && window.innerWidth < 768 ? 10 : undefined;
        var sumbu = { categories: hasil.sumbu, tickAmount: jumlahLabel, labels: { rotate: 0 }, tooltip: { enabled: false } };
        if (grafik) {
            grafik.updateOptions({ series: hasil.grafik, xaxis: sumbu, yaxis: sumbuNominal(hasil.grafik) });
            return;
        }
        grafik = new ApexCharts(document.querySelector('#GrafikLaporan'), {
            chart: { type: 'area', height: 350, toolbar: { show: false }, zoom: { enabled: false } },
            colors: $('#GrafikLaporan').data('warna').split(','),
            stroke: { curve: 'straight', width: 2 },
            fill: { type: 'gradient', gradient: { shadeIntensity: 1, opacityFrom: 0.45, opacityTo: 0.08, stops: [0, 90, 100] } },
            series: hasil.grafik,
            xaxis: sumbu,
            yaxis: sumbuNominal(hasil.grafik),
            legend: { position: 'top', showForSingleSeries: true },
            tooltip: { y: { formatter: function (nilai) { return (nilai < 0 ? '-' : '') + 'Rp ' + angka.format(Math.abs(nilai)); } } },
            dataLabels: { enabled: false }
        });
        grafik.render();
    }

    // Memuat grafik, kartu, dan tabel; permintaan lama dibatalkan jika periode diganti lagi
    function muatData() {
        var waktu = $('#FilterTahun').val() + ($('#FilterPeriode').val() === 'Bulanan' ? '-' + $('#FilterBulan').val() : '');
        if (permintaanData) {
            permintaanData.abort();
        }
        // Pilihan tambahan, misalnya kas, ikut dikirim saat membuka rincian dan export
        var saring = $('.saring-laporan').serializeArray();
        $('.label-periode').text('Loading...');
        permintaanData = $.ajax({ type: 'POST', url: folder + 'DataLaporan.php', data: saring.concat({ name: 'laporan', value: laporan }, { name: 'waktu', value: waktu }), dataType: 'json' }).done(function (hasil) {
            labelPeriode = hasil.label;
            $('#NotifikasiLaporan').empty();
            $('.label-periode').text(hasil.label);
            $('.kartu-laporan').each(function (i) {
                $(this).html(hasil.kartu[i]);
            });
            $('#KolomPeriode').text(hasil.waktu.length === 4 ? 'Bulan' : 'Tanggal');
            $('#TabelLaporan').html(hasil.html);
            $('#TotalLaporan').html(hasil.kaki);
            $('#TambahanLaporan').html(hasil.tambahan);
            $('#ProsesExportRekap, #ProsesExportRincian').each(function () {
                $(this).find('.isi-saring').remove().end().append($.map(saring, function (isi) {
                    return $('<input type="hidden" class="isi-saring">').attr('name', isi.name).val(isi.value);
                }));
            });
            $('#ProsesExportRekap').find('[name="waktu"]').val(hasil.waktu).end().find('button').prop('disabled', false);
            tampilkanGrafik(hasil);
        }).fail(function (xhr, status) {
            if (status !== 'abort') {
                $('.label-periode').text(labelPeriode || '-');
                $('#NotifikasiLaporan').html($('<div class="mb-3"></div>').html(pesanGagal(xhr)));
            }
        });
    }

    // Pilihan bulan hanya tampil pada periode bulanan
    $('#FilterPeriode').on('change', function () {
        $('#BarisFilterBulan').toggleClass('d-none', this.value !== 'Bulanan');
    });
    $('#ProsesFilterLaporan').on('submit', function () {
        $('#ModalFilter').modal('hide');
        muatData();
    });

    // ---- Tabel rincian dengan gulir tanpa batas ----
    var formRincian = $('#ProsesExportRincian');
    var statusTabel = $('#StatusRincianLaporan');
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
        permintaanTabel = $.ajax({ type: 'POST', url: folder + 'RincianLaporan.php', data: formRincian.serialize() + '&' + $.param({ posisi: posisi, nomor: nomor }), dataType: 'json' }).done(function (hasil) {
            permintaanTabel = null;
            $('#TabelRincianLaporan').append(hasil.html);
            if (hasil.jumlah !== undefined) {
                $('#InfoRincianLaporan').text(labelPeriode + ' - ' + angka.format(hasil.jumlah) + ' data' + (hasil.csv ? '. Karena datanya banyak, export berupa file CSV.' : ''));
                $('#ButtonExportRincian').prop('disabled', hasil.jumlah === 0);
            }
            posisi = hasil.posisi;
            nomor = hasil.nomor;
            selesai = posisi === '';
            statusTabel.html(selesai ? '<small class="text-muted">' + (nomor ? 'Semua data sudah ditampilkan.' : 'Tidak ada data pada periode ini.') + '</small>' : '');
            amatiUlang();
        }).fail(function (xhr, status) {
            if (status !== 'abort') {
                permintaanTabel = null;
                statusTabel.html(pesanGagal(xhr)).append('<button type="button" class="btn btn-sm btn-outline-dark mt-2" id="ButtonMuatUlangRincian"><i class="bi bi-arrow-repeat"></i> Coba Lagi</button>');
            }
        });
    }

    // Pengamatan dimulai ulang setelah baris bertambah, karena bagian bawah tabel mungkin masih terlihat
    var pengamat = new IntersectionObserver(function (daftar) {
        if (daftar[0].isIntersecting && !$('#ButtonMuatUlangRincian').length) {
            muatBaris();
        }
    }, { root: document.querySelector('#AreaRincianLaporan'), rootMargin: '0px 0px 80px 0px' });
    function amatiUlang() {
        pengamat.disconnect();
        if (!selesai) {
            pengamat.observe(statusTabel[0]);
        }
    }

    // Buka rincian sesuai baris yang dipilih
    $('#TabelLaporan').on('click', '.baris-laporan', function () {
        if (permintaanTabel) {
            permintaanTabel.abort();
            permintaanTabel = null;
        }
        formRincian.find('[name="waktu"]').val($(this).data('waktu'));
        $('#JudulRincianLaporan').text($(this).data('judul'));
        $('#InfoRincianLaporan').text(labelPeriode);
        $('#ButtonExportRincian').prop('disabled', true);
        $('#TabelRincianLaporan').empty();
        $('#AreaRincianLaporan').scrollTop(0);
        posisi = '';
        nomor = 0;
        selesai = false;
        $('#ModalRincianLaporan').modal('show');
        muatBaris();
    });
    statusTabel.on('click', '#ButtonMuatUlangRincian', function () {
        muatBaris();
    });
    $('#ModalRincianLaporan').on('hidden.bs.modal', function () {
        pengamat.disconnect();
        selesai = true;
    });

    muatData();
});
