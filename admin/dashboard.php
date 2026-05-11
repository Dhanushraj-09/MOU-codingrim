<?php
// admin/dashboard.php
session_start();
if ($_SESSION['role'] !== 'admin') { header("Location: ../auth/login.php"); exit(); }
require_once '../config/db.php';

$college_count = $pdo->query("SELECT COUNT(*) FROM colleges")->fetchColumn();
$active_mou_count = $pdo->query("SELECT COUNT(*) FROM mou WHERE status = 'Active'")->fetchColumn();
$event_count = $pdo->query("SELECT COUNT(*) FROM event_listings WHERE event_date >= CURDATE()")->fetchColumn();
$admin_count = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
$master_events = $pdo->query("SELECT * FROM fixed_event_masters ORDER BY id ASC")->fetchAll();
$upcoming_events = $pdo->query("SELECT e.*, c.college_name FROM events e JOIN colleges c ON e.college_id = c.id WHERE e.event_date >= CURDATE() ORDER BY e.event_date ASC LIMIT 5")->fetchAll();
$page_title = "MOU of codingrim - Dashboard";

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<main class="main-content">
    <?php include '../includes/topbar.php'; ?>

    <div style="display: flex; gap: 32px;">
        <div style="flex: 1;">
            <div style="margin-bottom: 2rem;">
                <h1 style="font-size: 1.75rem; font-weight: 800;">System Overview</h1>
                <p style="color: var(--text-muted); font-size: 0.9rem;">Real-time metrics for MOU of codingrim institutions and agreements.</p>
            </div>

            <div class="grid-metrics">
                <div class="metric-card">
                    <div style="display: flex; justify-content: space-between;">
                        <div class="metric-icon-box" style="background: #eef2ff; color: #4338ca;"><i data-lucide="graduation-cap" style="width: 20px;"></i></div>
                        <span style="color: #10b981; font-weight: 700; font-size: 0.8rem;">+4%</span>
                    </div>
                    <p style="color: var(--text-muted); font-size: 0.75rem; font-weight: 700; text-transform: uppercase;">Total Colleges</p>
                    <h2 id="metric-colleges" style="font-size: 2rem; font-weight: 800;"><?php echo $college_count; ?></h2>
                </div>
                <div class="metric-card">
                    <div style="display: flex; justify-content: space-between;">
                        <div class="metric-icon-box" style="background: #eef2ff; color: #4338ca;"><i data-lucide="file-check" style="width: 20px;"></i></div>
                        <span style="color: #2563eb; font-weight: 700; font-size: 0.8rem;">Stable</span>
                    </div>
                    <p style="color: var(--text-muted); font-size: 0.75rem; font-weight: 700; text-transform: uppercase;">Active MOUs</p>
                    <h2 id="metric-mous" style="font-size: 2rem; font-weight: 800;"><?php echo $active_mou_count; ?></h2>
                </div>
                <div class="metric-card">
                    <div style="display: flex; justify-content: space-between;">
                        <div class="metric-icon-box" style="background: #fff7ed; color: #ea580c;"><i data-lucide="calendar" style="width: 20px;"></i></div>
                        <span style="color: #ea580c; font-weight: 700; font-size: 0.8rem;">12 New</span>
                    </div>
                    <p style="color: var(--text-muted); font-size: 0.75rem; font-weight: 700; text-transform: uppercase;">Events</p>
                    <h2 id="metric-events" style="font-size: 2rem; font-weight: 800;"><?php echo $event_count; ?></h2>
                </div>
                <div class="metric-card">
                    <div style="display: flex; justify-content: space-between;">
                        <div class="metric-icon-box" style="background: #eef2ff; color: #4338ca;"><i data-lucide="user-cog" style="width: 20px;"></i></div>
                        <span style="color: var(--text-muted); font-weight: 700; font-size: 0.8rem;">Core</span>
                    </div>
                    <p style="color: var(--text-muted); font-size: 0.75rem; font-weight: 700; text-transform: uppercase;">Total Admins</p>
                    <h2 id="metric-admins" style="font-size: 2rem; font-weight: 800;"><?php echo $admin_count; ?></h2>
                </div>
            </div>

            <div class="card" style="margin-top: 32px;">
                <div style="display: flex; justify-content: space-between; margin-bottom: 24px;">
                    <div>
                        <h3 style="font-size: 1.1rem; font-weight: 700;">Upcoming Events</h3>
                        <p style="color: var(--text-muted); font-size: 0.85rem;">Scheduled institutional engagements and reviews.</p>
                    </div>
                    <i data-lucide="more-vertical" style="color: var(--text-muted);"></i>
                </div>
                
                <?php if (empty($upcoming_events)): ?>
                    <div style="text-align: center; padding: 24px; color: var(--text-muted); font-size: 0.9rem;">No upcoming events scheduled.</div>
                <?php else: ?>
                    <?php foreach($upcoming_events as $event): 
                        $event_ts = strtotime($event['event_date']);
                        $month = date('M', $event_ts);
                        $day = date('d', $event_ts);
                    ?>
                    <div class="timeline-item">
                        <div class="date-badge">
                            <p style="font-size: 0.7rem; font-weight: 800; color: var(--primary-color);"><?php echo strtoupper($month); ?></p>
                            <p style="font-size: 1.25rem; font-weight: 800;"><?php echo $day; ?></p>
                        </div>
                        <div style="flex: 1;">
                            <h4 style="font-weight: 700; font-size: 0.95rem;"><?php echo htmlspecialchars($event['title']); ?> — <?php echo htmlspecialchars($event['college_name']); ?></h4>
                            <p style="font-size: 0.8rem; color: var(--text-muted);"><?php echo date('h:i A', $event_ts); ?> • <?php echo htmlspecialchars($event['location'] ?? 'Campus/Online'); ?></p>
                        </div>
                        <div style="background: <?php echo $event['status'] === 'Confirmed' ? '#2563eb' : '#f3f4f6'; ?>; color: <?php echo $event['status'] === 'Confirmed' ? 'white' : 'var(--text-muted)'; ?>; padding: 4px 12px; border-radius: 99px; font-size: 0.65rem; font-weight: 700; text-transform: uppercase;">
                            <?php echo $event['status']; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>

                <div style="text-align: center; margin-top: 24px;">
                    <a href="events.php" style="color: var(--primary-color); text-decoration: none; font-weight: 600; font-size: 0.9rem; display: flex; align-items: center; justify-content: center; gap: 8px;">
                        Go to Calendar <i data-lucide="arrow-right" style="width: 16px;"></i>
                    </a>
                </div>
            </div>

            <!-- Fixed Events Progress -->
            <div class="card" style="margin-top: 32px; padding: 32px;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
                    <div>
                        <h3 style="font-size: 1.1rem; font-weight: 800; color: #1e293b;">Fixed Milestones Progress</h3>
                        <p style="color: #64748b; font-size: 0.85rem;">Cumulative progress of all colleges across mandatory events.</p>
                    </div>
                    <a href="fixed_event_management.php" style="color: #2563eb; font-weight: 700; font-size: 0.85rem; text-decoration: none;">Manage Matrix</a>
                </div>
                
                <div id="fixed-events-container" style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px;">
                    <?php foreach($master_events as $idx => $me): 
                        $completed = $pdo->prepare("SELECT COUNT(*) FROM fixed_event_bookings WHERE fixed_event_id = ? AND status = 'Completed'");
                        $completed->execute([$me['id']]);
                        $count = $completed->fetchColumn();
                        $pct = $college_count > 0 ? ($count / $college_count) * 100 : 0;
                    ?>
                    <div class="milestone-box" id="milestone-<?php echo $me['id']; ?>" style="background: #f8fafc; padding: 16px; border-radius: 12px; border: 1px solid #f1f5f9;">
                        <p style="font-size: 0.65rem; font-weight: 800; color: #94a3b8; text-transform: uppercase;">Step <?php echo $idx + 1; ?></p>
                        <h4 style="font-size: 0.85rem; font-weight: 700; color: #1e293b; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; margin: 4px 0;" title="<?php echo htmlspecialchars($me['title']); ?>"><?php echo htmlspecialchars($me['title']); ?></h4>
                        <div style="display: flex; justify-content: space-between; align-items: baseline; margin-top: 8px;">
                            <span class="count" style="font-size: 1.1rem; font-weight: 800; color: <?php echo $pct == 100 ? '#10b981' : '#2563eb'; ?>;"><?php echo $count; ?></span>
                            <span class="pct" style="font-size: 0.7rem; color: #94a3b8; font-weight: 700;"><?php echo round($pct); ?>%</span>
                        </div>
                        <div style="width: 100%; height: 4px; background: #e2e8f0; border-radius: 2px; margin-top: 8px; overflow: hidden;">
                            <div class="progress-bar" style="width: <?php echo $pct; ?>%; height: 100%; background: <?php echo $pct == 100 ? '#10b981' : '#2563eb'; ?>;"></div>
                        </div>
                    </div>
                <?php endforeach; ?>
                </div>
            </div>
        </div>

        <div class="right-sidebar">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
                <h3 style="font-size: 1rem; font-weight: 700;">Recent Activity</h3>
                <a href="#" style="color: var(--primary-color); font-size: 0.75rem; text-decoration: none; font-weight: 600;">View All</a>
            </div>
            
            <div style="display: flex; flex-direction: column; gap: 16px;">
                <div style="background: white; padding: 16px; border-radius: 12px; border: 1px solid var(--border-color); border-left: 4px solid var(--primary-color);">
                    <div style="display: flex; gap: 12px;">
                        <div style="min-width: 32px; height: 32px; border-radius: 50%; background: #eef2ff; color: #4338ca; display: flex; align-items: center; justify-content: center;"><i data-lucide="file-plus" style="width: 16px;"></i></div>
                        <div>
                            <p style="font-size: 0.85rem; font-weight: 700;">New MOU signed with ABC College</p>
                            <p style="font-size: 0.7rem; color: var(--text-muted);">2 hours ago • Partnerships</p>
                        </div>
                    </div>
                </div>
                <div style="background: white; padding: 16px; border-radius: 12px; border: 1px solid var(--border-color); border-left: 4px solid #8b5cf6;">
                    <div style="display: flex; gap: 12px;">
                        <div style="min-width: 32px; height: 32px; border-radius: 50%; background: #f5f3ff; color: #8b5cf6; display: flex; align-items: center; justify-content: center;"><i data-lucide="user-plus" style="width: 16px;"></i></div>
                        <div>
                            <p style="font-size: 0.85rem; font-weight: 700;">Admin created for XYZ Inst</p>
                            <p style="font-size: 0.7rem; color: var(--text-muted);">5 hours ago • Access Control</p>
                        </div>
                    </div>
                </div>
            </div>

            <div style="margin-top: 32px; background: #2563eb; padding: 20px; border-radius: 12px; color: white; display: flex; align-items: center; justify-content: space-between;">
                <div>
                     <h4 style="font-size: 0.9rem; font-weight: 700;">System Health</h4>
                     <p style="font-size: 0.65rem; opacity: 0.8; font-weight: 600;">OPTIMIZED</p>
                </div>
                <i data-lucide="zap" style="width: 20px;"></i>
            </div>
        </div>
    </div>
</main>

<script>
function refreshStats() {
    fetch('../api/dashboard_stats.php')
        .then(response => response.json())
        .then(data => {
            // Update Metric Cards
            document.getElementById('metric-colleges').innerText = data.college_count;
            document.getElementById('metric-mous').innerText = data.active_mou_count;
            document.getElementById('metric-events').innerText = data.event_count;
            document.getElementById('metric-admins').innerText = data.admin_count;

            // Update Fixed Events Progress
            if (data.fixed_events_progress) {
                data.fixed_events_progress.forEach(item => {
                    const box = document.getElementById('milestone-' + item.id);
                    if (box) {
                        const countEl = box.querySelector('.count');
                        const pctEl = box.querySelector('.pct');
                        const barEl = box.querySelector('.progress-bar');
                        
                        countEl.innerText = item.count;
                        pctEl.innerText = item.pct + '%';
                        barEl.style.width = item.pct + '%';
                        
                        // Color update
                        const color = item.pct === 100 ? '#10b981' : '#2563eb';
                        countEl.style.color = color;
                        barEl.style.background = color;
                    }
                });
            }
        })
        .catch(err => console.error('Failed to fetch stats:', err));
}

// Initial fetch and poll every 5 seconds
setInterval(refreshStats, 5000);
</script>

<?php include '../includes/footer.php'; ?>
