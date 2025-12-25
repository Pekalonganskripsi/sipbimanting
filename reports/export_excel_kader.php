<?php
require_once '../includes/config.php';
require_once '../auth/middleware.php';
require_login();

// Hanya untuk laporan kader
if (!in_array($_SESSION['role'], ['kader', 'koordinator', 'pkm'])) {
    header('Location: ../index.php');
    exit;
}

// Ambil parameter filter
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');

// Query laporan berdasarkan role
if ($_SESSION['role'] === 'kader') {
    // Hanya laporan milik sendiri
    $stmt = $pdo->prepare("
        SELECT f.*, u.name as user_name, p.name as posyandu_name 
        FROM pendampingan_forms f
        JOIN users u ON f.user_id = u.id
        JOIN posyandu p ON f.posyandu_id = p.id
        WHERE f.user_id = ?
        AND f.date BETWEEN ? AND ?
        ORDER BY f.date DESC
    ");
    $stmt->execute([$_SESSION['user_id'], $start_date, $end_date]);
} elseif ($_SESSION['role'] === 'koordinator') {
    // Laporan dari semua kader di posyandu yang sama
    $stmt = $pdo->prepare("
        SELECT f.*, u.name as user_name, p.name as posyandu_name 
        FROM pendampingan_forms f
        JOIN users u ON f.user_id = u.id
        JOIN posyandu p ON f.posyandu_id = p.id
        WHERE p.id = ?
        AND f.date BETWEEN ? AND ?
        ORDER BY f.date DESC
    ");
    $stmt->execute([$_SESSION['posyandu_id'], $start_date, $end_date]);
} else { // pkm
    // Semua laporan
    $stmt = $pdo->prepare("
        SELECT f.*, u.name as user_name, p.name as posyandu_name 
        FROM pendampingan_forms f
        JOIN users u ON f.user_id = u.id
        JOIN posyandu p ON f.posyandu_id = p.id
        WHERE f.date BETWEEN ? AND ?
        ORDER BY f.date DESC
    ");
    $stmt->execute([$start_date, $end_date]);
}

$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fungsi untuk mengubah enum ke label
function formatChildResponse($response) {
    $labels = [
        'enthusiastic' => 'Antusias',
        'normal' => 'Biasa saja',
        'rejecting' => 'Menolak'
    ];
    return isset($labels[$response]) ? $labels[$response] : $response;
}

function formatFeedbackType($type) {
    $labels = [
        'positive_reinforcement' => 'Penguatan positif',
        'light_correction' => 'Koreksi ringan'
    ];
    return isset($labels[$type]) ? $labels[$type] : $type;
}

function formatFollowUpAction($action) {
    $labels = [
        'repeat_accompaniment' => 'Perlu pendampingan ulang',
        'sufficient' => 'Sudah cukup'
    ];
    return isset($labels[$action]) ? $labels[$action] : $action;
}

// Set header untuk download CSV
header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="laporan_kader_' . date('Y-m-d_H-i-s') . '.csv"');

// Output CSV
$output = fopen('php://output', 'w');

// Header CSV
fputcsv($output, [
    'Tanggal', 
    'Nama Kader', 
    'Nama Posyandu', 
    'Inisial Ibu', 
    'Usia Balita (bulan)', 
    'Respon Anak', 
    'Umpan Balik', 
    'Tindak Lanjut'
]);

// Data CSV
foreach ($results as $row) {
    fputcsv($output, [
        $row['date'],
        $row['user_name'],
        $row['posyandu_name'],
        $row['mother_initials'],
        $row['child_age_months'],
        formatChildResponse($row['child_response']),
        formatFeedbackType($row['feedback_type']),
        formatFollowUpAction($row['follow_up_action'])
    ]);
}

fclose($output);
exit;
?>