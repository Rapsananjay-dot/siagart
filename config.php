<?php
$host = "sql302.ezyro.com";
$dbname = "ezyro_43730118_siaga_rt";
$username = "ezyro_43730118";
$password = "7dadfc155199";
$port = "3306";

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password
    );

    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

} catch (PDOException $e) {
    die("Koneksi database gagal: " . $e->getMessage());
}
?>
