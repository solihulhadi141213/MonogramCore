//Fungsi Menampilkan Informasi Detail Supplier
function ShowDetailSupplier(id_supplier) {
    //Loading element
    $('#detail_supplier').html('<div class="row"><div class="col-md-12 text-center">Loading...</div></div>');
    $.ajax({
        type        : 'POST',
        url         : '_Page/Supplier/_detail_supplier.php',
        data        : {id_supplier: id_supplier},
        dataType    : "json",
        success: function(response) {
            if(response.status=="Success"){
                $('#detail_supplier').html(`
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <div class="row mb-2">
                                <div class="col-4"><small>ID.Supplier</small></div>
                                <div class="col-8"><small class="text text-muted">${response.dataset.id_supplier}</small></div>
                            </div>
                            <div class="row mb-2">
                                <div class="col-4"><small>Nama Supplier</small></div>
                                <div class="col-8"><small class="text text-muted">${response.dataset.nama_supplier}</small></div>
                            </div>
                            <div class="row mb-2">
                                <div class="col-4"><small>Email</small></div>
                                <div class="col-8"><small class="text text-muted">${response.dataset.email_supplier}</small></div>
                            </div>
                            <div class="row mb-2">
                                <div class="col-4"><small>Kontak</small></div>
                                <div class="col-8"><small class="text text-muted">${response.dataset.kontak_supplier}</small></div>
                            </div>
                            <div class="row mb-2">
                                <div class="col-4"><small>Alamat</small></div>
                                <div class="col-8"><small class="text text-muted">${response.dataset.alamat_supplier}</small></div>
                            </div>
                            <div class="row mb-2">
                                <div class="col-4"><small>Rekening</small></div>
                                <div class="col-8"><small class="text text-muted">${response.dataset.rekening}</small></div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="row mb-2">
                                <div class="col-4"><small>Jumlah Pembelian</small></div>
                                <div class="col-8"><small class="text text-muted">${response.dataset.jumlah_transaksi_format}</small></div>
                            </div>
                            <div class="row mb-2">
                                <div class="col-4"><small>Retur Pembelian</small></div>
                                <div class="col-8"><small class="text text-muted">${response.dataset.jumlah_transaksi_retur_format}</small></div>
                            </div>
                            <div class="row mb-2">
                                <div class="col-4"><small>Utang Usaha</small></div>
                                <div class="col-8"><small class="text text-muted">${response.dataset.jumlah_transaksi_kredit_format}</small></div>
                            </div>
                        </div>
                    </div>
                `);
            }else{
                //Apabila Response Error
                Swal.fire({
                    title: "Opss!",
                    text: response.message,
                    icon: "error",
                    confirmButtonText: "Tutup"
                }).then((result) => {
                    if (result.isConfirmed || result.isDismissed) {
                        // Redirect ke halaman yang diinginkan
                        window.location.href = "index.php?Page=Supplier"; 
                    }
                });
            }
        },
        error: function () {
            //Apabila format json gagal dibaca
            Swal.fire({
                title: "Opss!",
                text: "Terjadi kesalahan pada saat akan menampilkan detail supplier",
                icon: "error",
                confirmButtonText: "Tutup"
            }).then((result) => {
                if (result.isConfirmed || result.isDismissed) {
                    window.location.href = "index.php?Page=Supplier"; 
                }
            });
        },
    });
}

//Fungsi mengatur informasi dan tombol halaman dari baris pertama tabel riwayat
function AturHalamanRiwayat(tabel, nama) {
    var baris   = $(tabel).find('tr').first();
    var halaman = parseInt(baris.data('halaman'), 10) || 1;
    var jumlah  = parseInt(baris.data('jumlah-halaman'), 10) || 1;
    $('#page_info_' + nama).text('Page ' + halaman + ' Of ' + jumlah);
    $('#prev_button_' + nama).prop('disabled', halaman <= 1);
    $('#next_button_' + nama).prop('disabled', halaman >= jumlah);
}

//Fungsi Menampilkan Riwayat Transaksi
function ShowRiwayatTransaksi(id_supplier) {
    //Tempelkan id_supplier ke form filter
    $('#put_id_supplier_on_riwayat_transaksi').val(id_supplier);
    var ProsesFilterriwayatTransaksi = $('#ProsesFilterriwayatTransaksi').serialize();
    //Loading
    $('#TabelTransaksiSupplier').html(`
        <tr>
            <td colspan="8" class="text-center">Loading...</td>
        </tr>
    `);
    $.ajax({
        type    : 'POST',
        url     : '_Page/Supplier/TabelRiwayatTransaksi.php',
        data    : ProsesFilterriwayatTransaksi,
        success: function(data) {
            $('#TabelTransaksiSupplier').html(data);
            AturHalamanRiwayat('#TabelTransaksiSupplier', 'transaksi');
        }
    });
}

//Fungsi Menampilkan Riwayat Riwayat Transaksi
function ShowRiwayatRincianTransaksi(id_supplier) {
    //Tempelkan id_supplier ke form filter
    $('#put_id_supplier_on_riwayat_rincian_transaksi').val(id_supplier);
    var ProsesFilterRincian = $('#ProsesFilterRincian').serialize();
    //Loading
    $('#TabelRincianTransaksiSupplier').html(`
        <tr>
            <td colspan="10" class="text-center">Loading...</td>
        </tr>
    `);
    $.ajax({
        type    : 'POST',
        url     : '_Page/Supplier/TabelRiwayatRincianTransaksi.php',
        data    : ProsesFilterRincian,
        success: function(data) {
            $('#TabelRincianTransaksiSupplier').html(data);
            AturHalamanRiwayat('#TabelRincianTransaksiSupplier', 'rincian_transaksi');
        }
    });
}

$(document).ready(function () {
    var folder = '_Page/Supplier/';
    var idDetail = $('#put_id_supplier_on_detail').val();

    // Tampilkan daftar supplier beserta filter dan pagination
    var muatTabel = FormAjax.tabel({ target: '#TabelSupplier', url: folder + 'TabelSupplier.php' });

    // Hubungkan modal dengan isinya
    FormAjax.modal({ modal: '#ModalDetailSupplier', target: '#FormDetailSupplier', url: folder + 'FormDetailSupplier.php', kunci: 'id_supplier' });
    FormAjax.modal({ modal: '#ModalTambahSupplier', target: '#FormTambahSupplier', url: folder + 'FormTambahSupplier.php', notifikasi: '#NotifikasiTambahSupplier' });
    FormAjax.modal({ modal: '#ModalEditSupplier', target: '#FormEditSupplier', url: folder + 'FormEditSupplier.php', kunci: 'id_supplier', notifikasi: '#NotifikasiEditSupplier' });
    FormAjax.modal({ modal: '#ModalHapusSupplier', target: '#FormHapusSupplier', url: folder + 'FormHapusSupplier.php', kunci: 'id_supplier', notifikasi: '#NotifikasiHapusSupplier' });
    FormAjax.modal({ modal: '#ModalExportSupplier', target: '#FormExportSupplier', url: folder + 'FormExportSupplier.php' });

    // Proses tambah, edit, dan hapus
    FormAjax.form({ form: '#ProsesTambahSupplier', url: folder + 'ProsesTambahSupplier.php', notifikasi: '#NotifikasiTambahSupplier', berhasil: function () {
        $('#ModalTambahSupplier').modal('hide');
        FormAjax.toast('Supplier berhasil ditambahkan.');
        muatTabel(1);
    } });
    FormAjax.form({ form: '#ProsesEditSupplier', url: folder + 'ProsesEditSupplier.php', notifikasi: '#NotifikasiEditSupplier', berhasil: function () {
        $('#ModalEditSupplier').modal('hide');
        FormAjax.toast('Supplier berhasil diperbarui.');
        if (idDetail) {
            ShowDetailSupplier(idDetail);
        }
        muatTabel();
    } });
    FormAjax.form({ form: '#ProsesHapusSupplier', url: folder + 'ProsesHapusSupplier.php', notifikasi: '#NotifikasiHapusSupplier', berhasil: function () {
        // Halaman detail tidak berlaku lagi setelah suppliernya dihapus
        if (idDetail) {
            window.location.href = 'index.php?Page=Supplier';
            return;
        }
        $('#ModalHapusSupplier').modal('hide');
        FormAjax.toast('Supplier berhasil dihapus.');
        muatTabel();
    } });

    // Hasil import tetap tampil pada modal; daftar dimuat ulang setelah modal ditutup
    FormAjax.form({ form: '#ProsesImportSupplier', url: folder + 'ProsesImportSupplier.php', notifikasi: '#NotifikasiImportSupplier', berhasil: $.noop });
    $('#ModalImportSupplier').on('hidden.bs.modal', function () {
        FormAjax.reset('#ProsesImportSupplier');
        $('#NotifikasiImportSupplier').html('');
        muatTabel(1);
    });

    // Tutup modal export setelah unduhan dikirim
    $('#ProsesExportSupplier').on('submit', function () {
        $('#ModalExportSupplier').modal('hide');
    });

    //Ketika menampilkan detail supplier
    if ($("#put_id_supplier_on_detail").length) {
        var id_supplier=$("#put_id_supplier_on_detail").val();

        //Menampilkan Detail
        ShowDetailSupplier(id_supplier);

        //Menampilkan Riwayat Transaksi
        ShowRiwayatTransaksi(id_supplier);

        //Menampilkan Riwayat Rincian Transaksi
        ShowRiwayatRincianTransaksi(id_supplier);

        //Pagging Riwayat Transaksi
        $(document).on('click', '#next_button_transaksi', function() {
            var page_now = parseInt($('#page_riwayat_transaksi').val(), 10);
            var next_page = page_now + 1;
            $('#page_riwayat_transaksi').val(next_page);
            ShowRiwayatTransaksi(id_supplier);
        });
        $(document).on('click', '#prev_button_transaksi', function() {
            var page_now = parseInt($('#page_riwayat_transaksi').val(), 10);
            var next_page = page_now - 1;
            $('#page_riwayat_transaksi').val(next_page);
            ShowRiwayatTransaksi(id_supplier);
        });

        //Pagging Riwayat Rincian Transaksi
        $(document).on('click', '#next_button_rincian_transaksi', function() {
            var page_now = parseInt($('#page_riwayat_rincian_transaksi').val(), 10);
            var next_page = page_now + 1;
            $('#page_riwayat_rincian_transaksi').val(next_page);
            ShowRiwayatRincianTransaksi(id_supplier);
        });
        $(document).on('click', '#prev_button_rincian_transaksi', function() {
            var page_now = parseInt($('#page_riwayat_rincian_transaksi').val(), 10);
            var next_page = page_now - 1;
            $('#page_riwayat_rincian_transaksi').val(next_page);
            ShowRiwayatRincianTransaksi(id_supplier);
        });

        // Isian kata kunci menyesuaikan kolom pencarian yang dipilih
        $.each({ transaksi: ['#keyword_by_riwayat_transaksi', '#FormFilterKeywordRiwayatTransaksi'], rincian: ['#keyword_by_riwayat_rincian_transaksi', '#FormFilterKeywordRiwayatRincianTransaksi'] }, function (bagian, isi) {
            $(isi[0]).on('change', function () {
                var target = $(isi[1]).html('Loading...');
                $.post(folder + 'FormFilterKeywordRiwayatTransaksi.php', { bagian: bagian, keyword_by: this.value }).done(function (data) {
                    target.html(data);
                }).fail(function () {
                    target.html('<small class="text-danger">Isian gagal dimuat.</small>');
                });
            });
        });

        //Ketika Submit Filter
        $('#ProsesFilterriwayatTransaksi').submit(function(){
            
            //Kembalikan ke halaman 1
            $('#page_riwayat_transaksi').val(1);

            //Tampilkan Data
            ShowRiwayatTransaksi(id_supplier);

            //Tutup 'ModalFilterriwayatTransaksi'
            $('#ModalFilterriwayatTransaksi').modal('hide');
        });

        //Ketika Submit ProsesFilterRincian 
        $('#ProsesFilterRincian').submit(function(){
            
            //Kembalikan ke halaman 1
            $('#page_riwayat_rincian_transaksi').val(1);

            //Tampilkan Data
            ShowRiwayatRincianTransaksi(id_supplier);

            //Tutup 'ModalFilterRincian'
            $('#ModalFilterRincian').modal('hide');
        });
    }

    // Detail transaksi memakai isi yang sama dengan halaman Pembelian
    FormAjax.modal({ modal: '#ModalDetailTransaksi', target: '#FormDetailTransaksi', url: '_Page/Pembelian/FormDetailPembelian.php', kunci: 'id_transaksi' });
    $('#ButtonSelengkapnyaTransaksi').on('click', function () {
        var id = $('#IdDetailPembelian').val();
        if (id) {
            window.location.href = 'index.php?Page=Pembelian&detail=' + id;
        }
    });

    //Modal Export Transaksi
    $('#ModalExportTransaksi').on('show.bs.modal', function (e) {
        //Kosongkan Notifikasi
        $('#NotifikasiExportTransaksi').html("");

        //Kembalikan Button
        $('#ButtonExportTransaksi').prop('disabled', false).html('<i class="bi bi-download"></i> Download/Export');

        //Tangkap ID Supplier
        var id_supplier= $(e.relatedTarget).data('id');
        
        //Tempelkan Ke Form
        $('#put_id_supplier_for_export_transaksi').val(id_supplier);
        
        //Buka Detail Supplier
        $.ajax({
            type        : 'POST',
            url         : '_Page/Supplier/_detail_supplier.php',
            data        : {id_supplier: id_supplier},
            dataType    : "json",
            success: function(response) {
                if(response.status=="Success"){
                    $('#put_nama_supplier').html(response.dataset.nama_supplier);
                }else{
                    $('#put_nama_supplier').html('<small class="text-danger">'+response.message+'</small>');
                }
            },
            error: function () {
                //Apabila format json gagal dibaca
                $('#put_nama_supplier').html('<small class="text-danger">Error</small>');
            },
        });
    });

    //Proses Export Transaksi
    $('#ProsesExportTransaksi').on('submit', function (e) {
        e.preventDefault();
        
        let periodeAwal = $('#periode_transaksi_1').val();
        let periodeAkhir = $('#periode_transaksi_2').val();
        let idSupplier = $('#put_id_supplier_for_export_transaksi').val();
        let button = $('#ButtonExportTransaksi');
        let notif = $('#NotifikasiExportTransaksi');
        
        // Validasi periode
        if (periodeAwal && periodeAkhir && periodeAkhir < periodeAwal) {
            notif.html('<div class="alert alert-danger">Periode akhir tidak boleh lebih kecil dari periode awal.</div>');
            return;
        }
        
        // Disable tombol dan tampilkan loading
        button.prop('disabled', true).html('<i class="bi bi-arrow-clockwise"></i> Memproses...');
        notif.html('');
        
        $.ajax({
            url: '_Page/Supplier/ProsesExportRiwayatTransaksi.php',
            type: 'POST',
            data: {
                id_supplier: idSupplier,
                periode_awal: periodeAwal,
                periode_akhir: periodeAkhir
            },
            xhrFields: {
                responseType: 'blob' // Menerima file sebagai blob
            },
            success: function (response, status, xhr) {
                // Nama file ditentukan oleh server karena memuat nama supplier
                let filename = ((xhr.getResponseHeader('Content-Disposition') || '').match(/filename="([^"]+)"/) || [])[1] || 'Riwayat-Transaksi.xlsx';
                let blob = new Blob([response], { type: xhr.getResponseHeader('Content-Type') });
                let link = document.createElement('a');
                link.href = window.URL.createObjectURL(blob);
                link.download = filename;
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
                
                $('#ModalExportTransaksi').modal('hide');
                $('#ProsesExportTransaksi')[0].reset();
                
                // Tampilkan Swal
                Swal.fire(
                    'Success!',
                    'Download Riwayat Transaksi Berhasil!',
                    'success'
                );
            },
            error: function (xhr) {
                var pesan = { 404: 'Tidak ada data transaksi untuk periode ini.', 422: 'Periode awal dan akhir wajib diisi.' }[xhr.status] || 'Terjadi kesalahan dalam proses ekspor.';
                notif.html('<div class="alert alert-danger">' + pesan + '</div>');
            },
            complete: function () {
                // Kembalikan tombol ke kondisi semula
                button.prop('disabled', false).html('<i class="bi bi-download"></i> Download/Export');
            }
        });
    });


    //Modal Export Rincian Transaksi
    $('#ModalExportRincian').on('show.bs.modal', function (e) {
        //Kembalikan Button
        $('#ButtonExportRincian').prop('disabled', false).html('<i class="bi bi-download"></i> Download/Export');

        //Tangkap ID Supplier
        var id_supplier= $(e.relatedTarget).data('id');
        
        //Tempelkan Ke Form
        $('#put_id_supplier_for_export_rincian_transaksi').val(id_supplier);
        
        //Buka Detail Supplier
        $.ajax({
            type        : 'POST',
            url         : '_Page/Supplier/_detail_supplier.php',
            data        : {id_supplier: id_supplier},
            dataType    : "json",
            success: function(response) {
                if(response.status=="Success"){
                    $('#put_nama_supplier_for_export_rincian').html(response.dataset.nama_supplier);
                }else{
                    $('#put_nama_supplier_for_export_rincian').html('<small class="text-danger">'+response.message+'</small>');
                }
            },
            error: function () {
                //Apabila format json gagal dibaca
                $('#put_nama_supplier_for_export_rincian').html('<small class="text-danger">Error</small>');
            },
        });
    });
    //Proses Export Rincian
    $('#ProsesExportRincian').on('submit', function() {
        // Menutup modal setelah form di-submit
        $('#ModalExportRincian').modal('hide');

        // Mereset form setelah beberapa detik (opsional)
        setTimeout(function() {
            $('#ProsesExportRincian')[0].reset();
        }, 1000); // Delay 1 detik sebelum reset form
    });
});
