<?php
// admin/fixed_event_management.php
session_start();
if ($_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}
require_once '../config/db.php';

// Handle master event update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_master'])) {
    $stmt = $pdo->prepare("UPDATE fixed_event_masters SET title = ?, description = ? WHERE id = ?");
    $stmt->execute([$_POST['title'], $_POST['description'], $_POST['event_id']]);
    header("Location: fixed_event_management.php?updated=1");
    exit();
}

// Handle booking update (Confirmation/Reschedule/Completion)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_booking'])) {
    $booking_id = $_POST['booking_id'];
    $status = $_POST['status'];
    $date = $_POST['booked_date'] ? $_POST['booked_date'] . ' ' . ($_POST['booked_time'] ?: '00:00') . ':00' : null;
    $remarks = $_POST['admin_remarks'] ?? '';

    // If booking doesn't exist yet, we might need to create it (if admin is manually setting it)
    if (!$booking_id && isset($_POST['college_id']) && isset($_POST['fixed_event_id'])) {
        $stmt = $pdo->prepare("INSERT INTO fixed_event_bookings (fixed_event_id, college_id, booked_date, status, admin_remarks) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$_POST['fixed_event_id'], $_POST['college_id'], $date, $status, $remarks]);
    } else {
        $stmt = $pdo->prepare("UPDATE fixed_event_bookings SET status = ?, booked_date = ?, admin_remarks = ? WHERE id = ?");
        $stmt->execute([$status, $date, $remarks, $booking_id]);
    }
    header("Location: fixed_event_management.php?success=1");
    exit();
}

// Fetch Master Events
$master_events = $pdo->query("SELECT * FROM fixed_event_masters ORDER BY id ASC")->fetchAll();

// Fetch Colleges and their progress
$colleges = $pdo->query("SELECT id, college_name FROM colleges ORDER BY college_name ASC")->fetchAll();

// Matrix Data: Map [college_id][event_id] -> booking_info
$matrix_sql = "
    SELECT 
        c.id as college_id,
        fem.id as event_id,
        feb.id as booking_id,
        feb.status,
        feb.booked_date,
        feb.admin_remarks
    FROM colleges c
    CROSS JOIN fixed_event_masters fem
    LEFT JOIN fixed_event_bookings feb ON c.id = feb.college_id AND fem.id = feb.fixed_event_id
";
$matrix_raw = $pdo->query($matrix_sql)->fetchAll();
$matrix = [];
foreach ($matrix_raw as $row) {
    $matrix[$row['college_id']][$row['event_id']] = $row;
}

$page_title = "Fixed Events Management";
include '../includes/header.php';
include '../includes/sidebar.php';
?>

<main class="main-content">
    <?php include '../includes/topbar.php'; ?>

    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 2rem;">
        <div>
            <h1 style="font-size: 2.25rem; font-weight: 800; color: #1e293b;">Fixed Events Management</h1>
            <p style="color: #64748b; font-size: 1.1rem; margin-top: 8px;">Track and manage mandatory institutional milestones for all partner colleges.</p>
        </div>
        <button onclick="document.getElementById('mastersModal').style.display='flex'" class="btn-primary" style="width: auto; padding: 12px 24px; border-radius: 10px; display: flex; align-items: center; gap: 10px;">
            <i data-lucide="settings" style="width: 20px;"></i> Master Config
        </button>
    </div>

    <!-- Stats -->
    <div style="display: grid; grid-template-columns: repeat(<?php echo count($master_events); ?>, 1fr); gap: 12px; margin-bottom: 2rem;">
        <?php foreach($master_events as $idx => $me): 
            $completed = 0;
            foreach($matrix as $col) {
                if(isset($col[$me['id']]) && $col[$me['id']]['status'] === 'Completed') $completed++;
            }
            $pct = count($colleges) > 0 ? ($completed / count($colleges)) * 100 : 0;
        ?>
        <div class="card" style="padding: 16px; border-top: 4px solid <?php echo $pct == 100 ? '#10b981' : '#3b82f6'; ?>;">
            <p style="font-size: 0.65rem; color: #64748b; font-weight: 800; text-transform: uppercase; margin-bottom: 4px;">Step <?php echo $idx + 1; ?></p>
            <p style="font-size: 0.8rem; font-weight: 700; color: #1e293b; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;"><?php echo htmlspecialchars($me['title']); ?></p>
            <div style="margin-top: 12px; display: flex; align-items: baseline; gap: 4px;">
                <span style="font-size: 1.5rem; font-weight: 800;"><?php echo $completed; ?></span>
                <span style="font-size: 0.75rem; color: #94a3b8; font-weight: 600;">/ <?php echo count($colleges); ?></span>
            </div>
            <div style="width: 100%; height: 6px; background: #f1f5f9; border-radius: 3px; margin-top: 8px; overflow: hidden;">
                <div style="width: <?php echo $pct; ?>%; height: 100%; background: <?php echo $pct == 100 ? '#10b981' : '#3b82f6'; ?>;"></div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Matrix View -->
    <div class="card" style="overflow-x: auto; padding: 0;">
        <table style="width: 100%; border-collapse: collapse; min-width: 1000px;">
            <thead>
                <tr style="background: #f8fafc; border-bottom: 2px solid var(--border-color);">
                    <th style="padding: 16px 24px; text-align: left; font-size: 0.75rem; font-weight: 800; color: #64748b; text-transform: uppercase; letter-spacing: 0.05em; border-right: 1px solid var(--border-color);">College / Institution</th>
                    <?php foreach($master_events as $idx => $me): ?>
                        <th style="padding: 16px; text-align: center; font-size: 0.7rem; font-weight: 800; color: #64748b; text-transform: uppercase;">
                            Event <?php echo $idx + 1; ?>
                        </th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach($colleges as $c): ?>
                <tr style="border-bottom: 1px solid var(--border-color);">
                    <td style="padding: 16px 24px; border-right: 1px solid var(--border-color);">
                        <p style="font-weight: 700; color: #1e293b;"><?php echo htmlspecialchars($c['college_name']); ?></p>
                    </td>
                    <?php foreach($master_events as $me): 
                        $b = $matrix[$c['id']][$me['id']] ?? null;
                        $status = $b ? $b['status'] : 'Pending';
                        $color = match($status) {
                            'Completed' => '#10b981',
                            'Confirmed' => '#3b82f6',
                            'Requested' => '#f59e0b',
                            'Rejected' => '#ef4444',
                            default => '#94a3b8'
                        };
                    ?>
                    <td style="padding: 12px; text-align: center;">
                        <button onclick='openBookingModal(<?php echo json_encode($c); ?>, <?php echo json_encode($me); ?>, <?php echo json_encode($b); ?>)' 
                                style="border: none; background: <?php echo $color; ?>15; color: <?php echo $color; ?>; padding: 6px 12px; border-radius: 8px; font-size: 0.75rem; font-weight: 700; cursor: pointer; transition: all 0.2s; min-width: 90px;"
                                onmouseover="this.style.background='<?php echo $color; ?>25'"
                                onmouseout="this.style.background='<?php echo $color; ?>15'">
                            <?php echo $status; ?>
                            <?php if ($b && $b['booked_date']): ?>
                                <div style="font-size: 0.65rem; opacity: 0.8; font-weight: 500;"><?php echo date('d M', strtotime($b['booked_date'])); ?></div>
                            <?php endif; ?>
                        </button>
                    </td>
                    <?php endforeach; ?>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Master Config Modal -->
    <div id="mastersModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; align-items: center; justify-content: center;">
        <div class="card animate-fade-in" style="width: 100%; max-width: 600px; padding: 32px; background: white; border-radius: 16px; max-height: 90vh; overflow-y: auto;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
                <h3 style="font-size: 1.25rem; font-weight: 800; color: #1e293b;">Fixed Event Definitions</h3>
                <button onclick="document.getElementById('mastersModal').style.display='none'" style="background: none; border: none; cursor: pointer; color: #94a3b8;"><i data-lucide="x"></i></button>
            </div>
            <div style="display: flex; flex-direction: column; gap: 20px;">
                <?php foreach($master_events as $me): ?>
                <form action="fixed_event_management.php" method="POST" style="padding: 20px; background: #f8fafc; border-radius: 12px; border: 1px solid #e2e8f0;">
                    <input type="hidden" name="update_master" value="1">
                    <input type="hidden" name="event_id" value="<?php echo $me['id']; ?>">
                    <div class="form-group" style="margin-bottom: 12px;">
                        <label style="font-size: 0.7rem;">Event Title</label>
                        <div class="input-wrapper"><input type="text" name="title" value="<?php echo htmlspecialchars($me['title']); ?>" required></div>
                    </div>
                    <div class="form-group" style="margin-bottom: 12px;">
                        <label style="font-size: 0.7rem;">Description</label>
                        <textarea name="description" style="width: 100%; padding: 12px; border: none; background: white; border-radius: 8px; font-size: 0.85rem; height: 60px;"><?php echo htmlspecialchars($me['description']); ?></textarea>
                    </div>
                    <button type="submit" class="btn-primary" style="padding: 8px 16px; font-size: 0.8rem; width: auto;">Update Definition</button>
                </form>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Booking Edit Modal -->
    <div id="bookingModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; align-items: center; justify-content: center;">
        <div class="card animate-fade-in" style="width: 100%; max-width: 500px; padding: 32px; background: white; border-radius: 16px;">
            <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 24px;">
                <div>
                    <h3 id="modalCollegeName" style="font-size: 1.25rem; font-weight: 800; color: #1e293b;">College Name</h3>
                    <p id="modalEventTitle" style="color: #64748b; font-weight: 600; font-size: 0.9rem;">Event Name</p>
                </div>
                <button onclick="document.getElementById('bookingModal').style.display='none'" style="background: none; border: none; cursor: pointer; color: #94a3b8;"><i data-lucide="x"></i></button>
            </div>

            <form action="fixed_event_management.php" method="POST">
                <input type="hidden" name="update_booking" value="1">
                <input type="hidden" name="booking_id" id="modalBookingId">
                <input type="hidden" name="college_id" id="modalCollegeId">
                <input type="hidden" name="fixed_event_id" id="modalFixedEventId">

                <div class="form-group" style="margin-bottom: 20px;">
                    <label>Participation Status</label>
                    <div class="input-wrapper">
                        <select name="status" id="modalStatus" style="width: 100%; padding: 12px; border: none; background: #f3f4f6; border-radius: 8px; font-weight: 700;">
                            <option value="Pending">Pending</option>
                            <option value="Requested">Requested</option>
                            <option value="Confirmed">Confirmed</option>
                            <option value="Completed">Completed</option>
                            <option value="Rejected">Rejected</option>
                        </select>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 20px;">
                    <div class="form-group">
                        <label>Date</label>
                        <div class="input-wrapper"><input type="date" name="booked_date" id="modalDate"></div>
                    </div>
                    <div class="form-group">
                        <label>Time</label>
                        <div class="input-wrapper"><input type="time" name="booked_time" id="modalTime"></div>
                    </div>
                </div>

                <div class="form-group" style="margin-bottom: 24px;">
                    <label>Admin Remarks</label>
                    <textarea name="admin_remarks" id="modalRemarks" style="width: 100%; padding: 12px; border: none; background: #f3f4f6; border-radius: 8px; font-size: 0.85rem; height: 80px;" placeholder="Reschedule reason or completion notes..."></textarea>
                </div>

                <div style="display: flex; gap: 12px;">
                    <button type="button" onclick="document.getElementById('bookingModal').style.display='none'" class="btn-secondary" style="background: #f1f5f9; color: #475569;">Cancel</button>
                    <button type="submit" class="btn-primary">Save Changes</button>
                </div>
            </form>
        </div>
    </div>

</main>

<script>
function openBookingModal(college, event, booking) {
    document.getElementById('modalCollegeName').textContent = college.college_name;
    document.getElementById('modalEventTitle').textContent = event.title;
    document.getElementById('modalCollegeId').value = college.id;
    document.getElementById('modalFixedEventId').value = event.id;
    
    if (booking) {
        document.getElementById('modalBookingId').value = booking.booking_id;
        document.getElementById('modalStatus').value = booking.status;
        document.getElementById('modalRemarks').value = booking.admin_remarks || '';
        if (booking.booked_date) {
            const dt = new Date(booking.booked_date);
            document.getElementById('modalDate').value = dt.toISOString().split('T')[0];
            document.getElementById('modalTime').value = dt.toTimeString().split(' ')[0].substring(0,5);
        } else {
            document.getElementById('modalDate').value = '';
            document.getElementById('modalTime').value = '';
        }
    } else {
        document.getElementById('modalBookingId').value = '';
        document.getElementById('modalStatus').value = 'Pending';
        document.getElementById('modalRemarks').value = '';
        document.getElementById('modalDate').value = '';
        document.getElementById('modalTime').value = '';
    }
    
    document.getElementById('bookingModal').style.display = 'flex';
}
</script>

<?php include '../includes/footer.php'; ?>
