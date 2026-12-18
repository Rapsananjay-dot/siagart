<?php
require_once '../includes/auth.php'; wajibLogin(['admin']);
require_once '../includes/header.php';
$msg='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 cekCsrf(); $act=$_POST['aksi']??'';
 try {
  if($act==='simpan'){
   $id=(int)($_POST['id']??0); $nik=trim($_POST['nik']??''); $nama=trim($_POST['nama']??'');
   $alamat=trim($_POST['alamat']??''); $hp=trim($_POST['no_hp']??''); $jk=$_POST['jenis_kelamin']??'';
   if(!$nik||!$nama||!$alamat||!in_array($jk,['Laki-laki','Perempuan'],true)) throw new Exception('Lengkapi data warga dengan benar.');
   if($id){$q=$pdo->prepare('UPDATE warga SET nik=?,nama=?,alamat=?,no_hp=?,jenis_kelamin=? WHERE id=?');$q->execute([$nik,$nama,$alamat,$hp,$jk,$id]);}
   else {$q=$pdo->prepare('INSERT INTO warga(nik,nama,alamat,no_hp,jenis_kelamin) VALUES(?,?,?,?,?)');$q->execute([$nik,$nama,$alamat,$hp,$jk]);}
   header('Location: data_warga.php?ok=1');exit;
  }
  if($act==='hapus'){$q=$pdo->prepare('DELETE FROM warga WHERE id=?');$q->execute([(int)$_POST['id']]);header('Location: data_warga.php?hapus=1');exit;}
 }catch(Throwable $e){$msg=$e instanceof PDOException?'Gagal menyimpan. Pastikan NIK unik dan warga tidak terhubung ke data lain.':$e->getMessage();}
}
$edit=null;if(isset($_GET['edit'])){$q=$pdo->prepare('SELECT * FROM warga WHERE id=?');$q->execute([(int)$_GET['edit']]);$edit=$q->fetch(PDO::FETCH_ASSOC);}
$cari=trim($_GET['cari']??'');$q=$pdo->prepare('SELECT * FROM warga WHERE nama LIKE ? OR nik LIKE ? ORDER BY nama');$q->execute(["%$cari%","%$cari%"]);$rows=$q->fetchAll(PDO::FETCH_ASSOC);
pageStart('Data Warga','data_warga.php'); alertMsg($msg,'danger'); if(isset($_GET['ok']))alertMsg('Data warga berhasil disimpan.');if(isset($_GET['hapus']))alertMsg('Data warga berhasil dihapus.');
?>
<div class="row"><div class="col-md-4"><div class="card card-success"><div class="card-header"><h3 class="card-title"><?= $edit?'Edit':'Tambah' ?> Warga</h3></div><form method="post"><div class="card-body"><input type="hidden" name="csrf_token" value="<?=h(csrfToken())?>"><input type="hidden" name="aksi" value="simpan"><input type="hidden" name="id" value="<?=h($edit['id']??'')?>"><div class="form-group"><label>NIK</label><input class="form-control" name="nik" required value="<?=h($edit['nik']??'')?>"></div><div class="form-group"><label>Nama</label><input class="form-control" name="nama" required value="<?=h($edit['nama']??'')?>"></div><div class="form-group"><label>Alamat</label><textarea class="form-control" name="alamat" required><?=h($edit['alamat']??'')?></textarea></div><div class="form-group"><label>No. HP</label><input class="form-control" name="no_hp" value="<?=h($edit['no_hp']??'')?>"></div><div class="form-group"><label>Jenis Kelamin</label><select class="form-control" name="jenis_kelamin" required><option value="">Pilih</option><?php foreach(['Laki-laki','Perempuan'] as $v):?><option <?=($edit['jenis_kelamin']??'')===$v?'selected':''?>><?=$v?></option><?php endforeach;?></select></div></div><div class="card-footer"><button class="btn btn-success">Simpan</button> <a class="btn btn-secondary" href="data_warga.php">Batal</a></div></form></div></div>
<div class="col-md-8"><div class="card"><div class="card-header"><form class="form-inline"><input class="form-control mr-2" name="cari" placeholder="Cari nama / NIK" value="<?=h($cari)?>"><button class="btn btn-primary">Cari</button></form></div><div class="card-body table-responsive"><table class="table table-bordered table-striped"><thead><tr><th>NIK</th><th>Nama</th><th>Alamat</th><th>No. HP</th><th>Aksi</th></tr></thead><tbody><?php foreach($rows as $r):?><tr><td><?=h($r['nik'])?></td><td><?=h($r['nama'])?></td><td><?=h($r['alamat'])?></td><td><?=h($r['no_hp'])?></td><td><a class="btn btn-sm btn-warning" href="?edit=<?=$r['id']?>">Edit</a> <form method="post" class="d-inline" onsubmit="return confirm('Hapus warga ini?')"><input type="hidden" name="csrf_token" value="<?=h(csrfToken())?>"><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?=$r['id']?>"><button class="btn btn-sm btn-danger">Hapus</button></form></td></tr><?php endforeach;?><?php if(!$rows):?><tr><td colspan="5" class="text-center">Belum ada data warga.</td></tr><?php endif;?></tbody></table></div></div></div></div>
<?php pageEnd(); ?>
