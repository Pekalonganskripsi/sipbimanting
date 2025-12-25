<?php
session_start();
require_once 'config.php';

// Fungsi untuk mendapatkan koneksi database
function getDB() {
    global $pdo;
    return $pdo;
}

// Fungsi untuk cek login
function checkLogin() {
    if (!isLoggedIn()) {
        redirect('../auth/login.php');
    }
}

// Fungsi untuk cek role
function checkRole($roles) {
    if (!isLoggedIn() || !in_array($_SESSION['role'], $roles)) {
        redirect('../auth/login.php');
    }
}

// Fungsi untuk cek posyandu
function checkPosyanduAccess($posyandu_id) {
    // Tim PKM bisa mengakses semua posyandu
    if ($_SESSION['role'] === 'pkm') {
        return true;
    }
    
    // Koordinator dan kader hanya bisa mengakses posyandu mereka
    return isset($_SESSION['posyandu_id']) && $_SESSION['posyandu_id'] == $posyandu_id;
}
?>