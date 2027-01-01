$(document).ready(function () {
    var folder = '_Page/Pembelian/';

    // Tampilkan daftar pembelian dan retur beserta filter dan pagination
    var muatTabel = FormAjax.tabel({ target: '#TabelPembelian', url: folder + 'TabelPembelian.php' });

    // Hubungkan modal dengan isinya
    FormAjax.modal({ modal: '#ModalDetailPembelian', target: '#FormDetailPembelian', url: folder + 'FormDetailPembelian.php', kunci: 'id_transaksi' });
    FormAjax.modal({ modal: '#ModalDetailSupplier', target: '#FormDetailSupplier', url: '_Page/Supplier/FormDetailSupplier.php', kunci: 'id_supplier' });

    // Muat isi halaman detail; permintaan lama dibatalkan agar isinya tidak tertukar
    var permintaan = null;
    function muatDetail(id) {
        var target = $('#DetailPembelian').html('Loading...');
        permintaan = $.post(folder + 'DetailPembelian.php', { id_transaksi: id }).done(function (data) {
            target.html(data);
        }).fail(function (xhr, status) {
            if (status !== 'abort') {
                target.html(xhr.responseText || '<div class="alert alert-danger mb-0"><small>Terjadi kesalahan koneksi ke server.</small></div>');
            }
        });
    }

    // Tampilkan halaman sesuai alamat browser: daftar, tambah, edit, atau detail
    function tampilkanHalaman() {
        if (permintaan) {
            permintaan.abort();
        }
        var alamat = new URLSearchParams(window.location.search);
        var id = alamat.get('detail');
        var halaman = '#HalamanDaftarPembelian';
        if (/^\d+$/.test(id || '') && $('#HalamanDetailPembelian').length) {
            halaman = '#HalamanDetailPembelian';
            muatDetail(id);
        } else if ((alamat.has('tambah') || /^\d+$/.test(alamat.get('edit') || '')) && $('#HalamanTambahPembelian').length) {
            halaman = '#HalamanTambahPembelian';
            idEdit = alamat.has('tambah') ? '' : alamat.get('edit');
            muatFormTambah();
        }
        $('.halaman-pembelian').addClass('d-none');
        $(halaman).removeClass('d-none');
        $('#KembaliDariFormPembelian').toggleClass('d-none', halaman !== '#HalamanTambahPembelian');
        window.scrollTo(0, 0);
    }

    // Berpindah halaman tanpa memuat ulang; alamat ikut berubah agar tombol Kembali pada browser berfungsi
    function bukaHalaman(parameter) {
        window.history.pushState(null, '', 'index.php?Page=Pembelian' + parameter);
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
    $(document).on('click', '.buka-detail-pembelian', function () {
        bukaHalaman('&detail=' + $(this).data('id'));
    });
    $('#LihatSelengkapnya').on('click', function () {
        var id = $('#IdDetailPembelian').val();
        if (id) {
            $('#ModalDetailPembelian').modal('hide');
            bukaHalaman('&detail=' + id);
        }
    });
    $('.kembali-ke-daftar').on('click', function (e) {
        e.preventDefault();
        bukaHalaman('');
    });

    // ---- Tambah dan edit pembelian ----
    // idEdit berisi ID transaksi pada mode edit dan kosong pada mode tambah
    var idEdit = '';
    var token = $('#ProsesTambahPembelian [name="csrf_token"]').val();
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

    // Supplier, nomor faktur, waktu, dan PPN dikirim bersama setiap permintaan karena menentukan pemeriksaan dan total
    function konteks(tambahan) {
        return $.extend({
            id_transaksi: idEdit,
            id_supplier: $('#SupplierPembelian').val() || '',
            nomor_faktur: $('#FakturPembelian').val() || '',
            waktu_sekarang: $('#WaktuSekarangPembelian').val() || '1',
            datetime_transaksi: $('#WaktuPembelian').val() || '',
            ppn_persen: $('#PpnPembelian').val() || ''
        }, tambahan);
    }

    // Muat form lalu tampilkan rincian: draft yang masih tersimpan, atau isi transaksi pada mode edit
    function muatFormTambah() {
        tagihan = null;
        $('#JudulFormPembelian').text(idEdit ? 'Edit Pembelian' : 'Tambah Pembelian');
        $('#TabelKeranjangPembelian').html('');
        $('#TambahRincianPembelian, #BukaScanPembelian').prop('disabled', true);
        $('.total-rincian-pembelian').text(rupiah(0));
        $('#NotifikasiScanPembelian').html('');
        var target = $('#FormTambahPembelian').html('Loading...');
        permintaan = $.post(folder + 'FormTambahPembelian.php', { id_transaksi: idEdit, csrf_token: token }).done(function (data) {
            target.html(data);
            // Tanpa isian berarti server menolak, misalnya karena pembelian sudah memiliki retur
            if (!$('#SupplierPembelian').length) {
                return;
            }
            if (idEdit) {
                $('#JudulFormPembelian').text('Edit Pembelian ' + $('#KodeEditPembelian').data('kode'));
            }
            $('#TambahRincianPembelian, #BukaScanPembelian').prop('disabled', false);
            FormAjax.select2(target);
            muatKeranjang();
            $('#BukaScanPembelian').trigger('focus');
        }).fail(function (xhr, status) {
            if (status !== 'abort') {
                target.html(xhr.responseText || gagalKoneksi);
            }
        });
    }

    // Hitung ulang rincian di server; tombol simpan aktif jika semua rincian dapat disimpan
    function muatKeranjang() {
        if (permintaanKeranjang) {
            permintaanKeranjang.abort();
        }
        $('#SimpanPembelian').prop('disabled', true);
        permintaanKeranjang = $.ajax({ type: 'POST', url: folder + 'TabelKeranjangPembelian.php', data: konteks(), dataType: 'json' }).done(function (data) {
            tagihan = data;
            $('#TabelKeranjangPembelian').html(data.html);
            $('.total-rincian-pembelian').text(rupiah(data.total));
            $('#NilaiPpnPembelian').text(rupiah(data.ppn));
            $('#TotalTagihanPembelian').text(rupiah(data.jumlah));
            $('#JumlahTampilPembelian').val(data.jumlah);
            $('#PeringatanFakturPembelian').text(data.faktur).toggleClass('d-none', !data.faktur);
            if ($('#WaktuSekarangPembelian').val() === '1') {
                $('#WaktuPembelian').val(data.waktu);
                $('#TanggalPembelian').val(data.waktu.slice(0, 10));
                $('#JamPembelian').val(data.waktu.slice(11, 16));
            }
            hitungBayar();
        }).fail(function (xhr, status) {
            if (status !== 'abort') {
                tagihan = null;
                $('#NotifikasiScanPembelian').html(xhr.responseText || gagalKoneksi);
            }
        });
    }

    // Tampilkan kembalian atau sisa utang serta isian yang dibutuhkan
    function hitungBayar() {
        if (!tagihan) {
            return;
        }
        // Pembelian dengan beberapa pembayaran tidak memiliki isian uang yang dibayarkan
        var terbayar = $('#TerbayarPembelian').data('nominal');
        var cash = terbayar === undefined ? angka($('#CashPembelian').val()) : terbayar;
        var kurang = Math.max(0, tagihan.jumlah - cash);
        var berlebih = terbayar !== undefined && cash > tagihan.jumlah;
        $('#LabelKembalianPembelian').text(kurang > 0 ? 'Sisa Utang' : (berlebih ? 'Tagihan kurang dari yang sudah dibayar' : 'Kembalian'));
        $('#KembalianPembelian').text(rupiah(kurang > 0 ? kurang : cash - tagihan.jumlah)).toggleClass('text-danger', kurang > 0 || berlebih);
        // Isian yang disembunyikan dinonaktifkan agar tidak ikut diperiksa dan dikirim
        var dibayar = Math.min(cash, tagihan.jumlah) > 0;
        $('.bagian-bayar-pembelian').toggleClass('d-none', !dibayar).find('select').prop('disabled', !dibayar);
        var utang = kurang > 0 && tagihan.baris > 0;
        $('.bagian-tempo-pembelian').toggleClass('d-none', !utang).find('input').prop('disabled', !utang);
        $('#SimpanPembelian').prop('disabled', tagihan.baris === 0 || tagihan.galat || berlebih);
    }

    // Perubahan supplier, nomor faktur, waktu, dan PPN memeriksa serta menghitung ulang rincian
    $(document).on('change', '.bagian-waktu-pembelian', function () {
        var tanggal = $('#TanggalPembelian').val();
        var jam = $('#JamPembelian').val();
        $('#WaktuPembelian').val(tanggal && jam ? tanggal + 'T' + jam.slice(0, 5) : '').trigger('change');
    });
    $(document).on('change', '#WaktuPembelian', function () {
        $('#WaktuSekarangPembelian').val('0');
        $('#TempoPembelian').attr('min', this.value.slice(0, 10));
    });
    $(document).on('change', '#SupplierPembelian, #FakturPembelian, #WaktuPembelian, #PpnPembelian', function () {
        $('#NotifikasiScanPembelian').html('');
        muatKeranjang();
    });
    $(document).on('input', '#CashPembelian', hitungBayar);
    $(document).on('click', '#UangPasPembelian', function () {
        $('#CashPembelian').val(titik(tagihan ? tagihan.jumlah : 0));
        hitungBayar();
    });
    $(document).on('change', '#TempoPembelian', function () {
        var peringatan = $('#PeringatanPembelian').attr('max', this.value);
        if (!peringatan.val() || peringatan.val() > this.value) {
            peringatan.val(this.value);
        }
    });

    // Kirim perubahan rincian satu per satu agar scan cepat tetap tersimpan berurutan
    var antrean = $.Deferred().resolve().promise();
    // Pesan ditampilkan pada modal scan selama modal tersebut terbuka
    function areaPesan() {
        return $($('#ModalScanPembelian').hasClass('show') ? '#NotifikasiModalScan' : '#NotifikasiScanPembelian');
    }
    function kirimRincian(url, data, berhasil) {
        antrean = antrean.then(function () {
            var selesai = $.Deferred();
            $.post(folder + url, konteks($.extend({ csrf_token: token }, data))).done(function (hasil) {
                var sukses = $('<div>').html(hasil).find('[id$="Berhasil"]').text() === 'Success';
                areaPesan().html(sukses ? '' : hasil);
                if (sukses) {
                    berhasil();
                }
            }).fail(function (xhr) {
                areaPesan().html(xhr.responseText || gagalKoneksi);
            }).always(function () {
                selesai.resolve();
            });
            return selesai.promise();
        });
    }
    $('#ScanPembelian').on('submit', function (e) {
        e.preventDefault();
        var input = $('#KodeScanPembelian');
        var kode = $.trim(input.val());
        input.val('').trigger('focus');
        if (kode) {
            kirimRincian('ProsesScanPembelian.php', { kode_barang: kode }, function () {
                $('#NotifikasiModalScan').html($('<div class="alert alert-success mb-0">').append($('<small>').text('Barang ' + kode + ' ditambahkan.')));
                muatKeranjang();
            });
        }
    });
    $('#ModalScanPembelian').on('show.bs.modal', function () {
        $('#KodeScanPembelian').val('');
        $('#NotifikasiScanPembelian, #NotifikasiModalScan').html('');
    }).on('shown.bs.modal', function () {
        $('#KodeScanPembelian').trigger('focus');
    });
    $(document).on('click', '.hapus-rincian-pembelian', function () {
        $(this).prop('disabled', true);
        kirimRincian('ProsesHapusRincianPembelian.php', { id_transaksi_bulk: $(this).data('id') }, muatKeranjang);
    });

    // Form rincian barang
    var permintaanRincian = null;
    function bukaRincian(id) {
        $('#JudulRincianPembelian').text(id ? 'Edit Rincian' : 'Tambah Rincian');
        $('#NotifikasiRincianPembelian').html('');
        $('#ProsesRincianPembelian button[type="submit"]').prop('disabled', true);
        $('#ModalRincianPembelian').modal('show');
        isiRincian('#FormRincianPembelian', 'FormRincianPembelian.php', { id_transaksi_bulk: id || 0 });
    }
    function isiRincian(selector, url, data) {
        if (permintaanRincian) {
            permintaanRincian.abort();
        }
        var target = $(selector).html('Loading...');
        permintaanRincian = $.post(folder + url, konteks(data)).done(function (hasil) {
            target.html(hasil);
            FormAjax.select2(target);
            $('#SatuanRincian').data('konversi', $('#SatuanRincian option:selected').data('konversi'));
            hitungRincian();
        }).fail(function (xhr, status) {
            if (status !== 'abort') {
                target.html(xhr.responseText || gagalKoneksi);
            }
        });
    }
    $('#TambahRincianPembelian').on('click', function () {
        bukaRincian(0);
    });
    $(document).on('click', '.edit-rincian-pembelian', function () {
        bukaRincian($(this).data('id'));
    });
    $(document).on('change', '#BarangRincian', function () {
        $('#ProsesRincianPembelian button[type="submit"]').prop('disabled', true);
        $('#NotifikasiRincianPembelian').html('');
        if (this.value) {
            isiRincian('#IsianRincianPembelian', 'IsianRincianPembelian.php', { id_barang: this.value });
        }
    });

    // Perkiraan subtotal, diskon, dan total; angka akhirnya dihitung ulang di server
    function hitungRincian() {
        var siap = $('#HargaRincian').length > 0;
        $('#ProsesRincianPembelian button[type="submit"]').prop('disabled', !siap);
        if (!siap) {
            return;
        }
        var sub = Math.floor((angka($('#HargaRincian').val()) * Math.round((parseFloat($('#QtyRincian').val()) || 0) * 100) + 50) / 100);
        var isi = angka($('#DiskonRincian').val());
        var persen = $('#JenisDiskonRincian').val() === 'Persen';
        var diskon = Math.min(sub, persen ? Math.floor((sub * isi + 50) / 100) : isi);
        $('#SubtotalRincian').text(rupiah(sub));
        $('#NilaiDiskonRincian').text((diskon > 0 ? '- ' : '') + rupiah(diskon));
        $('#TotalRincian').text(rupiah(sub - diskon));
    }
    $(document).on('input change', '.hitung-rincian', hitungRincian);

    // Harga mengikuti isi satuan yang dipilih, contoh: Rp 10.000 per Pcs menjadi Rp 120.000 per Lusin
    $(document).on('change', '#SatuanRincian', function () {
        var baru = $(this).find('option:selected').data('konversi');
        var harga = $('#HargaRincian');
        if (harga.val() !== '') {
            harga.val(titik(Math.round(angka(harga.val()) / $(this).data('konversi') * baru)));
        }
        $(this).data('konversi', baru);
        hitungRincian();
    });

    // Isian batch baru hanya aktif jika dipilih
    $(document).on('change', '#BatchRincian', function () {
        var baru = this.value === 'baru';
        $('.bagian-batch-baru').toggleClass('d-none', !baru).find('input').prop('disabled', !baru);
    });
    $(document).on('change', '#KedaluwarsaRincian', function () {
        $('#PeringatanRincian').attr('max', this.value);
    });
    $('#ModalRincianPembelian').on('hidden.bs.modal', function () {
        if (permintaanRincian) {
            permintaanRincian.abort();
        }
        $('#FormRincianPembelian').html('');
    });

    // Supplier, waktu, dan PPN ikut dikirim bersama form rincian
    $('#ProsesRincianPembelian').on('submit', function () {
        var form = $(this);
        form.find('.konteks-pembelian').remove();
        $.each(konteks(), function (nama, nilai) {
            $('<input>', { type: 'hidden', class: 'konteks-pembelian', name: nama }).val(nilai).appendTo(form);
        });
    });
    FormAjax.form({ form: '#ProsesRincianPembelian', url: folder + 'ProsesRincianPembelian.php', notifikasi: '#NotifikasiRincianPembelian', berhasil: function () {
        $('#ModalRincianPembelian').modal('hide');
        $('#NotifikasiScanPembelian').html('');
        muatKeranjang();
    } });

    // Supplier dan barang baru langsung terpilih setelah disimpan
    function pilihBaru(selector, hasil) {
        var data = JSON.parse(hasil);
        $(selector).append(new Option(data.text, data.id, true, true)).trigger('change');
    }
    $('#ModalSupplierPembelian').on('show.bs.modal', function () {
        $('#ProsesSupplierPembelian')[0].reset();
        $('#NotifikasiSupplierPembelian').html('');
    });
    FormAjax.form({ form: '#ProsesSupplierPembelian', url: folder + 'ProsesSupplierPembelian.php', notifikasi: '#NotifikasiSupplierPembelian', berhasil: function (hasil) {
        $('#ModalSupplierPembelian').modal('hide');
        pilihBaru('#SupplierPembelian', hasil);
        FormAjax.toast('Supplier baru berhasil disimpan.');
    } });
    // Dibuka lewat JavaScript karena data-bs-toggle menutup modal rincian yang sedang terbuka
    $(document).on('click', '#BarangBaruPembelian', function () {
        $('#ModalBarangPembelian').modal('show');
    });
    FormAjax.modal({ modal: '#ModalBarangPembelian', target: '#FormBarangPembelian', url: folder + 'FormBarangPembelian.php', notifikasi: '#NotifikasiBarangPembelian' });
    FormAjax.form({ form: '#ProsesBarangPembelian', url: folder + 'ProsesBarangPembelian.php', notifikasi: '#NotifikasiBarangPembelian', berhasil: function (hasil) {
        $('#ModalBarangPembelian').modal('hide');
        pilihBaru('#BarangRincian', hasil);
        FormAjax.toast('Barang baru berhasil disimpan.');
    } });

    // Kosongkan transaksi dari awal
    $('#ModalResetPembelian').on('show.bs.modal', function () {
        $('#NotifikasiResetPembelian').html('');
        $('#ProsesResetPembelian [name="id_transaksi"]').val(idEdit);
        $('#PesanResetPembelian').text(idEdit ? 'Seluruh perubahan dibatalkan dan isian kembali seperti data tersimpan. Lanjutkan?' : 'Seluruh rincian dan isian pembayaran akan dikosongkan. Lanjutkan?');
    });
    FormAjax.form({ form: '#ProsesResetPembelian', url: folder + 'ProsesHapusRincianPembelian.php', notifikasi: '#NotifikasiResetPembelian', berhasil: function () {
        $('#ModalResetPembelian').modal('hide');
        muatFormTambah();
    } });

    // Simpan transaksi; jika ditolak, rincian dihitung ulang agar pengguna melihat data terbaru
    $('#ProsesTambahPembelian').on('submit', function (e) {
        e.preventDefault();
        var tombol = $('#SimpanPembelian');
        if (tombol.prop('disabled')) {
            return;
        }
        tombol.prop('disabled', true);
        var notifikasi = $('#NotifikasiTambahPembelian').html('<div class="spinner-border text-secondary" role="status"><span class="visually-hidden">Memproses</span></div>');
        $.post(folder + (idEdit ? 'ProsesEditPembelian.php' : 'ProsesTambahPembelian.php'), $(this).serialize()).done(function (data) {
            notifikasi.html(data);
            if (notifikasi.find('#NotifikasiTambahPembelianBerhasil').text() !== 'Success') {
                muatKeranjang();
                return;
            }
            var hasil = JSON.parse(notifikasi.find('.pesan-peringatan').text());
            notifikasi.html('');
            tagihan = null;
            FormAjax.toast('Pembelian ' + hasil.kode + ' berhasil ' + (idEdit ? 'diperbarui' : 'disimpan') + '. Kembalian ' + rupiah(hasil.kembalian) + '.');
            // Form yang sudah tersimpan diganti pada riwayat browser agar tidak terbuka kembali
            window.history.replaceState(null, '', 'index.php?Page=Pembelian' + ($('#HalamanDetailPembelian').length ? '&detail=' + hasil.id : ''));
            tampilkanHalaman();
            muatTabel(idEdit ? undefined : 1);
        }).fail(function (xhr) {
            notifikasi.html(xhr.responseText || gagalKoneksi);
            muatKeranjang();
        });
    });
    $('#PilihTambahPembelian').on('click', function () {
        $('#ModalPilihPembelian').modal('hide');
        bukaHalaman('&tambah=1');
    });
    $(document).on('click', '.buka-edit-pembelian', function () {
        bukaHalaman('&edit=' + $(this).data('id'));
    });

    // ---- Hapus pembelian ----
    FormAjax.modal({ modal: '#ModalHapusPembelian', target: '#FormHapusPembelian', url: folder + 'FormHapusPembelian.php', kunci: 'id_transaksi', notifikasi: '#NotifikasiHapusPembelian' });
    FormAjax.form({ form: '#ProsesHapusPembelian', url: folder + 'ProsesHapusPembelian.php', notifikasi: '#NotifikasiHapusPembelian', berhasil: function () {
        $('#ModalHapusPembelian').modal('hide');
        FormAjax.toast('Pembelian berhasil dihapus.');
        muatTabel();
    } });

    // ---- Pembayaran: daftar pada modal utama, form pada sub modal yang dibuka di atasnya ----
    FormAjax.modal({ modal: '#ModalPembayaranPembelian', target: '#FormPembayaranPembelian', url: folder + 'FormPembayaranPembelian.php', kunci: 'id_transaksi' });
    $.each({ Tambah: ['id_transaksi', 'disimpan'], Edit: ['id_transaksi_pembayaran', 'diperbarui'], Hapus: ['id_transaksi_pembayaran', 'dihapus'] }, function (aksi, isi) {
        var nama = aksi + 'PembayaranPembelian';
        FormAjax.modal({ modal: '#Modal' + nama, target: '#Form' + nama, url: folder + 'Form' + nama + '.php', kunci: isi[0], notifikasi: '#Notifikasi' + nama });
        FormAjax.form({ form: '#Proses' + nama, url: folder + 'Proses' + nama + '.php', notifikasi: '#Notifikasi' + nama, berhasil: function () {
            $('#Modal' + nama).modal('hide');
            FormAjax.toast('Pembayaran berhasil ' + isi[1] + '.');
            muatPembayaran();
            muatTabel();
        } });
    });
    function muatPembayaran() {
        var id = $('#PembayaranAktif').data('id');
        $.post(folder + 'FormPembayaranPembelian.php', { id_transaksi: id }).done(function (data) {
            // Diabaikan jika modal sudah ditutup atau menampilkan transaksi lain
            if ($('#PembayaranAktif').data('id') === id) {
                $('#FormPembayaranPembelian').html(data);
            }
        }).fail(function (xhr) {
            $('#FormPembayaranPembelian').html(xhr.responseText || gagalKoneksi);
        });
    }
    $(document).on('click', '.tombol-pembayaran', function () {
        bootstrap.Modal.getOrCreateInstance($($(this).data('modal'))[0]).show(this);
    });

    // Tampilkan sisa setelah pembayaran dan minta tempo jika transaksi belum memilikinya
    function hitungNominal(input) {
        var form = input.closest('form');
        var sisa = parseInt(input.data('sisa'), 10) || 0;
        var nominal = angka(input.val());
        var info = 'Sisa ' + input.data('sebutan') + ' setelah pembayaran: ' + rupiah(Math.max(0, sisa - nominal));
        if (nominal > sisa) {
            info = 'Nominal melebihi ' + rupiah(sisa);
        } else if (nominal === sisa) {
            info = 'Lunas';
        }
        form.find('.info-nominal').text(info).toggleClass('text-danger', nominal > sisa);
        form.find('.bagian-tempo').toggleClass('d-none', nominal >= sisa).find('input').prop('disabled', nominal >= sisa);
    }
    $(document).on('input', '.input-nominal-bayar', function () {
        hitungNominal($(this));
    });
    $(document).on('click', '.tombol-lunasi', function () {
        var input = $(this).siblings('.input-nominal-bayar');
        hitungNominal(input.val(titik(input.data('sisa'))));
    });
    $(document).ajaxComplete(function (e, xhr, opsi) {
        if (/Form(Tambah|Edit)PembayaranPembelian\.php$/.test(opsi.url)) {
            $('.input-nominal-bayar').each(function () {
                hitungNominal($(this));
            });
        }
    });
    $(document).on('change', '.form-pembayaran-pembelian .tanggal-tempo', function () {
        var peringatan = $(this).closest('form').find('.tanggal-peringatan').attr('max', this.value);
        if (!peringatan.val() || peringatan.val() > this.value) {
            peringatan.val(this.value);
        }
    });

    // ---- Nota dan export ----
    // ID transaksi diambil dari menu opsi, modal detail, atau halaman detail
    $(document).on('click', '.cetak-nota-pembelian', function () {
        var id = $(this).data('id') || ($(this).closest('.modal').length ? $('#IdDetailPembelian').val() : new URLSearchParams(window.location.search).get('detail'));
        if (id) {
            var form = $('#FormNotaPembelian');
            form.find('[name="id_transaksi"]').val(id);
            form[0].submit();
        }
    });

    // Ringkasan export mengikuti filter tabel; tombol export aktif setelah datanya tersedia
    $('#ModalExportPembelian').on('show.bs.modal', function () {
        var target = $('#FormExportPembelian').html('Loading...');
        var tombol = $('#ProsesExportPembelian button[type="submit"]').prop('disabled', true);
        $.post(folder + 'FormExportPembelian.php', $('#ProsesFilter').serialize()).done(function (data) {
            target.html(data);
            tombol.prop('disabled', target.find('[name="ShortBy"]').length === 0);
        }).fail(function (xhr) {
            target.html(xhr.responseText || gagalKoneksi);
        });
    });
    $('#ProsesExportPembelian').on('submit', function () {
        $('#ModalExportPembelian').modal('hide');
    });

    // Pemeriksaan data dijalankan ulang setiap kali modal dibuka
    $('#ModalPemeriksaanPembelian').on('show.bs.modal', function () {
        var target = $('#PemeriksaanPembelian').html('Loading...');
        $.post(folder + 'PemeriksaanPembelian.php').done(function (data) {
            target.html(data);
        }).fail(function (xhr) {
            target.html(xhr.responseText || gagalKoneksi);
        });
    });

    // ---- Retur pembelian ----
    $('#PilihTambahRetur').on('click', function () {
        $('#ModalPilihPembelian').one('hidden.bs.modal', function () {
            $('#ModalReturPembelian').modal('show');
        }).modal('hide');
    });
    FormAjax.modal({ modal: '#ModalReturPembelian', target: '#FormReturPembelian', url: folder + 'FormReturPembelian.php', notifikasi: '#NotifikasiReturPembelian' });
    FormAjax.modal({ modal: '#ModalHapusReturPembelian', target: '#FormHapusReturPembelian', url: folder + 'FormHapusReturPembelian.php', kunci: 'id_transaksi', notifikasi: '#NotifikasiHapusReturPembelian' });

    // Nilai retur dihitung server; tombol simpan aktif setelah hitungan terakhir selesai
    var permintaanRetur = null;
    var tundaRetur = null;
    function batalHitungRetur() {
        clearTimeout(tundaRetur);
        if (permintaanRetur) {
            permintaanRetur.abort();
        }
        $('#SimpanReturPembelian').prop('disabled', true);
    }
    $('#ModalReturPembelian').on('show.bs.modal hidden.bs.modal', batalHitungRetur);
    $(document).on('change', '#PembelianRetur', function () {
        batalHitungRetur();
        $('#NotifikasiReturPembelian').html('');
        var target = $('#IsianReturPembelian').html(this.value ? 'Loading...' : '');
        if (!this.value) {
            return;
        }
        permintaanRetur = $.post(folder + 'IsianReturPembelian.php', { id_transaksi: this.value }).done(function (data) {
            target.html(data);
            // Rincian tunggal langsung dipilih
            var pilihan = target.find('[name="id_transaksi_rincian"]:enabled');
            if (pilihan.length === 1) {
                pilihan.prop('checked', true).trigger('change');
            }
        }).fail(function (xhr, status) {
            if (status !== 'abort') {
                target.html(xhr.responseText || gagalKoneksi);
            }
        });
    });
    $(document).on('change', '#IsianReturPembelian [name="id_transaksi_rincian"]', function () {
        $('#BagianReturPembelian').removeClass('d-none');
        var sisa = $(this).data('sisa');
        $('#QtyRetur').attr('max', sisa).val(Math.min(1, sisa));
        $('#InfoStokRetur').text($(this).data('info'));
        hitungRetur();
    });
    $(document).on('input', '#QtyRetur', function () {
        batalHitungRetur();
        tundaRetur = setTimeout(hitungRetur, 300);
    });
    function hitungRetur() {
        batalHitungRetur();
        $('#NotifikasiReturPembelian').html('');
        permintaanRetur = $.ajax({ type: 'POST', url: folder + 'HitungReturPembelian.php', dataType: 'json', data: {
            id_transaksi_rincian: $('#IsianReturPembelian [name="id_transaksi_rincian"]:checked').val(),
            qty: $('#QtyRetur').val()
        } }).done(function (data) {
            $('#NilaiTampilRetur').val(data.jumlah);
            $('#NilaiRetur').text(rupiah(data.jumlah));
            $('#InfoPpnRetur').text(data.ppn > 0 ? '(termasuk PPN ' + rupiah(data.ppn) + ')' : '');
            $('#PotongRetur').text(rupiah(data.potong));
            $('#BarisPotongRetur').toggleClass('d-none', data.potong === 0);
            $('#KembaliRetur').text(rupiah(data.kembali));
            // Kas hanya diperlukan jika nilai retur melebihi sisa utang
            $('#BagianUangRetur').toggleClass('d-none', data.kembali === 0).find('select').prop('disabled', data.kembali === 0);
            $('#SimpanReturPembelian').prop('disabled', false);
        }).fail(function (xhr, status) {
            if (status !== 'abort') {
                $('#NilaiTampilRetur').val('');
                $('#NilaiRetur, #PotongRetur, #KembaliRetur').text('Rp 0');
                $('#BagianUangRetur').addClass('d-none');
                $('#NotifikasiReturPembelian').html(xhr.responseText || gagalKoneksi);
            }
        });
    }

    FormAjax.form({ form: '#ProsesReturPembelian', url: folder + 'ProsesReturPembelian.php', notifikasi: '#NotifikasiReturPembelian', berhasil: function (kode) {
        $('#ModalReturPembelian').modal('hide');
        FormAjax.toast('Retur pembelian ' + kode + ' berhasil disimpan.');
        muatTabel(1);
    } });
    FormAjax.form({ form: '#ProsesHapusReturPembelian', url: folder + 'ProsesHapusReturPembelian.php', notifikasi: '#NotifikasiHapusReturPembelian', berhasil: function () {
        $('#ModalHapusReturPembelian').modal('hide');
        FormAjax.toast('Retur pembelian berhasil dihapus.');
        muatTabel();
    } });

    // Sub modal ditempatkan di atas modal pemanggil, lalu gulir modal pemanggil dipulihkan setelah ditutup
    $('.sub-modal').on('show.bs.modal', function () {
        $(this).css('z-index', 1065);
        setTimeout(function () {
            $('.modal-backdrop').last().css('z-index', 1060);
        }, 0);
    }).on('hidden.bs.modal', function () {
        if ($('.modal.show').length) {
            $('body').addClass('modal-open').css('overflow', 'hidden');
        }
    });

    // Alamat yang memuat ID transaksi langsung membuka halaman detail
    tampilkanHalaman();
});
