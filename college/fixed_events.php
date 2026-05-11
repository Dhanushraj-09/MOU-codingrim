<?php
// college/fixed_events.php
session_start();
if ($_SESSION['role'] !== 'college') {
    header("Location: ../auth/login.php");
    exit();
}
require_once '../config/db.php';

$college_id = $_SESSION['college_id'];

// Handle Booking Request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_booking'])) {
    $event_id = $_POST['fixed_event_id'];
    $date = $_POST['date'] . ' ' . ($_POST['time'] ?: '00:00') . ':00';
    $remarks = $_POST['remarks'] ?? '';

    // Check if record exists
    $stmt = $pdo->prepare("SELECT id FROM fixed_event_bookings WHERE college_id = ? AND fixed_event_id = ?");
    $stmt->execute([$college_id, $event_id]);
    $existing = $stmt->fetch();

    if ($existing) {
        $stmt = $pdo->prepare("UPDATE fixed_event_bookings SET booked_date = ?, status = 'Requested', admin_remarks = ? WHERE id = ?");
        $stmt->execute([$date, $remarks, $existing['id']]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO fixed_event_bookings (fixed_event_id, college_id, booked_date, status, admin_remarks) VALUES (?, ?, ?, 'Requested', ?)");
        $stmt->execute([$event_id, $college_id, $date, $remarks]);
    }
    header("Location: fixed_events.php?success=1");
    exit();
}

// Fetch Master Events
$master_events = $pdo->query("SELECT * FROM fixed_event_masters ORDER BY id ASC")->fetchAll();

// Fetch College's Progress
$stmt = $pdo->prepare("SELECT * FROM fixed_event_bookings WHERE college_id = ?");
$stmt->execute([$college_id]);
$bookings_raw = $stmt->fetchAll();
$bookings = [];
foreach ($bookings_raw as $b) {
    $bookings[$b['fixed_event_id']] = $b;
}

$completed_count = 0;
foreach ($bookings as $b) {
    if ($b['status'] === 'Completed') $completed_count++;
}
$progress_pct = (count($master_events) > 0) ? ($completed_count / count($master_events)) * 100 : 0;

$page_title = "Institutional Milestones";
include '../includes/header.php';
include '../includes/sidebar.php';
?>

<main class="main-content">
    <?php include '../includes/topbar.php'; ?>

    <div style="display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 2.5rem;">
        <div>
            <h1 style="font-size: 2.25rem; font-weight: 800; color: #1e293b;">Institutional Milestones</h1>
            <p style="color: #64748b; font-size: 1.1rem; margin-top: 8px;">Complete these 6 mandatory steps to maintain your active partnership status.</p>
        </div>
        <div style="text-align: right;">
            <p style="font-size: 0.85rem; font-weight: 700; color: #1e293b; margin-bottom: 8px;">Overall Progress: <?php echo $completed_count; ?>/<?php echo count($master_events); ?></p>
            <div style="width: 240px; height: 10px; background: #f1f5f9; border-radius: 5px; overflow: hidden; border: 1px solid #e2e8f0;">
                <div style="width: <?php echo $progress_pct; ?>%; height: 100%; background: #2563eb; transition: width 0.5s ease-out;"></div>
            </div>
        </div>
    </div>

    <?php if (isset($_GET['success'])): ?>
    <div style="background: #f0fdf4; border: 1px solid #b7e4c7; color: #166534; padding: 16px; border-radius: 12px; margin-bottom: 24px; font-weight: 600; font-size: 0.9rem; display: flex; align-items: center; gap: 10px;">
        <i data-lucide="check-circle" style="width: 20px;"></i> Booking request submitted successfully! Admin will review and confirm.
    </div>
    <?php endif; ?>

    <div style="display: grid; grid-template-columns: 1fr; gap: 20px; position: relative; padding-left: 20px;">
        <!-- Vertical Line -->
        <div style="position: absolute; left: 39px; top: 0; bottom: 0; width: 2px; background: #e2e8f0; z-index: 0;"></div>

        <?php foreach($master_events as $idx => $me): 
            $b = $bookings[$me['id']] ?? null;
            $status = $b ? $b['status'] : 'Pending';
            
            $status_config = [
                'Pending' => ['color' => '#64748b', 'bg' => '#f8fafc', 'icon' => 'circle'],
                'Requested' => ['color' => '#f59e0b', 'bg' => '#fffbeb', 'icon' => 'clock'],
                'Confirmed' => ['color' => '#3b82f6', 'bg' => '#eff6ff', 'icon' => 'calendar-check'],
                'Completed' => ['color' => '#10b981', 'bg' => '#f0fdf4', 'icon' => 'check-circle-2'],
                'Rejected' => ['color' => '#ef4444', 'bg' => '#fef2f2', 'icon' => 'alert-circle']
            ];
            $cfg = $status_config[$status] ?? $status_config['Pending'];
        ?>
        <div style="display: flex; gap: 20px; position: relative; z-index: 1;">
            <div style="width: 40px; height: 40px; border-radius: 50%; background: white; border: 2px solid <?php echo $cfg['color']; ?>; display: flex; align-items: center; justify-content: center; color: <?php echo $cfg['color']; ?>; flex-shrink: 0; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1);">
                <i data-lucide="<?php echo $cfg['icon']; ?>" style="width: 20px;"></i>
            </div>
            
            <div class="card" style="flex: 1; padding: 24px; display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; border-left: 4px solid <?php echo $cfg['color']; ?>;">
                <div style="flex: 1;">
                    <span style="font-size: 0.65rem; font-weight: 800; color: #94a3b8; text-transform: uppercase; letter-spacing: 0.05em;">Step <?php echo $idx + 1; ?></span>
                    <h3 style="font-size: 1.1rem; font-weight: 800; color: #1e293b; margin: 4px 0;"><?php echo htmlspecialchars($me['title']); ?></h3>
                    <p style="color: #64748b; font-size: 0.9rem; max-width: 600px;"><?php echo htmlspecialchars($me['description']); ?></p>
                    
                    <?php if ($b && ($b['status'] !== 'Pending')): ?>
                        <div style="margin-top: 16px; display: flex; gap: 16px; align-items: center;">
                            <?php if ($b['booked_date']): ?>
                            <div style="display: flex; align-items: center; gap: 8px; font-size: 0.8rem; color: #1e293b; font-weight: 700;">
                                <i data-lucide="calendar" style="width: 14px; color: #64748b;"></i> <?php echo date('d M Y | h:i A', strtotime($b['booked_date'])); ?>
                            </div>
                            <?php endif; ?>
                            <span style="background: <?php echo $cfg['bg']; ?>; color: <?php echo $cfg['color']; ?>; padding: 4px 12px; border-radius: 99px; font-size: 0.7rem; font-weight: 800; text-transform: uppercase;"><?php echo $status; ?></span>
                        </div>
                        <?php if ($b['admin_remarks']): ?>
                            <p style="margin-top: 12px; font-size: 0.8rem; color: #92400e; background: #fffbeb; padding: 8px 12px; border-radius: 8px; border-left: 2px solid #f59e0b;">
                                <strong>Admin Note:</strong> <?php echo htmlspecialchars($b['admin_remarks']); ?>
                            </p>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>

                <div style="margin-left: 24px;">
                    <?php if ($status === 'Pending' || $status === 'Rejected'): ?>
                        <button onclick='openBookingModal(<?php echo json_encode($me); ?>)' class="btn-primary" style="width: auto; padding: 10px 24px; border-radius: 8px; font-size: 0.85rem; display: flex; align-items: center; gap: 8px;">
                            <i data-lucide="plus" style="width: 16px;"></i> Book Now
                        </button>
                    <?php elseif ($status === 'Completed'): ?>
                        <div style="width: 40px; height: 40px; border-radius: 50%; background: #d1fae5; color: #10b981; display: flex; align-items: center; justify-content: center;">
                            <i data-lucide="check" style="width: 24px;"></i>
                        </div>
                    <?php else: ?>
                        <button onclick='openBookingModal(<?php echo json_encode($me); ?>, <?php echo json_encode($b); ?>)' class="btn-secondary" style="width: auto; padding: 8px 16px; border-radius: 8px; font-size: 0.8rem; background: #fff; border: 1px solid #cbd5e1; color: #475569;">
                            Edit Booking
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Booking Modal -->
    <div id="bookingModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; align-items: center; justify-content: center;">
        <div class="card animate-fade-in" style="width: 100%; max-width: 450px; padding: 32px; background: white; border-radius: 16px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
                <h3 id="modalTitle" style="font-size: 1.25rem; font-weight: 800; color: #1e293b;">Book Milestone Slot</h3>
                <button onclick="document.getElementById('bookingModal').style.display='none'" style="background: none; border: none; cursor: pointer; color: #94a3b8;"><i data-lucide="x"></i></button>
            </div>
            <form action="fixed_events.php" method="POST">
                <input type="hidden" name="request_booking" value="1">
                <input type="hidden" name="fixed_event_id" id="modalEventId">
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 20px;">
                    <div class="form-group">
                        <label>Preferred Date</label>
                        <div class="input-wrapper"><input type="date" name="date" id="modalDate" required></div>
                    </div>
                    <div class="form-group">
                        <label>Preferred Time</label>
                        <div class="input-wrapper"><input type="time" name="time" id="modalTime" required></div>
                    </div>
                </div>

                <div class="form-group" style="margin-bottom: 24px;">
                    <label>Additional Notes</label>
                    <textarea name="remarks" id="modalRemarks" style="width: 100%; padding: 12px; border: none; background: #f3f4f6; border-radius: 8px; font-size: 0.85rem; height: 80px;" placeholder="Any specific requirements for this session?"></textarea>
                </div>

                <button type="submit" class="btn-primary">Submit Booking Request</button>
            </form>
        </div>
    </div>

</main>

<script>
function openBookingModal(event, booking = null) {
    document.getElementById('modalTitle').textContent = 'Book: ' + event.title;
    document.getElementById('modalEventId').value = event.id;
    
    if (booking) {
        if (booking.booked_date) {
            const dt = new Date(booking.booked_date);
            document.getElementById('modalDate').value = dt.toISOString().split('T')[0];
            document.getElementById('modalTime').value = dt.toTimeString().split(' ')[0].substring(0,5);
        }
        document.getElementById('modalRemarks').value = booking.admin_remarks || '';
    } else {
        document.getElementById('modalDate').value = '';
        document.getElementById('modalTime').value = '';
        document.getElementById('modalRemarks').value = '';
    }
    
    document.getElementById('bookingModal').style.display = 'flex';
}
</script>

<?php include '../includes/footer.php'; ?>
