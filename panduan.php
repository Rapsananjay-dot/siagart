<?php
// Panduan pemasangan SIAGA RT.
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Panduan | SIAGA RT</title>
    <link rel="stylesheet" href="assets/css/adminlte.min.css">
</head>
<body class="p-4">
    <main class="container">
        <h1>Panduan Pemasangan SIAGA RT</h1>
        <ol>
            <li>Ekstrak folder SIAGA_RT ke direktori htdocs XAMPP.</li>
            <li>Jalankan Apache dan MySQL.</li>
            <li>Buat database bernama <code>siaga_rt</code>.</li>
            <li>Import SQL SIAGA RT yang sesuai. File SQL tidak terdapat pada arsip sumber.</li>
            <li>Periksa pengaturan koneksi pada <code>config.php</code>.</li>
            <li>Buka <code>http://localhost/SIAGA_RT/</code> dan login menggunakan akun pada tabel <code>users</code>.</li>
        </ol>
        <p>Role yang didukung: admin, ketua_rt, dan warga.</p>
        <p><a href="index.php">Kembali ke halaman login</a></p>
    </main>
</body>
</html>
