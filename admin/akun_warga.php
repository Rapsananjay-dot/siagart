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

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// TOKEN CSRF
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$pesan = "";
$error = "";

// PROSES BUAT / RESET PASSWORD
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        $error = "Permintaan tidak valid. Silakan muat ulang halaman.";
    } else {

        $id_warga = (int)($_POST['id_warga'] ?? 0);
        $password = $_POST['password'] ?? '';

        if (strlen($password) < 6) {
            $error = "Password minimal 6 karakter.";
        } else {

            try {
                // AMBIL DATA WARGA
                $stmt = $pdo->prepare(
                    "SELECT id, nik, nama FROM warga WHERE id = ?"
                );
                $stmt->execute([$id_warga]);
                $warga = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$warga) {
                    $error = "Data warga tidak ditemukan.";
                } else {

                    // CEK AKUN
                    $cek = $pdo->prepare(
                        "SELECT id, role FROM users WHERE user = ?"
                    );
                    $cek->execute([$warga['nik']]);
                    $akun = $cek->fetch(PDO::FETCH_ASSOC);

                    // HASH PASSWORD
                    $hash = password_hash(
                        $password,
                        PASSWORD_DEFAULT
                    );

                    if ($akun) {

                        if ($akun['role'] !== 'warga') {
                            $error = "Username tersebut digunakan akun lain.";
                        } else {

                            // RESET PASSWORD
                            $update = $pdo->prepare(
                                "UPDATE users SET pass = ?
                                 WHERE id = ? AND role = 'warga'"
                            );

                            $update->execute([
                                $hash,
                                $akun['id']
                            ]);

                            $pesan = "Password akun warga " .
                                     $warga['nama'] .
                                     " berhasil diperbarui.";
                        }

                    } else {

                        // BUAT AKUN BARU
                        $insert = $pdo->prepare(
                            "INSERT INTO users (user, pass, role)
                             VALUES (?, ?, 'warga')"
                        );

                        $insert->execute([
                            $warga['nik'],
                            $hash
                        ]);

                        $pesan = "Akun warga " .
                                 $warga['nama'] .
                                 " berhasil dibuat.";
                    }
                }

            } catch (PDOException $ex) {
                $error = "Terjadi kesalahan database.";
            }
        }
    }
}

// AMBIL DATA WARGA DAN AKUN
$stmt = $pdo->query("
    SELECT
        w.id,
        w.nik,
        w.nama,
        u.id AS akun_id,
        u.role AS akun_role
    FROM warga w
    LEFT JOIN users u ON u.user = w.nik
    ORDER BY w.nama ASC
");

$data = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Manajemen Akun Warga</title>

    <link rel="stylesheet"
    href="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/css/adminlte.min.css">
</head>

<body class="p-4">

<div class="container-fluid">

    <h2>Manajemen Akun Warga SIAGA RT</h2>

    <p>
        Username login warga menggunakan NIK masing-masing.
    </p>

    <?php if ($pesan): ?>
        <div class="alert alert-success">
            <?= e($pesan) ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-danger">
            <?= e($error) ?>
        </div>
    <?php endif; ?>

    <div class="card">

        <div class="card-header bg-success">
            <h3 class="card-title">Daftar Akun Warga</h3>
        </div>

        <div class="card-body table-responsive">

            <table class="table table-bordered table-striped">

                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Nama Warga</th>
                        <th>NIK / Username</th>
                        <th>Status Akun</th>
                        <th>Buat / Reset Password</th>
                    </tr>
                </thead>

                <tbody>

                <?php foreach ($data as $i => $w): ?>

                    <tr>
                        <td><?= $i + 1 ?></td>

                        <td><?= e($w['nama']) ?></td>

                        <td><?= e($w['nik']) ?></td>

                        <td>
                            <?php if ($w['akun_role'] === 'warga'): ?>
                                <span class="badge badge-success">
                                    Sudah Aktif
                                </span>
                            <?php elseif ($w['akun_id']): ?>
                                <span class="badge badge-danger">
                                    Username Digunakan Akun Lain
                                </span>
                            <?php else: ?>
                                <span class="badge badge-warning">
                                    Belum Memiliki Akun
                                </span>
                            <?php endif; ?>
                        </td>

                        <td>

                            <?php if (!$w['akun_id'] || $w['akun_role'] === 'warga'): ?>

                                <form method="POST">

                                    <input type="hidden"
                                           name="csrf_token"
                                           value="<?= e($_SESSION['csrf_token']) ?>">

                                    <input type="hidden"
                                           name="id_warga"
                                           value="<?= (int)$w['id'] ?>">

                                    <input type="password"
                                           name="password"
                                           class="form-control mb-2"
                                           placeholder="Password minimal 6 karakter"
                                           minlength="6"
                                           required>

                                    <button type="submit"
                                            class="btn btn-success btn-sm">
                                        <?= $w['akun_id'] ? 'Reset Password' : 'Buat Akun' ?>
                                    </button>

                                </form>

                            <?php else: ?>

                                <span class="text-danger">
                                    Tidak dapat diubah
                                </span>

                            <?php endif; ?>

                        </td>
                    </tr>

                <?php endforeach; ?>

                <?php if (!$data): ?>
                    <tr>
                        <td colspan="5" class="text-center">
                            Belum ada data warga.
                        </td>
                    </tr>
                <?php endif; ?>

                </tbody>

            </table>

        </div>
    </div>

    <a href="index.php" class="btn btn-secondary">
        Kembali ke Dashboard
    </a>

</div>

</body>
</html>
