<?php
require_once '../includes/auth.php';wajibLogin(['warga']);require_once '../includes/header.php';
$rows=$pdo->query('SELECT j.*,k.nama_kelompok FROM jadwal_ronda j LEFT JOIN kelompok_ronda k ON k.id_kelompok=j.id_kelompok ORDER BY j.tanggal DESC,j.jam_mulai')->fetchAll(PDO::FETCH_ASSOC);
pageStart('Jadwal Ronda','jadwal_ronda.php');?>
<div class="card"><div class="card-body table-responsive"><table class="table table-bordered"><thead><tr><th>Tanggal</th><th>Kelompok</th><th>Jam</th><th>Keterangan</th></tr></thead><tbody><?php foreach($rows as $r):?><tr><td><?=h($r['tanggal'])?></td><td><?=h($r['nama_kelompok'])?></td><td><?=h($r['jam_mulai'])?>–<?=h($r['jam_selesai'])?></td><td><?=h($r['keterangan'])?></td></tr><?php endforeach;?><?php if(!$rows):?><tr><td colspan="4">Belum ada jadwal ronda.</td></tr><?php endif;?></tbody></table></div></div><?php pageEnd();?>
