<?php
    $IjinAksesSaya = IjinAksesSaya($Conn, $SessionIdAkses, 'Laporan Laba Rugi');
    if ($IjinAksesSaya !== "Ada") {
        include "_Page/Error/NoAccess.php";
    } else {
        $akunLevel1 = [];
        $stmtAkun = $Conn->prepare("SELECT kode, nama, saldo_normal FROM akun_perkiraan WHERE level = ? ORDER BY kode ASC");
        if ($stmtAkun !== false) {
            $level1 = '1';
            $stmtAkun->bind_param("s", $level1);
            $stmtAkun->execute();
            $resAkun = $stmtAkun->get_result();
            while ($rowAkun = $resAkun->fetch_assoc()) {
                $akunLevel1[] = $rowAkun;
            }
            $stmtAkun->close();
        }
?>
    <div class="pagetitle">
        <h1>
            <a href="index.php?Page=LabaRugi">
                <i class="bi bi-graph-down-arrow"></i> Laba Rugi
            </a>
        </h1>
        <nav>
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                <li class="breadcrumb-item active">Laba Rugi</li>
            </ol>
        </nav>
    </div>
    <section class="section dashboard">
        <div class="row">
            <div class="col-md-12">
                <div class="alert alert-warning alert-dismissible fade show" role="alert">
                    <small>
                        Berikut ini adalah halaman laporan laba-rugi.
                        Laporan ini menampilkan akumulasi dari selisih saldo transaksi pendapatan dan biaya.
                        Untuk menampilkan laporan, pilih periode transaksi serta komponen akun pendapatan dan beban sesuai akun perkiraan.
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </small>
                </div>
            </div>
        </div>
        <div class="row">
            <div class="col-lg-12">
                <div class="card">
                    <div class="card-header">
                        <form action="javascript:void(0);" id="ProsesLaporanLabaRugi">
                            <div class="row">
                                <div class="col-md-2 mt-2">
                                    <input type="date" name="periode1" id="periode1" class="form-control">
                                    <small>Periode Awal</small>
                                </div>
                                <div class="col-md-2 mt-2">
                                    <input type="date" name="periode2" id="periode2" class="form-control">
                                    <small>Periode Akhir</small>
                                </div>
                                <div class="col-md-3 mt-2">
                                    <select name="akun_pemasukan" id="akun_pemasukan" class="form-control">
                                        <option value="">Pilih</option>
                                        <?php foreach ($akunLevel1 as $akun) { ?>
                                            <option value="<?php echo htmlspecialchars($akun['kode'], ENT_QUOTES, 'UTF-8'); ?>">
                                                <?php echo htmlspecialchars($akun['kode'] . ' ' . $akun['nama'] . ' (' . $akun['saldo_normal'] . ')', ENT_QUOTES, 'UTF-8'); ?>
                                            </option>
                                        <?php } ?>
                                    </select>
                                    <small>Akun Pemasukan</small>
                                </div>
                                <div class="col-md-3 mt-2">
                                    <select name="akun_pengeluaran" id="akun_pengeluaran" class="form-control">
                                        <option value="">Pilih</option>
                                        <?php foreach ($akunLevel1 as $akun) { ?>
                                            <option value="<?php echo htmlspecialchars($akun['kode'], ENT_QUOTES, 'UTF-8'); ?>">
                                                <?php echo htmlspecialchars($akun['kode'] . ' ' . $akun['nama'] . ' (' . $akun['saldo_normal'] . ')', ENT_QUOTES, 'UTF-8'); ?>
                                            </option>
                                        <?php } ?>
                                    </select>
                                    <small>Akun Pengeluaran</small>
                                </div>
                                <div class="col-md-2 mt-2">
                                    <button type="submit" class="btn btn-md btn-dark btn-block btn-rounded" title="Tampilkan Laporan Laba Rugi">
                                        <i class="bi bi-search"></i> Tampilkan
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                    <div id="MenampilkanTabelLabaRugi">
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-12 text-center">
                                    <div class="alert alert-danger" role="alert">
                                        Silakan isi form periode dan akun Laba-Rugi terlebih dahulu.
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
<?php } ?>
