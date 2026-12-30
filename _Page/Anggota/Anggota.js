//=======================================
// Function
//=======================================
// Membuat dan menampilkan notifikasi sukses dengan komponen Bootstrap Toast.
function showAnggotaToast(message) {
    var container = $('#AnggotaToastContainer');
    if (!container.length) {
        container = $('<div>', {
            id: 'AnggotaToastContainer',
            class: 'toast-container position-fixed top-0 end-0 p-3'
        }).css('z-index', 1090).appendTo('body');
    }

    var toast = $('<div>', {
        class: 'toast align-items-center text-bg-success border-0',
        role: 'status',
        'aria-live': 'polite',
        'aria-atomic': 'true'
    }).append(
        $('<div>', { class: 'd-flex' }).append(
            $('<div>', { class: 'toast-body' }).text(message),
            $('<button>', {
                type: 'button',
                class: 'btn-close btn-close-white me-2 m-auto',
                'data-bs-dismiss': 'toast',
                'aria-label': 'Tutup'
            })
        )
    );

    toast.on('hidden.bs.toast', function () {
        $(this).remove();
    });
    container.append(toast);
    bootstrap.Toast.getOrCreateInstance(toast[0], { delay: 3000 }).show();
}

// Memberi blur singkat pada area daftar ketika hasil AJAX sedang diganti.
function renderAnggotaData(selector, content) {
    var target = $(selector);
    if (!target.length) {
        return;
    }

    var previousTimer = target.data('anggota-transition-timer');
    if (previousTimer) {
        clearTimeout(previousTimer);
    }

    target.addClass('anggota-data-transition is-blurred');
    var timer = setTimeout(function () {
        target.html(content);
        requestAnimationFrame(function () {
            target.removeClass('is-blurred');
        });
    }, 100);
    target.data('anggota-transition-timer', timer);
}

// Mengambil ulang daftar member beserta metadata pagination dari server.
function filterAndLoadTable() {
    var ProsesFilter = $('#ProsesFilter').serialize();
    $.ajax({
        type   : 'POST',
        url    : '_Page/Anggota/TabelAnggota.php',
        data   : ProsesFilter,
        success: function(data, textStatus, jqXHR) {
            renderAnggotaData('#TabelAnggota', data);

            var totalPages = parseInt(jqXHR.getResponseHeader('X-Page-Count'), 10) || 1;
            var currentPage = parseInt(jqXHR.getResponseHeader('X-Current-Page'), 10) || 1;
            $('#page').val(currentPage);
            $('#page_info').text('Page ' + currentPage + ' Of ' + totalPages);
            $('#prev_button').prop('disabled', currentPage <= 1);
            $('#next_button').prop('disabled', currentPage >= totalPages);
        }
    });
}

//=======================================
// Event
//=======================================
$(document).ready(function() {

    // Tampilkan Data Pertama Kali
    filterAndLoadTable();

    // Submit Filter
    $('#ProsesFilter').submit(function(){

        // Ubah Halaman ke 1
        $('#page').val("1");

        // Load Data
        filterAndLoadTable();

        // Sembunyikan Modal
        bootstrap.Modal.getOrCreateInstance(document.getElementById('ModalFilter')).hide();
    });

    // Ketika Mengubah Keyword By
    $('#keyword_by').change(function(){
        var keyword_by =$('#keyword_by').val();
        $.ajax({
            type 	    : 'POST',
            url 	    : '_Page/Anggota/FormFilter.php',
            data        : {keyword_by: keyword_by},
            success     : function(data){
                $('#FormFilter').html(data);
            }
        });
    });

    // Pindah halaman daftar dengan menjaga batas Previous dan Next.
    $(document).on('click', '#next_button', function() {
        if ($(this).prop('disabled')) {
            return;
        }
        var page_now = parseInt($('#page').val(), 10); // Pastikan nilai diambil sebagai angka
        var next_page = page_now + 1;
        $('#page').val(next_page);
        filterAndLoadTable();
    });
    $(document).on('click', '#prev_button', function() {
        if ($(this).prop('disabled')) {
            return;
        }
        var page_now = parseInt($('#page').val(), 10); // Pastikan nilai diambil sebagai angka
        var next_page = page_now - 1;
        $('#page').val(next_page);
        filterAndLoadTable();
    });

    // Membatasi karakter kontak yang diketik pada form member.
    $('#kontak').keypress(function(event) {
        // Hanya mengizinkan angka (0-9) dan tombol kontrol seperti backspace
        var charCode = (event.which) ? event.which : event.keyCode;
        if (charCode > 31 && (charCode < 48 || charCode > 57)) {
            return false;
        }
        return true;
    });

    // Mengelola pemilihan file serta interaksi seret-lepas pada dropzone member.
    $(document).on('change', '.upload-dropzone__input', function () {
        var fileName = this.files && this.files.length ? this.files[0].name : 'Belum ada foto dipilih';
        var dropzone = $(this).closest('.upload-dropzone');
        dropzone.find('.upload-dropzone__filename').text(fileName);
        dropzone.toggleClass('has-file', Boolean(this.files && this.files.length));
    });

    $(document).on('dragenter dragover', '.upload-dropzone', function (event) {
        event.preventDefault();
        event.stopPropagation();
        $(this).addClass('is-dragover');
    });

    $(document).on('dragleave drop', '.upload-dropzone', function (event) {
        event.preventDefault();
        event.stopPropagation();
        $(this).removeClass('is-dragover');
    });

    $(document).on('drop', '.upload-dropzone', function (event) {
        var droppedFiles = event.originalEvent.dataTransfer.files;
        if (!droppedFiles || droppedFiles.length === 0) {
            return;
        }

        var fileInput = $(this).find('.upload-dropzone__input')[0];
        var fileTransfer = new DataTransfer();
        fileTransfer.items.add(droppedFiles[0]);
        fileInput.files = fileTransfer.files;
        $(fileInput).trigger('change');
    });

    // Mengirim form tambah member, menutup modal saat berhasil, dan memuat ulang daftar.
    $('#ProsesTambahAnggota').submit(function(){
        $('#NotifikasiTambahAnggota').html('<div class="spinner-border text-secondary" role="status"><span class="sr-only"></span></div>');
        var form = $('#ProsesTambahAnggota')[0];
        var data = new FormData(form);
        $.ajax({
            type 	    : 'POST',
            url 	    : '_Page/Anggota/ProsesTambahAnggota.php',
            data 	    :  data,
            cache       : false,
            processData : false,
            contentType : false,
            enctype     : 'multipart/form-data',
            success     : function(data){
                $('#NotifikasiTambahAnggota').html(data);
                var NotifikasiTambahAnggotaBerhasil=$('#NotifikasiTambahAnggotaBerhasil').html();
                if(NotifikasiTambahAnggotaBerhasil=="Success"){
                    $('#NotifikasiTambahAnggota').html('');
                    $('#page').val("1");
                    $("#ProsesFilter")[0].reset();
                    $("#ProsesTambahAnggota")[0].reset();
                    $('#ModalTambahAnggota').modal('hide');
                    showAnggotaToast('Member berhasil ditambahkan.');
                    // Kembali ke halaman pertama dan muat daftar terbaru.
                    filterAndLoadTable();
                }
            }
        });
    });

    // Mengambil dan menampilkan detail member saat modal detail dibuka.
    $('#ModalDetailAnggota').on('show.bs.modal', function (e) {
        var id_anggota= $(e.relatedTarget).data('id');
        $('#FormDetailAnggota').html("Loading...");
        $.ajax({
            type 	    : 'POST',
            url 	    : '_Page/Anggota/FormDetailAnggota.php',
            data        : {id_anggota: id_anggota},
            success     : function(data){
                $('#FormDetailAnggota').html(data);
            }
        });
    });
    // Mengambil data member untuk mengisi form edit saat modal dibuka.
    $('#ModalEditAnggota').on('show.bs.modal', function (e) {
        var id_anggota= $(e.relatedTarget).data('id');
        $('#FormEditAnggota').html("Loading...");
        $.ajax({
            type 	    : 'POST',
            url 	    : '_Page/Anggota/FormEditAnggota.php',
            data        : {id_anggota: id_anggota},
            success     : function(data){
                $('#FormEditAnggota').html(data);
                $('#NotifikasiEditAnggota').html('');
            }
        });
    });
    // Mengirim perubahan member dan memperbarui daftar setelah penyimpanan berhasil.
    $('#ProsesEditAnggota').submit(function(){
        $('#NotifikasiEditAnggota').html('<div class="spinner-border text-secondary" role="status"><span class="sr-only"></span></div>');
        var form = $('#ProsesEditAnggota')[0];
        var data = new FormData(form);
        $.ajax({
            type 	    : 'POST',
            url 	    : '_Page/Anggota/ProsesEditAnggota.php',
            data 	    :  data,
            cache       : false,
            processData : false,
            contentType : false,
            enctype     : 'multipart/form-data',
            success     : function(data){
                $('#NotifikasiEditAnggota').html(data);
                var NotifikasiEditAnggotaBerhasil=$('#NotifikasiEditAnggotaBerhasil').html();
                if(NotifikasiEditAnggotaBerhasil=="Success"){
                    $('#NotifikasiEditAnggota').html('');
                    $('#ProsesEditAnggota')[0].reset();
                    $('#ModalEditAnggota').modal('hide');
                    showAnggotaToast('Data member berhasil diperbarui.');
                    filterAndLoadTable();
                }
            }
        });
    });
});


// Mengambil ringkasan member untuk konfirmasi penghapusan.
$('#ModalHapusAnggota').on('show.bs.modal', function (e) {
    var id_anggota= $(e.relatedTarget).data('id');
    $('#FormHapusAnggota').html("Loading...");
    $.ajax({
        type 	    : 'POST',
        url 	    : '_Page/Anggota/FormHapusAnggota.php',
        data        : {id_anggota: id_anggota},
        success     : function(data){
            $('#FormHapusAnggota').html(data);
            $('#NotifikasiHapusAnggota').html('');
        }
    });
});
// Menghapus member, menampilkan notifikasi hasil, lalu memuat ulang daftar.
$('#ProsesHapusAnggota').submit(function(){
    $('#NotifikasiHapusAnggota').html('<div class="spinner-border text-secondary" role="status"><span class="sr-only"></span></div>');
    var form = $('#ProsesHapusAnggota')[0];
    var data = new FormData(form);
    $.ajax({
        type 	    : 'POST',
        url 	    : '_Page/Anggota/ProsesHapusAnggota.php',
        data 	    :  data,
        cache       : false,
        processData : false,
        contentType : false,
        enctype     : 'multipart/form-data',
        success     : function(data){
            $('#NotifikasiHapusAnggota').html(data);
            var NotifikasiHapusAnggotaBerhasil=$('#NotifikasiHapusAnggotaBerhasil').html();
            if(NotifikasiHapusAnggotaBerhasil=="Success"){
                $('#NotifikasiHapusAnggota').html('');
                $('#ModalHapusAnggota').modal('hide');
                showAnggotaToast('Member berhasil dihapus.');
                filterAndLoadTable();
            }
        }
    });
});
// Memuat ringkasan jumlah data saat modal ekspor dibuka.
$('#ModalExport').on('show.bs.modal', function (e) {
    $('#FormExport').html("Loading...");
    $.ajax({
        type 	    : 'POST',
        url 	    : '_Page/Anggota/FormExport.php',
        success     : function(data){
            $('#FormExport').html(data);
        }
    });
});
// Mengirim workbook import dan memperbarui daftar setelah server memprosesnya.
$('#ProsesImport').submit(function(){
    $('#NotifikasiImport').html('<div class="spinner-border text-secondary" role="status"><span class="sr-only"></span></div>');
    var form = $('#ProsesImport')[0];
    var data = new FormData(form);
    $.ajax({
        type 	    : 'POST',
        url 	    : '_Page/Anggota/ProsesImport.php',
        data 	    :  data,
        cache       : false,
        processData : false,
        contentType : false,
        enctype     : 'multipart/form-data',
        success     : function(data){
            $('#NotifikasiImport').html(data);
            filterAndLoadTable();
        }
    });
});
