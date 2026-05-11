<?php
// api/dashboard_stats.php
header('Content-Type: application/json');
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

$role = $_SESSION['role'];
$college_id = $_SESSION['college_id'] ?? null;
$response = [];

if ($role === 'admin') {
    // Basic Counts
    $response['college_count'] = $pdo->query("SELECT COUNT(*) FROM colleges")->fetchColumn();
    $response['active_mou_count'] = $pdo->query("SELECT COUNT(*) FROM mou WHERE status = 'Active'")->fetchColumn();
    $response['event_count'] = $pdo->query("SELECT COUNT(*) FROM event_listings WHERE event_date >= CURDATE()")->fetchColumn();
    $response['admin_count'] = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();

    // Fixed Events Progress Matrix Data
    $master_events = $pdo->query("SELECT id, title FROM fixed_event_masters ORDER BY id ASC")->fetchAll();
    $progress = [];
    foreach ($master_events as $me) {
        $completed = $pdo->prepare("SELECT COUNT(*) FROM fixed_event_bookings WHERE fixed_event_id = ? AND status = 'Completed'");
        $completed->execute([$me['id']]);
        $count = $completed->fetchColumn();
        $pct = $response['college_count'] > 0 ? ($count / $response['college_count']) * 100 : 0;
        
        $progress[] = [
            'id' => $me['id'],
            'title' => $me['title'],
            'count' => $count,
            'pct' => round($pct)
        ];
    }
    $response['fixed_events_progress'] = $progress;
} else if ($role === 'college' && $college_id) {
    // MOU Status
    $stmt = $pdo->prepare("SELECT status FROM mou WHERE college_id = ? ORDER BY created_at DESC LIMIT 1");
    $stmt->execute([$college_id]);
    $response['mou_status'] = $stmt->fetchColumn() ?: 'No MOU';

    // Upcoming Events Count
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM events WHERE college_id = ? AND event_date > NOW()");
    $stmt->execute([$college_id]);
    $response['upcoming_events_count'] = $stmt->fetchColumn();

    // Fixed Events Progress
    $stmt3 = $pdo->prepare("SELECT COUNT(*) FROM fixed_event_masters");
    $stmt3->execute();
    $total = $stmt3->fetchColumn();

    $stmt4 = $pdo->prepare("SELECT COUNT(*) FROM fixed_event_bookings WHERE college_id = ? AND status = 'Completed'");
    $stmt4->execute([$college_id]);
    $completed = $stmt4->fetchColumn();

    $response['milestone_completed'] = $completed;
    $response['milestone_total'] = $total;
    $response['milestone_pct'] = ($total > 0) ? round(($completed / $total) * 100) : 0;
}

echo json_encode($response);
