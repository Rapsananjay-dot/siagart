<?php
require_once '../includes/auth.php'; wajibLogin(['ketua_rt']);require_once '../includes/header.php';
$counts=[];foreach(['jadwal_ronda'=>'Jadwal Ronda','absensi'=>'Absensi','laporan_keamanan'=>'Laporan Keamanan','petugas'=>'Petugas'] as $t=>$n)$counts[$n]=(int)$pdo->query("SELECT COUNT(*) FROM `$t`")->fetchColumn();
pageStart('Dashboard Ketua RT','index.php');?>
<div class="row"><?php foreach($counts as $n=>$v):?><div class="col-md-3 col-6"><div class="small-box bg-success"><div class="inner"><h3><?=$v?></h3><p><?=h($n)?></p></div><div class="icon"><i class="fas fa-clipboard-list"></i></div></div></div><?php endforeach;?></div><div class="card"><div class="card-body">Pantau jadwal ronda, absensi petugas, dan tindak lanjut laporan keamanan lingkungan.</div></div><?php pageEnd();?>
