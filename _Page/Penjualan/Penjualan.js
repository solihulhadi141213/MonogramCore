$(document).ready(function () {
    var folder = '_Page/Penjualan/';

    // Tampilkan daftar penjualan dan retur beserta filter dan pagination
    var muatTabel = FormAjax.tabel({ target: '#TabelPenjualan', url: folder + 'TabelPenjualan.php' });

    // Hubungkan modal dengan isinya
    FormAjax.modal({ modal: '#ModalDetailPenjualan', target: '#FormDetailPenjualan', url: folder + 'FormDetailPenjualan.php', kunci: 'id_transaksi' });
    FormAjax.modal({ modal: '#ModalDetailAnggota', target: '#FormDetailAnggota', url: '_Page/Anggota/FormDetailAnggota.php', kunci: 'id_anggota' });
    FormAjax.modal({ modal: '#ModalPengaturanPenjualan', target: '#FormPengaturanPenjualan', url: folder + 'FormPengaturanPenjualan.php', notifikasi: '#NotifikasiPengaturanPenjualan' });

    // Simpan PPN bawaan
    FormAjax.form({ form: '#ProsesPengaturanPenjualan', url: folder + 'ProsesPengaturanPenjualan.php', notifikasi: '#NotifikasiPengaturanPenjualan', berhasil: function () {
        $('#ModalPengaturanPenjualan').modal('hide');
        FormAjax.toast('Pengaturan PPN berhasil disimpan.');
    } });

    // Muat isi halaman detail; permintaan lama dibatalkan agar isinya tidak tertukar
    var permintaan = null;
    function muatDetail(id) {
        var target = $('#DetailPenjualan').html('Loading...');
        permintaan = $.post(folder + 'DetailPenjualan.php', { id_transaksi: id }).done(function (data) {
            target.html(data);
        }).fail(function (xhr, status) {
            if (status !== 'abort') {
                target.html(xhr.responseText || '<div class="alert alert-danger mb-0"><small>Terjadi kesalahan koneksi ke server.</small></div>');
            }
        });
    }

    // Tampilkan halaman sesuai alamat browser: daftar, tambah, atau detail
    function tampilkanHalaman() {
        if (permintaan) {
            permintaan.abort();
        }
        var alamat = new URLSearchParams(window.location.search);
        var id = alamat.get('detail');
        var halaman = '#HalamanDaftarPenjualan';
        if (/^\d+$/.test(id || '') && $('#HalamanDetailPenjualan').length) {
            halaman = '#HalamanDetailPenjualan';
            muatDetail(id);
        } else if (alamat.has('tambah') && $('#HalamanTambahPenjualan').length) {
            halaman = '#HalamanTambahPenjualan';
            muatFormTambah();
        }
        $('.halaman-penjualan').addClass('d-none');
        $(halaman).removeClass('d-none');
        window.scrollTo(0, 0);
    }

    // Berpindah halaman tanpa memuat ulang; alamat ikut berubah agar tombol Kembali pada browser berfungsi
    function bukaHalaman(parameter) {
        window.history.pushState(null, '', 'index.php?Page=Penjualan' + parameter);
        tampilkanHalaman();
        if (!parameter) {
            muatTabel();
        }
    }
    $(window).on('popstate', function () {
        // Modal yang masih terbuka ditutup agar tidak menghalangi halaman
        $('.modal.show').modal('hide');
        tampilkanHalaman();
        muatTabel();
    });
    $(document).on('click', '.buka-detail-penjualan', function () {
        bukaHalaman('&detail=' + $(this).data('id'));
    });
    $('#LihatSelengkapnya').on('click', function () {
        var id = $('#IdDetailPenjualan').val();
        if (id) {
            $('#ModalDetailPenjualan').modal('hide');
            bukaHalaman('&detail=' + id);
        }
    });
    $('.kembali-ke-daftar').on('click', function (e) {
        e.preventDefault();
        bukaHalaman('');
    });
    // ---- Tambah penjualan ----
    var token = $('#ProsesTambahPenjualan [name="csrf_token"]').val();
    var tagihan = null;
    var permintaanKeranjang = null;
    var gagalKoneksi = '<div class="alert alert-danger mb-0"><small>Terjadi kesalahan koneksi ke server.</small></div>';

    // Pembantu angka rupiah bulat
    function angka(teks) {
        return parseInt(String(teks || '').replace(/\D/g, ''), 10) || 0;
    }
    function titik(nilai) {
        return String(nilai).replace(/\B(?=(\d{3})+$)/g, '.');
    }
    function rupiah(nilai) {
        return 'Rp ' + titik(nilai);
    }

    // Member, waktu, dan PPN dikirim bersama setiap permintaan karena menentukan diskon dan total
    function konteks(tambahan) {
        return $.extend({
            id_anggota: $('#MemberPenjualan').val() || '',
            waktu_sekarang: $('#WaktuSekarangPenjualan').val() || '1',
            datetime_transaksi: $('#WaktuPenjualan').val() || '',
            ppn_persen: $('#PpnPenjualan').val() || ''
        }, tambahan);
    }

    // Muat form kosong lalu tampilkan rincian yang masih tersimpan di server
    function muatFormTambah() {
        tagihan = null;
        $('#SimpanPenjualan').prop('disabled', true);
        $('#NotifikasiTambahPenjualan, #NotifikasiScanPenjualan').html('');
        var target = $('#FormTambahPenjualan').html('Loading...');
        permintaan = $.post(folder + 'FormTambahPenjualan.php').done(function (data) {
            target.html(data);
            FormAjax.select2(target);
            muatKeranjang();
            $('#KodeScanPenjualan').val('').trigger('focus');
        }).fail(function (xhr, status) {
            if (status !== 'abort') {
                target.html(xhr.responseText || gagalKoneksi);
            }
        });
    }

    // Hitung ulang rincian di server; tombol simpan aktif jika semua rincian dapat dijual
    function muatKeranjang() {
        if (permintaanKeranjang) {
            permintaanKeranjang.abort();
        }
        $('#SimpanPenjualan').prop('disabled', true);
        var sebelum = tagihan;
        permintaanKeranjang = $.ajax({ type: 'POST', url: folder + 'TabelKeranjangPenjualan.php', data: konteks(), dataType: 'json' }).done(function (data) {
            tagihan = data;
            $('#TabelKeranjangPenjualan').html(data.html);
            $('#TotalRincianPenjualan').text(rupiah(data.total));
            $('#NilaiPpnPenjualan').text(rupiah(data.ppn));
            $('#TotalTagihanPenjualan').text(rupiah(data.jumlah));
            $('#JumlahTampilPenjualan').val(data.jumlah);
            if ($('#WaktuSekarangPenjualan').val() === '1') {
                $('#WaktuPenjualan').val(data.waktu);
            }
            // Beri tahu kasir jika total berubah tanpa ada rincian yang ditambah atau dihapus
            if (sebelum && sebelum.berubah && sebelum.jumlah !== data.jumlah) {
                $('#NotifikasiScanPenjualan').html($('<div class="alert alert-info mb-0">').append($('<small>').text('Total tagihan berubah dari ' + rupiah(sebelum.jumlah) + ' menjadi ' + rupiah(data.jumlah) + ' setelah diskon dan PPN dihitung ulang.')));
            }
            hitungBayar();
        }).fail(function (xhr, status) {
            if (status !== 'abort') {
                tagihan = null;
                $('#NotifikasiScanPenjualan').html(xhr.responseText || gagalKoneksi);
            }
        });
    }

    // Tampilkan kembalian atau sisa piutang serta isian yang dibutuhkan
    function hitungBayar() {
        if (!tagihan) {
            return;
        }
        var cash = angka($('#CashPenjualan').val());
        var kurang = Math.max(0, tagihan.jumlah - cash);
        var member = Boolean($('#MemberPenjualan').val());
        $('#LabelKembalianPenjualan').text(kurang > 0 ? (member ? 'Sisa Piutang' : 'Kurang Bayar') : 'Kembalian');
        $('#KembalianPenjualan').text(rupiah(kurang > 0 ? kurang : cash - tagihan.jumlah)).toggleClass('text-danger', kurang > 0);
        // Isian yang disembunyikan dinonaktifkan agar tidak ikut diperiksa dan dikirim
        var dibayar = Math.min(cash, tagihan.jumlah) > 0;
        $('.bagian-bayar-penjualan').toggleClass('d-none', !dibayar).find('select').prop('disabled', !dibayar);
        var piutang = kurang > 0 && tagihan.baris > 0;
        $('.bagian-tempo-penjualan').toggleClass('d-none', !piutang);
        $('.bagian-tempo-penjualan .butuh-member').toggleClass('d-none', member);
        $('.bagian-tempo-penjualan .row').toggleClass('d-none', !member).find('input').prop('disabled', !piutang || !member);
        $('#SimpanPenjualan').prop('disabled', tagihan.baris === 0 || tagihan.galat || (kurang > 0 && !member));
    }

    // Perubahan member, waktu, dan PPN menghitung ulang diskon serta total
    $(document).on('change', '#WaktuPenjualan', function () {
        $('#WaktuSekarangPenjualan').val('0');
        $('#TempoPenjualan').attr('min', this.value.slice(0, 10));
    });
    $(document).on('change', '#MemberPenjualan, #WaktuPenjualan, #PpnPenjualan', function () {
        $('#NotifikasiScanPenjualan').html('');
        if (tagihan) {
            tagihan.berubah = tagihan.baris > 0;
        }
        muatKeranjang();
    });
    $(document).on('input', '#CashPenjualan', hitungBayar);
    $(document).on('click', '.cash-cepat', function () {
        var nominal = $(this).data('nominal');
        $('#CashPenjualan').val(titik(nominal === 'pas' ? (tagihan ? tagihan.jumlah : 0) : nominal));
        hitungBayar();
    });
    $(document).on('change', '#TempoPenjualan', function () {
        var peringatan = $('#PeringatanPenjualan').attr('max', this.value);
        if (!peringatan.val() || peringatan.val() > this.value) {
            peringatan.val(this.value);
        }
    });

    // Kirim perubahan rincian satu per satu agar scan cepat tetap tersimpan berurutan
    var antrean = $.Deferred().resolve().promise();
    function kirimRincian(url, data, berhasil) {
        antrean = antrean.then(function () {
            var selesai = $.Deferred();
            $.post(folder + url, konteks($.extend({ csrf_token: token }, data))).done(function (hasil) {
                var isi = $('<div>').html(hasil);
                var sukses = isi.find('[id$="Berhasil"]').text() === 'Success';
                $('#NotifikasiScanPenjualan').html(sukses ? '' : hasil);
                if (sukses) {
                    berhasil();
                }
            }).fail(function (xhr) {
                $('#NotifikasiScanPenjualan').html(xhr.responseText || gagalKoneksi);
            }).always(function () {
                selesai.resolve();
            });
            return selesai.promise();
        });
    }
    $('#ScanPenjualan').on('submit', function (e) {
        e.preventDefault();
        var input = $('#KodeScanPenjualan');
        var kode = $.trim(input.val());
        input.val('').trigger('focus');
        if (kode) {
            kirimRincian('ProsesScanPenjualan.php', { kode_barang: kode }, muatKeranjang);
        }
    });
    $(document).on('click', '.hapus-rincian-penjualan', function () {
        $(this).prop('disabled', true);
        kirimRincian('ProsesHapusRincianPenjualan.php', { id_transaksi_bulk: $(this).data('id') }, muatKeranjang);
    });

    // Form rincian barang
    var permintaanRincian = null;
    function bukaRincian(id) {
        $('#JudulRincianPenjualan').text(id ? 'Edit Rincian' : 'Tambah Rincian');
        $('#NotifikasiRincianPenjualan').html('');
        $('#ProsesRincianPenjualan button[type="submit"]').prop('disabled', true);
        $('#ModalRincianPenjualan').modal('show');
        isiRincian('#FormRincianPenjualan', 'FormRincianPenjualan.php', { id_transaksi_bulk: id || 0 });
    }
    function isiRincian(selector, url, data) {
        if (permintaanRincian) {
            permintaanRincian.abort();
        }
        var target = $(selector).html('Loading...');
        permintaanRincian = $.post(folder + url, konteks(data)).done(function (hasil) {
            target.html(hasil);
            FormAjax.select2(target);
            hitungRincian();
        }).fail(function (xhr, status) {
            if (status !== 'abort') {
                target.html(xhr.responseText || gagalKoneksi);
            }
        });
    }
    $('#TambahRincianPenjualan').on('click', function () {
        bukaRincian(0);
    });
    $(document).on('click', '.edit-rincian-penjualan', function () {
        bukaRincian($(this).data('id'));
    });
    $(document).on('change', '#BarangRincian', function () {
        $('#ProsesRincianPenjualan button[type="submit"]').prop('disabled', true);
        $('#NotifikasiRincianPenjualan').html('');
        if (this.value) {
            isiRincian('#IsianRincianPenjualan', 'IsianRincianPenjualan.php', { id_barang: this.value });
        }
    });

    // Perkiraan subtotal, diskon, dan total; angka akhirnya dihitung ulang di server
    function hitungRincian() {
        var harga = $('#HargaRincian option:selected').data('harga');
        $('#ProsesRincianPenjualan button[type="submit"]').prop('disabled', harga === undefined);
        if (harga === undefined) {
            return;
        }
        var satuan = Math.round(harga * $('#SatuanRincian option:selected').data('konversi'));
        var sub = Math.floor((satuan * Math.round((parseFloat($('#QtyRincian').val()) || 0) * 100) + 50) / 100);
        var diskon = Math.floor((sub * $('#DiskonRincian').data('persen') + 50) / 100);
        $('#SubtotalRincian').text(rupiah(sub));
        $('#DiskonRincian').text('- ' + rupiah(diskon));
        $('#TotalRincian').text(rupiah(sub - diskon));
    }
    $(document).on('input change', '.hitung-rincian', hitungRincian);
    $('#ModalRincianPenjualan').on('hidden.bs.modal', function () {
        if (permintaanRincian) {
            permintaanRincian.abort();
        }
        $('#FormRincianPenjualan').html('');
        $('#KodeScanPenjualan').trigger('focus');
    });
    // Member, waktu, dan PPN ikut dikirim bersama form rincian
    $('#ProsesRincianPenjualan').on('submit', function () {
        var form = $(this);
        form.find('.konteks-penjualan').remove();
        $.each(konteks(), function (nama, nilai) {
            $('<input>', { type: 'hidden', class: 'konteks-penjualan', name: nama }).val(nilai).appendTo(form);
        });
    });
    FormAjax.form({ form: '#ProsesRincianPenjualan', url: folder + 'ProsesRincianPenjualan.php', notifikasi: '#NotifikasiRincianPenjualan', berhasil: function () {
        $('#ModalRincianPenjualan').modal('hide');
        $('#NotifikasiScanPenjualan').html('');
        muatKeranjang();
    } });

    // Kosongkan transaksi dari awal
    $('#ModalResetPenjualan').on('show.bs.modal', function () {
        $('#NotifikasiResetPenjualan').html('');
    });
    FormAjax.form({ form: '#ProsesResetPenjualan', url: folder + 'ProsesHapusRincianPenjualan.php', notifikasi: '#NotifikasiResetPenjualan', berhasil: function () {
        $('#ModalResetPenjualan').modal('hide');
        muatFormTambah();
    } });

    // Simpan transaksi; jika ditolak, rincian dihitung ulang agar kasir melihat data terbaru
    $('#ProsesTambahPenjualan').on('submit', function (e) {
        e.preventDefault();
        var tombol = $('#SimpanPenjualan');
        if (tombol.prop('disabled')) {
            return;
        }
        tombol.prop('disabled', true);
        var notifikasi = $('#NotifikasiTambahPenjualan').html('<div class="spinner-border text-secondary" role="status"><span class="visually-hidden">Memproses</span></div>');
        $.post(folder + 'ProsesTambahPenjualan.php', $(this).serialize()).done(function (data) {
            notifikasi.html(data);
            if (notifikasi.find('#NotifikasiTambahPenjualanBerhasil').text() !== 'Success') {
                muatKeranjang();
                return;
            }
            var hasil = JSON.parse(notifikasi.find('.pesan-peringatan').text());
            notifikasi.html('');
            tagihan = null;
            FormAjax.toast('Penjualan ' + hasil.kode + ' berhasil disimpan. Kembalian ' + rupiah(hasil.kembalian) + '.');
            // Form yang sudah tersimpan diganti pada riwayat browser agar tidak terbuka kembali
            window.history.replaceState(null, '', 'index.php?Page=Penjualan' + ($('#HalamanDetailPenjualan').length ? '&detail=' + hasil.id : ''));
            tampilkanHalaman();
            muatTabel(1);
        }).fail(function (xhr) {
            notifikasi.html(xhr.responseText || gagalKoneksi);
            muatKeranjang();
        });
    });
    $('#PilihTambahPenjualan').on('click', function () {
        $('#ModalPilihPenjualan').modal('hide');
        bukaHalaman('&tambah=1');
    });
    tampilkanHalaman();
});
