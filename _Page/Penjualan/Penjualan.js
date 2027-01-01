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

    // Tampilkan halaman sesuai alamat browser: daftar, tambah, edit, atau detail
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
        } else if ((alamat.has('tambah') || /^\d+$/.test(alamat.get('edit') || '')) && $('#HalamanTambahPenjualan').length) {
            halaman = '#HalamanTambahPenjualan';
            idEdit = alamat.has('tambah') ? '' : alamat.get('edit');
            muatFormTambah();
        }
        $('.halaman-penjualan').addClass('d-none');
        $(halaman).removeClass('d-none');
        $('#KembaliDariFormPenjualan').toggleClass('d-none', halaman !== '#HalamanTambahPenjualan');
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

    // ---- Tambah dan edit penjualan ----
    // idEdit berisi ID transaksi pada mode edit dan kosong pada mode tambah
    var idEdit = '';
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
            id_transaksi: idEdit,
            id_anggota: $('#MemberPenjualan').val() || '',
            waktu_sekarang: $('#WaktuSekarangPenjualan').val() || '1',
            datetime_transaksi: $('#WaktuPenjualan').val() || '',
            ppn_persen: $('#PpnPenjualan').val() || ''
        }, tambahan);
    }

    // Muat form lalu tampilkan rincian: draft yang masih tersimpan, atau isi transaksi pada mode edit
    function muatFormTambah() {
        tagihan = null;
        $('#JudulFormPenjualan').text(idEdit ? 'Edit Penjualan' : 'Tambah Penjualan');
        $('#TabelKeranjangPenjualan').html('');
        $('#TambahRincianPenjualan, #BukaScanPenjualan').prop('disabled', true);
        $('.total-rincian-penjualan').text(rupiah(0));
        $('#NotifikasiScanPenjualan').html('');
        var target = $('#FormTambahPenjualan').html('Loading...');
        permintaan = $.post(folder + 'FormTambahPenjualan.php', { id_transaksi: idEdit, csrf_token: token }).done(function (data) {
            target.html(data);
            // Tanpa isian berarti server menolak, misalnya karena penjualan sudah memiliki retur
            if (!$('#MemberPenjualan').length) {
                return;
            }
            if (idEdit) {
                $('#JudulFormPenjualan').text('Edit Penjualan ' + $('#KodeEditPenjualan').data('kode'));
            }
            $('#TambahRincianPenjualan, #BukaScanPenjualan').prop('disabled', false);
            FormAjax.select2(target);
            muatKeranjang();
            $('#BukaScanPenjualan').trigger('focus');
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
            $('.total-rincian-penjualan').text(rupiah(data.total));
            $('#NilaiPpnPenjualan').text(rupiah(data.ppn));
            $('#TotalTagihanPenjualan').text(rupiah(data.jumlah));
            $('#JumlahTampilPenjualan').val(data.jumlah);
            if ($('#WaktuSekarangPenjualan').val() === '1') {
                $('#WaktuPenjualan').val(data.waktu);
                $('#TanggalPenjualan').val(data.waktu.slice(0, 10));
                $('#JamPenjualan').val(data.waktu.slice(11, 16));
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
        // Penjualan dengan beberapa pembayaran tidak memiliki isian cash
        var terbayar = $('#TerbayarPenjualan').data('nominal');
        var cash = terbayar === undefined ? angka($('#CashPenjualan').val()) : terbayar;
        var kurang = Math.max(0, tagihan.jumlah - cash);
        var member = Boolean($('#MemberPenjualan').val());
        var berlebih = terbayar !== undefined && cash > tagihan.jumlah;
        $('#LabelKembalianPenjualan').text(kurang > 0 ? (member ? 'Sisa Piutang' : 'Kurang Bayar') : (berlebih ? 'Tagihan kurang dari yang sudah dibayar' : 'Kembalian'));
        $('#KembalianPenjualan').text(rupiah(kurang > 0 ? kurang : cash - tagihan.jumlah)).toggleClass('text-danger', kurang > 0 || berlebih);
        // Isian yang disembunyikan dinonaktifkan agar tidak ikut diperiksa dan dikirim
        var dibayar = Math.min(cash, tagihan.jumlah) > 0;
        $('.bagian-bayar-penjualan').toggleClass('d-none', !dibayar).find('select').prop('disabled', !dibayar);
        var piutang = kurang > 0 && tagihan.baris > 0;
        $('.bagian-tempo-penjualan').toggleClass('d-none', !piutang);
        $('.bagian-tempo-penjualan .butuh-member').toggleClass('d-none', member);
        $('.bagian-tempo-penjualan .row').toggleClass('d-none', !member).find('input').prop('disabled', !piutang || !member);
        $('#SimpanPenjualan').prop('disabled', tagihan.baris === 0 || tagihan.galat || berlebih || (kurang > 0 && !member));
    }

    // Perubahan member, waktu, dan PPN menghitung ulang diskon serta total
    $(document).on('change', '.bagian-waktu-penjualan', function () {
        var tanggal = $('#TanggalPenjualan').val();
        var jam = $('#JamPenjualan').val();
        $('#WaktuPenjualan').val(tanggal && jam ? tanggal + 'T' + jam.slice(0, 5) : '').trigger('change');
    });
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
    // Pesan ditampilkan pada modal scan selama modal tersebut terbuka
    function areaPesan() {
        return $($('#ModalScanPenjualan').hasClass('show') ? '#NotifikasiModalScan' : '#NotifikasiScanPenjualan');
    }
    function kirimRincian(url, data, berhasil) {
        antrean = antrean.then(function () {
            var selesai = $.Deferred();
            $.post(folder + url, konteks($.extend({ csrf_token: token }, data))).done(function (hasil) {
                var isi = $('<div>').html(hasil);
                var sukses = isi.find('[id$="Berhasil"]').text() === 'Success';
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
    $('#ScanPenjualan').on('submit', function (e) {
        e.preventDefault();
        var input = $('#KodeScanPenjualan');
        var kode = $.trim(input.val());
        input.val('').trigger('focus');
        if (kode) {
            kirimRincian('ProsesScanPenjualan.php', { kode_barang: kode }, function () {
                $('#NotifikasiModalScan').html($('<div class="alert alert-success mb-0">').append($('<small>').text('Barang ' + kode + ' ditambahkan.')));
                muatKeranjang();
            });
        }
    });
    $('#ModalScanPenjualan').on('show.bs.modal', function () {
        $('#KodeScanPenjualan').val('');
        $('#NotifikasiScanPenjualan, #NotifikasiModalScan').html('');
    }).on('shown.bs.modal', function () {
        $('#KodeScanPenjualan').trigger('focus');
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
        var pilihan = $('#HargaRincian option:selected');
        var harga = pilihan.data('harga');
        $('#ProsesRincianPenjualan button[type="submit"]').prop('disabled', harga === undefined);
        if (harga === undefined) {
            return;
        }
        var satuan = Math.round(harga * $('#SatuanRincian option:selected').data('konversi'));
        var sub = Math.floor((satuan * Math.round((parseFloat($('#QtyRincian').val()) || 0) * 100) + 50) / 100);
        var persen = pilihan.data('diskon');
        var diskon = Math.floor((sub * persen + 50) / 100);
        $('#PersenRincian').text(persen).closest('.row').toggleClass('d-none', persen === 0);
        $('#SubtotalRincian').text(rupiah(sub));
        $('#DiskonRincian').text('- ' + rupiah(diskon));
        var manual = Math.min(sub - diskon, angka($('#DiskonManualRincian').val()));
        $('#NilaiDiskonManual').text('- ' + rupiah(manual)).closest('.row').toggleClass('d-none', manual === 0);
        $('#TotalRincian').text(rupiah(sub - diskon - manual));
    }
    // Harga saat transaksi hanya berlaku untuk satuan aslinya, sehingga keduanya disesuaikan bersama
    $(document).on('change', '#SatuanRincian', function () {
        var asal = $('#HargaRincian option[data-satuan]');
        if (asal.length && asal.is(':selected') && String(asal.data('satuan')) !== this.value) {
            $('#HargaRincian').val($('#HargaRincian option').not(asal).first().val());
        }
    });
    $(document).on('change', '#HargaRincian', function () {
        var satuan = $(this).find('option:selected').data('satuan');
        if (satuan !== undefined) {
            $('#SatuanRincian').val(satuan);
        }
    });
    $(document).on('input change', '.hitung-rincian', hitungRincian);
    $('#ModalRincianPenjualan').on('hidden.bs.modal', function () {
        if (permintaanRincian) {
            permintaanRincian.abort();
        }
        $('#FormRincianPenjualan').html('');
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
        $('#ProsesResetPenjualan [name="id_transaksi"]').val(idEdit);
        $('#PesanResetPenjualan').text(idEdit ? 'Seluruh perubahan dibatalkan dan isian kembali seperti data tersimpan. Lanjutkan?' : 'Seluruh rincian dan isian pembayaran akan dikosongkan. Lanjutkan?');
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
        $.post(folder + (idEdit ? 'ProsesEditPenjualan.php' : 'ProsesTambahPenjualan.php'), $(this).serialize()).done(function (data) {
            notifikasi.html(data);
            if (notifikasi.find('#NotifikasiTambahPenjualanBerhasil').text() !== 'Success') {
                muatKeranjang();
                return;
            }
            var hasil = JSON.parse(notifikasi.find('.pesan-peringatan').text());
            notifikasi.html('');
            tagihan = null;
            // Penjualan baru menampilkan kembalian dan tombol cetak; tanpa izin cetak cukup pemberitahuan
            if (!idEdit && $('#ModalSelesaiPenjualan').length) {
                $('#KodeSelesaiPenjualan').text(hasil.kode);
                $('#KembalianSelesaiPenjualan').text(rupiah(hasil.kembalian));
                $('#ModalSelesaiPenjualan').data('id', hasil.id).modal('show');
            } else {
                FormAjax.toast('Penjualan ' + hasil.kode + ' berhasil ' + (idEdit ? 'diperbarui' : 'disimpan') + '. Kembalian ' + rupiah(hasil.kembalian) + '.');
            }
            // Form yang sudah tersimpan diganti pada riwayat browser agar tidak terbuka kembali
            window.history.replaceState(null, '', 'index.php?Page=Penjualan' + ($('#HalamanDetailPenjualan').length ? '&detail=' + hasil.id : ''));
            tampilkanHalaman();
            muatTabel(idEdit ? undefined : 1);
        }).fail(function (xhr) {
            notifikasi.html(xhr.responseText || gagalKoneksi);
            muatKeranjang();
        });
    });
    $('#PilihTambahPenjualan').on('click', function () {
        $('#ModalPilihPenjualan').modal('hide');
        bukaHalaman('&tambah=1');
    });
    $(document).on('click', '.buka-edit-penjualan', function () {
        bukaHalaman('&edit=' + $(this).data('id'));
    });

    // Persetujuan kas minus disimpan pada form karena isi notifikasi dikosongkan saat form dikirim
    $(document).on('change', '.setuju-minus', function () {
        $(this).closest('form').find('[name="persetujuan"]').val(this.checked ? this.value : '');
    });

    // ---- Hapus penjualan ----
    FormAjax.modal({ modal: '#ModalHapusPenjualan', target: '#FormHapusPenjualan', url: folder + 'FormHapusPenjualan.php', kunci: 'id_transaksi', notifikasi: '#NotifikasiHapusPenjualan' });
    FormAjax.form({ form: '#ProsesHapusPenjualan', url: folder + 'ProsesHapusPenjualan.php', notifikasi: '#NotifikasiHapusPenjualan', berhasil: function () {
        $('#ModalHapusPenjualan').modal('hide');
        FormAjax.toast('Penjualan berhasil dihapus.');
        muatTabel();
    } });

    // ---- Pembayaran: daftar pada modal utama, form pada sub modal yang dibuka di atasnya ----
    FormAjax.modal({ modal: '#ModalPembayaranPenjualan', target: '#FormPembayaranPenjualan', url: folder + 'FormPembayaranPenjualan.php', kunci: 'id_transaksi' });
    $.each({ Tambah: ['id_transaksi', 'disimpan'], Edit: ['id_transaksi_pembayaran', 'diperbarui'], Hapus: ['id_transaksi_pembayaran', 'dihapus'] }, function (aksi, isi) {
        var nama = aksi + 'PembayaranPenjualan';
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
        $.post(folder + 'FormPembayaranPenjualan.php', { id_transaksi: id }).done(function (data) {
            // Diabaikan jika modal sudah ditutup atau menampilkan transaksi lain
            if ($('#PembayaranAktif').data('id') === id) {
                $('#FormPembayaranPenjualan').html(data);
            }
        }).fail(function (xhr) {
            $('#FormPembayaranPenjualan').html(xhr.responseText || gagalKoneksi);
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
        if (/Form(Tambah|Edit)PembayaranPenjualan\.php$/.test(opsi.url)) {
            $('.input-nominal-bayar').each(function () {
                hitungNominal($(this));
            });
        }
    });
    $(document).on('change', '.form-pembayaran-penjualan .tanggal-tempo, #ProsesReturPenjualan .tanggal-tempo', function () {
        var peringatan = $(this).closest('form').find('.tanggal-peringatan').attr('max', this.value);
        if (!peringatan.val() || peringatan.val() > this.value) {
            peringatan.val(this.value);
        }
    });

    // ---- Nota dan export ----
    // ID transaksi diambil dari menu opsi, modal yang terbuka, atau halaman detail
    $(document).on('click', '.cetak-nota-simple, .cetak-nota-besar', function () {
        var modal = $(this).closest('.modal');
        var id = $(this).data('id') || modal.data('id');
        if (!id && modal.is('#ModalDetailPenjualan')) {
            id = $('#IdDetailPenjualan').val();
        } else if (!id && !modal.length) {
            id = new URLSearchParams(window.location.search).get('detail');
        }
        if (id) {
            var form = $('#FormNotaPenjualan').attr('action', folder + ($(this).hasClass('cetak-nota-simple') ? 'NotaSimplePenjualan.php' : 'NotaBesarPenjualan.php'));
            form.find('[name="id_transaksi"]').val(id);
            form[0].submit();
        }
    });
    $('#ModalSelesaiPenjualan').on('shown.bs.modal', function () {
        $(this).find('.cetak-nota-simple').trigger('focus');
    });

    // Ringkasan export mengikuti filter tabel; tombol export aktif setelah datanya tersedia
    $('#ModalExportPenjualan').on('show.bs.modal', function () {
        var target = $('#FormExportPenjualan').html('Loading...');
        var tombol = $('#ProsesExportPenjualan button[type="submit"]').prop('disabled', true);
        $.post(folder + 'FormExportPenjualan.php', $('#ProsesFilter').serialize()).done(function (data) {
            target.html(data);
            tombol.prop('disabled', target.find('[name="ShortBy"]').length === 0);
        }).fail(function (xhr) {
            target.html(xhr.responseText || gagalKoneksi);
        });
    });
    $('#ProsesExportPenjualan').on('submit', function () {
        $('#ModalExportPenjualan').modal('hide');
    });

    // Pemeriksaan data dijalankan ulang setiap kali modal dibuka
    $('#ModalPemeriksaanPenjualan').on('show.bs.modal', function () {
        var target = $('#PemeriksaanPenjualan').html('Loading...');
        $.post(folder + 'PemeriksaanPenjualan.php').done(function (data) {
            target.html(data);
        }).fail(function (xhr) {
            target.html(xhr.responseText || gagalKoneksi);
        });
    });

    // ---- Retur penjualan ----
    $('#PilihTambahRetur').on('click', function () {
        $('#ModalPilihPenjualan').one('hidden.bs.modal', function () {
            $('#ModalReturPenjualan').modal('show');
        }).modal('hide');
    });
    FormAjax.modal({ modal: '#ModalReturPenjualan', target: '#FormReturPenjualan', url: folder + 'FormReturPenjualan.php', notifikasi: '#NotifikasiReturPenjualan' });
    FormAjax.modal({ modal: '#ModalHapusReturPenjualan', target: '#FormHapusReturPenjualan', url: folder + 'FormHapusReturPenjualan.php', kunci: 'id_transaksi', notifikasi: '#NotifikasiHapusReturPenjualan' });

    // Hasil hitungan server untuk rincian dan QTY yang sedang diisi; null selama belum siap disimpan
    var retur = null;
    var permintaanRetur = null;
    var tundaRetur = null;
    function batalHitungRetur() {
        clearTimeout(tundaRetur);
        if (permintaanRetur) {
            permintaanRetur.abort();
        }
        retur = null;
        $('#SimpanReturPenjualan').prop('disabled', true);
    }
    $('#ModalReturPenjualan').on('show.bs.modal hidden.bs.modal', batalHitungRetur);
    $(document).on('change', '#PenjualanRetur', function () {
        batalHitungRetur();
        $('#NotifikasiReturPenjualan').html('');
        var target = $('#IsianReturPenjualan').html(this.value ? 'Loading...' : '');
        if (!this.value) {
            return;
        }
        permintaanRetur = $.post(folder + 'IsianReturPenjualan.php', { id_transaksi: this.value }).done(function (data) {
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
    $(document).on('change', '#IsianReturPenjualan [name="id_transaksi_rincian"]', function () {
        $('#BagianReturPenjualan').removeClass('d-none');
        var sisa = $(this).data('sisa');
        $('#QtyRetur').attr('max', sisa).val(Math.min(1, sisa));
        infoStokRetur();
        hitungRetur();
    });
    $(document).on('change', '#KondisiRetur', infoStokRetur);
    function infoStokRetur() {
        var kondisi = $('#KondisiRetur').val();
        var adaStok = $('#IsianReturPenjualan [name="id_transaksi_rincian"]:checked').data('stok') === 1;
        var info = kondisi === 'Rusak' ? 'Barang rusak hanya dicatat dan tidak menambah stok.' : 'Barang kembali ke stok beserta batch asalnya.';
        $('#InfoStokRetur').text(!kondisi ? '' : (adaStok ? info : 'Data barang sudah dihapus, sehingga stok tidak berubah.'));
    }
    $(document).on('input', '#QtyRetur', function () {
        batalHitungRetur();
        tundaRetur = setTimeout(hitungRetur, 300);
    });
    function hitungRetur() {
        batalHitungRetur();
        $('#NotifikasiReturPenjualan').html('');
        permintaanRetur = $.ajax({ type: 'POST', url: folder + 'HitungReturPenjualan.php', dataType: 'json', data: {
            id_transaksi_rincian: $('#IsianReturPenjualan [name="id_transaksi_rincian"]:checked').val(),
            qty: $('#QtyRetur').val()
        } }).done(function (data) {
            retur = data;
            $('#NilaiTampilRetur').val(data.jumlah);
            $('#NilaiRetur').text(rupiah(data.jumlah));
            $('#InfoPpnRetur').text(data.ppn > 0 ? '(termasuk PPN ' + rupiah(data.ppn) + ')' : '');
            $('#PotongRetur').text(rupiah(data.potong));
            $('#BarisPotongRetur').toggleClass('d-none', data.potong === 0);
            $('#KembaliRetur').text(rupiah(data.kembali));
            $('#UangRetur').val(data.kembali > 0 ? titik(data.kembali) : '');
            hitungUangRetur();
        }).fail(function (xhr, status) {
            if (status !== 'abort') {
                $('#NilaiTampilRetur').val('');
                $('#NilaiRetur, #PotongRetur, #KembaliRetur').text('Rp 0');
                $('#BagianUangRetur').addClass('d-none');
                $('#NotifikasiReturPenjualan').html(xhr.responseText || gagalKoneksi);
            }
        });
    }

    // Uang yang kurang dari nilai kembali menjadi utang sehingga membutuhkan tanggal tempo
    function hitungUangRetur() {
        if (!retur) {
            return;
        }
        var uang = angka($('#UangRetur').val());
        var kurang = retur.kembali - uang;
        $('#BagianUangRetur').toggleClass('d-none', retur.kembali === 0);
        $('.bagian-kas-retur').toggleClass('d-none', uang === 0).find('select').prop('disabled', uang === 0);
        $('#ProsesReturPenjualan .bagian-tempo').toggleClass('d-none', kurang <= 0).find('input').prop('disabled', kurang <= 0);
        $('#InfoUangRetur').text(kurang > 0 ? 'Sisa ' + rupiah(kurang) + ' menjadi utang' : (kurang < 0 ? 'Melebihi uang yang harus dikembalikan' : '')).toggleClass('text-danger', kurang < 0);
        $('#SimpanReturPenjualan').prop('disabled', kurang < 0);
    }
    $(document).on('input', '#UangRetur', hitungUangRetur);
    FormAjax.form({ form: '#ProsesReturPenjualan', url: folder + 'ProsesReturPenjualan.php', notifikasi: '#NotifikasiReturPenjualan', berhasil: function (kode) {
        $('#ModalReturPenjualan').modal('hide');
        FormAjax.toast('Retur penjualan ' + kode + ' berhasil disimpan.');
        muatTabel(1);
    } });
    FormAjax.form({ form: '#ProsesHapusReturPenjualan', url: folder + 'ProsesHapusReturPenjualan.php', notifikasi: '#NotifikasiHapusReturPenjualan', berhasil: function () {
        $('#ModalHapusReturPenjualan').modal('hide');
        FormAjax.toast('Retur penjualan berhasil dihapus.');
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
    tampilkanHalaman();
});
