<?php
require_once '../includes/auth.php'; wajibLogin(['admin']); require_once '../includes/header.php';
$stats=[];foreach(['warga'=>'Data Warga','petugas'=>'Data Petugas','kelompok_ronda'=>'Kelompok Ronda','jadwal_ronda'=>'Jadwal Ronda','absensi'=>'Absensi','laporan_keamanan'=>'Laporan'] as $t=>$label){$stats[$label]=(int)$pdo->query("SELECT COUNT(*) FROM `$t`")->fetchColumn();}
pageStart('Dashboard Administrator','index.php');
?>
<div class="row"><?php foreach($stats as $label=>$n):?><div class="col-lg-4 col-6"><div class="small-box bg-success"><div class="inner"><h3><?=$n?></h3><p><?=h($label)?></p></div><div class="icon"><i class="fas fa-chart-bar"></i></div></div></div><?php endforeach;?></div><div class="card"><div class="card-body"><h5>Selamat datang di SIAGA RT</h5><p>Kelola data warga, petugas, kelompok, jadwal ronda, absensi, dan laporan keamanan melalui menu di sebelah kiri.</p></div></div>
<?php pageEnd(); ?>
