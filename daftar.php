<?php
session_start();
require_once "config.php";

// Warga yang sudah login tidak perlu mendaftar lagi.
if (!empty($_SESSION['login']) && $_SESSION['login'] === true) {
    $tujuan = ($_SESSION['role'] ?? '') === 'admin' ? 'admin/' :
              (($_SESSION['role'] ?? '') === 'ketua_rt' ? 'ketua_rt/' : 'warga/');
    header("Location: " . $tujuan);
    exit;
}

if (empty($_SESSION['csrf_daftar'])) {
    $_SESSION['csrf_daftar'] = bin2hex(random_bytes(32));
}

$error = "";
$success = "";

$nik = "";
$nama = "";
$alamat = "";
$no_hp = "";
$jenis_kelamin = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_daftar'], $token)) {
        $error = "Permintaan tidak valid. Silakan muat ulang halaman.";
    } else {
        $nik = trim($_POST['nik'] ?? '');
        $nama = trim($_POST['nama'] ?? '');
        $alamat = trim($_POST['alamat'] ?? '');
        $no_hp = trim($_POST['no_hp'] ?? '');
        $jenis_kelamin = $_POST['jenis_kelamin'] ?? '';
        $password = $_POST['password'] ?? '';
        $konfirmasi = $_POST['konfirmasi_password'] ?? '';

        if ($nik === '' || $nama === '' || $alamat === '' ||
            $jenis_kelamin === '' || $password === '') {
            $error = "Semua kolom wajib bertanda harus diisi.";
        } elseif (!preg_match('/^[0-9]{8,32}$/', $nik)) {
            $error = "NIK harus berupa angka dengan panjang 8 sampai 32 digit.";
        } elseif (!in_array($jenis_kelamin, ['Laki-laki', 'Perempuan'], true)) {
            $error = "Jenis kelamin tidak valid.";
        } elseif (strlen($password) < 6) {
            $error = "Password minimal 6 karakter.";
        } elseif ($password !== $konfirmasi) {
            $error = "Konfirmasi password tidak sama.";
        } else {
            try {
                // Username akun warga menggunakan NIK.
                $cek = $pdo->prepare(
                    "SELECT id FROM warga WHERE nik = ? LIMIT 1"
                );
                $cek->execute([$nik]);

                if ($cek->fetch()) {
                    $error = "NIK sudah terdaftar. Silakan login atau hubungi admin RT.";
                } else {
                    $pdo->beginTransaction();

                    $insertWarga = $pdo->prepare(
                        "INSERT INTO warga (nik, nama, alamat, no_hp, jenis_kelamin)
                         VALUES (?, ?, ?, ?, ?)"
                    );
                    $insertWarga->execute([
                        $nik,
                        $nama,
                        $alamat,
                        $no_hp !== '' ? $no_hp : null,
                        $jenis_kelamin
                    ]);

                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $insertUser = $pdo->prepare(
                        "INSERT INTO users (`user`, `pass`, `role`)
                         VALUES (?, ?, 'warga')"
                    );
                    $insertUser->execute([$nik, $hash]);

                    $pdo->commit();

                    $success = "Pendaftaran berhasil. Silakan login menggunakan NIK dan password yang telah dibuat.";
                    $nik = $nama = $alamat = $no_hp = $jenis_kelamin = "";
                    $_SESSION['csrf_daftar'] = bin2hex(random_bytes(32));
                }
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $error = "Pendaftaran gagal karena terjadi kesalahan database. Periksa apakah database SIAGA RT sudah diimpor.";
            }
        }
    }
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Warga | SIAGA RT</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: Arial, sans-serif;
            background: linear-gradient(135deg, #e8f5e9, #f1f8e9);
            display: flex; justify-content: center; align-items: center;
            min-height: 100vh; margin: 0; padding: 25px 0;
        }
        .register-box {
            background: white; padding: 30px; width: 480px;
            max-width: calc(100% - 30px); border-radius: 15px;
            box-shadow: 0 8px 25px #0002;
        }
        h2 { text-align: center; color: #1b5e20; margin: 8px 0; }
        .subtitle { text-align: center; color: #777; font-size: 14px; line-height: 1.5; margin-bottom: 22px; }
        label { display: block; margin: 12px 0 5px; font-size: 13px; font-weight: bold; color: #444; }
        input, textarea, select {
            width: 100%; padding: 12px; border: 1px solid #ccc;
            border-radius: 7px; font-size: 14px; font-family: inherit;
        }
        textarea { resize: vertical; min-height: 75px; }
        input:focus, textarea:focus, select:focus { outline: none; border-color: #2e7d32; }
        .submit {
            width: 100%; padding: 13px; margin-top: 20px; border: 0;
            border-radius: 7px; background: #2e7d32; color: white;
            font-size: 15px; font-weight: bold; cursor: pointer;
        }
        .submit:hover { background: #1b5e20; }
        .error, .success { padding: 11px; border-radius: 6px; text-align: center; font-size: 13px; margin-bottom: 15px; }
        .error { color: #b3261e; background: #fdecea; }
        .success { color: #1b5e20; background: #e8f5e9; }
        .bottom { text-align: center; margin-top: 18px; font-size: 14px; color: #666; }
        a { color: #2e7d32; font-weight: bold; text-decoration: none; }
        .hint { font-size: 12px; color: #777; margin-top: 5px; }
    </style>
</head>
<body>
<div class="register-box">
    <div style="text-align:center;font-size:42px;">🛡️</div>
    <h2>Daftar Warga SIAGA RT</h2>
    <p class="subtitle">Buat akun warga untuk mengakses layanan SIAGA RT.</p>

    <?php if ($error !== ''): ?>
        <div class="error"><?= e($error) ?></div>
    <?php endif; ?>
    <?php if ($success !== ''): ?>
        <div class="success"><?= e($success) ?></div>
    <?php endif; ?>

    <form method="POST" action="daftar.php">
        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_daftar']) ?>">

        <label for="nik">NIK *</label>
        <input id="nik" name="nik" type="text" inputmode="numeric" maxlength="32"
               pattern="[0-9]{8,32}" value="<?= e($nik) ?>" required>
        <div class="hint">NIK akan digunakan sebagai username untuk login.</div>

        <label for="nama">Nama lengkap *</label>
        <input id="nama" name="nama" type="text" maxlength="150"
               value="<?= e($nama) ?>" required>

        <label for="alamat">Alamat *</label>
        <textarea id="alamat" name="alamat" required><?= e($alamat) ?></textarea>

        <label for="no_hp">Nomor HP</label>
        <input id="no_hp" name="no_hp" type="tel" maxlength="25"
               value="<?= e($no_hp) ?>">

        <label for="jenis_kelamin">Jenis kelamin *</label>
        <select id="jenis_kelamin" name="jenis_kelamin" required>
            <option value="">Pilih jenis kelamin</option>
            <option value="Laki-laki" <?= $jenis_kelamin === 'Laki-laki' ? 'selected' : '' ?>>Laki-laki</option>
            <option value="Perempuan" <?= $jenis_kelamin === 'Perempuan' ? 'selected' : '' ?>>Perempuan</option>
        </select>

        <label for="password">Password *</label>
        <input id="password" name="password" type="password" minlength="6"
               autocomplete="new-password" required>
        <div class="hint">Minimal 6 karakter.</div>

        <label for="konfirmasi_password">Konfirmasi password *</label>
        <input id="konfirmasi_password" name="konfirmasi_password" type="password"
               minlength="6" autocomplete="new-password" required>

        <button class="submit" type="submit">DAFTAR SEBAGAI WARGA</button>
    </form>

    <div class="bottom">
        Sudah punya akun? <a href="index.php">Login di sini</a>
    </div>
</div>
</body>
</html>
