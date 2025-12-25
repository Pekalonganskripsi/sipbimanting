<?php
session_start();

// Fungsi untuk mendapatkan base path yang benar
function getBasePath() {
    $basePath = dirname($_SERVER['SCRIPT_NAME']);

    // Jika basePath bukan root, tambahkan "../" sesuai kedalaman direktori
    if ($basePath !== '/' && $basePath !== '\\') {
        $depth = substr_count(rtrim($basePath, '/\\'), '/');
        $prefix = str_repeat('../', $depth);
        return $prefix;
    }
    return '';
}

function require_login() {
    if (!isset($_SESSION['user_id'])) {
        $basePath = getBasePath();
        header('Location: ' . $basePath . 'auth/login.php');
        exit;
    }
}

function require_role($role) {
    require_login();
    if ($_SESSION['role'] !== $role) {
        $basePath = getBasePath();
        header('Location: ' . $basePath . 'index.php');
        exit;
    }
}

function require_roles($roles) {
    require_login();
    if (!in_array($_SESSION['role'], $roles)) {
        $basePath = getBasePath();
        header('Location: ' . $basePath . 'index.php');
        exit;
    }
}

function can_access_posyandu($posyandu_id) {
    // Tim PKM dapat mengakses semua posyandu
    if ($_SESSION['role'] === 'pkm') {
        return true;
    }

    // Koordinator dan kader hanya bisa mengakses posyandu mereka
    return isset($_SESSION['posyandu_id']) && $_SESSION['posyandu_id'] == $posyandu_id;
}
?>