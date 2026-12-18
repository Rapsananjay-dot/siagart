<?php
require_once '../includes/auth.php';
wajibLogin(['warga']);

require_once '../includes/header.php';

// Mengambil data pengumuman dari database
$rows = $pdo->query(
    "SELECT * FROM pengumuman
     ORDER BY tanggal_dibuat DESC, id_pengumuman DESC"
)->fetchAll(PDO::FETCH_ASSOC);

pageStart('Informasi dan Pengumuman', 'pengumuman.php');
?>

<div class="card card-success">

    <div class="card-header">
        <h3 class="card-title">
            Informasi dan Pengumuman SIAGA RT
        </h3>
    </div>

    <div class="card-body">

        <p>
            Berikut adalah informasi dan pengumuman terbaru
            dari Admin SIAGA RT.
        </p>

        <?php if ($rows): ?>

            <?php foreach ($rows as $r): ?>

                <div class="card card-outline card-success">

                    <div class="card-body">

                        <h5>
                            <strong><?= h($r['judul']) ?></strong>
                        </h5>

                        <p>
                            <?= nl2br(h($r['isi'])) ?>
                        </p>

                        <small class="text-muted">
                            Dipublikasikan:
                            <?= h($r['tanggal_dibuat']) ?>
                        </small>

                    </div>

                </div>

            <?php endforeach; ?>

        <?php else: ?>

            <div class="alert alert-info">
                Belum ada pengumuman dari Admin.
            </div>

        <?php endif; ?>

    </div>

</div>

<?php pageEnd(); ?>
