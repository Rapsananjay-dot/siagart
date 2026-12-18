<?php
require_once '../includes/auth.php';wajibLogin(['ketua_rt']);require_once '../includes/header.php';
$rows=$pdo->query('SELECT p.id_petugas,p.jabatan,w.nama,w.nik,w.no_hp FROM petugas p LEFT JOIN warga w ON w.id=p.id_warga ORDER BY w.nama')->fetchAll(PDO::FETCH_ASSOC);
pageStart('Data Petugas','data_petugas.php');?>
<div class="card"><div class="card-body table-responsive"><table class="table table-bordered"><thead><tr><th>Nama</th><th>NIK</th><th>Jabatan</th><th>No. HP</th></tr></thead><tbody><?php foreach($rows as $r):?><tr><td><?=h($r['nama'])?></td><td><?=h($r['nik'])?></td><td><?=h($r['jabatan'])?></td><td><?=h($r['no_hp'])?></td></tr><?php endforeach;?><?php if(!$rows):?><tr><td colspan="4">Belum ada petugas.</td></tr><?php endif;?></tbody></table></div></div><?php pageEnd();?>
