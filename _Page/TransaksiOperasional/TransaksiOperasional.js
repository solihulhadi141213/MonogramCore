$(document).ready(function () {
    var folder = '_Page/TransaksiOperasional/';
    var maksimalRupiah = 9999999999999;

    // Tampilkan daftar transaksi beserta filter dan pagination
    var muatTabel = FormAjax.tabel({ target: '#TabelTransaksiOperasional', url: folder + 'TabelTransaksiOperasional.php' });

    // Hubungkan modal dengan isinya
    FormAjax.modal({ modal: '#ModalDetailTransaksiOperasional', target: '#FormDetailTransaksiOperasional', url: folder + 'FormDetailTransaksiOperasional.php', kunci: 'id_transaksi' });
    FormAjax.modal({ modal: '#ModalDetailBiayaOperasional', target: '#FormDetailBiayaOperasional', url: '_Page/BiayaOperasional/FormDetailBiayaOperasional.php', kunci: 'id_biaya_operasional' });

    // Alamat dengan parameter detail langsung membuka modal detail, misalnya dari halaman laporan
    var idDetail = new URLSearchParams(window.location.search).get('detail');
    if (/^\d+$/.test(idDetail || '')) {
        $('#ModalDetailTransaksiOperasional').modal('show', $('<a>').attr('data-id', idDetail)[0]);
    }

    // Modal dan proses tambah, edit, serta hapus; setelah menambah, tabel kembali ke halaman pertama
    $.each({ Tambah: 'disimpan', Edit: 'diperbarui', Hapus: 'dihapus' }, function (aksi, hasil) {
        var nama = aksi + 'TransaksiOperasional';
        FormAjax.modal({ modal: '#Modal' + nama, target: '#Form' + nama, url: folder + 'Form' + nama + '.php', kunci: aksi === 'Tambah' ? null : 'id_transaksi', notifikasi: '#Notifikasi' + nama });
        FormAjax.form({ form: '#Proses' + nama, url: folder + 'Proses' + nama + '.php', notifikasi: '#Notifikasi' + nama, berhasil: function () {
            $('#Modal' + nama).modal('hide');
            FormAjax.toast('Transaksi operasional berhasil ' + hasil + '.');
            muatTabel(aksi === 'Tambah' ? 1 : null);
        } });
    });

    // Ringkasan export mengikuti filter tabel; tombol export aktif setelah datanya tersedia
    $('#ModalExportTransaksiOperasional').on('show.bs.modal', function () {
        var target = $('#FormExportTransaksiOperasional').html('Loading...');
        var tombol = $('#ProsesExportTransaksiOperasional button[type="submit"]').prop('disabled', true);
        $.post(folder + 'FormExportTransaksiOperasional.php', $('#ProsesFilter').serialize()).done(function (data) {
            target.html(data);
            tombol.prop('disabled', !target.find('input').length);
        }).fail(function (xhr) {
            target.html(xhr.responseText || '<div class="alert alert-danger mb-0"><small>Terjadi kesalahan koneksi ke server.</small></div>');
        });
    });
    $('#ProsesExportTransaksiOperasional').on('submit', function () {
        $('#ModalExportTransaksiOperasional').modal('hide');
    });

    // Pembayaran: daftar pada modal utama, form pada sub modal yang dibuka di atasnya
    FormAjax.modal({ modal: '#ModalPembayaranOperasional', target: '#FormPembayaranOperasional', url: folder + 'FormPembayaranOperasional.php', kunci: 'id_transaksi' });
    $.each({ Tambah: ['id_transaksi', 'disimpan'], Edit: ['id_transaksi_pembayaran', 'diperbarui'], Hapus: ['id_transaksi_pembayaran', 'dihapus'] }, function (aksi, isi) {
        var nama = aksi + 'PembayaranOperasional';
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
        $.post(folder + 'FormPembayaranOperasional.php', { id_transaksi: id }).done(function (data) {
            // Diabaikan jika modal sudah ditutup atau menampilkan transaksi lain
            if ($('#PembayaranAktif').data('id') === id) {
                $('#FormPembayaranOperasional').html(data);
            }
        }).fail(function (xhr) {
            $('#FormPembayaranOperasional').html(xhr.responseText || '<div class="alert alert-danger mb-0"><small>Terjadi kesalahan koneksi ke server.</small></div>');
        });
    }
    $(document).on('click', '.tombol-pembayaran', function () {
        bootstrap.Modal.getOrCreateInstance($($(this).data('modal'))[0]).show(this);
    });

    // Menampilkan sisa utang dari nominal pembayaran dan meminta tempo jika dibutuhkan
    function hitungNominal(input) {
        var form = input.closest('form');
        var sisa = parseInt(input.data('sisa'), 10) || 0;
        var nominal = angka(input.val());
        var info = 'Sisa utang setelah pembayaran: ' + rupiah(Math.max(0, sisa - nominal));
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

    // Pembantu angka: harga dan diskon berupa rupiah bulat, qty boleh dua angka desimal
    function angka(teks) {
        return parseInt(String(teks || '').replace(/\D/g, ''), 10) || 0;
    }
    function titik(nilai) {
        return String(nilai).replace(/\B(?=(\d{3})+$)/g, '.');
    }
    function rupiah(nilai) {
        return 'Rp ' + titik(nilai);
    }
    function subtotal(harga, qty) {
        return Math.floor((harga * Math.round((parseFloat(qty) || 0) * 100) + 50) / 100);
    }

    // Menyusun ulang tabel rincian; data rincian disimpan pada elemen tbody
    function tampilRincian(form) {
        var wadah = form.find('.daftar-rincian').empty();
        var daftar = wadah.data('rincian') || [];
        var total = 0;
        $.each(daftar, function (i, item) {
            var jumlah = subtotal(item.harga, item.qty) - item.diskon;
            total += jumlah;
            var baris = $('<tr>').append(
                $('<td align="center">').text(i + 1),
                $('<td align="left">').text(item.rincian),
                $('<td align="right" class="text-nowrap">').text(rupiah(item.harga)),
                $('<td align="right">').text(String(item.qty).replace('.', ',')),
                $('<td align="right" class="text-nowrap">').text(rupiah(item.diskon)),
                $('<td align="right" class="text-nowrap">').text(rupiah(jumlah)),
                $('<td align="center" class="text-nowrap">').append(
                    $('<button type="button" class="btn btn-sm btn-outline-secondary btn-floating tombol-edit-rincian me-1" title="Edit rincian"><i class="bi bi-pencil"></i></button>'),
                    $('<button type="button" class="btn btn-sm btn-outline-danger btn-floating tombol-hapus-rincian" title="Hapus rincian"><i class="bi bi-trash"></i></button>')
                )
            );
            $.each(['rincian', 'harga', 'qty', 'diskon'], function (j, nama) {
                $('<input>', { type: 'hidden', name: 'rincian[' + i + '][' + nama + ']' }).val(item[nama]).appendTo(baris.find('td').first());
            });
            wadah.append(baris);
        });
        if (!daftar.length) {
            wadah.html('<tr><td colspan="7" class="text-center text-muted">Belum ada rincian</td></tr>');
        }
        form.find('.total-transaksi').text(rupiah(total));
        form.find('.tombol-tambah-rincian').prop('disabled', daftar.length >= (parseInt(wadah.data('maksimal'), 10) || 100));
        form.data('total', total);
        hitungBayar(form);
    }

    // Menampilkan kembalian atau kekurangan serta input yang dibutuhkan
    function hitungBayar(form) {
        var total = form.data('total') || 0;
        // Transaksi dengan beberapa pembayaran tidak memiliki input uang dibayar
        var terbayar = form.find('.info-terbayar').data('terbayar');
        var cash = terbayar === undefined ? angka(form.find('.input-cash').val()) : terbayar;
        var info = 'Kosongkan jika belum dibayar';
        if (terbayar !== undefined && terbayar > total) {
            info = 'Total transaksi kurang dari jumlah yang sudah dibayar';
        } else if (total > 0 && cash > total) {
            info = 'Kembalian: ' + rupiah(cash - total);
        } else if (total > 0 && cash < total) {
            info = 'Kurang ' + rupiah(total - cash) + ', dicatat sebagai utang';
        } else if (total > 0) {
            info = 'Lunas';
        }
        form.find('.info-bayar').text(info);
        // Input yang disembunyikan dinonaktifkan agar tidak ikut diperiksa dan dikirim
        form.find('.bagian-bayar').toggleClass('d-none', cash === 0).find('select').prop('disabled', cash === 0);
        form.find('.bagian-tempo').toggleClass('d-none', cash >= total).find('input').prop('disabled', cash >= total);
    }

    // Siapkan rincian dan sisa utang setelah form selesai dimuat
    $(document).on('ajaxComplete', function (e, xhr, permintaan) {
        if (/Form(Tambah|Edit)PembayaranOperasional\.php$/.test(permintaan.url)) {
            $('.input-nominal-bayar').each(function () {
                hitungNominal($(this));
            });
        }
        if (/Form(Tambah|Edit)TransaksiOperasional\.php$/.test(permintaan.url)) {
            $('.form-operasional .daftar-rincian').each(function () {
                $(this).data('rincian', $(this).data('isi') || []);
                tampilRincian($(this).closest('form'));
            });
        }
    });

    // Pilihan jenis biaya mengikuti kategori
    $(document).on('change', '.pilih-kategori-biaya', function () {
        var kategori = this.value;
        var jenis = $(this).closest('form').find('.pilih-jenis-biaya').empty().append($('<option>').val('').text(kategori ? 'Pilih' : 'Pilih kategori terlebih dahulu'));
        $.each($(this).data('biaya') || [], function (i, biaya) {
            if (biaya.kategori === kategori) {
                jenis.append($('<option>').val(biaya.id).text(biaya.nama));
            }
        });
        // Langsung dipilih jika hanya ada satu jenis
        if (jenis.find('option').length === 2) {
            jenis.prop('selectedIndex', 1);
        }
    });

    // Uang dibayar, uang pas, dan tanggal peringatan yang mengikuti tanggal tempo
    $(document).on('input', '.form-operasional .input-cash', function () {
        hitungBayar($(this).closest('form'));
    });
    $(document).on('click', '.tombol-uang-pas', function () {
        var form = $(this).closest('form');
        form.find('.input-cash').val(titik(form.data('total') || 0));
        hitungBayar(form);
    });
    $(document).on('change', '.form-operasional .tanggal-tempo', function () {
        var peringatan = $(this).closest('form').find('.tanggal-peringatan').attr('max', this.value);
        if (!peringatan.val() || peringatan.val() > this.value) {
            peringatan.val(this.value);
        }
    });

    // Tampilkan rekening dan jumlah kas yang dipilih; jawaban lama diabaikan jika pilihan sudah berganti
    $(document).on('change', '.form-operasional .pilih-kas', function () {
        var pilihan = $(this);
        var id = pilihan.val();
        var target = pilihan.siblings('.detail-kas').html('');
        if (!id) {
            return;
        }
        $.post(folder + 'DetailKasOperasional.php', { id_kas: id, id_transaksi: pilihan.data('transaksi') || '', id_transaksi_pembayaran: pilihan.closest('form').find('[name="id_transaksi_pembayaran"]').val() || '' }).done(function (data) {
            if (pilihan.val() === id) {
                target.html(data);
            }
        }).fail(function () {
            if (pilihan.val() === id) {
                target.html('<small class="text-danger">Jumlah kas gagal dimuat.</small>');
            }
        });
    });

    // Sub modal rincian: formAktif adalah form transaksi pemanggil, posisi null berarti rincian baru
    var formAktif = null;
    var posisi = null;
    function bukaRincian(form, nomor) {
        formAktif = form;
        posisi = nomor;
        var item = nomor === null ? { rincian: '', harga: '', qty: 1, diskon: '' } : form.find('.daftar-rincian').data('rincian')[nomor];
        var pilihan = $('#RincianKeterangan').empty().append('<option value=""></option>');
        if (item.rincian) {
            pilihan.append(new Option(item.rincian, item.rincian, true, true));
        }
        pilihan.trigger('change');
        $('#RincianHarga').val(item.harga === '' ? '' : titik(item.harga));
        $('#RincianQty').val(item.qty);
        $('#RincianDiskon').val(item.diskon ? titik(item.diskon) : '');
        $('#NotifikasiRincianOperasional').html('');
        $('#ModalRincianOperasional .judul-rincian').text(nomor === null ? 'Tambah Rincian' : 'Edit Rincian');
        $('#ModalRincianOperasional .tombol-rincian').text(nomor === null ? 'Tambahkan' : 'Simpan');
        hitungRincian();
        $('#ModalRincianOperasional').modal('show');
    }
    function hitungRincian() {
        var sub = subtotal(angka($('#RincianHarga').val()), $('#RincianQty').val());
        $('#RincianSubtotal').text(rupiah(sub));
        $('#RincianTotal').text(rupiah(Math.max(0, sub - angka($('#RincianDiskon').val()))));
        return sub;
    }
    $('#FormRincianOperasional').on('input', 'input', hitungRincian);
    $(document).on('click', '.tombol-tambah-rincian', function () {
        bukaRincian($(this).closest('form'), null);
    });
    $(document).on('click', '.tombol-edit-rincian', function () {
        bukaRincian($(this).closest('form'), $(this).closest('tr').index());
    });
    $(document).on('click', '.tombol-hapus-rincian', function () {
        var form = $(this).closest('form');
        form.find('.daftar-rincian').data('rincian').splice($(this).closest('tr').index(), 1);
        tampilRincian(form);
    });
    $('#FormRincianOperasional').on('submit', function (e) {
        e.preventDefault();
        var item = { rincian: $.trim($('#RincianKeterangan').val()), harga: angka($('#RincianHarga').val()), qty: parseFloat($('#RincianQty').val()) || 0, diskon: angka($('#RincianDiskon').val()) };
        var sub = hitungRincian();
        var pesan = '';
        if (!item.rincian) {
            pesan = 'Keterangan rincian belum diisi.';
        } else if (item.harga < 1 || item.qty <= 0) {
            pesan = 'Harga dan qty harus lebih dari 0.';
        } else if (sub > maksimalRupiah) {
            pesan = 'Subtotal melebihi 13 digit.';
        } else if (item.diskon > sub) {
            pesan = 'Diskon tidak boleh melebihi subtotal.';
        }
        if (pesan) {
            $('#NotifikasiRincianOperasional').html($('<div class="alert alert-danger mb-0" role="alert">').append($('<small>').text(pesan)));
            return;
        }
        var daftar = formAktif.find('.daftar-rincian').data('rincian');
        daftar.splice(posisi === null ? daftar.length : posisi, posisi === null ? 0 : 1, item);
        tampilRincian(formAktif);
        $('#ModalRincianOperasional').modal('hide');
    });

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
});
