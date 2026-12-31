<?php
    // Menyiapkan token CSRF untuk form perubahan profil
    include_once "_Page/Akses/_FungsiAkses.php";
    $csrfToken = TokenCsrf();

    // Modal periode dan tabel aktivitas milik pengguna yang sedang login
    $MilikLog     = (int)$SessionIdAkses;
    $UrlExportLog = '_Page/MyProfile/ProsesExportAktivitasProfil.php';
    include "_Page/Aktivitas/_ModalAktivitas.php";
?>
<!-- Modal ubah identitas profil. -->
<div class="modal fade" id="ModalUbahIdentitasProfil" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesUbahIdentitasProfil" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                <div class="modal-header">
                    <h5 class="modal-title text-dark"><i class="bi bi-pencil"></i> Ubah Informasi Profil</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="FormUbahIdentitasProfil">
                        <!-- Isi form dimuat melalui AJAX -->
                    </div>
                    <div class="row">
                        <div class="col-md-12" id="NotifikasiUbahIdentitasProfil">
                            <!-- Notifikasi proses muncul disini -->
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save"></i> Simpan
                    </button>
                    <button type="button" class="btn btn-dark" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle"></i> Tutup
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal ubah foto profil. -->
<div class="modal fade" id="ModalUbahFotoProfil" tabindex="-1">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesUbahFotoProfil" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                <div class="modal-header">
                    <h5 class="modal-title text-dark"><i class="bi bi-image"></i> Ubah Foto</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="FormUbahFotoProfil">
                        <!-- Isi form dimuat melalui AJAX -->
                    </div>
                    <div class="row">
                        <div class="col-md-12" id="NotifikasiUbahFotoProfil">
                            <!-- Notifikasi proses muncul disini -->
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save"></i> Simpan
                    </button>
                    <button type="button" class="btn btn-dark" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle"></i> Tutup
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal ubah password profil. -->
<div class="modal fade" id="ModalUbahPasswordProfil" tabindex="-1">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesUbahPasswordProfil" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                <div class="modal-header">
                    <h5 class="modal-title text-dark"><i class="bi bi-key"></i> Ubah Password</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="FormUbahPasswordProfil">
                        <!-- Isi form dimuat melalui AJAX -->
                    </div>
                    <div class="row">
                        <div class="col-md-12" id="NotifikasiUbahPasswordProfil">
                            <!-- Notifikasi proses muncul disini -->
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save"></i> Simpan
                    </button>
                    <button type="button" class="btn btn-dark" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle"></i> Tutup
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
