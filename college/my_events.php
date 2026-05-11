<?php
// college/my_events.php
session_start();
if ($_SESSION['role'] !== 'college') {
    header("Location: ../auth/login.php");
    exit();
}
require_once '../config/db.php';

$college_id = $_SESSION['college_id'];
$user_id = $_SESSION['user_id'];

// Handle Booking Request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_appointment'])) {
    $title = $_POST['title'];
    $date = $_POST['date'];
    $time = $_POST['time'];
    $description = $_POST['description'] ?? '';
    
    $datetime = $date . ' ' . $time . ':00';
    
    $stmt = $pdo->prepare("INSERT INTO events (college_id, title, event_date, description, status, created_by) VALUES (?, ?, ?, ?, 'Pending', ?)");
    $stmt->execute([$college_id, $title, $datetime, $description, $user_id]);
    header("Location: my_events.php?success=1");
    exit();
}

// Fetch college's events (meeting requests)
$stmt = $pdo->prepare("SELECT * FROM events WHERE college_id = ? ORDER BY event_date ASC");
$stmt->execute([$college_id]);
$my_events = $stmt->fetchAll();

// Fetch ALL admin event listings (confirmed events visible to all users)
$stmt2 = $pdo->prepare("
    SELECT el.*, 
           (SELECT COUNT(*) FROM event_bookings eb WHERE eb.event_listing_id = el.id AND eb.college_id = ? AND eb.status = 'Booked') as is_booked
    FROM event_listings el 
    ORDER BY el.event_date ASC
");
$stmt2->execute([$college_id]);
$all_listings = $stmt2->fetchAll();

$calendar_events = [];

// Add meeting requests
foreach ($my_events as $e) {
    if ($e['status'] === 'Cancelled') continue;
    
    $color = '#2563eb';
    if ($e['status'] === 'Confirmed' || $e['status'] === 'Scheduled') $color = '#10b981';
    if ($e['status'] === 'Pending') $color = '#f59e0b';
    if ($e['status'] === 'Rejected' || $e['status'] === 'Cancelled') $color = '#ef4444';
    if ($e['status'] === 'Completed') $color = '#64748b';

    $calendar_events[] = [
        'id' => $e['id'],
        'title' => $e['title'],
        'start' => str_replace(' ', 'T', $e['event_date']),
        'description' => $e['description'],
        'status' => $e['status'],
        'agenda' => $e['agenda'],
        'color' => $color,
        'type' => 'request'
    ];
}

// Add ALL admin event listings
foreach ($all_listings as $b) {
    $is_booked = $b['is_booked'] > 0;
    $calendar_events[] = [
        'id' => 'listing_' . $b['id'],
        'title' => ($is_booked ? '🎟 ' : '📌 ') . $b['title'],
        'start' => str_replace(' ', 'T', $b['event_date']),
        'description' => $b['description'],
        'status' => $is_booked ? 'Booked' : 'Open',
        'agenda' => $b['agenda'],
        'color' => $is_booked ? '#0891b2' : '#7c3aed',
        'type' => 'listing',
        'location' => $b['location'] ?? '',
        'category' => $b['category'] ?? 'Other'
    ];
}

$page_title = "My Events";
include '../includes/header.php';
include '../includes/sidebar.php';
?>

<main class="main-content">
    <?php include '../includes/topbar.php'; ?>

    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 2.5rem;">
        <div>
            <h1 style="font-size: 2.25rem; font-weight: 800; color: #1e293b;">My Events</h1>
            <p style="color: #64748b; font-size: 1.1rem; margin-top: 8px;">View and request events or meetings with the system administrators.</p>
        </div>
        <button onclick="document.getElementById('bookingModal').style.display='flex'" class="btn-primary" style="width: auto; padding: 12px 24px; border-radius: 10px; display: flex; align-items: center; gap: 10px;">
            <i data-lucide="plus" style="width: 20px;"></i> Request Event
        </button>
    </div>

    <!-- Booking Modal -->
    <div id="bookingModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; align-items: center; justify-content: center;">
        <div class="card animate-fade-in" style="width: 100%; max-width: 480px; padding: 32px; background: white; border-radius: 16px; position: relative;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
                <h3 style="font-size: 1.25rem; font-weight: 800; color: #1e293b;">Request Event</h3>
                <button onclick="document.getElementById('bookingModal').style.display='none'" style="background: none; border: none; cursor: pointer; color: #94a3b8;"><i data-lucide="x"></i></button>
            </div>
            <form action="my_events.php" method="POST">
                <input type="hidden" name="request_appointment" value="1">
                <div class="form-group">
                    <label>Meeting Subject</label>
                    <div class="input-wrapper"><input type="text" name="title" placeholder="e.g. Partnership Extension Discussion" required></div>
                </div>
                <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 16px;">
                    <div class="form-group">
                        <label>Date</label>
                        <div class="input-wrapper"><input type="date" name="date" id="modal_date" required></div>
                    </div>
                    <div class="form-group">
                        <label>Preferred Time</label>
                        <div class="input-wrapper"><input type="time" name="time" required></div>
                    </div>
                </div>
                <div class="form-group">
                    <label>Notes</label>
                    <div class="input-wrapper"><textarea name="description" placeholder="Any specific topics to discuss?" style="width: 100%; padding: 12px; border: none; background: #f3f4f6; border-radius: 8px; font-weight: 500; height: 80px;"></textarea></div>
                </div>
                <button type="submit" class="btn-primary" style="margin-top: 20px;">Submit Request</button>
            </form>
        </div>
    </div>

    <!-- Event Details Modal -->
    <div id="detailsModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; align-items: center; justify-content: center;">
        <div class="card animate-fade-in" style="width: 100%; max-width: 600px; padding: 32px; background: white; border-radius: 16px; position: relative; max-height: 90vh; overflow-y: auto;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
                <h3 id="detail_title" style="font-size: 1.5rem; font-weight: 800; color: #1e293b;">Event Details</h3>
                <button onclick="document.getElementById('detailsModal').style.display='none'" style="background: none; border: none; cursor: pointer; color: #94a3b8;"><i data-lucide="x"></i></button>
            </div>
            
            <div style="display: flex; gap: 12px; margin-bottom: 24px;">
                <span id="detail_status" style="font-size: 0.75rem; padding: 4px 12px; border-radius: 99px; font-weight: 800; text-transform: uppercase;">PENDING</span>
                <span id="detail_datetime" style="font-size: 0.75rem; background: #f1f5f9; color: #475569; padding: 4px 12px; border-radius: 99px; font-weight: 700;"></span>
            </div>

            <div style="margin-bottom: 32px;">
                <h4 style="font-size: 0.85rem; font-weight: 800; color: #64748b; text-transform: uppercase; margin-bottom: 12px;">Description</h4>
                <p id="detail_description" style="color: #475569; font-size: 1rem; line-height: 1.6; background: #f8fafc; padding: 16px; border-radius: 12px; border: 1px solid #f1f5f9;">No description provided.</p>
            </div>

            <div id="agenda_section" style="display: none;">
                <h4 style="font-size: 0.85rem; font-weight: 800; color: #64748b; text-transform: uppercase; margin-bottom: 20px;">Event Agenda</h4>
                <div id="detail_agenda" style="display: flex; flex-direction: column; gap: 0;"></div>
            </div>
        </div>
    </div>

    <div style="display: grid; grid-template-columns: 3fr 1fr; gap: 24px;">
        <!-- Calendar -->
        <div class="card" style="padding: 32px;">
            <div id="calendar"></div>
        </div>

        <!-- Sidebar -->
        <div style="display: flex; flex-direction: column; gap: 24px;">
             <div class="card" style="padding: 24px;">
                <h3 style="font-size: 1rem; font-weight: 800; color: #1e293b; margin-bottom: 20px;">Upcoming Events</h3>
                <div style="display: flex; flex-direction: column; gap: 16px;">
                    <?php 
                    $today_count = 0;
                    $today = date('Y-m-d');
                    foreach($my_events as $e): 
                        if (date('Y-m-d', strtotime($e['event_date'])) >= $today && $e['status'] !== 'Cancelled'):
                            $today_count++;
                    ?>
                    <div style="border-left: 3px solid #2563eb; padding-left: 12px;">
                        <p style="font-size: 0.85rem; font-weight: 700; color: #1e293b;"><?php echo htmlspecialchars($e['title']); ?></p>
                        <p style="font-size: 0.75rem; color: #64748b; margin-top: 2px;"><?php echo date('M d, Y | H:i', strtotime($e['event_date'])); ?></p>
                        <span style="font-size: 0.65rem; background: #eff6ff; color: #2563eb; padding: 2px 6px; border-radius: 4px; font-weight: 800; text-transform: uppercase; display: inline-block; margin-top: 6px;"><?php echo $e['status']; ?></span>
                    </div>
                    <?php 
                        endif;
                    endforeach; 
                    
                    // Show admin event listings
                    foreach($all_listings as $b): 
                        if (date('Y-m-d', strtotime($b['event_date'])) >= $today):
                            $today_count++;
                            $is_booked = $b['is_booked'] > 0;
                    ?>
                    <div style="border-left: 3px solid <?php echo $is_booked ? '#0891b2' : '#7c3aed'; ?>; padding-left: 12px;">
                        <p style="font-size: 0.85rem; font-weight: 700; color: #1e293b;"><?php echo $is_booked ? '🎟' : '📌'; ?> <?php echo htmlspecialchars($b['title']); ?></p>
                        <p style="font-size: 0.75rem; color: #64748b; margin-top: 2px;"><?php echo date('M d, Y | H:i', strtotime($b['event_date'])); ?></p>
                        <span style="font-size: 0.65rem; background: <?php echo $is_booked ? '#ecfeff' : '#f5f3ff'; ?>; color: <?php echo $is_booked ? '#0891b2' : '#7c3aed'; ?>; padding: 2px 6px; border-radius: 4px; font-weight: 800; text-transform: uppercase; display: inline-block; margin-top: 6px;"><?php echo $is_booked ? 'Booked' : 'Open'; ?></span>
                    </div>
                    <?php 
                        endif;
                    endforeach;

                    
                    if ($today_count === 0) echo "<p style='color:#94a3b8; font-size:0.8rem;'>No upcoming events.</p>";
                    ?>

                </div>
            </div>
            
            <div class="card" style="padding: 24px; background: #eef2ff; border: none;">
                <h3 style="font-size: 0.9rem; font-weight: 800; color: #1e293b; margin-bottom: 8px;">Help & Support</h3>
                <p style="font-size: 0.8rem; color: #64748b; line-height: 1.5;">Need to reschedule? Contact your administrator directly via the support channel.</p>
                <button style="width: 100%; border: 1px solid #dbeafe; background: white; color: #2563eb; font-weight: 700; padding: 10px; border-radius: 8px; font-size: 0.8rem; margin-top: 16px; cursor: pointer;">Open Ticket</button>
            </div>
        </div>
    </div>
</main>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var calendarEl = document.getElementById('calendar');
    var calendar = new FullCalendar.Calendar(calendarEl, {
        initialView: 'dayGridMonth',
        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: 'dayGridMonth'
        },
        selectable: true,
        dateClick: function(info) {
            document.getElementById('bookingModal').style.display = 'flex';
            document.getElementById('modal_date').value = info.dateStr;
        },
        eventClick: function(info) {
            const event = info.event;
            const props = event.extendedProps;
            
            document.getElementById('detail_title').innerText = event.title;
            document.getElementById('detail_description').innerText = props.description || 'No additional description.';
            document.getElementById('detail_status').innerText = props.status;
            document.getElementById('detail_datetime').innerText = event.start.toLocaleString();
            
            // Set status color
            const statusEl = document.getElementById('detail_status');
            statusEl.style.background = event.backgroundColor + '20'; // 20% opacity
            statusEl.style.color = event.backgroundColor;

            // Handle Agenda
            const agendaSection = document.getElementById('agenda_section');
            const agendaList = document.getElementById('detail_agenda');
            agendaList.innerHTML = '';
            
            if (props.agenda) {
                try {
                    const agenda = JSON.parse(props.agenda);
                    if (agenda && agenda.length > 0) {
                        agendaSection.style.display = 'block';
                        agenda.forEach((item, index) => {
                            const isLast = index === agenda.length - 1;
                            const html = `
                                <div style="display: flex; gap: 20px;">
                                    <div style="display: flex; flex-direction: column; align-items: center; width: 60px;">
                                        <div style="width: 12px; height: 12px; border-radius: 50%; background: #2563eb; border: 3px solid #dbeafe; z-index: 1;"></div>
                                        ${!isLast ? '<div style="flex: 1; width: 2px; background: #e2e8f0; margin: 4px 0;"></div>' : ''}
                                    </div>
                                    <div style="padding-bottom: 24px; flex: 1;">
                                        <p style="font-size: 0.75rem; font-weight: 800; color: #2563eb; margin-bottom: 4px;">${item.time}</p>
                                        <p style="font-size: 0.95rem; font-weight: 700; color: #1e293b;">${item.topic}</p>
                                    </div>
                                </div>
                            `;
                            agendaList.innerHTML += html;
                        });
                    } else { agendaSection.style.display = 'none'; }
                } catch(e) { agendaSection.style.display = 'none'; }
            } else { agendaSection.style.display = 'none'; }

            document.getElementById('detailsModal').style.display = 'flex';
            lucide.createIcons(); // Re-render icons if any added
        },
        events: <?php echo json_encode($calendar_events); ?>,
        height: 'auto',
        eventDisplay: 'block'
    });
    calendar.render();
});
</script>

<?php include '../includes/footer.php'; ?>
