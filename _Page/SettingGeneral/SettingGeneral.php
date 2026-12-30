<?php
    //Cek Aksesibilitas ke halaman ini
    $IjinAksesSaya=IjinAksesSaya($Conn,$SessionIdAkses,'Pengaturan Umum');
    if($IjinAksesSaya!=="Ada"){
        include "_Page/Error/NoAccess.php";
    }else{
        //Token CSRF untuk kedua form pengaturan
        if(empty($_SESSION['csrf_token'])){
            $_SESSION['csrf_token']=bin2hex(random_bytes(32));
        }
        $csrfToken=htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8');
?>
    <div class="pagetitle">
        <h1>
            <a href="">
                <i class="bi bi-gear"></i> Pengaturan Umum</a>
            </a>
        </h1>
        <nav>
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                <li class="breadcrumb-item active"> Pengaturan Umum</li>
            </ol>
        </nav>
    </div>
    <section class="section dashboard">
        
        <div class="row">
            <div class="col-md-6 mb-3 d-flex">
                <form action="javascript:void(0);" class="h-100 w-100" id="ProsesSettingGeneral">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                    <div class="card h-100">
                        <div class="card-header mb-3">
                            <b class="card-title">
                                <i class="bi bi-info-circle"></i> Informasi Butik
                            </b>
                        </div>
                        <div class="card-body flex-grow-1">
                            <div class="row mb-3">
                                <div class="col-md-12">
                                    <label for="title_page">Nama Butik</label>
                                    <input type="text" name="title_page" id="title_page" class="form-control" maxlength="50" placeholder="Monogram Core" value="<?php echo htmlspecialchars($title_page ?? '', ENT_QUOTES, 'UTF-8'); ?>" required>
                                    <small>Maksimal 50 karakter</small>
                                </div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-12">
                                    <label for="kata_kunci">Kata Kunci</label>
                                    <input type="text" name="kata_kunci" id="kata_kunci" class="form-control" placeholder="Butik, Fashion, Pakaian" value="<?php echo htmlspecialchars(implode(', ', $daftar_kata_kunci), ENT_QUOTES, 'UTF-8'); ?>">
                                    <small>Pisahkan setiap kata kunci dengan koma</small>
                                </div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-12">
                                    <label for="deskripsi">Deskripsi</label>
                                    <textarea name="deskripsi" id="deskripsi" rows="3" class="form-control" required><?php echo htmlspecialchars($deskripsi ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea>
                                    <small>Deskripsikan Butik Anda</small>
                                </div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-12">
                                    <label for="alamat_bisnis">Alamat Operasional</label>
                                    <textarea name="alamat_bisnis" id="alamat_bisnis" rows="3" class="form-control" required><?php echo htmlspecialchars($alamat_bisnis ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea>
                                </div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-12">
                                    <label for="email_bisnis">Email Perusahaan</label>
                                    <input type="email" name="email_bisnis" id="email_bisnis" class="form-control" maxlength="255" placeholder="email@domain.com" value="<?php echo htmlspecialchars($email_bisnis ?? '', ENT_QUOTES, 'UTF-8'); ?>" required>
                                    <small>Email kontak perusahaan, bukan email gateway</small>
                                </div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-12">
                                    <label for="telepon_bisnis">Kontak (WA/Telepon)</label>
                                    <input type="text" name="telepon_bisnis" id="telepon_bisnis" class="form-control" maxlength="20" placeholder="62" value="<?php echo htmlspecialchars($telepon_bisnis ?? '', ENT_QUOTES, 'UTF-8'); ?>" required>
                                </div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-12">
                                    <label for="base_url">Base URL</label>
                                    <input type="text" name="base_url" id="base_url" class="form-control" maxlength="255" placeholder="http://localhost/MonogramCore" value="<?php echo htmlspecialchars($base_url ?? '', ENT_QUOTES, 'UTF-8'); ?>" required>
                                    <small>Alamat utama aplikasi, dipakai pada tautan reset password</small>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-12" id="NotifikasiSimpanSettingGeneral">
                                    <!-- Notifikasi Simpan Setting Akan Muncul Disini -->
                                </div>
                            </div>
                        </div>
                        <div class="card-footer">
                            <button type="submit" class="btn btn-md btn-primary" id="ButtonSettingGeneral">
                                <i class="bi bi-save"></i> Simpan Pengaturan
                            </button>
                        </div>
                    </div>
                </form>
            </div>

            <div class="col-md-6 mb-3 d-flex">
                <form action="javascript:void(0);" class="h-100 w-100" id="ProsesSettingImage">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                    <div class="card h-100">
                        <div class="card-header mb-3">
                            <b class="card-title">
                                <i class="bi bi-image"></i> Logo Perusahaan
                            </b>
                        </div>
                        <div class="card-body flex-grow-1">
                            <div class="row mb-3">
                                <div class="col-md-12">
                                    <label for="logo">Logo 1:1</label>
                                    <!-- Bingkai menyesuaikan tampilan logo pada desktop dan perangkat mobile. -->
                                    <div class="setting-general-logo-frame mb-2">
                                        <img src="<?php echo $path_logo; ?>" class="setting-general-logo" alt="Logo 1:1">
                                    </div>
                                    <label class="upload-dropzone" for="logo">
                                        <input type="file" name="logo" id="logo" class="upload-dropzone__input" accept="image/jpeg,image/png,image/gif,image/webp">
                                        <i class="bi bi-cloud-arrow-up upload-dropzone__icon" aria-hidden="true"></i>
                                        <span class="upload-dropzone__title">Seret logo ke sini atau klik untuk memilih</span>
                                        <small class="upload-dropzone__description">Tampil di dashboard. Rasio 1:1, maksimal 2 MB (JPG, PNG, GIF, WEBP)</small>
                                        <small class="upload-dropzone__filename">Belum ada file dipilih</small>
                                    </label>
                                </div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-12">
                                    <label for="logo_landscape">Logo Landscape</label>
                                    <!-- Bingkai menyesuaikan tampilan logo pada desktop dan perangkat mobile. -->
                                    <div class="setting-general-logo-frame landscape mb-2">
                                        <img src="<?php echo $path_logo_landscape; ?>" class="setting-general-logo" alt="Logo Landscape">
                                    </div>
                                    <label class="upload-dropzone" for="logo_landscape">
                                        <input type="file" name="logo_landscape" id="logo_landscape" class="upload-dropzone__input" accept="image/jpeg,image/png,image/gif,image/webp">
                                        <i class="bi bi-cloud-arrow-up upload-dropzone__icon" aria-hidden="true"></i>
                                        <span class="upload-dropzone__title">Seret logo ke sini atau klik untuk memilih</span>
                                        <small class="upload-dropzone__description">Tampil di header, login, lupa password, dan reset password. Maksimal 2 MB (JPG, PNG, GIF, WEBP)</small>
                                        <small class="upload-dropzone__filename">Belum ada file dipilih</small>
                                    </label>
                                </div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-12" id="NotifikasiSettingImage">
                                    <!-- Notifikasi Proses Simpan Image Akan Tampil Disini -->
                                </div>
                            </div>
                        </div>
                        <div class="card-footer">
                            <button type="submit" class="btn btn-md btn-primary" id="ButtonSettingImage">
                                <i class="bi bi-save"></i> Simpan Logo
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </section>
<?php } ?>