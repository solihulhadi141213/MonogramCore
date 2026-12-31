$(document).ready(function () {
    var folder = '_Page/StockOpename/';

    // Tampilkan daftar sesi stok opname beserta filter dan pagination
    var muatTabel = FormAjax.tabel({ target: '#TabelSesiOpname', url: folder + 'TabelSesiOpname.php' });

    // Hubungkan modal dengan isinya
    FormAjax.modal({ modal: '#ModalDetailSesiOpname', target: '#FormDetailSesiOpname', url: folder + 'FormDetailSesiOpname.php', kunci: 'id_stok_opename' });
    FormAjax.modal({ modal: '#ModalTambahSesiOpname', target: '#FormTambahSesiOpname', url: folder + 'FormTambahSesiOpname.php', notifikasi: '#NotifikasiTambahSesiOpname' });
    FormAjax.modal({ modal: '#ModalEditSesiOpname', target: '#FormEditSesiOpname', url: folder + 'FormEditSesiOpname.php', kunci: 'id_stok_opename', notifikasi: '#NotifikasiEditSesiOpname' });
    FormAjax.modal({ modal: '#ModalHapusSesiOpname', target: '#FormHapusSesiOpname', url: folder + 'FormHapusSesiOpname.php', kunci: 'id_stok_opename', notifikasi: '#NotifikasiHapusSesiOpname' });

    // Proses tambah, edit, dan hapus
    FormAjax.form({ form: '#ProsesTambahSesiOpname', url: folder + 'ProsesTambahSesiOpname.php', notifikasi: '#NotifikasiTambahSesiOpname', berhasil: function () {
        $('#ModalTambahSesiOpname').modal('hide');
        FormAjax.toast('Sesi stok opname berhasil ditambahkan.');
        muatTabel(1);
    } });
    FormAjax.form({ form: '#ProsesEditSesiOpname', url: folder + 'ProsesEditSesiOpname.php', notifikasi: '#NotifikasiEditSesiOpname', berhasil: function () {
        $('#ModalEditSesiOpname').modal('hide');
        FormAjax.toast('Sesi stok opname berhasil diperbarui.');
        muatTabel();
    } });
    FormAjax.form({ form: '#ProsesHapusSesiOpname', url: folder + 'ProsesHapusSesiOpname.php', notifikasi: '#NotifikasiHapusSesiOpname', berhasil: function () {
        $('#ModalHapusSesiOpname').modal('hide');
        FormAjax.toast('Sesi stok opname berhasil dihapus.');
        muatTabel();
    } });

    // Bagian daftar sesi dan rincian ditampilkan bergantian tanpa memuat ulang halaman
    function tampilkanBagian(bagian) {
        $('#HalamanSesiOpname, #HalamanRincianOpname').addClass('d-none');
        $(bagian).removeClass('d-none');
        window.scrollTo(0, 0);
    }

    // Tabel rincian memiliki filter dan pagination sendiri, dimuat setelah sesi dipilih
    var muatRincian = FormAjax.tabel({ target: '#TabelRincianOpname', url: folder + 'TabelRincianOpname.php', tunda: true, elemen: {
        filter: '#ProsesFilterRincian', modal: '#ModalFilterRincian', page: '#page_rincian', info: '#page_info_rincian',
        prev: '#prev_button_rincian', next: '#next_button_rincian', keyword: '#keyword_rincian'
    } });

    // Muat informasi sesi pada halaman rincian lalu jalankan fungsi lanjutan
    var permintaanDetail = null;
    function muatDetailSesi(berhasil) {
        if (permintaanDetail) {
            permintaanDetail.abort();
        }
        permintaanDetail = $.post(folder + 'DetailSesiOpname.php', { id_stok_opename: $('#IdSesiRincian').val() }).done(function (data) {
            $('#DetailSesiOpname').html(data);
            // Sesi yang sudah selesai terkunci sehingga scan, import, lembar hitung, dan tombol selesaikan tidak ditampilkan
            $('.sesi-berjalan').toggleClass('d-none', $('#StatusSesiRincian').val() !== '0');
            if (berhasil) {
                berhasil();
            }
        }).fail(function (xhr, status) {
            if (status !== 'abort') {
                $('#DetailSesiOpname').html('<div class="alert alert-danger mb-0"><small>Detail sesi gagal dimuat. Silakan coba kembali.</small></div>');
            }
        });
    }

    // Sesi yang sudah selesai awalnya hanya menampilkan barang yang sudah dihitung
    function tampilkanRincian() {
        $('#kondisi_rincian').val($('#StatusSesiRincian').val() === '1' ? 'sudah' : '');
        muatRincian(1);
    }

    // Buka rincian sesi yang sedang tampil pada modal detail
    $('#LihatSelengkapnya').on('click', function () {
        var id = $('#FormDetailSesiOpname [name="id_stok_opename"]').val();
        if (!id) {
            return;
        }
        $('#ModalDetailSesiOpname').modal('hide');
        FormAjax.reset('#ProsesFilterRincian');
        $('.id-sesi-rincian').val(id);
        $('#DetailSesiOpname').html('Loading...');
        $('#TabelRincianOpname, #NotifikasiScanBarang').html('');
        $('#ScanKodeBarang').val('');
        $('.sesi-berjalan').addClass('d-none');
        $('.pilih-sesi').data('id', id);
        tampilkanBagian('#HalamanRincianOpname');
        muatDetailSesi(tampilkanRincian);
    });

    // Selesaikan sesi dari halaman rincian, lalu tampilkan rincian yang sudah terkunci
    FormAjax.modal({ modal: '#ModalSelesaikanSesiOpname', target: '#FormSelesaikanSesiOpname', url: folder + 'FormSelesaikanSesiOpname.php', kunci: 'id_stok_opename', notifikasi: '#NotifikasiSelesaikanSesiOpname' });
    FormAjax.form({ form: '#ProsesSelesaikanSesiOpname', url: folder + 'ProsesSelesaikanSesiOpname.php', notifikasi: '#NotifikasiSelesaikanSesiOpname', berhasil: function () {
        $('#ModalSelesaikanSesiOpname').modal('hide');
        FormAjax.toast('Sesi stok opname berhasil diselesaikan.');
        muatDetailSesi(tampilkanRincian);
    } });

    // Export dan lembar hitung dikirim pada tab baru, lalu modal ditutup
    $.each(['ExportRincianOpname', 'LembarHitungOpname'], function (i, nama) {
        FormAjax.modal({ modal: '#Modal' + nama, target: '#Form' + nama, url: folder + 'Form' + nama + '.php', kunci: 'id_stok_opename' });
        $('#Proses' + nama).on('submit', function () {
            $('#Modal' + nama).modal('hide');
        });
    });

    // Hasil import tetap tampil pada modal; rincian dimuat ulang setelah modal ditutup
    FormAjax.form({ form: '#ProsesImportHitungOpname', url: folder + 'ProsesImportHitungOpname.php', notifikasi: '#NotifikasiImportHitungOpname', berhasil: $.noop });
    $('#ModalImportHitungOpname').on('hidden.bs.modal', function () {
        FormAjax.reset('#ProsesImportHitungOpname');
        $('#NotifikasiImportHitungOpname').html('');
        muatRincian();
        muatDetailSesi();
    });

    // Hubungkan modal rincian dengan isinya
    FormAjax.modal({ modal: '#ModalDetailRincianOpname', target: '#FormDetailRincianOpname', url: folder + 'FormDetailRincianOpname.php', kunci: 'id_rincian' });
    FormAjax.modal({ modal: '#ModalEditRincianOpname', target: '#FormEditRincianOpname', url: folder + 'FormEditRincianOpname.php', kunci: 'id_rincian', notifikasi: '#NotifikasiEditRincianOpname' });
    FormAjax.modal({ modal: '#ModalHapusRincianOpname', target: '#FormHapusRincianOpname', url: folder + 'FormHapusRincianOpname.php', kunci: 'id_rincian', notifikasi: '#NotifikasiHapusRincianOpname' });

    // Simpan dan hapus rincian, lalu perbarui tabel beserta ringkasan sesi
    FormAjax.form({ form: '#ProsesEditRincianOpname', url: folder + 'ProsesEditRincianOpname.php', notifikasi: '#NotifikasiEditRincianOpname', berhasil: function () {
        $('#ModalEditRincianOpname').modal('hide');
        FormAjax.toast('Hasil hitung berhasil disimpan.');
        muatRincian();
        muatDetailSesi();
    } });
    FormAjax.form({ form: '#ProsesHapusRincianOpname', url: folder + 'ProsesHapusRincianOpname.php', notifikasi: '#NotifikasiHapusRincianOpname', berhasil: function () {
        $('#ModalHapusRincianOpname').modal('hide');
        FormAjax.toast('Rincian stok opname berhasil dihapus.');
        muatRincian();
        muatDetailSesi();
    } });

    // Hitung selisih dan nilainya saat stok akhir diketik
    function angka(nilai) {
        return nilai.toLocaleString('id-ID', { maximumFractionDigits: 2 });
    }
    function hitungSelisih() {
        var input = $('#StokAkhirRincian');
        if (!input.length) {
            return;
        }
        // Angka yang sama dengan catatan tersimpan memakai stok awal dan harga yang sudah tercatat
        var akhir = parseFloat(input.val());
        var tetap = input.is('[data-tercatat]') && (isNaN(akhir) || akhir === parseFloat(input.attr('data-tercatat')));
        var awal = parseFloat(input.attr(tetap ? 'data-awal-tercatat' : 'data-awal'));
        var harga = parseFloat(input.attr(tetap ? 'data-harga-tercatat' : 'data-harga'));
        var selisih = isNaN(akhir) ? null : Math.round((akhir - awal) * 100) / 100;
        $('#StokAwalRincian').text(angka(awal));
        $('#HargaRincian').text('Rp ' + angka(harga));
        $('#SelisihRincian').text(selisih === null ? '-' : angka(selisih)).toggleClass('text-danger', selisih < 0);
        $('#JumlahRincian').text(selisih === null ? '-' : 'Rp ' + angka(selisih * harga)).toggleClass('text-danger', selisih < 0);
        $('#KeteranganRincian').prop('required', !!selisih);
    }
    $(document).on('input', '#StokAkhirRincian', hitungSelisih);

    // Arahkan kursor ke stok akhir setelah modal terbuka dan isi form selesai dimuat
    function siapkanHasilHitung() {
        hitungSelisih();
        $('#StokAkhirRincian').trigger('focus').trigger('select');
    }
    $('#ModalEditRincianOpname').on('shown.bs.modal', siapkanHasilHitung);
    $(document).on('ajaxSuccess', function (e, xhr, opsi) {
        if (opsi.url === folder + 'FormEditRincianOpname.php') {
            siapkanHasilHitung();
        }
    });

    // Alat scan mengetik kode lalu menekan Enter; kode yang cocok langsung membuka form hasil hitung
    var dariScan = false;
    $('#ScanBarangOpname').on('submit', function (e) {
        e.preventDefault();
        var input = $('#ScanKodeBarang');
        var tombol = $(this).find('button[type="submit"]').prop('disabled', true);
        $('#NotifikasiScanBarang').html('');
        $.ajax({ type: 'POST', url: folder + 'CariBarangOpname.php', dataType: 'text', data: { id_stok_opename: $('#IdSesiRincian').val(), kode_barang: input.val() } }).done(function (hasil) {
            hasil = hasil.trim();
            if (/^\d+-\d+$/.test(hasil)) {
                dariScan = true;
                input.val('');
                bootstrap.Modal.getOrCreateInstance('#ModalEditRincianOpname').show($('<a>', { 'data-id': hasil })[0]);
            } else {
                $('#NotifikasiScanBarang').html(hasil);
                input.trigger('select');
            }
        }).fail(function (xhr) {
            $('#NotifikasiScanBarang').html(xhr.responseText || '<small class="text-danger">Terjadi kesalahan koneksi ke server.</small>');
        }).always(function () {
            tombol.prop('disabled', false);
        });
    });

    // Setelah form dari hasil scan ditutup, kursor kembali ke kolom scan untuk barang berikutnya
    $('#ModalEditRincianOpname').on('hidden.bs.modal', function () {
        if (dariScan) {
            dariScan = false;
            $('#ScanKodeBarang').trigger('focus');
        }
    });

    // Kembali ke daftar sesi dengan data terbaru
    $('#KembaliKeSesi').on('click', function () {
        tampilkanBagian('#HalamanSesiOpname');
        muatTabel();
    });
});
