<?php
require_once '../includes/auth.php';
wajibLogin(['warga']);

$wid = wargaLoginId($pdo);
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cekCsrf();
    $judul = trim($_POST['judul'] ?? '');
    $isi = trim($_POST['isi_laporan'] ?? '');
    if ($wid === null) {
        $msg = 'Akun belum terhubung dengan data warga. Pastikan username akun sama dengan NIK pada data warga.';
    } elseif ($judul === '' || $isi === '') {
        $msg = 'Judul dan isi laporan wajib diisi.';
    } elseif (mb_strlen($judul) > 150) {
        $msg = 'Judul laporan maksimal 150 karakter.';
    } else {
        try {
            $q = $pdo->prepare("INSERT INTO laporan_keamanan (id_warga, judul, isi_laporan) VALUES (?, ?, ?)");
            $q->execute([$wid, $judul, $isi]);
            header('Location: laporan.php?ok=1');
            exit;
        } catch (PDOException $e) {
            $msg = 'Laporan gagal dikirim. Periksa koneksi database dan struktur tabel laporan_keamanan.';
        }
    }
}

$rows = [];
if ($wid !== null) {
    $q = $pdo->prepare("SELECT id_laporan, judul, isi_laporan, status, tanggal_laporan FROM laporan_keamanan WHERE id_warga = ? ORDER BY tanggal_laporan DESC, id_laporan DESC");
    $q->execute([$wid]);
    $rows = $q->fetchAll(PDO::FETCH_ASSOC);
}
require_once '../includes/header.php';
pageStart('Laporan Keamanan', 'laporan.php');
if ($msg !== '') alertMsg($msg, 'danger');
if (isset($_GET['ok'])) alertMsg('Laporan berhasil dikirim kepada pengurus RT.', 'success');
?>
<div class="card card-success">
    <div class="card-header"><h3 class="card-title">Buat Laporan Baru</h3></div>
    <form method="post">
        <div class="card-body">
            <input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">
            <div class="form-group"><label for="judul">Judul Laporan</label><input id="judul" class="form-control" name="judul" maxlength="150" required></div>
            <div class="form-group"><label for="isi_laporan">Isi Laporan</label><textarea id="isi_laporan" class="form-control" name="isi_laporan" rows="4" required></textarea></div>
        </div>
        <div class="card-footer"><button type="submit" class="btn btn-success">Kirim Laporan</button></div>
    </form>
</div>
<div class="card">
    <div class="card-header"><h3 class="card-title">Riwayat Laporan Saya</h3></div>
    <div class="card-body table-responsive">
        <table class="table table-bordered table-striped">
            <thead><tr><th>Tanggal</th><th>Judul</th><th>Isi</th><th>Status</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
            <tr><td><?= h($r['tanggal_laporan']) ?></td><td><?= h($r['judul']) ?></td><td><?= nl2br(h($r['isi_laporan'])) ?></td><td><?= h($r['status']) ?></td></tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?><tr><td colspan="4" class="text-center">Belum ada laporan.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php pageEnd(); ?>
