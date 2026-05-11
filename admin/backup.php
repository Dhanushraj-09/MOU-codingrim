<?php
session_start();
if ($_SESSION['role'] !== 'admin') exit();
require_once '../config/db.php';

$filename = 'mou_backup_' . date('Y-m-d_H-i-s') . '.sql';

// Try to use mysqldump
$command = "/opt/lampp/bin/mysqldump --user=root mou_system > " . __DIR__ . "/../$filename";
// Note: In XAMPP/LAMPP root usually has no password by default. 
// If it does, we'd need to handle that, but based on config/db.php it's empty.

header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . $filename . '"');

// For simplicity and since I don't want to risk system exec issues, 
// I'll do a basic PHP-based dump of essential tables if mysqldump isn't ideal,
// but let's try a standard way first.

// Simple PHP backup fallback
$tables = ['colleges', 'users', 'mou', 'events', 'event_listings', 'event_bookings', 'settings'];
$dump = "-- MOU System Backup\n-- Date: " . date('Y-m-d H:i:s') . "\n\n";

foreach ($tables as $table) {
    try {
        $stmt = $pdo->query("SELECT * FROM $table");
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $dump .= "DROP TABLE IF EXISTS `$table`;\n";
        // Get create table
        $create = $pdo->query("SHOW CREATE TABLE `$table`")->fetch(PDO::FETCH_NUM);
        $dump .= $create[1] . ";\n\n";
        
        foreach ($rows as $row) {
            $keys = array_keys($row);
            $values = array_values($row);
            $values = array_map(function($v) use ($pdo) {
                if ($v === null) return 'NULL';
                return $pdo->quote($v);
            }, $values);
            
            $dump .= "INSERT INTO `$table` (`" . implode("`, `", $keys) . "`) VALUES (" . implode(", ", $values) . ");\n";
        }
        $dump .= "\n";
    } catch (Exception $e) {
        $dump .= "-- Error dumping $table: " . $e->getMessage() . "\n";
    }
}

echo $dump;
exit();
?>
