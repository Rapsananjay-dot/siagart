<?php
require_once '../includes/auth.php';wajibLogin(['warga']);require_once '../includes/header.php';
$jad=(int)$pdo->query('SELECT COUNT(*) FROM jadwal_ronda')->fetchColumn();$lap=(int)$pdo->query('SELECT COUNT(*) FROM laporan_keamanan')->fetchColumn();
pageStart('Dashboard Warga','index.php');?>
<div class="row"><div class="col-md-6"><div class="small-box bg-success"><div class="inner"><h3><?=$jad?></h3><p>Jadwal Ronda</p></div><div class="icon"><i class="fas fa-calendar-alt"></i></div></div></div><div class="col-md-6"><div class="small-box bg-info"><div class="inner"><h3><?=$lap?></h3><p>Laporan Keamanan</p></div><div class="icon"><i class="fas fa-file-alt"></i></div></div></div></div><div class="card"><div class="card-body"><h5>Selamat datang di SIAGA RT</h5><p>Gunakan menu untuk melihat jadwal ronda, memeriksa absensi, dan menyampaikan laporan keamanan lingkungan.</p></div></div><?php pageEnd();?>
