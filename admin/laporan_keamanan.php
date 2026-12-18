<?php
require_once '../includes/auth.php'; wajibLogin(['admin','ketua_rt']);
require_once '../includes/header.php';
if($_SERVER['REQUEST_METHOD']==='POST'){cekCsrf();$id=(int)$_POST['id'];$st=$_POST['status']??'';if(in_array($st,['Menunggu','Diproses','Selesai'],true)){$q=$pdo->prepare('UPDATE laporan_keamanan SET status=? WHERE id_laporan=?');$q->execute([$st,$id]);header('Location: laporan_keamanan.php?ok=1');exit;}}
$rows=$pdo->query('SELECT l.*,w.nama,w.no_hp FROM laporan_keamanan l LEFT JOIN warga w ON w.id=l.id_warga ORDER BY l.tanggal_laporan DESC')->fetchAll(PDO::FETCH_ASSOC);
pageStart('Laporan Keamanan','laporan_keamanan.php');if(isset($_GET['ok']))alertMsg('Status laporan diperbarui.');
?>
<div class="card"><div class="card-body table-responsive"><table class="table table-bordered"><thead><tr><th>Tanggal</th><th>Pelapor</th><th>Judul</th><th>Isi Laporan</th><th>Status</th><th>Ubah Status</th></tr></thead><tbody><?php foreach($rows as $r):?><tr><td><?=h($r['tanggal_laporan'])?></td><td><?=h($r['nama']??'Tidak diketahui')?> <small><?=h($r['no_hp']??'')?></small></td><td><?=h($r['judul'])?></td><td><?=nl2br(h($r['isi_laporan']))?></td><td><?=h($r['status'])?></td><td><form method="post"><input type="hidden" name="csrf_token" value="<?=h(csrfToken())?>"><input type="hidden" name="id" value="<?=$r['id_laporan']?>"><select name="status" class="form-control mb-1"><?php foreach(['Menunggu','Diproses','Selesai'] as $s):?><option <?=$r['status']===$s?'selected':''?>><?=$s?></option><?php endforeach;?></select><button class="btn btn-sm btn-primary">Simpan</button></form></td></tr><?php endforeach;?><?php if(!$rows):?><tr><td colspan="6">Belum ada laporan keamanan.</td></tr><?php endif;?></tbody></table></div></div>
<?php pageEnd(); ?>
