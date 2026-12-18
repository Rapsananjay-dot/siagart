<?php
require_once '../includes/auth.php';
wajibLogin(['warga']);

$wid = wargaLoginId($pdo);
$rows = [];
if ($wid !== null) {
    $q = $pdo->prepare(
        "SELECT a.id_absensi, a.status_kehadiran, a.waktu_absensi,
                j.tanggal, j.jam_mulai, j.jam_selesai, k.nama_kelompok
         FROM absensi a
         INNER JOIN jadwal_ronda j ON j.id_jadwal = a.id_jadwal
         LEFT JOIN kelompok_ronda k ON k.id_kelompok = j.id_kelompok
         WHERE a.id_warga = ?
         ORDER BY j.tanggal DESC, a.waktu_absensi DESC"
    );
    $q->execute([$wid]);
    $rows = $q->fetchAll(PDO::FETCH_ASSOC);
}

require_once '../includes/header.php';
pageStart('Absensi Saya', 'absensi.php');
?>
<?php if ($wid === null): ?>
<div class="alert alert-warning">Akun belum terhubung dengan data warga. Pastikan username akun sama dengan NIK pada data warga.</div>
<?php endif; ?>
<div class="card">
    <div class="card-header"><h3 class="card-title">Riwayat Absensi Saya</h3></div>
    <div class="card-body table-responsive">
        <table class="table table-bordered table-striped">
            <thead><tr><th>Tanggal</th><th>Kelompok Ronda</th><th>Waktu Ronda</th><th>Status Kehadiran</th><th>Waktu Dicatat</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
            <tr>
                <td><?= h($r['tanggal']) ?></td>
                <td><?= h($r['nama_kelompok'] ?? '-') ?></td>
                <td><?= h($r['jam_mulai']) ?> - <?= h($r['jam_selesai']) ?></td>
                <td><?= h($r['status_kehadiran']) ?></td>
                <td><?= h($r['waktu_absensi']) ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?><tr><td colspan="5" class="text-center">Belum ada riwayat absensi.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php pageEnd(); ?>
