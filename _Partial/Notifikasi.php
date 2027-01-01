<?php
    // Lonceng hanya tampil untuk pengguna yang memiliki izin; isinya dimuat oleh assets/js/main.js
    if (IjinAksesSaya($Conn, $SessionIdAkses, 'Notifikasi') === 'Ada') {
?>
<li class="nav-item dropdown">
    <a class="nav-link nav-icon text-light" href="javascript:void(0);" role="button" data-bs-toggle="dropdown" aria-expanded="false" id="MenampilkanBelNotifikasi" aria-label="Notifikasi">
        <i class="bi bi-bell" aria-hidden="true"></i>
        <span class="titik-notifikasi d-none" id="TitikNotifikasi" aria-hidden="true"></span>
    </a>
    <ul class="dropdown-menu dropdown-menu-end dropdown-menu-arrow notifications" id="MenampilkanNotificationList">
        <li class="dropdown-header">Memuat notifikasi...</li>
    </ul>
</li>
<?php } ?>