<?php
session_start();
require_once "../config.php";

// PROTEKSI ADMIN
if (
    !isset($_SESSION['login']) ||
    $_SESSION['login'] !== true ||
    ($_SESSION['role'] ?? '') !== 'admin'
) {
    header("Location: ../index.php");
    exit;
}

// TOKEN CSRF
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$pesan = "";
$error = "";

// PROSES FORM
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!hash_equals(
            $_SESSION['csrf_token'],
            $_POST['csrf_token'] ?? ''
        )) {
            throw new Exception("Token keamanan tidak valid.");
        }

        $aksi = $_POST['aksi'] ?? '';

        // TAMBAH KELOMPOK
        if ($aksi === 'tambah') {
            $nama = trim($_POST['nama_kelompok'] ?? '');
            $ket = trim($_POST['keterangan'] ?? '');

            if ($nama === '') {
                throw new Exception("Nama kelompok wajib diisi.");
            }

            $stmt = $pdo->prepare(
                "INSERT INTO kelompok_ronda
                (nama_kelompok, keterangan)
                VALUES (?, ?)"
            );

            $stmt->execute([$nama, $ket]);

            $pesan = "Kelompok ronda berhasil ditambahkan.";
        }

        // EDIT KELOMPOK
        elseif ($aksi === 'edit') {
            $id = (int)($_POST['id_kelompok'] ?? 0);
            $nama = trim($_POST['nama_kelompok'] ?? '');
            $ket = trim($_POST['keterangan'] ?? '');

            if ($id <= 0 || $nama === '') {
                throw new Exception("Data kelompok tidak valid.");
            }

            $stmt = $pdo->prepare(
                "UPDATE kelompok_ronda
                 SET nama_kelompok = ?, keterangan = ?
                 WHERE id_kelompok = ?"
            );

            $stmt->execute([$nama, $ket, $id]);

            $pesan = "Kelompok ronda berhasil diperbarui.";
        }

        // HAPUS KELOMPOK
        elseif ($aksi === 'hapus') {
            $id = (int)($_POST['id_kelompok'] ?? 0);

            if ($id <= 0) {
                throw new Exception("ID kelompok tidak valid.");
            }

            $pdo->beginTransaction();

            // Pastikan kelompok tersedia
            $cek = $pdo->prepare(
                "SELECT id_kelompok
                 FROM kelompok_ronda
                 WHERE id_kelompok = ?"
            );

            $cek->execute([$id]);

            if (!$cek->fetch()) {
                throw new Exception("Kelompok tidak ditemukan.");
            }

            // Ambil seluruh ID jadwal kelompok
            $stmt = $pdo->prepare(
                "SELECT id_jadwal
                 FROM jadwal_ronda
                 WHERE id_kelompok = ?"
            );

            $stmt->execute([$id]);

            $jadwal = $stmt->fetchAll(PDO::FETCH_COLUMN);

            // Hapus absensi berdasarkan jadwal
            if (!empty($jadwal)) {
                $placeholder = implode(
                    ',',
                    array_fill(0, count($jadwal), '?')
                );

                $stmt = $pdo->prepare(
                    "DELETE FROM absensi
                     WHERE id_jadwal IN ($placeholder)"
                );

                $stmt->execute($jadwal);
            }

            // Hapus anggota kelompok
            $stmt = $pdo->prepare(
                "DELETE FROM anggota_kelompok
                 WHERE id_kelompok = ?"
            );

            $stmt->execute([$id]);

            // Hapus jadwal ronda
            $stmt = $pdo->prepare(
                "DELETE FROM jadwal_ronda
                 WHERE id_kelompok = ?"
            );

            $stmt->execute([$id]);

            // Hapus kelompok
            $stmt = $pdo->prepare(
                "DELETE FROM kelompok_ronda
                 WHERE id_kelompok = ?"
            );

            $stmt->execute([$id]);

            $pdo->commit();

            $pesan = "Kelompok, anggota, jadwal, dan absensi berhasil dihapus.";
        }

        // TAMBAH ANGGOTA
        elseif ($aksi === 'tambah_anggota') {
            $id_kelompok = (int)($_POST['id_kelompok'] ?? 0);
            $id_warga = (int)($_POST['id_warga'] ?? 0);

            if ($id_kelompok <= 0 || $id_warga <= 0) {
                throw new Exception("Data anggota tidak valid.");
            }

            $cek = $pdo->prepare(
                "SELECT COUNT(*)
                 FROM kelompok_ronda
                 WHERE id_kelompok = ?"
            );

            $cek->execute([$id_kelompok]);

            if (!$cek->fetchColumn()) {
                throw new Exception("Kelompok tidak ditemukan.");
            }

            $cek = $pdo->prepare(
                "SELECT COUNT(*)
                 FROM warga
                 WHERE id = ?"
            );

            $cek->execute([$id_warga]);

            if (!$cek->fetchColumn()) {
                throw new Exception("Data warga tidak ditemukan.");
            }

            $cek = $pdo->prepare(
                "SELECT COUNT(*)
                 FROM anggota_kelompok
                 WHERE id_kelompok = ?
                 AND id_warga = ?"
            );

            $cek->execute([$id_kelompok, $id_warga]);

            if ($cek->fetchColumn() > 0) {
                throw new Exception(
                    "Warga sudah menjadi anggota kelompok ini."
                );
            }

            $stmt = $pdo->prepare(
                "INSERT INTO anggota_kelompok
                (id_kelompok, id_warga)
                VALUES (?, ?)"
            );

            $stmt->execute([$id_kelompok, $id_warga]);

            $pesan = "Anggota berhasil ditambahkan.";
        }

        // HAPUS ANGGOTA
        elseif ($aksi === 'hapus_anggota') {
            $id = (int)($_POST['id_anggota'] ?? 0);

            if ($id <= 0) {
                throw new Exception("ID anggota tidak valid.");
            }

            $stmt = $pdo->prepare(
                "DELETE FROM anggota_kelompok
                 WHERE id_anggota = ?"
            );

            $stmt->execute([$id]);

            $pesan = "Anggota berhasil dihapus.";
        }

        else {
            throw new Exception("Aksi tidak dikenal.");
        }

    } catch (Exception $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        $error = $ex->getMessage();

    } catch (PDOException $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        $error = "Kesalahan database: " . $ex->getMessage();
    }
}

// DATA KELOMPOK
$kelompok = $pdo->query("
    SELECT k.*,
    COUNT(a.id_anggota) AS jumlah_anggota
    FROM kelompok_ronda k
    LEFT JOIN anggota_kelompok a
    ON k.id_kelompok = a.id_kelompok
    GROUP BY k.id_kelompok
    ORDER BY k.id_kelompok ASC
")->fetchAll(PDO::FETCH_ASSOC);

// DATA WARGA
$warga = $pdo->query("
    SELECT id, nik, nama
    FROM warga
    ORDER BY nama ASC
")->fetchAll(PDO::FETCH_ASSOC);

// DATA EDIT
$edit = null;

if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare(
        "SELECT *
         FROM kelompok_ronda
         WHERE id_kelompok = ?"
    );

    $stmt->execute([(int)$_GET['edit']]);
    $edit = $stmt->fetch(PDO::FETCH_ASSOC);
}

// DATA ANGGOTA
$anggota = [];

if (isset($_GET['anggota'])) {
    $stmt = $pdo->prepare("
        SELECT a.id_anggota, w.nama, w.nik
        FROM anggota_kelompok a
        JOIN warga w ON a.id_warga = w.id
        WHERE a.id_kelompok = ?
        ORDER BY w.nama ASC
    ");

    $stmt->execute([(int)$_GET['anggota']]);
    $anggota = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Kelompok Ronda - SIAGA RT</title>

<style>
* { box-sizing: border-box; }

body {
    font-family: Arial, sans-serif;
    background: #f4f6f9;
    margin: 0;
    padding: 25px;
    color: #333;
}

.container {
    max-width: 1100px;
    margin: auto;
}

h2 { color: #263b50; }

.card {
    background: white;
    padding: 22px;
    border-radius: 10px;
    margin-bottom: 22px;
    box-shadow: 0 2px 8px rgba(0,0,0,.06);
}

input, textarea, select {
    width: 100%;
    padding: 11px;
    margin: 7px 0 15px;
    border: 1px solid #ccc;
    border-radius: 5px;
}

button, .btn {
    padding: 9px 14px;
    border: none;
    border-radius: 5px;
    color: white;
    text-decoration: none;
    cursor: pointer;
    display: inline-block;
    font-size: 13px;
}

.primary { background: #1677c8; }
.success { background: #198754; }
.warning { background: #e0a800; }
.danger { background: #dc3545; }
.secondary { background: #6c757d; }

table {
    width: 100%;
    border-collapse: collapse;
}

th, td {
    padding: 12px;
    border-bottom: 1px solid #ddd;
    text-align: left;
}

th { background: #edf2f7; }

.alert {
    padding: 12px;
    margin-bottom: 15px;
    border-radius: 5px;
}

.ok {
    background: #d1e7dd;
    color: #0f5132;
}

.fail {
    background: #f8d7da;
    color: #842029;
}

.actions {
    display: flex;
    gap: 5px;
    flex-wrap: wrap;
}

@media(max-width:650px) {
    body { padding: 10px; }
    .card { overflow-x: auto; }
    table { min-width: 600px; }
}
</style>
</head>

<body>
<div class="container">

<h2>Kelompok Ronda</h2>
<p>Pengelolaan kelompok dan anggota ronda warga.</p>

<?php if ($pesan): ?>
<div class="alert ok"><?= e($pesan) ?></div>
<?php endif; ?>

<?php if ($error): ?>
<div class="alert fail"><?= e($error) ?></div>
<?php endif; ?>

<!-- FORM TAMBAH DAN EDIT -->
<div class="card">
<h3><?= $edit ? 'Edit Kelompok Ronda' : 'Tambah Kelompok Ronda' ?></h3>

<form method="POST">
<input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
<input type="hidden" name="aksi" value="<?= $edit ? 'edit' : 'tambah' ?>">

<?php if ($edit): ?>
<input type="hidden" name="id_kelompok" value="<?= e($edit['id_kelompok']) ?>">
<?php endif; ?>

<label>Nama Kelompok</label>
<input type="text" name="nama_kelompok"
placeholder="Contoh: Kelompok Ronda 1"
value="<?= e($edit['nama_kelompok'] ?? '') ?>" required>

<label>Keterangan</label>
<textarea name="keterangan"
placeholder="Keterangan kelompok ronda"><?= e($edit['keterangan'] ?? '') ?></textarea>

<button class="success" type="submit">
<?= $edit ? 'Simpan Perubahan' : 'Tambah Kelompok' ?>
</button>

<?php if ($edit): ?>
<a href="kelompok_ronda.php" class="btn secondary">Batal</a>
<?php endif; ?>
</form>
</div>

<!-- DAFTAR KELOMPOK -->
<div class="card">
<h3>Daftar Kelompok Ronda</h3>

<table>
<thead>
<tr>
<th>No</th>
<th>Nama Kelompok</th>
<th>Keterangan</th>
<th>Jumlah Anggota</th>
<th>Aksi</th>
</tr>
</thead>
<tbody>

<?php if (count($kelompok) > 0): ?>
<?php $no = 1; foreach ($kelompok as $k): ?>
<tr>
<td><?= $no++ ?></td>
<td><?= e($k['nama_kelompok']) ?></td>
<td><?= e($k['keterangan']) ?></td>
<td><?= e($k['jumlah_anggota']) ?> orang</td>
<td>
<div class="actions">

<a class="btn warning" href="?edit=<?= e($k['id_kelompok']) ?>">Edit</a>

<a class="btn primary" href="?anggota=<?= e($k['id_kelompok']) ?>">Anggota</a>

<form method="POST"
onsubmit="return confirm('Yakin menghapus kelompok, anggota, jadwal, dan absensinya?')">

<input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
<input type="hidden" name="aksi" value="hapus">
<input type="hidden" name="id_kelompok" value="<?= e($k['id_kelompok']) ?>">

<button class="danger" type="submit">Hapus</button>
</form>

</div>
</td>
</tr>
<?php endforeach; ?>

<?php else: ?>
<tr>
<td colspan="5">Belum ada data kelompok ronda.</td>
</tr>
<?php endif; ?>

</tbody>
</table>
</div>

<!-- KELOLA ANGGOTA -->
<?php if (isset($_GET['anggota'])): ?>

<?php
$id_kelompok = (int)$_GET['anggota'];

$stmt = $pdo->prepare(
    "SELECT * FROM kelompok_ronda WHERE id_kelompok = ?"
);
$stmt->execute([$id_kelompok]);
$kelompok_terpilih = $stmt->fetch(PDO::FETCH_ASSOC);
?>

<?php if ($kelompok_terpilih): ?>

<div class="card">
<h3>Anggota <?= e($kelompok_terpilih['nama_kelompok']) ?></h3>

<form method="POST">
<input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
<input type="hidden" name="aksi" value="tambah_anggota">
<input type="hidden" name="id_kelompok" value="<?= $id_kelompok ?>">

<label>Pilih Warga</label>
<select name="id_warga" required>
<option value="">-- Pilih Warga --</option>

<?php foreach ($warga as $w): ?>
<option value="<?= e($w['id']) ?>">
<?= e($w['nama']) ?> - <?= e($w['nik']) ?>
</option>
<?php endforeach; ?>

</select>

<button type="submit" class="success">Tambah Anggota</button>
</form>

<h3>Daftar Anggota</h3>

<table>
<thead>
<tr>
<th>No</th>
<th>Nama</th>
<th>NIK</th>
<th>Aksi</th>
</tr>
</thead>
<tbody>

<?php if (count($anggota) > 0): ?>
<?php $no = 1; foreach ($anggota as $a): ?>
<tr>
<td><?= $no++ ?></td>
<td><?= e($a['nama']) ?></td>
<td><?= e($a['nik']) ?></td>
<td>
<form method="POST"
onsubmit="return confirm('Hapus anggota ini dari kelompok?')">

<input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
<input type="hidden" name="aksi" value="hapus_anggota">
<input type="hidden" name="id_anggota" value="<?= e($a['id_anggota']) ?>">

<button type="submit" class="danger">Hapus</button>
</form>
</td>
</tr>
<?php endforeach; ?>

<?php else: ?>
<tr>
<td colspan="4">Belum ada anggota.</td>
</tr>
<?php endif; ?>

</tbody>
</table>
</div>

<?php endif; ?>
<?php endif; ?>

<a href="index.php" class="btn secondary">Kembali ke Dashboard</a>

</div>
</body>
</html>
