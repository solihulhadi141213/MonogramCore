/**
 * Menempatkan menu yang sedang dibuka di tengah sidebar.
 * Dimuat langsung setelah menu agar posisinya sudah benar sebelum halaman tampil.
 */
(function () {
  var sidebar = document.getElementById('sidebar');
  if (!sidebar) {
    return;
  }
  // Submenu aktif didahulukan karena induknya juga tidak memiliki class collapsed
  var aktif = sidebar.querySelector('.nav-content a.active') || sidebar.querySelector('.nav-link:not(.collapsed)');
  if (aktif) {
    var posisi = aktif.getBoundingClientRect();
    sidebar.scrollTop += posisi.top - sidebar.getBoundingClientRect().top - (sidebar.clientHeight - posisi.height) / 2;
  }
})();
