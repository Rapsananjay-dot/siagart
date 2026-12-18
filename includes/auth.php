<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/../config.php';

// PROTEKSI LOGIN DAN ROLE
function wajibLogin(array $roles = []) {

    if (
        empty($_SESSION['login']) ||
        $_SESSION['login'] !== true
    ) {
        header('Location: ../index.php');
        exit;
    }

    if (
        $roles &&
        !in_array($_SESSION['role'] ?? '', $roles, true)
    ) {
        http_response_code(403);
        exit('Akses ditolak.');
    }
}

// FUNGSI KEAMANAN OUTPUT
function h($v) {
    return htmlspecialchars(
        (string)$v,
        ENT_QUOTES,
        'UTF-8'
    );
}

// TOKEN CSRF
function csrfToken() {

    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(
            random_bytes(32)
        );
    }

    return $_SESSION['csrf_token'];
}

// VALIDASI CSRF
function cekCsrf() {

    if (
        !hash_equals(
            csrfToken(),
            $_POST['csrf_token'] ?? ''
        )
    ) {
        http_response_code(419);
        exit('Token keamanan tidak valid. Muat ulang halaman.');
    }
}

// MENGAMBIL ID WARGA YANG SEDANG LOGIN
function wargaLoginId(PDO $pdo) {

    if (
        ($_SESSION['role'] ?? '') !== 'warga' ||
        empty($_SESSION['user_id'])
    ) {
        return null;
    }

    // Hubungkan akun warga dengan data warga melalui NIK.
    // Username akun (users.user) menggunakan NIK (warga.nik).
    $q = $pdo->prepare(
        "SELECT w.id
         FROM users u
         INNER JOIN warga w ON w.nik = u.user
         WHERE u.id = ? AND u.role = 'warga'
         LIMIT 1"
    );
    $q->execute([$_SESSION['user_id']]);
    $idWarga = $q->fetchColumn();
    return $idWarga !== false ? (int)$idWarga : null;
}
