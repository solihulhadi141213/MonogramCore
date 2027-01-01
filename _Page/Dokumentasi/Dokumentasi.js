$(document).ready(function () {
    var folder = '_Page/Dokumentasi/';

    // Tampilkan daftar dokumentasi beserta filter dan pagination
    var muatTabel = FormAjax.tabel({ target: '#TabelDokumentasi', url: folder + 'TabelDokumentasi.php', urlFilter: folder + 'FormFilter.php' });

    // Tampilkan data utama dan isi konten pada halaman kelola
    var halaman = $('#KontenDokumentasi');
    function muatKonten() {
        $.post(folder + 'KontenDokumentasi.php', { id: halaman.data('id') }).done(function (hasil) {
            halaman.html(hasil);
        }).fail(function (xhr) {
            halaman.html(xhr.responseText || '<div class="alert alert-danger mb-0"><small>Terjadi kesalahan koneksi ke server.</small></div>');
        });
    }
    if (halaman.length) {
        muatKonten();
    }

    // Muat ulang tampilan sesuai halaman yang sedang dibuka
    function segarkan() {
        if (halaman.length) {
            muatKonten();
        } else {
            muatTabel();
        }
    }

    // Aktifkan Quill tanpa gambar; isi editor disalin ke input tersembunyi setiap kali berubah
    function pasangEditor(wadah) {
        var elemen = $(wadah).find('.editor-konten')[0];
        if (!elemen) {
            return;
        }
        var editor = new Quill(elemen, {
            theme: 'snow',
            bounds: elemen,
            formats: ['header', 'bold', 'italic', 'underline', 'strike', 'list', 'indent', 'blockquote', 'code-block', 'code', 'link'],
            modules: {
                toolbar: [
                    [{ header: [1, 2, 3, false] }],
                    ['bold', 'italic', 'underline', 'strike'],
                    [{ list: 'ordered' }, { list: 'bullet' }],
                    ['blockquote', 'code-block', 'link'],
                    ['clean']
                ]
            }
        });
        editor.on('text-change', function () {
            // Quill menulis semua spasi sebagai &nbsp; sehingga baris tidak dapat dipatahkan
            $(wadah).find('[name="htmlContent"]').val(editor.getSemanticHTML().replace(/&nbsp;/g, ' '));
        });
    }

    // Hubungkan modal data utama dengan isinya
    FormAjax.modal({ modal: '#ModalDetailDokumentasi', target: '#FormDetailDokumentasi', url: folder + 'FormDetailDokumentasi.php', kunci: 'id' });
    $('#ModalDetailDokumentasi').on('show.bs.modal', function (e) {
        // Arahkan tombol pada footer ke halaman isi konten dokumentasi yang dipilih
        $('#TombolLihatSelengkapnya').attr('href', 'index.php?Page=Dokumentasi&id=' + encodeURIComponent($(e.relatedTarget).data('id')));
    });
    FormAjax.modal({ modal: '#ModalTambahDokumentasi', target: '#FormTambahDokumentasi', url: folder + 'FormTambahDokumentasi.php', notifikasi: '#NotifikasiTambahDokumentasi' });
    FormAjax.modal({ modal: '#ModalEditDokumentasi', target: '#FormEditDokumentasi', url: folder + 'FormEditDokumentasi.php', kunci: halaman.length ? 'sasaran' : 'id', notifikasi: '#NotifikasiEditDokumentasi' });
    FormAjax.modal({ modal: '#ModalHapusDokumentasi', target: '#FormHapusDokumentasi', url: folder + 'FormHapusDokumentasi.php', kunci: 'id', notifikasi: '#NotifikasiHapusDokumentasi' });

    // Hubungkan modal isi konten dengan isinya
    FormAjax.modal({ modal: '#ModalTambahKonten', target: '#FormTambahKonten', url: folder + 'FormTambahKonten.php', kunci: 'id', notifikasi: '#NotifikasiTambahKonten', selesai: pasangEditor });
    FormAjax.modal({ modal: '#ModalEditKonten', target: '#FormEditKonten', url: folder + 'FormEditKonten.php', kunci: 'sasaran', notifikasi: '#NotifikasiEditKonten', selesai: pasangEditor });
    FormAjax.modal({ modal: '#ModalHapusKonten', target: '#FormHapusKonten', url: folder + 'FormHapusKonten.php', kunci: 'sasaran', notifikasi: '#NotifikasiHapusKonten' });

    // Tambah dokumentasi, lalu buka halaman kelola isi konten dengan ID dari server
    FormAjax.form({ form: '#ProsesTambahDokumentasi', url: folder + 'ProsesTambahDokumentasi.php', notifikasi: '#NotifikasiTambahDokumentasi', berhasil: function (id) {
        window.location.href = 'index.php?Page=Dokumentasi&id=' + encodeURIComponent(id);
    } });

    // Proses lain hanya menutup modal dan memuat ulang tampilan
    $.each({
        EditDokumentasi: 'Dokumentasi berhasil diperbarui.',
        HapusDokumentasi: 'Dokumentasi berhasil dihapus.',
        TambahKonten: 'Isi konten berhasil ditambahkan.',
        EditKonten: 'Isi konten berhasil diperbarui.',
        HapusKonten: 'Isi konten berhasil dihapus.'
    }, function (nama, pesan) {
        FormAjax.form({ form: '#Proses' + nama, url: folder + 'Proses' + nama + '.php', notifikasi: '#Notifikasi' + nama, berhasil: function () {
            $('#Modal' + nama).modal('hide');
            FormAjax.toast(pesan);
            segarkan();
        } });
    });

    // Klik dua kali atau tekan Enter pada data utama untuk mengubahnya
    halaman.on('dblclick keydown', '[data-ubah]', function (e) {
        if (e.type === 'dblclick' || e.key === 'Enter') {
            e.preventDefault();
            bootstrap.Modal.getOrCreateInstance($('#ModalEditDokumentasi')[0]).show(this);
        }
    });

    // Pindahkan isi konten tanpa konfirmasi
    var sedangPindah = false;
    halaman.on('click', '.pindah-ke-atas, .pindah-ke-bawah', function () {
        if (sedangPindah) {
            return;
        }
        sedangPindah = true;
        $('#NotifikasiPindahKonten').html('');
        $.post(folder + 'ProsesPindahKonten.php', {
            csrf_token: halaman.data('csrf'),
            sasaran: $(this).data('id'),
            arah: $(this).hasClass('pindah-ke-atas') ? 'atas' : 'bawah'
        }).done(function (hasil) {
            if ($('<div>').html(hasil).find('#NotifikasiPindahKontenBerhasil').length) {
                muatKonten();
            } else {
                $('#NotifikasiPindahKonten').html(hasil);
            }
        }).fail(function (xhr) {
            $('#NotifikasiPindahKonten').html(xhr.responseText || '<div class="alert alert-danger"><small>Terjadi kesalahan koneksi ke server.</small></div>');
        }).always(function () {
            sedangPindah = false;
        });
    });
});
