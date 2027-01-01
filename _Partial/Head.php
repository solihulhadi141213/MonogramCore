<?php
    // Metadata mengikuti Pengaturan Umum, dengan nilai bawaan jika belum diatur
    $meta_judul      = !empty($title_page) ? $title_page : 'Monogram Core';
    $meta_deskripsi  = !empty($deskripsi) ? $deskripsi : 'Monogram Core adalah aplikasi web manajemen operasional butik yang menyatukan kontrol akses pengguna, pengelolaan katalog dan stok barang, basis data member/anggota, pencatatan transaksi penjualan maupun pembelian, pengeluaran operasional, serta pelaporan keuangan dalam satu alur kerja terpusat.';
    $meta_kata_kunci = !empty($daftar_kata_kunci) ? implode(', ', $daftar_kata_kunci) : 'Boutique, POS, Transaksi, Laporan, Keuangan';
?>
<meta charset="utf-8">
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex, nofollow">
<title><?php echo htmlspecialchars($judul_fitur . ' | ' . $meta_judul, ENT_QUOTES, 'UTF-8'); ?></title>
<meta name="description" content="<?php echo htmlspecialchars($meta_deskripsi, ENT_QUOTES, 'UTF-8'); ?>">
<meta name="keywords" content="<?php echo htmlspecialchars($meta_kata_kunci, ENT_QUOTES, 'UTF-8'); ?>">
<meta name="author" content="Monogram Core">
<meta name="theme-color" content="#00bfa5">

<!-- Favicons -->
<link rel="apple-touch-icon" sizes="180x180" href="assets/img/Favicon/apple-touch-icon.png">
<link rel="icon" type="image/png" sizes="32x32" href="assets/img/Favicon/favicon-32x32.png">
<link rel="icon" type="image/png" sizes="16x16" href="assets/img/Favicon/favicon-16x16.png">
<link rel="shortcut icon" href="assets/img/Favicon/favicon.ico">
<link rel="manifest" href="assets/img/Favicon/site.webmanifest">
<!-- Google Fonts -->
<!-- <link href="https://fonts.gstatic.com" rel="preconnect">
<link href="https://fonts.googleapis.com/css?family=Open+Sans:300,300i,400,400i,600,600i,700,700i|Nunito:300,300i,400,400i,600,600i,700,700i|Poppins:300,300i,400,400i,500,500i,600,600i,700,700i" rel="stylesheet"> -->
<link href="assets/fonts/fonts.css" rel="stylesheet">

<!-- Vendor CSS Files -->
<link href="node_modules/bootstrap/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="node_modules/bootstrap-icons/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="node_modules/boxicons/css/boxicons.min.css" rel="stylesheet">
<link href="node_modules/quill/dist/quill.snow.css" rel="stylesheet">
<link href="node_modules/quill/dist/quill.bubble.css" rel="stylesheet">
<link href="node_modules/remixicon/fonts/remixicon.css" rel="stylesheet">
<link href="node_modules/simple-datatables/dist/style.css?v=<?php echo date('YmdHis'); ?>" rel="stylesheet">

<link href="node_modules/select2/dist/css/select2.min.css" rel="stylesheet">

<!-- Calendar -->
<script src="node_modules/@fullcalendar/core/index.global.min.js"></script>
<script src="node_modules/@fullcalendar/daygrid/index.global.min.js"></script>

<link href="node_modules/mdb-ui-kit/css/mdb.min.css" rel="stylesheet">
<!-- Template Main CSS File dimuat setelah MDB agar override aplikasi diterapkan. -->
<link href="assets/css/style.css?v=<?php echo date('YmdHis'); ?>" rel="stylesheet">
<script src="node_modules/jquery/dist/jquery.min.js" type="text/javascript"></script>
<script src="node_modules/marked/marked.min.js" type="text/javascript"></script>
