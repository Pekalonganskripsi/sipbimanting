<?php
session_start();

// Hapus semua session
session_destroy();

// Redirect ke halaman login
$basePath = getBasePath();
header('Location: ' . $basePath . 'auth/login.php');
exit;
?>