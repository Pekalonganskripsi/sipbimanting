<?php
session_start();

// Jika sudah login, redirect ke dashboard sesuai role
if (isset($_SESSION['user_id'])) {
    switch ($_SESSION['role']) {
        case 'kader':
            header('Location: dashboard_kader.php');
            break;
        case 'koordinator':
            header('Location: dashboard_koordinator.php');
            break;
        case 'pkm':
            header('Location: dashboard_pkm.php');
            break;
        default:
            header('Location: auth/login.php');
    }
    exit;
} else {
    // Jika belum login, redirect ke halaman login
    header('Location: auth/login.php');
    exit;
}
?>