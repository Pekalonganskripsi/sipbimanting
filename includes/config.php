<?php
// Konfigurasi koneksi database
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'sip_bimanting');

// Koneksi ke database
try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec("SET NAMES utf8");
} catch(PDOException $e) {
    die("Koneksi gagal: " . $e->getMessage());
}

// Fungsi untuk mencegah XSS
function sanitize_output($string) {
    $string = htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
    return $string;
}

// Fungsi untuk mencegah SQL Injection
function sanitize_input($string) {
    global $pdo;
    return $pdo->quote($string);
}

// Fungsi untuk redirect
function redirect($location) {
    header("Location: $location");
    exit;
}

// Fungsi untuk cek session
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Fungsi untuk cek role
function hasRole($role) {
    return isset($_SESSION['role']) && $_SESSION['role'] === $role;
}
?>