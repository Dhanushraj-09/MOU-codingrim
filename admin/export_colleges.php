<?php
session_start();
if ($_SESSION['role'] !== 'admin') exit();
require_once '../config/db.php';

$filename = 'colleges_export_' . date('Y-m-d') . '.csv';

header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$output = fopen('php://output', 'w');

// Header
fputcsv($output, ['ID', 'College Name', 'Email', 'Phone', 'Address', 'Created At']);

$query = $pdo->query("SELECT id, college_name, email, phone, address, created_at FROM colleges ORDER BY id ASC");
while ($row = $query->fetch(PDO::FETCH_ASSOC)) {
    fputcsv($output, $row);
}

fclose($output);
exit();
?>
