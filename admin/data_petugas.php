<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

session_start();
require_once "../config.php";

// Proteksi halaman admin
if (
    !isset($_SESSION['login']) ||
    $_SESSION['login'] !== true ||
    ($_SESSION['role'] ?? '') !== 'admin'
) {
    header("Location: ../index.php");
    exit;
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$pesan = "";
$error = "";

// PROSES TAMBAH, EDIT, HAPUS
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $aksi = $_POST['aksi'] ?? '';

    try {

        if ($aksi === 'tambah') {

            $id_warga = (int)($_POST['id_warga'] ?? 0);
            $jabatan = trim($_POST['jabatan'] ?? '');

            if ($id_warga <= 0 || $jabatan === '') {
                throw new Exception("Semua data wajib diisi.");
            }

            // Cek warga
            $cek = $pdo->prepare("SELECT id FROM warga WHERE id = ?");
            $cek->execute([$id_warga]);

            if (!$cek->fetch()) {
                throw new Exception("Data warga tidak ditemukan.");
            }

            // Cek apakah warga sudah menjadi petugas
            $cek = $pdo->prepare(
                "SELECT id_petugas FROM petugas WHERE id_warga = ?"
            );
            $cek->execute([$id_warga]);

            if ($cek->fetch()) {
                throw new Exception("Warga tersebut sudah terdaftar sebagai petugas.");
            }

            $stmt = $pdo->prepare("
                INSERT INTO petugas (id_warga, jabatan)
                VALUES (?, ?)
            ");

            $stmt->execute([$id_warga, $jabatan]);

            header("Location: data_petugas.php?status=tambah");
            exit;
        }

        elseif ($aksi === 'edit') {

            $id_petugas = (int)($_POST['id_petugas'] ?? 0);
            $id_warga = (int)($_POST['id_warga'] ?? 0);
            $jabatan = trim($_POST['jabatan'] ?? '');

            if ($id_petugas <= 0 || $id_warga <= 0 || $jabatan === '') {
                throw new Exception("Data tidak lengkap.");
            }

            $cek = $pdo->prepare("
                SELECT id_petugas FROM petugas
                WHERE id_warga = ? AND id_petugas != ?
            ");
            $cek->execute([$id_warga, $id_petugas]);

            if ($cek->fetch()) {
                throw new Exception("Warga tersebut sudah menjadi petugas.");
            }

            $stmt = $pdo->prepare("
                UPDATE petugas
                SET id_warga = ?, jabatan = ?
                WHERE id_petugas = ?
            ");

            $stmt->execute([$id_warga, $jabatan, $id_petugas]);

            header("Location: data_petugas.php?status=edit");
            exit;
        }

        elseif ($aksi === 'hapus') {

            $id_petugas = (int)($_POST['id_petugas'] ?? 0);

            $stmt = $pdo->prepare("
                DELETE FROM petugas WHERE id_petugas = ?
            ");

            $stmt->execute([$id_petugas]);

            header("Location: data_petugas.php?status=hapus");
            exit;
        }

    } catch (Exception $ex) {
        $error = $ex->getMessage();
    } catch (PDOException $ex) {
        $error = "Kesalahan database: " . $ex->getMessage();
    }
}

// NOTIFIKASI
if (isset($_GET['status'])) {
    if ($_GET['status'] === 'tambah') {
        $pesan = "Petugas berhasil ditambahkan.";
    } elseif ($_GET['status'] === 'edit') {
        $pesan = "Data petugas berhasil diperbarui.";
    } elseif ($_GET['status'] === 'hapus') {
        $pesan = "Petugas berhasil dihapus.";
    }
}

// PENCARIAN
$keyword = trim($_GET['cari'] ?? '');

try {

    if ($keyword !== '') {

        $stmt = $pdo->prepare("
            SELECT p.*, w.nik, w.nama, w.alamat, w.no_hp,
                   w.jenis_kelamin
            FROM petugas p
            INNER JOIN warga w ON p.id_warga = w.id
            WHERE w.nik LIKE ?
               OR w.nama LIKE ?
               OR p.jabatan LIKE ?
            ORDER BY p.id_petugas DESC
        ");

        $like = "%$keyword%";
        $stmt->execute([$like, $like, $like]);

    } else {

        $stmt = $pdo->query("
            SELECT p.*, w.nik, w.nama, w.alamat, w.no_hp,
                   w.jenis_kelamin
            FROM petugas p
            INNER JOIN warga w ON p.id_warga = w.id
            ORDER BY p.id_petugas DESC
        ");
    }

    $dataPetugas = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $totalPetugas = $pdo->query(
        "SELECT COUNT(*) FROM petugas"
    )->fetchColumn();

    // Data warga untuk pilihan
    $dataWarga = $pdo->query("
        SELECT id, nik, nama
        FROM warga
        ORDER BY nama ASC
    ")->fetchAll(PDO::FETCH_ASSOC);

    // DATA EDIT
    $editData = null;

    if (isset($_GET['edit'])) {

        $stmt = $pdo->prepare("
            SELECT * FROM petugas WHERE id_petugas = ?
        ");

        $stmt->execute([(int)$_GET['edit']]);
        $editData = $stmt->fetch(PDO::FETCH_ASSOC);
    }

} catch (PDOException $ex) {
    die("Kesalahan database: " . e($ex->getMessage()));
}

$namaAdmin = $_SESSION['user'] ?? 'Administrator';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Data Petugas | SIAGA RT</title>

    <link rel="stylesheet"
    href="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/css/adminlte.min.css">

    <link rel="stylesheet"
    href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
</head>

<body class="hold-transition sidebar-mini layout-fixed">

<div class="wrapper">

    <!-- NAVBAR -->
    <nav class="main-header navbar navbar-expand navbar-white navbar-light">
        <ul class="navbar-nav">
            <li class="nav-item">
                <a class="nav-link" data-widget="pushmenu" href="#">
                    <i class="fas fa-bars"></i>
                </a>
            </li>
        </ul>

        <ul class="navbar-nav ml-auto">
            <li class="nav-item">
                <span class="nav-link">
                    <i class="fas fa-user-circle mr-1"></i>
                    <?= e($namaAdmin) ?>
                </span>
            </li>
        </ul>
    </nav>

    <!-- SIDEBAR -->
    <aside class="main-sidebar sidebar-dark-primary elevation-4">

        <a href="index.php" class="brand-link">
            <i class="fas fa-shield-alt ml-3 mr-2"></i>
            <span class="brand-text font-weight-light">SIAGA RT</span>
        </a>

        <div class="sidebar">

            <div class="user-panel mt-3 pb-3 mb-3 d-flex">
                <div class="image">
                    <i class="fas fa-user-circle fa-2x text-white"></i>
                </div>

                <div class="info">
                    <a href="#" class="d-block"><?= e($namaAdmin) ?></a>
                    <small class="text-success">Administrator</small>
                </div>
            </div>

            <nav class="mt-2">
                <ul class="nav nav-pills nav-sidebar flex-column">

                    <li class="nav-item">
                        <a href="index.php" class="nav-link">
                            <i class="nav-icon fas fa-tachometer-alt"></i>
                            <p>Dashboard</p>
                        </a>
                    </li>

                    <li class="nav-item">
                        <a href="data_warga.php" class="nav-link">
                            <i class="nav-icon fas fa-users"></i>
                            <p>Data Warga</p>
                        </a>
                    </li>

                    <li class="nav-item">
                        <a href="data_petugas.php" class="nav-link active">
                            <i class="nav-icon fas fa-user-shield"></i>
                            <p>Data Petugas</p>
                        </a>
                    </li>

                    <li class="nav-item">
                        <a href="../logout.php" class="nav-link"
                        onclick="return confirm('Yakin ingin keluar?')">
                            <i class="nav-icon fas fa-sign-out-alt"></i>
                            <p>Logout</p>
                        </a>
                    </li>

                </ul>
            </nav>

        </div>
    </aside>

    <!-- CONTENT -->
    <div class="content-wrapper">

        <section class="content-header">
            <div class="container-fluid">
                <h1>Data Petugas</h1>
                <p>Kelola petugas keamanan lingkungan RT.</p>
            </div>
        </section>

        <section class="content">
            <div class="container-fluid">

                <?php if ($pesan): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle mr-2"></i>
                        <?= e($pesan) ?>
                    </div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div class="alert alert-danger">
                        <?= e($error) ?>
                    </div>
                <?php endif; ?>

                <!-- TOTAL PETUGAS -->
                <div class="row">
                    <div class="col-lg-4 col-12">
                        <div class="small-box bg-info">
                            <div class="inner">
                                <h3><?= e($totalPetugas) ?></h3>
                                <p>Total Petugas</p>
                            </div>
                            <div class="icon">
                                <i class="fas fa-user-shield"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">

                    <!-- FORM -->
                    <div class="col-md-4">

                        <div class="card card-primary card-outline">

                            <div class="card-header">
                                <h3 class="card-title">
                                    <?= $editData ? 'Edit Petugas' : 'Tambah Petugas' ?>
                                </h3>
                            </div>

                            <form method="POST">

                                <div class="card-body">

                                    <input type="hidden" name="aksi"
                                    value="<?= $editData ? 'edit' : 'tambah' ?>">

                                    <?php if ($editData): ?>
                                        <input type="hidden" name="id_petugas"
                                        value="<?= e($editData['id_petugas']) ?>">
                                    <?php endif; ?>

                                    <div class="form-group">
                                        <label>Pilih Warga</label>

                                        <select name="id_warga"
                                        class="form-control" required>

                                            <option value="">-- Pilih Warga --</option>

                                            <?php foreach ($dataWarga as $warga): ?>

                                                <option value="<?= e($warga['id']) ?>"
                                                <?= ($editData && $editData['id_warga'] == $warga['id']) ? 'selected' : '' ?>>

                                                    <?= e($warga['nama']) ?>
                                                    - <?= e($warga['nik']) ?>

                                                </option>

                                            <?php endforeach; ?>

                                        </select>
                                    </div>

                                    <div class="form-group">
                                        <label>Jabatan</label>

                                        <select name="jabatan"
                                        class="form-control" required>

                                            <option value="">-- Pilih Jabatan --</option>

                                            <?php
                                            $jabatanList = [
                                                'Ketua RT',
                                                'Ketua Ronda',
                                                'Koordinator Ronda',
                                                'Anggota Ronda'
                                            ];
                                            ?>

                                            <?php foreach ($jabatanList as $jabatan): ?>

                                                <option value="<?= e($jabatan) ?>"
                                                <?= ($editData && $editData['jabatan'] === $jabatan) ? 'selected' : '' ?>>

                                                    <?= e($jabatan) ?>

                                                </option>

                                            <?php endforeach; ?>

                                        </select>
                                    </div>

                                </div>

                                <div class="card-footer">

                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-save"></i>
                                        <?= $editData ? 'Simpan Perubahan' : 'Tambah Petugas' ?>
                                    </button>

                                    <?php if ($editData): ?>
                                        <a href="data_petugas.php"
                                        class="btn btn-secondary">Batal</a>
                                    <?php endif; ?>

                                </div>

                            </form>

                        </div>

                    </div>

                    <!-- TABEL -->
                    <div class="col-md-8">

                        <div class="card">

                            <div class="card-header">
                                <h3 class="card-title">Daftar Petugas</h3>
                            </div>

                            <div class="card-body">

                                <form method="GET" class="mb-3">
                                    <div class="input-group">

                                        <input type="text" name="cari"
                                        class="form-control"
                                        placeholder="Cari nama, NIK, atau jabatan..."
                                        value="<?= e($keyword) ?>">

                                        <div class="input-group-append">
                                            <button class="btn btn-primary">
                                                <i class="fas fa-search"></i> Cari
                                            </button>
                                        </div>

                                    </div>
                                </form>

                                <div class="table-responsive">

                                    <table class="table table-bordered table-striped">

                                        <thead class="bg-light">
                                            <tr>
                                                <th>No</th>
                                                <th>NIK</th>
                                                <th>Nama Petugas</th>
                                                <th>No. HP</th>
                                                <th>Jabatan</th>
                                                <th>Aksi</th>
                                            </tr>
                                        </thead>

                                        <tbody>

                                            <?php if (count($dataPetugas) > 0): ?>

                                                <?php $no = 1; ?>

                                                <?php foreach ($dataPetugas as $petugas): ?>

                                                    <tr>
                                                        <td><?= $no++ ?></td>
                                                        <td><?= e($petugas['nik']) ?></td>
                                                        <td><?= e($petugas['nama']) ?></td>
                                                        <td><?= e($petugas['no_hp']) ?></td>
                                                        <td>
                                                            <span class="badge badge-info">
                                                                <?= e($petugas['jabatan']) ?>
                                                            </span>
                                                        </td>

                                                        <td>
                                                            <a href="data_petugas.php?edit=<?= e($petugas['id_petugas']) ?>"
                                                            class="btn btn-warning btn-sm">
                                                                <i class="fas fa-edit"></i>
                                                            </a>

                                                            <form method="POST"
                                                            style="display:inline"
                                                            onsubmit="return confirm('Yakin ingin menghapus petugas ini?')">

                                                                <input type="hidden"
                                                                name="aksi" value="hapus">

                                                                <input type="hidden"
                                                                name="id_petugas"
                                                                value="<?= e($petugas['id_petugas']) ?>">

                                                                <button type="submit"
                                                                class="btn btn-danger btn-sm">
                                                                    <i class="fas fa-trash"></i>
                                                                </button>

                                                            </form>
                                                        </td>
                                                    </tr>

                                                <?php endforeach; ?>

                                            <?php else: ?>

                                                <tr>
                                                    <td colspan="6"
                                                    class="text-center text-muted">
                                                        Data petugas belum tersedia.
                                                    </td>
                                                </tr>

                                            <?php endif; ?>

                                        </tbody>

                                    </table>

                                </div>

                                <p class="text-muted mt-2">
                                    Menampilkan <?= count($dataPetugas) ?>
                                    dari <?= e($totalPetugas) ?> data petugas.
                                </p>

                            </div>
                        </div>

                    </div>

                </div>

            </div>
        </section>

    </div>

    <footer class="main-footer">
        <strong>SIAGA RT</strong> - Sistem Informasi Jadwal dan Pengelolaan Ronda RT.
    </footer>

</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/js/adminlte.min.js"></script>

</body>
</html>
