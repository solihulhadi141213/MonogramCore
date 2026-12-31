/**
* Template Name: NiceAdmin - v2.3.1
* Template URL: https://bootstrapmade.com/nice-admin-bootstrap-admin-html-template/
* Author: BootstrapMade.com
* License: https://bootstrapmade.com/license/
*/
(function() {
  "use strict";

  /**
   * Easy selector helper function
   */
  const select = (el, all = false) => {
    el = el.trim()
    if (all) {
      return [...document.querySelectorAll(el)]
    } else {
      return document.querySelector(el)
    }
  }

  /**
   * Easy event listener function
   */
  const on = (type, el, listener, all = false) => {
    if (all) {
      select(el, all).forEach(e => e.addEventListener(type, listener))
    } else {
      select(el, all).addEventListener(type, listener)
    }
  }

  /**
   * Easy on scroll event listener 
   */
  const onscroll = (el, listener) => {
    el.addEventListener('scroll', listener)
  }

  /**
   * Sidebar toggle
   */
  if (select('.toggle-sidebar-btn')) {
    on('click', '.toggle-sidebar-btn', function(e) {
      const body = select('body')
      const toggleIcon = e.currentTarget.querySelector('i')
      body.classList.toggle('toggle-sidebar')

      if (toggleIcon) {
        const sidebarIsHidden = body.classList.contains('toggle-sidebar')
        toggleIcon.classList.toggle('bi-arrow-left', !sidebarIsHidden)
        toggleIcon.classList.toggle('bi-arrow-right', sidebarIsHidden)
        e.currentTarget.setAttribute('aria-label', sidebarIsHidden ? 'Buka menu' : 'Tutup menu')
      }
    })
  }

  /**
   * Search bar toggle
   */
  if (select('.search-bar-toggle')) {
    on('click', '.search-bar-toggle', function(e) {
      select('.search-bar').classList.toggle('search-bar-show')
    })
  }

  /**
   * Navbar links active state on scroll
   */
  let navbarlinks = select('#navbar .scrollto', true)
  const navbarlinksActive = () => {
    let position = window.scrollY + 200
    navbarlinks.forEach(navbarlink => {
      if (!navbarlink.hash) return
      let section = select(navbarlink.hash)
      if (!section) return
      if (position >= section.offsetTop && position <= (section.offsetTop + section.offsetHeight)) {
        navbarlink.classList.add('active')
      } else {
        navbarlink.classList.remove('active')
      }
    })
  }
  window.addEventListener('load', navbarlinksActive)
  onscroll(document, navbarlinksActive)

  /**
   * Toggle .header-scrolled class to #header when page is scrolled
   */
  let selectHeader = select('#header')
  if (selectHeader) {
    const headerScrolled = () => {
      if (window.scrollY > 100) {
        selectHeader.classList.add('header-scrolled')
      } else {
        selectHeader.classList.remove('header-scrolled')
      }
    }
    window.addEventListener('load', headerScrolled)
    onscroll(document, headerScrolled)
  }

  /**
   * Back to top button
   */
  let backtotop = select('.back-to-top')
  if (backtotop) {
    const toggleBacktotop = () => {
      if (window.scrollY > 100) {
        backtotop.classList.add('active')
      } else {
        backtotop.classList.remove('active')
      }
    }
    window.addEventListener('load', toggleBacktotop)
    onscroll(document, toggleBacktotop)
  }

  /**
   * Initiate tooltips
   */
  var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
  var tooltipList = tooltipTriggerList.map(function(tooltipTriggerEl) {
    return new bootstrap.Tooltip(tooltipTriggerEl)
  })

  /**
   * Initiate quill editors
   */
  if (select('.quill-editor-default')) {
    new Quill('.quill-editor-default', {
      theme: 'snow'
    });
  }

  if (select('.quill-editor-bubble')) {
    new Quill('.quill-editor-bubble', {
      theme: 'bubble'
    });
  }

  if (select('.quill-editor-full')) {
    new Quill(".quill-editor-full", {
      modules: {
        toolbar: [
          [{
            font: []
          }, {
            size: []
          }],
          ["bold", "italic", "underline", "strike"],
          [{
              color: []
            },
            {
              background: []
            }
          ],
          [{
              script: "super"
            },
            {
              script: "sub"
            }
          ],
          [{
              list: "ordered"
            },
            {
              list: "bullet"
            },
            {
              indent: "-1"
            },
            {
              indent: "+1"
            }
          ],
          ["direction", {
            align: []
          }],
          ["link", "image", "video"],
          ["clean"]
        ]
      },
      theme: "snow"
    });
  }

  /**
   * Initiate TinyMCE Editor
   */
  const useDarkMode = window.matchMedia('(prefers-color-scheme: dark)').matches;
  const isSmallScreen = window.matchMedia('(max-width: 1023.5px)').matches;

  tinymce.init({
    selector: 'textarea.tinymce-editor',
    plugins: 'preview importcss searchreplace autolink autosave save directionality code visualblocks visualchars fullscreen image link media template codesample table charmap pagebreak nonbreaking anchor insertdatetime advlist lists wordcount help charmap quickbars emoticons',
    editimage_cors_hosts: ['picsum.photos'],
    menubar: 'file edit view insert format tools table help',
    toolbar: 'undo redo | bold italic underline strikethrough | fontfamily fontsize blocks | alignleft aligncenter alignright alignjustify | outdent indent |  numlist bullist | forecolor backcolor removeformat | pagebreak | charmap emoticons | fullscreen  preview save print | insertfile image media template link anchor codesample | ltr rtl',
    toolbar_sticky: true,
    toolbar_sticky_offset: isSmallScreen ? 102 : 108,
    autosave_ask_before_unload: true,
    autosave_interval: '30s',
    autosave_prefix: '{path}{query}-{id}-',
    autosave_restore_when_empty: false,
    autosave_retention: '2m',
    image_advtab: true,
    link_list: [{
        title: 'My page 1',
        value: 'https://www.tiny.cloud'
      },
      {
        title: 'My page 2',
        value: 'http://www.moxiecode.com'
      }
    ],
    image_list: [{
        title: 'My page 1',
        value: 'https://www.tiny.cloud'
      },
      {
        title: 'My page 2',
        value: 'http://www.moxiecode.com'
      }
    ],
    image_class_list: [{
        title: 'None',
        value: ''
      },
      {
        title: 'Some class',
        value: 'class-name'
      }
    ],
    importcss_append: true,
    file_picker_callback: (callback, value, meta) => {
      /* Provide file and text for the link dialog */
      if (meta.filetype === 'file') {
        callback('https://www.google.com/logos/google.jpg', {
          text: 'My text'
        });
      }

      /* Provide image and alt text for the image dialog */
      if (meta.filetype === 'image') {
        callback('https://www.google.com/logos/google.jpg', {
          alt: 'My alt text'
        });
      }

      /* Provide alternative source and posted for the media dialog */
      if (meta.filetype === 'media') {
        callback('movie.mp4', {
          source2: 'alt.ogg',
          poster: 'https://www.google.com/logos/google.jpg'
        });
      }
    },
    templates: [{
        title: 'New Table',
        description: 'creates a new table',
        content: '<div class="mceTmpl"><table width="98%%"  border="0" cellspacing="0" cellpadding="0"><tr><th scope="col"> </th><th scope="col"> </th></tr><tr><td> </td><td> </td></tr></table></div>'
      },
      {
        title: 'Starting my story',
        description: 'A cure for writers block',
        content: 'Once upon a time...'
      },
      {
        title: 'New list with dates',
        description: 'New List with dates',
        content: '<div class="mceTmpl"><span class="cdate">cdate</span><br><span class="mdate">mdate</span><h2>My List</h2><ul><li></li><li></li></ul></div>'
      }
    ],
    template_cdate_format: '[Date Created (CDATE): %m/%d/%Y : %H:%M:%S]',
    template_mdate_format: '[Date Modified (MDATE): %m/%d/%Y : %H:%M:%S]',
    height: 600,
    image_caption: true,
    quickbars_selection_toolbar: 'bold italic | quicklink h2 h3 blockquote quickimage quicktable',
    noneditable_class: 'mceNonEditable',
    toolbar_mode: 'sliding',
    contextmenu: 'link image table',
    skin: useDarkMode ? 'oxide-dark' : 'oxide',
    content_css: useDarkMode ? 'dark' : 'default',
    content_style: 'body { font-family:Helvetica,Arial,sans-serif; font-size:16px }'
  });

  /**
   * Initiate Bootstrap validation check
   */
  var needsValidation = document.querySelectorAll('.needs-validation')

  Array.prototype.slice.call(needsValidation)
    .forEach(function(form) {
      form.addEventListener('submit', function(event) {
        if (!form.checkValidity()) {
          event.preventDefault()
          event.stopPropagation()
        }

        form.classList.add('was-validated')
      }, false)
    })

  /**
   * Initiate Datatables
   */
  const datatables = select('.datatable', true)
  datatables.forEach(datatable => {
    new simpleDatatables.DataTable(datatable);
  })

  /**
   * Autoresize echart charts
   */
  const mainContainer = select('#main');
  if (mainContainer) {
    setTimeout(() => {
      new ResizeObserver(function() {
        select('.echart', true).forEach(getEchart => {
          echarts.getInstanceByDom(getEchart).resize();
        })
      }).observe(mainContainer);
    }, 200);
  }

})();

/**
 * Dropzone upload file (.upload-dropzone), berlaku untuk semua form termasuk yang dimuat lewat AJAX
 */
$(function () {
  // Tampilkan nama file terpilih, atau kembalikan teks awal jika pilihan dibatalkan
  $(document).on('change', '.upload-dropzone__input', function () {
    var adaFile = Boolean(this.files && this.files.length);
    var dropzone = $(this).closest('.upload-dropzone');
    var namaFile = dropzone.find('.upload-dropzone__filename');
    if (namaFile.data('teksAwal') === undefined) {
      namaFile.data('teksAwal', namaFile.text());
    }
    namaFile.text(adaFile ? this.files[0].name : namaFile.data('teksAwal'));
    dropzone.toggleClass('has-file', adaFile);
  });

  // Tandai area saat file diseret di atasnya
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

  // Masukkan file yang dilepas ke input file di dalam dropzone
  $(document).on('drop', '.upload-dropzone', function (event) {
    var files = event.originalEvent.dataTransfer.files;
    if (!files || files.length === 0) {
      return;
    }
    var input = $(this).find('.upload-dropzone__input')[0];
    var transfer = new DataTransfer();
    transfer.items.add(files[0]);
    input.files = transfer.files;
    $(input).trigger('change');
  });
});


/**
 * FormAjax: pola umum tabel berhalaman, modal, form, dan notifikasi agar tidak ditulis ulang di setiap fitur
 */
window.FormAjax = (function ($) {
  // Mengambil pesan kesalahan dari server, termasuk penolakan sesi dan izin
  function pesanGagal(xhr) {
    return xhr.responseText || '<div class="alert alert-danger mb-0"><small>Terjadi kesalahan koneksi ke server.</small></div>';
  }

  // Menampilkan notifikasi berhasil dengan Bootstrap Toast
  function toast(pesan) {
    var wadah = $('#FormAjaxToast');
    if (!wadah.length) {
      wadah = $('<div>', { id: 'FormAjaxToast', class: 'toast-container position-fixed top-0 end-0 p-3' }).css('z-index', 1090).appendTo('body');
    }
    var item = $('<div>', { class: 'toast align-items-center text-bg-success border-0', role: 'status', 'aria-live': 'polite', 'aria-atomic': 'true' }).append(
      $('<div>', { class: 'd-flex' }).append(
        $('<div>', { class: 'toast-body' }).text(pesan),
        $('<button>', { type: 'button', class: 'btn-close btn-close-white me-2 m-auto', 'data-bs-dismiss': 'toast', 'aria-label': 'Tutup' })
      )
    );
    item.on('hidden.bs.toast', function () {
      $(this).remove();
    });
    wadah.append(item);
    bootstrap.Toast.getOrCreateInstance(item[0], { delay: 3000 }).show();
  }

  // Mengelola tabel berhalaman dengan #ProsesFilter, #page, #page_info, #prev_button, dan #next_button
  // opsi: { target, url, urlFilter, elemen, tunda }; mengembalikan fungsi untuk memuat ulang tabel
  function tabel(opsi) {
    // Halaman tanpa izin tidak memuat tabel
    if (!$(opsi.target).length) {
      return $.noop;
    }
    // Halaman dengan dua tabel mengganti selector bawaan ini melalui opsi.elemen
    var el = $.extend({
      filter: '#ProsesFilter', modal: '#ModalFilter', page: '#page', info: '#page_info', prev: '#prev_button', next: '#next_button',
      keywordBy: '#keyword_by', keyword: '#keyword', formKeyword: '#FormFilter'
    }, opsi.elemen);

    function muat(halaman) {
      if (halaman) {
        $(el.page).val(halaman);
      }
      var target = $(opsi.target).addClass('anggota-data-transition is-blurred');
      $.ajax({
        type: 'POST',
        url: opsi.url,
        data: $(el.filter).serialize(),
        success: function (data, status, xhr) {
          var total = parseInt(xhr.getResponseHeader('X-Page-Count'), 10) || 1;
          var aktif = parseInt(xhr.getResponseHeader('X-Current-Page'), 10) || 1;
          target.html(data);
          $(el.page).val(aktif);
          $(el.info).text('Page ' + aktif + ' Of ' + total);
          $(el.prev).prop('disabled', aktif <= 1);
          $(el.next).prop('disabled', aktif >= total);
        },
        error: function (xhr) {
          target.html(xhr.responseText || '<tr><td colspan="' + target.closest('table').find('thead td, thead th').length + '" class="text-center text-danger">Terjadi kesalahan koneksi ke server.</td></tr>');
        },
        complete: function () {
          target.removeClass('is-blurred');
        }
      });
    }

    // Pindah halaman dan terapkan filter dari halaman pertama
    $(el.prev + ', ' + el.next).on('click', function () {
      muat((parseInt($(el.page).val(), 10) || 1) + ($(this).is(el.next) ? 1 : -1));
    });
    $(el.filter).on('submit', function (e) {
      e.preventDefault();
      $(el.modal).modal('hide');
      muat(1);
    });

    // Sesuaikan input kata kunci dengan dasar pencarian
    if (opsi.urlFilter) {
      $(el.keywordBy).on('change', function () {
        $.post(opsi.urlFilter, { keyword_by: $(this).val() }, function (data) {
          $(el.formKeyword).html(data);
          $(el.keyword).trigger('focus');
        });
      });
    }
    $(el.modal).on('shown.bs.modal', function () {
      $(el.keyword).trigger('focus');
    });
    // opsi.tunda = true: tabel baru dimuat saat fungsi yang dikembalikan dipanggil
    if (!opsi.tunda) {
      muat(1);
    }
    return muat;
  }

  // Mengaktifkan Select2 pada select.select2-form; opsi diatur melalui atribut data-*
  function select2(wadah) {
    $(wadah).find('select.select2-form').each(function () {
      // Dropdown ditempatkan di dalam modal agar kolom pencariannya dapat diketik
      var modal = $(this).closest('.modal');
      var url = $(this).data('url');
      $(this).select2({
        width: '100%',
        language: 'id',
        dropdownParent: modal.length ? modal : $(document.body),
        // Pilihan ganda tetap terbuka agar beberapa data dapat dipilih berurutan
        closeOnSelect: !this.multiple,
        // Pilihan baru diletakkan paling bawah agar data yang sudah ada didahulukan
        insertTag: function (data, tag) {
          data.push(tag);
        },
        // Atribut data-url mengambil pilihan dari server secara bertahap (infinite scroll)
        ajax: url ? {
          url: url,
          type: 'POST',
          dataType: 'json',
          delay: 250,
          data: function (params) {
            return { q: params.term || '', page: params.page || 1 };
          }
        } : null
      });
    });
  }

  // Memuat isi modal dari server saat dibuka dan mengosongkannya saat ditutup
  // opsi: { modal, target, url, kunci, notifikasi }; kunci = nama parameter untuk data-id tombol pemicu
  function modal(opsi) {
    var permintaan = null;
    $(opsi.modal).on('show.bs.modal', function (e) {
      var data = {};
      if (opsi.kunci) {
        data[opsi.kunci] = $(e.relatedTarget).data('id');
      }
      $(opsi.target).html('Loading...');
      $(opsi.notifikasi || []).html('');
      permintaan = $.ajax({ type: 'POST', url: opsi.url, data: data })
        .done(function (hasil) {
          $(opsi.target).html(hasil);
          select2(opsi.target);
        })
        .fail(function (xhr, status) {
          if (status !== 'abort') {
            $(opsi.target).html(pesanGagal(xhr));
          }
        });
    }).on('hidden.bs.modal', function () {
      // Batalkan permintaan yang belum selesai agar isi modal tidak tertukar
      if (permintaan) {
        permintaan.abort();
      }
      $(opsi.target).html('');
    });
  }

  // Mengirim form (termasuk file), mencegah pengiriman ganda, dan menampilkan hasilnya
  // opsi: { form, url, notifikasi, berhasil }; berhasil dijalankan jika server mengirim penanda Success
  function form(opsi) {
    $(opsi.form).on('submit', function (e) {
      e.preventDefault();
      var tombol = $(this).find('button[type="submit"]').prop('disabled', true);
      $(opsi.notifikasi).html('<div class="spinner-border text-secondary" role="status"><span class="visually-hidden">Memproses</span></div>');
      $.ajax({
        type: 'POST',
        url: opsi.url,
        data: new FormData(this),
        processData: false,
        contentType: false,
        success: function (data) {
          $(opsi.notifikasi).html(data);
          if ($(opsi.notifikasi).find('[id$="Berhasil"]').text() === 'Success') {
            // Data sudah tersimpan; peringatan dari server diteruskan agar dapat ditampilkan
            var peringatan = $(opsi.notifikasi).find('.pesan-peringatan').text();
            $(opsi.notifikasi).html('');
            opsi.berhasil(peringatan);
          }
        },
        error: function (xhr) {
          $(opsi.notifikasi).html(pesanGagal(xhr));
        },
        complete: function () {
          tombol.prop('disabled', false);
        }
      });
    });
  }

  // Mengosongkan form beserta status dropzone dan Select2
  function reset(selector) {
    $(selector)[0].reset();
    $(selector).find('.upload-dropzone__input, .select2-form').trigger('change');
  }

  // Select2 pada form yang sudah ada di halaman
  $(function () {
    select2(document);
  });

  return { toast: toast, tabel: tabel, modal: modal, form: form, reset: reset, select2: select2 };
})(jQuery);

/**
 * Input umum: format rupiah, tombol kode acak, dan baris form berulang; berlaku juga untuk form yang dimuat lewat AJAX
 */
$(function () {
  // Hanya terima angka pada .input-rupiah lalu beri pemisah ribuan, contoh: 25.000
  $(document).on('input', '.input-rupiah', function () {
    var digitSetelahKursor = this.value.slice(this.selectionStart).replace(/\D/g, '').length;
    this.value = this.value.replace(/\D/g, '').replace(/^0+(?=\d)/, '').replace(/\B(?=(\d{3})+$)/g, '.');
    // Kembalikan kursor ke posisi semula walaupun jumlah pemisah berubah
    var posisi = this.value.length;
    for (var sisa = digitSetelahKursor; sisa > 0 && posisi > 0; posisi--) {
      if (/\d/.test(this.value.charAt(posisi - 1))) {
        sisa--;
      }
    }
    this.setSelectionRange(posisi, posisi);
  });

  // Isi input tujuan dengan kode acak: data-target, data-awalan, dan data-panjang
  // Huruf dan angka yang mirip (0, O, 1, I, L) tidak dipakai agar mudah dibaca pada label
  $(document).on('click', '.tombol-kode-acak', function () {
    var karakter = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';
    var acak = window.crypto.getRandomValues(new Uint32Array(parseInt($(this).data('panjang'), 10) || 8));
    var kode = Array.from(acak, function (nilai) {
      return karakter.charAt(nilai % karakter.length);
    }).join('');
    $($(this).data('target')).val(($(this).data('awalan') || '') + kode).trigger('change');
  });

  // Tampilkan tombol tambah hanya jika jumlah baris belum mencapai data-maksimal
  function perbaruiBaris(wadah) {
    var jumlah = wadah.find('.baris-berulang__item').length;
    wadah.find('.tambah-baris').prop('disabled', jumlah >= (parseInt(wadah.data('maksimal'), 10) || 20));
  }

  // Tambahkan baris dari <template>; teks __NOMOR__ diganti nomor unik untuk id, for, dan indeks nama input
  $(document).on('click', '.tambah-baris', function () {
    var wadah = $(this).closest('.baris-berulang');
    var nomor = (wadah.data('nomor') || wadah.find('.baris-berulang__item').length) + 1;
    wadah.data('nomor', nomor);
    var baris = $(wadah.children('template').html().replace(/__NOMOR__/g, nomor).trim());
    wadah.find('.baris-berulang__daftar').append(baris);
    FormAjax.select2(baris);
    perbaruiBaris(wadah);
    baris.find('input:not([type="file"]), select').first().trigger('focus');
  });
  $(document).on('click', '.hapus-baris', function () {
    var wadah = $(this).closest('.baris-berulang');
    $(this).closest('.baris-berulang__item').remove();
    perbaruiBaris(wadah);
    wadah.find('.tambah-baris').trigger('focus');
  });
});

/**
 * Perilaku umum checklist fitur dan input password, berlaku juga untuk form yang dimuat lewat AJAX
 */
$(function () {
  // Memilih kategori akan memilih semua fitur di dalamnya, dan sebaliknya
  $(document).on('change', '.pilih-kategori, .pilih-fitur', function () {
    var daftar = $(this).closest('table');
    var kategori = '[data-kategori="' + $(this).data('kategori') + '"]';
    if ($(this).hasClass('pilih-kategori')) {
      daftar.find('.pilih-fitur' + kategori).prop('checked', this.checked);
    } else {
      daftar.find('.pilih-kategori' + kategori).prop('checked', daftar.find('.pilih-fitur' + kategori + ':not(:checked)').length === 0);
    }
  });

  // Tampilkan atau sembunyikan password pada form yang sama
  $(document).on('change', '.tampilkan-password', function () {
    $(this).closest('form').find('.input-password').attr('type', this.checked ? 'text' : 'password');
  });
});
