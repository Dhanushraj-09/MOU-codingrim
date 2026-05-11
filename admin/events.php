<?php
// admin/events.php
session_start();
if ($_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}
require_once '../config/db.php';

// Handle Event Booking via POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['book_event'])) {
    $title = $_POST['event_title'];
    $college_id = $_POST['college_id'];
    $date = $_POST['event_date'];
    $time = $_POST['event_time'];
    $description = $_POST['description'] ?? '';
    $created_by = $_SESSION['user_id'];
    $datetime = $date . ' ' . $time . ':00';
    $stmt = $pdo->prepare("INSERT INTO events (college_id, title, description, event_date, status, created_by) VALUES (?, ?, ?, ?, 'Pending', ?)");
    $stmt->execute([$college_id, $title, $description, $datetime, $created_by]);
    header("Location: events.php?success=1");
    exit();
}

// Handle Status Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $event_id = $_POST['event_id'];
    $new_status = $_POST['new_status'];
    $allowed = ['Pending', 'Confirmed', 'Rejected', 'Completed', 'Cancelled'];
    if (in_array($new_status, $allowed)) {
        $stmt = $pdo->prepare("UPDATE events SET status = ? WHERE id = ?");
        $stmt->execute([$new_status, $event_id]);
    }
    header("Location: events.php?updated=1");
    exit();
}

// Handle Event Delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_event'])) {
    $event_id = $_POST['event_id'];
    $stmt = $pdo->prepare("DELETE FROM events WHERE id = ?");
    $stmt->execute([$event_id]);
    header("Location: events.php?deleted=1");
    exit();
}

// Fetch all events with college names
$stmt = $pdo->query("SELECT e.*, c.college_name FROM events e JOIN colleges c ON e.college_id = c.id ORDER BY e.event_date DESC");
$events_list = $stmt->fetchAll();

$calendar_events = [];
foreach ($events_list as $e) {
    if ($e['status'] === 'Cancelled' || $e['status'] === 'Rejected') continue;
    $color = '#f59e0b'; // Pending - amber
    if ($e['status'] === 'Confirmed' || $e['status'] === 'Scheduled') $color = '#10b981';
    if ($e['status'] === 'Completed') $color = '#6366f1';
    $calendar_events[] = [
        'title' => $e['title'] . " (" . $e['college_name'] . ")",
        'start' => str_replace(' ', 'T', $e['event_date']),
        'color' => $color
    ];
}

// Stats
$total_events = count($events_list);
$pending_count = count(array_filter($events_list, fn($e) => $e['status'] === 'Pending'));
$confirmed_count = count(array_filter($events_list, fn($e) => $e['status'] === 'Confirmed'));
$rejected_count = count(array_filter($events_list, fn($e) => $e['status'] === 'Rejected'));

$page_title = "Event Calendar";
include '../includes/header.php';
include '../includes/sidebar.php';
?>

<main class="main-content">
    <?php include '../includes/topbar.php'; ?>

    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 2rem;">
        <div>
            <h1 style="font-size: 2.25rem; font-weight: 800; color: #1e293b;">Event Calendar</h1>
            <p style="color: #64748b; font-size: 1.1rem; margin-top: 8px;">Monitor and coordinate all institutional meetings and partnership reviews.</p>
        </div>
        <button onclick="document.getElementById('bookingModal').style.display='flex'" class="btn-primary" style="width: auto; padding: 12px 24px; border-radius: 10px; display: flex; align-items: center; gap: 10px;">
            <i data-lucide="calendar-plus" style="width: 20px;"></i> Book New Event
        </button>
    </div>

    <!-- Status Summary Cards -->
    <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 2rem;">
        <div class="card" style="padding: 20px; border-left: 4px solid #3b82f6;">
            <p style="font-size: 0.75rem; color: #64748b; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em;">Total Events</p>
            <p style="font-size: 1.75rem; font-weight: 800; color: #1e293b; margin-top: 4px;"><?php echo $total_events; ?></p>
        </div>
        <div class="card" style="padding: 20px; border-left: 4px solid #f59e0b;">
            <p style="font-size: 0.75rem; color: #64748b; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em;">Pending</p>
            <p style="font-size: 1.75rem; font-weight: 800; color: #f59e0b; margin-top: 4px;"><?php echo $pending_count; ?></p>
        </div>
        <div class="card" style="padding: 20px; border-left: 4px solid #10b981;">
            <p style="font-size: 0.75rem; color: #64748b; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em;">Confirmed</p>
            <p style="font-size: 1.75rem; font-weight: 800; color: #10b981; margin-top: 4px;"><?php echo $confirmed_count; ?></p>
        </div>
        <div class="card" style="padding: 20px; border-left: 4px solid #ef4444;">
            <p style="font-size: 0.75rem; color: #64748b; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em;">Rejected</p>
            <p style="font-size: 1.75rem; font-weight: 800; color: #ef4444; margin-top: 4px;"><?php echo $rejected_count; ?></p>
        </div>
    </div>

    <!-- Tab Navigation -->
    <div style="display: flex; gap: 4px; margin-bottom: 24px; background: #f1f5f9; padding: 4px; border-radius: 12px; width: fit-content;">
        <button class="tab-btn active" onclick="switchTab('calendar')" id="tab-calendar" style="padding: 10px 20px; border-radius: 8px; border: none; font-weight: 700; font-size: 0.85rem; cursor: pointer; transition: all 0.2s; background: white; color: #1e293b; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
            <i data-lucide="calendar" style="width: 16px; height: 16px; display: inline; vertical-align: -3px; margin-right: 6px;"></i>Calendar View
        </button>
        <button class="tab-btn" onclick="switchTab('list')" id="tab-list" style="padding: 10px 20px; border-radius: 8px; border: none; font-weight: 700; font-size: 0.85rem; cursor: pointer; transition: all 0.2s; background: transparent; color: #64748b;">
            <i data-lucide="list" style="width: 16px; height: 16px; display: inline; vertical-align: -3px; margin-right: 6px;"></i>Manage Events
        </button>
    </div>

    <!-- Calendar View -->
    <div id="view-calendar" style="display: grid; grid-template-columns: 3fr 1fr; gap: 24px;">
        <div class="card" style="padding: 32px;">
            <div id="calendar"></div>
        </div>
        <div style="display: flex; flex-direction: column; gap: 24px;">
            <div class="card" style="padding: 24px;">
                <h3 style="font-size: 1rem; font-weight: 800; color: #1e293b; margin-bottom: 20px;">Upcoming Today</h3>
                <div style="display: flex; flex-direction: column; gap: 16px;">
                    <?php 
                    $today_count = 0;
                    $today = date('Y-m-d');
                    foreach($events_list as $e): 
                        if (date('Y-m-d', strtotime($e['event_date'])) === $today && $e['status'] !== 'Rejected' && $e['status'] !== 'Cancelled'):
                            $today_count++;
                    ?>
                    <div style="border-left: 3px solid <?php echo $e['status'] === 'Confirmed' ? '#10b981' : '#f59e0b'; ?>; padding-left: 12px;">
                        <p style="font-size: 0.85rem; font-weight: 700; color: #1e293b;"><?php echo htmlspecialchars($e['title']); ?></p>
                        <p style="font-size: 0.75rem; color: #64748b; margin-top: 2px;"><?php echo htmlspecialchars($e['college_name']); ?></p>
                        <div style="display: flex; align-items: center; gap: 8px; margin-top: 4px;">
                            <p style="font-size: 0.7rem; color: #2563eb; font-weight: 700;"><?php echo date('H:i', strtotime($e['event_date'])); ?></p>
                            <?php echo getStatusBadge($e['status']); ?>
                        </div>
                    </div>
                    <?php 
                        endif;
                    endforeach; 
                    if ($today_count === 0) echo "<p style='color:#94a3b8; font-size:0.8rem;'>No events scheduled today.</p>";
                    ?>
                </div>
            </div>

            <div class="card" style="padding: 24px; background: #f8fafc; border: 1px dashed var(--border-color);">
                <h3 style="font-size: 0.9rem; font-weight: 800; color: #1e293b; margin-bottom: 12px;">Event Stats</h3>
                <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                    <span style="font-size: 0.8rem; color: #64748b;">Total Events</span>
                    <span style="font-size: 0.8rem; font-weight: 700;"><?php echo $total_events; ?></span>
                </div>
                <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                    <span style="font-size: 0.8rem; color: #64748b;">Pending</span>
                    <span style="font-size: 0.8rem; font-weight: 700; color: #f59e0b;"><?php echo $pending_count; ?></span>
                </div>
                <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                    <span style="font-size: 0.8rem; color: #64748b;">Confirmed</span>
                    <span style="font-size: 0.8rem; font-weight: 700; color: #10b981;"><?php echo $confirmed_count; ?></span>
                </div>
                <div style="display: flex; justify-content: space-between;">
                    <span style="font-size: 0.8rem; color: #64748b;">Rejected</span>
                    <span style="font-size: 0.8rem; font-weight: 700; color: #ef4444;"><?php echo $rejected_count; ?></span>
                </div>
            </div>

            <!-- Legend -->
            <div class="card" style="padding: 20px;">
                <h3 style="font-size: 0.9rem; font-weight: 800; color: #1e293b; margin-bottom: 12px;">Calendar Legend</h3>
                <div style="display: flex; flex-direction: column; gap: 8px;">
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <div style="width: 12px; height: 12px; border-radius: 3px; background: #f59e0b;"></div>
                        <span style="font-size: 0.8rem; color: #64748b;">Pending</span>
                    </div>
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <div style="width: 12px; height: 12px; border-radius: 3px; background: #10b981;"></div>
                        <span style="font-size: 0.8rem; color: #64748b;">Confirmed</span>
                    </div>
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <div style="width: 12px; height: 12px; border-radius: 3px; background: #6366f1;"></div>
                        <span style="font-size: 0.8rem; color: #64748b;">Completed</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- List/Manage View -->
    <div id="view-list" style="display: none;">
        <!-- Filter Buttons -->
        <div style="display: flex; gap: 8px; margin-bottom: 20px;">
            <button class="filter-btn active" onclick="filterByStatus('all')" data-filter="all" style="padding: 8px 16px; border-radius: 8px; border: 1px solid var(--border-color); font-weight: 600; font-size: 0.8rem; cursor: pointer; background: #1e293b; color: white;">All</button>
            <button class="filter-btn" onclick="filterByStatus('Pending')" data-filter="Pending" style="padding: 8px 16px; border-radius: 8px; border: 1px solid var(--border-color); font-weight: 600; font-size: 0.8rem; cursor: pointer; background: white; color: #64748b;">Pending</button>
            <button class="filter-btn" onclick="filterByStatus('Confirmed')" data-filter="Confirmed" style="padding: 8px 16px; border-radius: 8px; border: 1px solid var(--border-color); font-weight: 600; font-size: 0.8rem; cursor: pointer; background: white; color: #64748b;">Confirmed</button>
            <button class="filter-btn" onclick="filterByStatus('Rejected')" data-filter="Rejected" style="padding: 8px 16px; border-radius: 8px; border: 1px solid var(--border-color); font-weight: 600; font-size: 0.8rem; cursor: pointer; background: white; color: #64748b;">Rejected</button>
            <button class="filter-btn" onclick="filterByStatus('Completed')" data-filter="Completed" style="padding: 8px 16px; border-radius: 8px; border: 1px solid var(--border-color); font-weight: 600; font-size: 0.8rem; cursor: pointer; background: white; color: #64748b;">Completed</button>
        </div>

        <div class="card" style="overflow: hidden;">
            <table style="width: 100%; border-collapse: collapse; font-size: 0.85rem;" id="eventsTable">
                <thead>
                    <tr style="background: #f8fafc; border-bottom: 2px solid var(--border-color);">
                        <th style="padding: 14px 20px; text-align: left; font-weight: 700; color: #64748b; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em;">Event</th>
                        <th style="padding: 14px 20px; text-align: left; font-weight: 700; color: #64748b; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em;">Institution</th>
                        <th style="padding: 14px 20px; text-align: left; font-weight: 700; color: #64748b; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em;">Date & Time</th>
                        <th style="padding: 14px 20px; text-align: center; font-weight: 700; color: #64748b; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em;">Status</th>
                        <th style="padding: 14px 20px; text-align: center; font-weight: 700; color: #64748b; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($events_list)): ?>
                    <tr><td colspan="5" style="padding: 40px; text-align: center; color: #94a3b8;">No events found.</td></tr>
                    <?php else: ?>
                    <?php foreach($events_list as $e): ?>
                    <tr class="event-row" data-status="<?php echo $e['status']; ?>" style="border-bottom: 1px solid var(--border-color); transition: background 0.15s;">
                        <td style="padding: 16px 20px;">
                            <p style="font-weight: 700; color: #1e293b;"><?php echo htmlspecialchars($e['title']); ?></p>
                            <?php if ($e['description']): ?>
                            <p style="font-size: 0.75rem; color: #94a3b8; margin-top: 4px;"><?php echo htmlspecialchars(substr($e['description'], 0, 60)); ?></p>
                            <?php endif; ?>
                        </td>
                        <td style="padding: 16px 20px; color: #475569; font-weight: 500;"><?php echo htmlspecialchars($e['college_name']); ?></td>
                        <td style="padding: 16px 20px;">
                            <p style="font-weight: 600; color: #1e293b;"><?php echo date('d M Y', strtotime($e['event_date'])); ?></p>
                            <p style="font-size: 0.75rem; color: #64748b; margin-top: 2px;"><?php echo date('h:i A', strtotime($e['event_date'])); ?></p>
                        </td>
                        <td style="padding: 16px 20px; text-align: center;">
                            <?php echo getStatusBadge($e['status']); ?>
                        </td>
                        <td style="padding: 16px 20px; text-align: center;">
                            <div style="display: flex; align-items: center; justify-content: center; gap: 6px;">
                                <?php if ($e['status'] === 'Pending'): ?>
                                <!-- Confirm Button -->
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="update_status" value="1">
                                    <input type="hidden" name="event_id" value="<?php echo $e['id']; ?>">
                                    <input type="hidden" name="new_status" value="Confirmed">
                                    <button type="submit" title="Confirm" style="width: 34px; height: 34px; border-radius: 8px; border: none; cursor: pointer; display: flex; align-items: center; justify-content: center; background: #ecfdf5; color: #10b981; transition: all 0.2s;" onmouseover="this.style.background='#10b981'; this.style.color='white';" onmouseout="this.style.background='#ecfdf5'; this.style.color='#10b981';">
                                        <i data-lucide="check" style="width: 16px; height: 16px;"></i>
                                    </button>
                                </form>
                                <!-- Reject Button -->
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="update_status" value="1">
                                    <input type="hidden" name="event_id" value="<?php echo $e['id']; ?>">
                                    <input type="hidden" name="new_status" value="Rejected">
                                    <button type="submit" title="Reject" style="width: 34px; height: 34px; border-radius: 8px; border: none; cursor: pointer; display: flex; align-items: center; justify-content: center; background: #fef2f2; color: #ef4444; transition: all 0.2s;" onmouseover="this.style.background='#ef4444'; this.style.color='white';" onmouseout="this.style.background='#fef2f2'; this.style.color='#ef4444';">
                                        <i data-lucide="x" style="width: 16px; height: 16px;"></i>
                                    </button>
                                </form>
                                <?php elseif ($e['status'] === 'Confirmed'): ?>
                                <!-- Mark Completed -->
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="update_status" value="1">
                                    <input type="hidden" name="event_id" value="<?php echo $e['id']; ?>">
                                    <input type="hidden" name="new_status" value="Completed">
                                    <button type="submit" title="Mark Completed" style="width: 34px; height: 34px; border-radius: 8px; border: none; cursor: pointer; display: flex; align-items: center; justify-content: center; background: #eef2ff; color: #6366f1; transition: all 0.2s;" onmouseover="this.style.background='#6366f1'; this.style.color='white';" onmouseout="this.style.background='#eef2ff'; this.style.color='#6366f1';">
                                        <i data-lucide="check-circle" style="width: 16px; height: 16px;"></i>
                                    </button>
                                </form>
                                <!-- Revert to Pending -->
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="update_status" value="1">
                                    <input type="hidden" name="event_id" value="<?php echo $e['id']; ?>">
                                    <input type="hidden" name="new_status" value="Pending">
                                    <button type="submit" title="Revert to Pending" style="width: 34px; height: 34px; border-radius: 8px; border: none; cursor: pointer; display: flex; align-items: center; justify-content: center; background: #fffbeb; color: #f59e0b; transition: all 0.2s;" onmouseover="this.style.background='#f59e0b'; this.style.color='white';" onmouseout="this.style.background='#fffbeb'; this.style.color='#f59e0b';">
                                        <i data-lucide="undo-2" style="width: 16px; height: 16px;"></i>
                                    </button>
                                </form>
                                <?php elseif ($e['status'] === 'Rejected'): ?>
                                <!-- Revert to Pending -->
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="update_status" value="1">
                                    <input type="hidden" name="event_id" value="<?php echo $e['id']; ?>">
                                    <input type="hidden" name="new_status" value="Pending">
                                    <button type="submit" title="Revert to Pending" style="width: 34px; height: 34px; border-radius: 8px; border: none; cursor: pointer; display: flex; align-items: center; justify-content: center; background: #fffbeb; color: #f59e0b; transition: all 0.2s;" onmouseover="this.style.background='#f59e0b'; this.style.color='white';" onmouseout="this.style.background='#fffbeb'; this.style.color='#f59e0b';">
                                        <i data-lucide="undo-2" style="width: 16px; height: 16px;"></i>
                                    </button>
                                </form>
                                <?php endif; ?>
                                <!-- Delete Button (always shown) -->
                                <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this event?');">
                                    <input type="hidden" name="delete_event" value="1">
                                    <input type="hidden" name="event_id" value="<?php echo $e['id']; ?>">
                                    <button type="submit" title="Delete" style="width: 34px; height: 34px; border-radius: 8px; border: none; cursor: pointer; display: flex; align-items: center; justify-content: center; background: #fef2f2; color: #ef4444; transition: all 0.2s;" onmouseover="this.style.background='#ef4444'; this.style.color='white';" onmouseout="this.style.background='#fef2f2'; this.style.color='#ef4444';">
                                        <i data-lucide="trash-2" style="width: 16px; height: 16px;"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Booking Modal -->
    <div id="bookingModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; align-items: center; justify-content: center;">
        <div class="card animate-fade-in" style="width: 100%; max-width: 480px; padding: 32px; background: white; border-radius: 16px; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.1); position: relative;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
                <h3 style="font-size: 1.25rem; font-weight: 800; color: #1e293b;">Event Booking</h3>
                <button onclick="document.getElementById('bookingModal').style.display='none'" style="background: none; border: none; cursor: pointer; color: #94a3b8;"><i data-lucide="x"></i></button>
            </div>
            <form action="events.php" method="POST">
                <input type="hidden" name="book_event" value="1">
                <div class="form-group">
                    <label>Event Title</label>
                    <div class="input-wrapper"><input type="text" name="event_title" placeholder="e.g. Annual Audit" required></div>
                </div>
                <div class="form-group">
                    <label>Partner Institution</label>
                    <div class="input-wrapper">
                        <select name="college_id" required style="width: 100%; padding: 12px; border: none; background: #f3f4f6; border-radius: 8px; font-weight: 600;">
                            <?php 
                            $colls = $pdo->query("SELECT id, college_name FROM colleges")->fetchAll();
                            foreach($colls as $c): ?>
                                <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['college_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 16px;">
                    <div class="form-group">
                        <label>Date</label>
                        <div class="input-wrapper"><input type="date" name="event_date" id="modal_date" required></div>
                    </div>
                    <div class="form-group">
                        <label>Time</label>
                        <div class="input-wrapper"><input type="time" name="event_time" required></div>
                    </div>
                </div>
                <div class="form-group">
                    <label>Short Description</label>
                    <div class="input-wrapper"><textarea name="description" placeholder="..." style="width: 100%; padding: 12px; border: none; background: #f3f4f6; border-radius: 8px; font-weight: 500; height: 80px;"></textarea></div>
                </div>
                <button type="submit" class="btn-primary" style="margin-top: 20px;">Confirm & Book Slot</button>
            </form>
        </div>
    </div>

    <!-- Success Toast -->
    <?php if (isset($_GET['success']) || isset($_GET['updated']) || isset($_GET['deleted'])): ?>
    <div id="toast" style="position: fixed; bottom: 30px; right: 30px; background: #10b981; color: white; padding: 14px 24px; border-radius: 10px; font-weight: 700; font-size: 0.85rem; box-shadow: 0 10px 25px rgba(16,185,129,0.3); z-index: 9999; animation: slideUp 0.3s ease-out;">
        <?php 
        if (isset($_GET['success'])) echo '✓ Event booked successfully!';
        elseif (isset($_GET['updated'])) echo '✓ Event status updated!';
        elseif (isset($_GET['deleted'])) echo '✓ Event deleted!';
        ?>
    </div>
    <script>setTimeout(() => document.getElementById('toast')?.remove(), 3000);</script>
    <?php endif; ?>
</main>

<style>
    @keyframes slideUp {
        from { transform: translateY(20px); opacity: 0; }
        to { transform: translateY(0); opacity: 1; }
    }
    .event-row:hover { background: #f8fafc; }
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var calendarEl = document.getElementById('calendar');
    var calendar = new FullCalendar.Calendar(calendarEl, {
        initialView: 'dayGridMonth',
        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: 'dayGridMonth,timeGridWeek,timeGridDay'
        },
        selectable: true,
        dateClick: function(info) {
            document.getElementById('bookingModal').style.display = 'flex';
            document.getElementById('modal_date').value = info.dateStr;
        },
        events: <?php echo json_encode($calendar_events); ?>,
        height: 'auto',
        eventDisplay: 'block'
    });
    calendar.render();
});

function switchTab(tab) {
    document.getElementById('view-calendar').style.display = tab === 'calendar' ? 'grid' : 'none';
    document.getElementById('view-list').style.display = tab === 'list' ? 'block' : 'none';
    
    document.getElementById('tab-calendar').style.background = tab === 'calendar' ? 'white' : 'transparent';
    document.getElementById('tab-calendar').style.color = tab === 'calendar' ? '#1e293b' : '#64748b';
    document.getElementById('tab-calendar').style.boxShadow = tab === 'calendar' ? '0 1px 3px rgba(0,0,0,0.1)' : 'none';
    
    document.getElementById('tab-list').style.background = tab === 'list' ? 'white' : 'transparent';
    document.getElementById('tab-list').style.color = tab === 'list' ? '#1e293b' : '#64748b';
    document.getElementById('tab-list').style.boxShadow = tab === 'list' ? '0 1px 3px rgba(0,0,0,0.1)' : 'none';
    
    // Re-render lucide icons for newly visible elements
    if (typeof lucide !== 'undefined') lucide.createIcons();
}

function filterByStatus(status) {
    document.querySelectorAll('.filter-btn').forEach(btn => {
        const isActive = btn.getAttribute('data-filter') === status;
        btn.style.background = isActive ? '#1e293b' : 'white';
        btn.style.color = isActive ? 'white' : '#64748b';
    });
    
    document.querySelectorAll('.event-row').forEach(row => {
        row.style.display = (status === 'all' || row.getAttribute('data-status') === status) ? '' : 'none';
    });
}

function filterEvents() {
    const query = document.getElementById('eventSearch').value.toLowerCase();
    document.querySelectorAll('.event-row').forEach(row => {
        row.style.display = row.textContent.toLowerCase().includes(query) ? '' : 'none';
    });
}
</script>

<?php 
function getStatusBadge($status) {
    $colors = [
        'Pending'   => ['bg' => '#fffbeb', 'text' => '#f59e0b', 'dot' => '#f59e0b'],
        'Confirmed' => ['bg' => '#ecfdf5', 'text' => '#10b981', 'dot' => '#10b981'],
        'Rejected'  => ['bg' => '#fef2f2', 'text' => '#ef4444', 'dot' => '#ef4444'],
        'Scheduled' => ['bg' => '#eff6ff', 'text' => '#3b82f6', 'dot' => '#3b82f6'],
        'Completed' => ['bg' => '#eef2ff', 'text' => '#6366f1', 'dot' => '#6366f1'],
        'Cancelled' => ['bg' => '#f1f5f9', 'text' => '#94a3b8', 'dot' => '#94a3b8'],
    ];
    $c = $colors[$status] ?? $colors['Pending'];
    return '<span style="display: inline-flex; align-items: center; gap: 6px; padding: 4px 12px; border-radius: 20px; background: '.$c['bg'].'; font-size: 0.75rem; font-weight: 700; color: '.$c['text'].';">
        <span style="width: 6px; height: 6px; border-radius: 50%; background: '.$c['dot'].';"></span>'.$status.'</span>';
}

include '../includes/footer.php'; 
?>
