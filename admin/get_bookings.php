<?php
// admin/get_bookings.php
session_start();
if ($_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode([]);
    exit();
}
require_once '../config/db.php';

$event_id = (int)($_GET['event_id'] ?? 0);
$stmt = $pdo->prepare("
    SELECT eb.*, c.college_name, u.name as user_name, DATE_FORMAT(eb.booked_at, '%d %b %Y, %h:%i %p') as booked_at
    FROM event_bookings eb
    JOIN colleges c ON eb.college_id = c.id
    JOIN users u ON eb.user_id = u.id
    WHERE eb.event_listing_id = ? AND eb.status = 'Booked'
    ORDER BY eb.booked_at DESC
");
$stmt->execute([$event_id]);
header('Content-Type: application/json');
echo json_encode($stmt->fetchAll());
