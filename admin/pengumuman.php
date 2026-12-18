<?php
require_once '../includes/auth.php';
wajibLogin(['admin']);

require_once '../includes/header.php';

$pesan = '';
$edit = null;

// PROSES TAMBAH, EDIT, DAN HAPUS
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    cekCsrf();

    $aksi = $_POST['aksi'] ?? '';

    // TAMBAH ATAU EDIT
    if ($aksi === 'simpan') {

        $id = (int)($_POST['id_pengumuman'] ?? 0);
        $judul = trim($_POST['judul'] ?? '');
        $isi = trim($_POST['isi'] ?? '');

        if ($judul === '' || $isi === '') {
            $pesan = 'Judul dan isi pengumuman wajib diisi.';
        }

        elseif ($id > 0) {

            $query = $pdo->prepare(
                "UPDATE pengumuman
                 SET judul = ?, isi = ?
                 WHERE id_pengumuman = ?"
            );

            $query->execute([$judul, $isi, $id]);

            header("Location: pengumuman.php?status=diubah");
            exit;
        }

        else {

            $query = $pdo->prepare(
                "INSERT INTO pengumuman (judul, isi)
                 VALUES (?, ?)"
            );

            $query->execute([$judul, $isi]);

            header("Location: pengumuman.php?status=ditambah");
            exit;
        }
    }

    // HAPUS PENGUMUMAN
    elseif ($aksi === 'hapus') {

        $id = (int)($_POST['id_pengumuman'] ?? 0);

        if ($id > 0) {

            $query = $pdo->prepare(
                "DELETE FROM pengumuman
                 WHERE id_pengumuman = ?"
            );

            $query->execute([$id]);
        }

        header("Location: pengumuman.php?status=dihapus");
        exit;
    }
}

// AMBIL DATA UNTUK EDIT
if (isset($_GET['edit'])) {

    $query = $pdo->prepare(
        "SELECT * FROM pengumuman
         WHERE id_pengumuman = ?"
    );

    $query->execute([(int)$_GET['edit']]);

    $edit = $query->fetch(PDO::FETCH_ASSOC) ?: null;
}

// AMBIL SEMUA DATA PENGUMUMAN
$rows = $pdo->query(
    "SELECT * FROM pengumuman
     ORDER BY tanggal_dibuat DESC, id_pengumuman DESC"
)->fetchAll(PDO::FETCH_ASSOC);

// TAMPILAN HALAMAN
pageStart('Informasi dan Pengumuman', 'pengumuman.php');

if (isset($_GET['status'])) {

    $map = [
        'ditambah' => 'Pengumuman berhasil ditambahkan.',
        'diubah' => 'Pengumuman berhasil diperbarui.',
        'dihapus' => 'Pengumuman berhasil dihapus.'
    ];

    if (isset($map[$_GET['status']])) {
        alertMsg($map[$_GET['status']]);
    }
}

if ($pesan !== '') {
    alertMsg($pesan, 'danger');
}
?>

<!-- FORM TAMBAH DAN EDIT -->
<div class="card card-success">

    <div class="card-header">
        <h3 class="card-title">
            <?= $edit ? 'Edit Pengumuman' : 'Tambah Pengumuman' ?>
        </h3>
    </div>

    <form method="POST">

        <div class="card-body">

            <input type="hidden" name="csrf_token"
                   value="<?= h(csrfToken()) ?>">

            <input type="hidden" name="aksi" value="simpan">

            <input type="hidden" name="id_pengumuman"
                   value="<?= h($edit['id_pengumuman'] ?? 0) ?>">

            <div class="form-group">
                <label>Judul Pengumuman</label>

                <input type="text"
                       name="judul"
                       class="form-control"
                       maxlength="150"
                       placeholder="Masukkan judul pengumuman"
                       required
                       value="<?= h($edit['judul'] ?? '') ?>">
            </div>

            <div class="form-group">
                <label>Isi Pengumuman</label>

                <textarea name="isi"
                          class="form-control"
                          rows="5"
                          placeholder="Tuliskan isi pengumuman..."
                          required><?= h($edit['isi'] ?? '') ?></textarea>
            </div>

        </div>

        <div class="card-footer">

            <button type="submit" class="btn btn-success">
                <?= $edit ? 'Simpan Perubahan' : 'Tambah Pengumuman' ?>
            </button>

            <?php if ($edit): ?>
                <a href="pengumuman.php" class="btn btn-secondary">
                    Batal
                </a>
            <?php endif; ?>

        </div>

    </form>

</div>


<!-- DAFTAR PENGUMUMAN -->
<div class="card">

    <div class="card-header">
        <h3 class="card-title">Daftar Pengumuman</h3>
    </div>

    <div class="card-body table-responsive">

        <table class="table table-bordered table-striped">

            <thead>
                <tr>
                    <th>No.</th>
                    <th>Judul</th>
                    <th>Isi Pengumuman</th>
                    <th>Tanggal Dibuat</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>

                <?php foreach ($rows as $i => $r): ?>

                    <tr>

                        <td><?= $i + 1 ?></td>

                        <td><?= h($r['judul']) ?></td>

                        <td><?= nl2br(h($r['isi'])) ?></td>

                        <td><?= h($r['tanggal_dibuat']) ?></td>

                        <td>

                            <a href="?edit=<?= (int)$r['id_pengumuman'] ?>"
                               class="btn btn-warning btn-sm">
                                Edit
                            </a>

                            <form method="POST"
                                  style="display:inline"
                                  onsubmit="return confirm('Yakin ingin menghapus pengumuman ini?')">

                                <input type="hidden"
                                       name="csrf_token"
                                       value="<?= h(csrfToken()) ?>">

                                <input type="hidden"
                                       name="aksi"
                                       value="hapus">

                                <input type="hidden"
                                       name="id_pengumuman"
                                       value="<?= (int)$r['id_pengumuman'] ?>">

                                <button type="submit"
                                        class="btn btn-danger btn-sm">
                                    Hapus
                                </button>

                            </form>

                        </td>

                    </tr>

                <?php endforeach; ?>

                <?php if (!$rows): ?>

                    <tr>
                        <td colspan="5" class="text-center">
                            Belum ada pengumuman.
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>

<?php pageEnd(); ?>
