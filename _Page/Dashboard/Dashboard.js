var dashboardAreaChart = null;

// Mendapatkan zona waktu perangkat user
function getUserTimezone() {
    var timezoneFromLogin = $('#dashboard_timezone_label').data('timezone');
    if (timezoneFromLogin) {
        return timezoneFromLogin;
    }

    try {
        var tz = Intl.DateTimeFormat().resolvedOptions().timeZone;
        return tz ? tz : 'Asia/Jakarta';
    } catch (e) {
        return 'Asia/Jakarta';
    }
}

// Efek animasi counter angka pada stat card
function animateCounter($el, targetValue, prefix, suffix) {
    var startValue = parseFloat($el.attr('data-target')) || 0;
    var endValue = parseFloat(targetValue) || 0;
    $el.attr('data-target', endValue);

    if (startValue === endValue && $el.text().trim() !== '') {
        return;
    }

    $({ val: startValue }).stop(true, true).animate({ val: endValue }, {
        duration: 800,
        easing: 'swing',
        step: function () {
            var formatted = Math.round(this.val).toLocaleString('id-ID');
            $el.text((prefix || '') + formatted + (suffix || ''));
        },
        complete: function () {
            var formatted = Math.round(endValue).toLocaleString('id-ID');
            $el.text((prefix || '') + formatted + (suffix || ''));
        }
    });
}

// Menampilkan Jumlah Jenis Item Barang
function CountOfBarang() {
    $.ajax({
        type: 'POST',
        url: '_Page/Dashboard/CountOfBarang.php',
        dataType: 'json',
        success: function (response) {
            if (response.status === 'Success') {
                animateCounter($('#put_count_item_barang'), response.raw_item_barang, '', ' Item');
            } else {
                $('#notifikasi_proses').html('<div class="alert alert-danger"><small>' + response.message + '</small></div>');
            }
        }
    });
}

// Menampilkan Jumlah Rupiah Penjualan
function CountOfPenjualan() {
    $.ajax({
        type: 'POST',
        url: '_Page/Dashboard/CountOfPenjualan.php',
        dataType: 'json',
        success: function (response) {
            if (response.status === 'Success') {
                animateCounter($('#put_nominal_penjualan'), response.raw_nominal_penjualan, 'Rp ', '');
            } else {
                $('#notifikasi_proses').html('<div class="alert alert-danger"><small>' + response.message + '</small></div>');
            }
        }
    });
}

// Menampilkan Jumlah Rupiah Pembelian
function CountOfPembelian() {
    $.ajax({
        type: 'POST',
        url: '_Page/Dashboard/CountOfPembelian.php',
        dataType: 'json',
        success: function (response) {
            if (response.status === 'Success') {
                animateCounter($('#put_nominal_pembelian'), response.raw_nominal_pembelian, 'Rp ', '');
            } else {
                $('#notifikasi_proses').html('<div class="alert alert-danger"><small>' + response.message + '</small></div>');
            }
        }
    });
}

// Menampilkan Jumlah Rupiah Biaya Operasional
function CountOfTransaksiOperasional() {
    $.ajax({
        type: 'POST',
        url: '_Page/Dashboard/CountOfTransaksiOperasional.php',
        dataType: 'json',
        success: function (response) {
            if (response.status === 'Success') {
                animateCounter($('#put_nominal_transaksi'), response.raw_nominal_transaksi, 'Rp ', '');
            } else {
                $('#notifikasi_proses').html('<div class="alert alert-danger"><small>' + response.message + '</small></div>');
            }
        }
    });
}

// Menampilkan Grafik Area Penjualan & Pembelian (Jan-Des tahun aktual user)
function ShowGrafikJualBeli() {
    var chartElement = document.querySelector('#chart');
    if (!chartElement) {
        return;
    }

    var userTz = getUserTimezone();
    $.ajax({
        type: 'POST',
        url: '_Page/Dashboard/ProsesHitungJualBeli.php',
        data: { timezone: userTz },
        dataType: 'json',
        success: function (response) {
            if (response.status !== 'Success') {
                $('#notifikasi_proses').html('<div class="alert alert-danger"><small>' + response.message + '</small></div>');
                return;
            }

            if (response.tahun) {
                $('#chart_tahun_label').text(response.tahun);
            }
            var newSeries = [
                { name: 'Penjualan', data: response.penjualan },
                { name: 'Pembelian', data: response.pembelian }
            ];

            if (dashboardAreaChart) {
                dashboardAreaChart.updateSeries(newSeries);
                return;
            }

            var options = {
                chart: {
                    type: 'area',
                    height: 350,
                    toolbar: { show: false }
                },
                colors: ['#285de8', '#07856f'],
                stroke: {
                    curve: 'smooth',
                    width: 2
                },
                fill: {
                    type: 'gradient',
                    gradient: {
                        shadeIntensity: 1,
                        opacityFrom: 0.45,
                        opacityTo: 0.08,
                        stops: [0, 90, 100]
                    }
                },
                series: newSeries,
                xaxis: {
                    categories: response.categories
                },
                yaxis: {
                    labels: {
                        formatter: function (value) {
                            return new Intl.NumberFormat('id-ID', {
                                style: 'currency',
                                currency: 'IDR',
                                maximumFractionDigits: 0
                            }).format(value);
                        }
                    }
                },
                tooltip: {
                    y: {
                        formatter: function (value) {
                            return new Intl.NumberFormat('id-ID', {
                                style: 'currency',
                                currency: 'IDR',
                                maximumFractionDigits: 0
                            }).format(value);
                        }
                    }
                },
                dataLabels: {
                    enabled: false
                }
            };

            dashboardAreaChart = new ApexCharts(chartElement, options);
            dashboardAreaChart.render();
        }
    });
}

// Menampilkan 10 Transaksi Terbaru dalam list group
function ShowTransaksiTerbaru() {
    $.ajax({
        type: 'POST',
        url: '_Page/Dashboard/ShowTransaksiTerbaru.php',
        dataType: 'json',
        success: function (response) {
            $('#dashboard_penjualan').html(response.penjualan || '');
            $('#dashboard_pembelian').html(response.pembelian || '');
            $('#dashboard_operasional').html(response.operasional || '');
            $('#dashboard_stok').html(response.stok || '');
        },
        error: function () {
            $('.dashboard-activity-row .list-group').html('<li class="list-group-item text-danger small">Gagal memuat data dashboard.</li>');
        }
    });
}

// Memuat seluruh data dashboard (realtime)
function refreshDashboardData() {
    CountOfBarang();
    CountOfPenjualan();
    CountOfPembelian();
    CountOfTransaksiOperasional();
    ShowGrafikJualBeli();
    ShowTransaksiTerbaru();
}

// Menampilkan jam digital berdasarkan zona waktu saat user login
function tampilkanJam() {
    var waktu = new Date();
    var jam = new Intl.DateTimeFormat('en-GB', {
        timeZone: getUserTimezone(),
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
        hourCycle: 'h23'
    }).format(waktu);
    $('#jam_menarik').text(jam);
}

// Menampilkan tanggal berdasarkan zona waktu saat user login
function tampilkanTanggal() {
    var waktu = new Date();
    var options = {
        weekday: 'long',
        year: 'numeric',
        month: 'long',
        day: 'numeric',
        timeZone: getUserTimezone()
    };
    $('#tanggal_menarik').text(waktu.toLocaleDateString('id-ID', options));
}

$(document).ready(function () {
    tampilkanTanggal();
    tampilkanJam();
    setInterval(function () {
        tampilkanTanggal();
        tampilkanJam();
    }, 1000);

    refreshDashboardData();
    // Pembaruan data dashboard secara realtime setiap 15 detik
    setInterval(refreshDashboardData, 15000);
});
