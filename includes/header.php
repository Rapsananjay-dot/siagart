<?php
require_once __DIR__ . '/auth.php';
function pageStart($title, $active = '') {
    $role = $_SESSION['role'] ?? 'warga';
    $name = $_SESSION['user'] ?? 'Pengguna';
    $base = '../';
    $menus = [
      'admin'=>[
        ['Dashboard','index.php','fa-home'],['Data Warga','data_warga.php','fa-users'],
        ['Data Petugas','data_petugas.php','fa-user-shield'],['Kelompok Ronda','kelompok_ronda.php','fa-users-cog'],
        ['Jadwal Ronda','jadwal_ronda.php','fa-calendar-alt'],['Absensi Ronda','absensi.php','fa-clipboard-check'],
        ['Laporan Keamanan','laporan_keamanan.php','fa-file-alt'],['Pengumuman','pengumuman.php','fa-bullhorn']],
      'ketua_rt'=>[
        ['Dashboard','index.php','fa-home'],['Data Petugas','data_petugas.php','fa-user-shield'],
        ['Jadwal Ronda','jadwal_ronda.php','fa-calendar-alt'],['Absensi Ronda','absensi.php','fa-clipboard-check'],
        ['Laporan Keamanan','laporan_keamanan.php','fa-file-alt']],
      'warga'=>[
        ['Dashboard','index.php','fa-home'],['Jadwal Ronda','jadwal_ronda.php','fa-calendar-alt'],
        ['Absensi Saya','absensi.php','fa-clipboard-check'],['Buat Laporan','laporan.php','fa-file-alt'],
        ['Pengumuman','pengumuman.php','fa-bullhorn']]
    ];
    $roleNames=['admin'=>'Administrator','ketua_rt'=>'Ketua RT','warga'=>'Warga'];
    echo '<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>'.h($title).' | SIAGA RT</title><link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/css/adminlte.min.css">';
    echo '<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css"></head><body class="hold-transition sidebar-mini layout-fixed"><div class="wrapper">';
    echo '<nav class="main-header navbar navbar-expand navbar-white navbar-light"><ul class="navbar-nav"><li class="nav-item"><a class="nav-link" data-widget="pushmenu" href="#"><i class="fas fa-bars"></i></a></li></ul><ul class="navbar-nav ml-auto"><li class="nav-item"><span class="nav-link">'.h($name).' · '.h($roleNames[$role]??'').'</span></li><li class="nav-item"><a class="nav-link text-danger" href="../logout.php">Logout</a></li></ul></nav>';
    echo '<aside class="main-sidebar sidebar-dark-success elevation-4"><a href="index.php" class="brand-link"><span class="brand-text font-weight-light ml-3">🛡️ SIAGA RT</span></a><div class="sidebar"><nav class="mt-2"><ul class="nav nav-pills nav-sidebar flex-column">';
    foreach(($menus[$role]??[]) as $m) {
      $is = ($active===$m[1])?' active':'';
      echo '<li class="nav-item"><a class="nav-link'.$is.'" href="'.h($m[1]).'"><i class="nav-icon fas '.h($m[2]).'"></i><p>'.h($m[0]).'</p></a></li>';
    }
    echo '</ul></nav></div></aside><div class="content-wrapper"><section class="content-header"><div class="container-fluid"><h1>'.h($title).'</h1></div></section><section class="content"><div class="container-fluid">';
}
function pageEnd() {
 echo '</div></section></div><footer class="main-footer text-sm"><strong>SIAGA RT</strong> · Sistem Informasi Jadwal dan Pengelolaan Ronda RT</footer></div><script src="https://cdn.jsdelivr.net/npm/jquery@3.6.0/dist/jquery.min.js"></script><script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script><script src="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/js/adminlte.min.js"></script></body></html>';
}
function alertMsg($msg,$type='success') { if($msg) echo '<div class="alert alert-'.h($type).'">'.h($msg).'</div>'; }
