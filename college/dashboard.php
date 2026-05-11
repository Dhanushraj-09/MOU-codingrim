<?php
// college/dashboard.php
session_start();
if ($_SESSION['role'] !== 'college') {
    header("Location: ../auth/login.php");
    exit();
}
require_once '../config/db.php';

$college_id = $_SESSION['college_id'];
$page_title = "College Dashboard";

// Fetch College Info
$stmt = $pdo->prepare("SELECT * FROM colleges WHERE id = ?");
$stmt->execute([$college_id]);
$college = $stmt->fetch();

// Fetch MOU status
$stmt = $pdo->prepare("SELECT * FROM mou WHERE college_id = ? ORDER BY created_at DESC LIMIT 1");
$stmt->execute([$college_id]);
$mou = $stmt->fetch();

// Fetch All Upcoming Events
$stmt = $pdo->prepare("SELECT * FROM events WHERE college_id = ? AND event_date > NOW() ORDER BY event_date ASC");
$stmt->execute([$college_id]);
$all_upcoming_events = $stmt->fetchAll();

// Fetch Fixed Events Progress
$stmt3 = $pdo->prepare("SELECT COUNT(*) FROM fixed_event_masters");
$stmt3->execute();
$total_milestones = $stmt3->fetchColumn();

$stmt4 = $pdo->prepare("SELECT COUNT(*) FROM fixed_event_bookings WHERE college_id = ? AND status = 'Completed'");
$stmt4->execute([$college_id]);
$completed_milestones = $stmt4->fetchColumn();

$progress_pct = ($total_milestones > 0) ? ($completed_milestones / $total_milestones) * 100 : 0;

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<main class="main-content">
    <?php include '../includes/topbar.php'; ?>

    <div style="margin-bottom: 2.5rem;">
        <h1 style="font-size: 2.25rem; font-weight: 800; color: #1e293b;">Welcome back, <?php echo explode(' ', $_SESSION['name'])[0]; ?></h1>
        <p style="color: #64748b; font-size: 1.1rem; margin-top: 8px;">Here is a quick overview of your company's partnership status.</p>
    </div>

    <!-- Top Grid -->
    <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 24px; margin-bottom: 24px;">
        <!-- MOU Status Card -->
        <div class="card" style="padding: 24px; display: flex; flex-direction: column; justify-content: space-between; position: relative;">
             <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                <div style="width: 44px; height: 44px; background: #eff6ff; color: #2563eb; border-radius: 12px; display: flex; align-items: center; justify-content: center;">
                    <i data-lucide="shield-check" style="width: 24px;"></i>
                </div>
                <span id="mou-status-badge" style="background: #2563eb; color: white; padding: 4px 10px; border-radius: 6px; font-size: 0.65rem; font-weight: 800;"><?php echo strtoupper($mou['status'] ?? 'PENDING'); ?></span>
             </div>
             <div style="margin-top: 32px;">
                <p style="font-size: 0.8rem; font-weight: 600; color: #94a3b8; margin-bottom: 4px;">My MOU Status</p>
                <h3 style="font-size: 1.5rem; font-weight: 800; color: #1e293b;">Valid until <?php echo $mou ? date('M Y', strtotime($mou['end_date'])) : 'N/A'; ?></h3>
             </div>
        </div>

        <!-- Appointments Card -->
        <div class="card" style="padding: 24px; display: flex; flex-direction: column; justify-content: space-between;">
             <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                <div style="width: 44px; height: 44px; background: #fff7ed; color: #ea580c; border-radius: 12px; display: flex; align-items: center; justify-content: center;">
                    <i data-lucide="calendar-days" style="width: 24px;"></i>
                </div>
                <span id="upcoming-events-tag" style="background: #ea580c; color: white; padding: 4px 10px; border-radius: 6px; font-size: 0.65rem; font-weight: 800;"><?php echo count($all_upcoming_events); ?> SCHEDULED</span>
             </div>
             <div style="margin-top: 32px;">
                <p style="font-size: 0.8rem; font-weight: 600; color: #94a3b8; margin-bottom: 4px;">Upcoming Events</p>
                <h3 style="font-size: 1.5rem; font-weight: 800; color: #1e293b;">
                    <span id="upcoming-events-count"><?php echo count($all_upcoming_events); ?></span> Active Events
                </h3>
             </div>
        </div>

        <!-- Milestone Progress Card -->
        <div class="card" style="padding: 24px; background: #f8fafc; border: 1px solid #e2e8f0; display: flex; flex-direction: column; justify-content: space-between;">
             <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                <div style="width: 44px; height: 44px; background: #f0fdf4; color: #10b981; border-radius: 12px; display: flex; align-items: center; justify-content: center;">
                    <i data-lucide="check-circle" style="width: 24px;"></i>
                </div>
                <span id="milestone-pct-badge" style="color: #64748b; font-size: 0.75rem; font-weight: 700;"><?php echo round($progress_pct); ?>% COMPLETED</span>
             </div>
             <div style="margin-top: 32px;">
                <p style="font-size: 0.8rem; font-weight: 600; color: #94a3b8; margin-bottom: 8px;">Partnership Milestones</p>
                <h3 id="milestone-count-text" style="font-size: 1.5rem; font-weight: 800; color: #1e293b;"><?php echo $completed_milestones; ?> / <?php echo $total_milestones; ?></h3>
                <div style="width: 100%; height: 6px; background: #e2e8f0; border-radius: 3px; margin-top: 12px; overflow: hidden;">
                    <div id="milestone-progress-bar" style="width: <?php echo $progress_pct; ?>%; height: 100%; background: #10b981;"></div>
                </div>
                <a href="fixed_events.php" style="display: block; margin-top: 12px; font-size: 0.75rem; color: #2563eb; font-weight: 700; text-decoration: none;">View Checklist →</a>
             </div>
        </div>

    </div>

    <!-- Upcoming Events Section -->
    <div class="card" style="padding: 32px;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 32px;">
            <h3 style="font-size: 1.25rem; font-weight: 800; color: #1e293b;">Upcoming Events Schedule</h3>
            <a href="my_events.php" style="color: #2563eb; font-weight: 700; font-size: 0.85rem; text-decoration: none;">Manage All Events</a>
        </div>

        <?php if (empty($all_upcoming_events)): ?>
            <div style="text-align: center; padding: 48px; background: #f8fafc; border-radius: 16px; border: 2px dashed #e2e8f0;">
                <i data-lucide="calendar-x" style="width: 48px; height: 48px; color: #94a3b8; margin-bottom: 16px;"></i>
                <p style="font-weight: 700; color: #64748b;">No upcoming events scheduled at the moment.</p>
                <a href="my_events.php" style="display: inline-block; margin-top: 16px; color: #2563eb; font-weight: 700; text-decoration: none;">Request a new event slot →</a>
            </div>
        <?php else: ?>
            <div style="display: flex; flex-direction: column; gap: 16px;">
                <?php foreach($all_upcoming_events as $event): ?>
                    <div style="display: flex; align-items: center; justify-content: space-between; padding: 20px; background: #f8fafc; border-radius: 16px; border: 1px solid #f1f5f9; transition: all 0.2s;" onmouseover="this.style.borderColor='#2563eb'; this.style.background='white';" onmouseout="this.style.borderColor='#f1f5f9'; this.style.background='#f8fafc';">
                        <div style="display: flex; align-items: center; gap: 20px;">
                            <div style="width: 48px; height: 48px; background: #eff6ff; color: #2563eb; border-radius: 12px; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                <i data-lucide="calendar" style="width: 24px;"></i>
                            </div>
                            <div>
                                <h4 style="font-weight: 800; color: #1e293b; font-size: 1.1rem; margin-bottom: 4px;"><?php echo htmlspecialchars($event['title']); ?></h4>
                                <div style="display: flex; gap: 16px; color: #64748b; font-size: 0.9rem;">
                                    <span style="display: flex; align-items: center; gap: 6px;"><i data-lucide="clock" style="width: 14px;"></i> <?php echo date('h:i A', strtotime($event['event_date'])); ?></span>
                                    <span style="display: flex; align-items: center; gap: 6px;"><i data-lucide="map-pin" style="width: 14px;"></i> Online/Campus</span>
                                </div>
                            </div>
                        </div>
                        <div style="text-align: right;">
                            <p style="font-weight: 800; color: #1e293b; font-size: 1rem; margin-bottom: 4px;"><?php echo date('D, d M Y', strtotime($event['event_date'])); ?></p>
                            <span style="font-size: 0.7rem; background: #dcfce7; color: #166534; padding: 4px 12px; border-radius: 99px; font-weight: 800; text-transform: uppercase;"><?php echo $event['status']; ?></span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</main>

<script>
function refreshStats() {
    fetch('../api/dashboard_stats.php')
        .then(response => response.json())
        .then(data => {
            // Update MOU Status
            const mouBadge = document.getElementById('mou-status-badge');
            if (mouBadge) mouBadge.innerText = data.mou_status.toUpperCase();

            // Update Upcoming Events
            const eventsTag = document.getElementById('upcoming-events-tag');
            const eventsCount = document.getElementById('upcoming-events-count');
            if (eventsTag) eventsTag.innerText = data.upcoming_events_count + ' SCHEDULED';
            if (eventsCount) eventsCount.innerText = data.upcoming_events_count;

            // Update Milestone Progress
            const pctBadge = document.getElementById('milestone-pct-badge');
            const countText = document.getElementById('milestone-count-text');
            const progressBar = document.getElementById('milestone-progress-bar');
            
            if (pctBadge) pctBadge.innerText = data.milestone_pct + '% COMPLETED';
            if (countText) countText.innerText = data.milestone_completed + ' / ' + data.milestone_total;
            if (progressBar) progressBar.style.width = data.milestone_pct + '%';
        })
        .catch(err => console.error('Failed to fetch stats:', err));
}

// Initial fetch and poll every 5 seconds
setInterval(refreshStats, 5000);
</script>

<?php include '../includes/footer.php'; ?>
