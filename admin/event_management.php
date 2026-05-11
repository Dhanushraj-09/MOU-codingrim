<?php
// admin/event_management.php
session_start();
if ($_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}
require_once '../config/db.php';

// Handle Create Event
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_event'])) {
    $title = $_POST['title'];
    $description = $_POST['description'] ?? '';
    $date = $_POST['event_date'];
    $time = $_POST['event_time'];
    $location = $_POST['location'] ?? '';
    $max_seats = (int)($_POST['max_seats'] ?? 0);
    $category = $_POST['category'] ?? 'Other';
    $created_by = $_SESSION['user_id'];
    $datetime = $date . ' ' . $time . ':00';

    $agenda_times = $_POST['agenda_time'] ?? [];
    $agenda_topics = $_POST['agenda_topic'] ?? [];
    $agenda = [];
    for ($i = 0; $i < count($agenda_times); $i++) {
        if (!empty($agenda_times[$i]) && !empty($agenda_topics[$i])) {
            $agenda[] = ['time' => $agenda_times[$i], 'topic' => $agenda_topics[$i]];
        }
    }
    $agenda_json = !empty($agenda) ? json_encode($agenda) : null;

    $stmt = $pdo->prepare("INSERT INTO event_listings (title, description, event_date, location, max_seats, category, created_by, agenda) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$title, $description, $datetime, $location, $max_seats, $category, $created_by, $agenda_json]);
    header("Location: event_management.php?success=1");
    exit();
}

// Handle Delete Event
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_event'])) {
    $event_id = $_POST['event_id'];
    $stmt = $pdo->prepare("DELETE FROM event_listings WHERE id = ?");
    $stmt->execute([$event_id]);
    header("Location: event_management.php?deleted=1");
    exit();
}

// Fetch all event listings with booking counts
$events = $pdo->query("
    SELECT el.*, 
           (SELECT COUNT(*) FROM event_bookings eb WHERE eb.event_listing_id = el.id AND eb.status = 'Booked') as booked_count
    FROM event_listings el 
    ORDER BY el.event_date DESC
")->fetchAll();

$total = count($events);
$upcoming = count(array_filter($events, fn($e) => strtotime($e['event_date']) > time()));
$total_bookings = array_sum(array_column($events, 'booked_count'));

$page_title = "Event Management";
include '../includes/header.php';
include '../includes/sidebar.php';
?>

<main class="main-content">
    <?php include '../includes/topbar.php'; ?>

    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 2rem;">
        <div>
            <h1 style="font-size: 2.25rem; font-weight: 800; color: #1e293b;">Event Management</h1>
            <p style="color: #64748b; font-size: 1.1rem; margin-top: 8px;">Create and manage events for partner colleges to browse and book.</p>
        </div>
        <button onclick="document.getElementById('createModal').style.display='flex'" class="btn-primary" style="width: auto; padding: 12px 24px; border-radius: 10px; display: flex; align-items: center; gap: 10px;">
            <i data-lucide="plus" style="width: 20px;"></i> Create Event
        </button>
    </div>

    <!-- Stats -->
    <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; margin-bottom: 2rem;">
        <div class="card" style="padding: 20px; border-left: 4px solid #3b82f6;">
            <p style="font-size: 0.75rem; color: #64748b; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em;">Total Events</p>
            <p style="font-size: 1.75rem; font-weight: 800; color: #1e293b; margin-top: 4px;"><?php echo $total; ?></p>
        </div>
        <div class="card" style="padding: 20px; border-left: 4px solid #10b981;">
            <p style="font-size: 0.75rem; color: #64748b; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em;">Upcoming</p>
            <p style="font-size: 1.75rem; font-weight: 800; color: #10b981; margin-top: 4px;"><?php echo $upcoming; ?></p>
        </div>
        <div class="card" style="padding: 20px; border-left: 4px solid #8b5cf6;">
            <p style="font-size: 0.75rem; color: #64748b; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em;">Total Bookings</p>
            <p style="font-size: 1.75rem; font-weight: 800; color: #8b5cf6; margin-top: 4px;"><?php echo $total_bookings; ?></p>
        </div>
    </div>

    <!-- Events Table -->
    <div class="card" style="overflow: hidden;">
        <table style="width: 100%; border-collapse: collapse; font-size: 0.85rem;" id="eventsTable">
            <thead>
                <tr style="background: #f8fafc; border-bottom: 2px solid var(--border-color);">
                    <th style="padding: 14px 20px; text-align: left; font-weight: 700; color: #64748b; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em;">Event</th>
                    <th style="padding: 14px 20px; text-align: left; font-weight: 700; color: #64748b; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em;">Category</th>
                    <th style="padding: 14px 20px; text-align: left; font-weight: 700; color: #64748b; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em;">Date & Time</th>
                    <th style="padding: 14px 20px; text-align: left; font-weight: 700; color: #64748b; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em;">Location</th>
                    <th style="padding: 14px 20px; text-align: center; font-weight: 700; color: #64748b; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em;">Bookings</th>
                    <th style="padding: 14px 20px; text-align: center; font-weight: 700; color: #64748b; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($events)): ?>
                <tr><td colspan="6" style="padding: 60px; text-align: center; color: #94a3b8;">
                    <i data-lucide="calendar-x2" style="width: 48px; height: 48px; margin-bottom: 16px; opacity: 0.5;"></i>
                    <p style="font-weight: 700; font-size: 1rem; margin-bottom: 4px;">No Events Yet</p>
                    <p style="font-size: 0.85rem;">Click "Create Event" to get started.</p>
                </td></tr>
                <?php else: ?>
                <?php foreach($events as $e): 
                    $is_past = strtotime($e['event_date']) < time();
                    $seats_full = $e['max_seats'] > 0 && $e['booked_count'] >= $e['max_seats'];
                    $category_colors = [
                        'Workshop' => '#f59e0b', 'Seminar' => '#3b82f6', 'Conference' => '#8b5cf6',
                        'Meetup' => '#10b981', 'Training' => '#ec4899', 'Other' => '#6b7280'
                    ];
                    $cat_color = $category_colors[$e['category']] ?? '#6b7280';
                ?>
                <tr class="event-row" style="border-bottom: 1px solid var(--border-color); transition: background 0.15s; <?php echo $is_past ? 'background: #f8fafc;' : ''; ?>">
                    <td style="padding: 16px 20px;">
                        <p style="font-weight: 700; color: #1e293b;"><?php echo htmlspecialchars($e['title']); ?></p>
                        <?php if ($e['description']): ?>
                        <p style="font-size: 0.75rem; color: #94a3b8; margin-top: 4px;"><?php echo htmlspecialchars(substr($e['description'], 0, 60)) . (strlen($e['description']) > 60 ? '...' : ''); ?></p>
                        <?php endif; ?>
                    </td>
                    <td style="padding: 16px 20px;">
                        <span style="display: inline-flex; align-items: center; gap: 6px; padding: 4px 12px; border-radius: 20px; background: <?php echo $cat_color; ?>15; font-size: 0.75rem; font-weight: 700; color: <?php echo $cat_color; ?>;">
                            <span style="width: 6px; height: 6px; border-radius: 50%; background: <?php echo $cat_color; ?>;"></span>
                            <?php echo $e['category']; ?>
                        </span>
                    </td>
                    <td style="padding: 16px 20px;">
                        <p style="font-weight: 600; color: #1e293b;"><?php echo date('d M Y', strtotime($e['event_date'])); ?></p>
                        <p style="font-size: 0.75rem; color: #64748b; margin-top: 2px;"><?php echo date('h:i A', strtotime($e['event_date'])); ?></p>
                    </td>
                    <td style="padding: 16px 20px; color: #475569; font-weight: 500;">
                        <div style="display: flex; align-items: center; gap: 6px;">
                            <i data-lucide="map-pin" style="width: 14px; color: #94a3b8;"></i>
                            <?php echo htmlspecialchars($e['location'] ?: 'Not specified'); ?>
                        </div>
                    </td>
                    <td style="padding: 16px 20px; text-align: center;">
                        <?php if ($is_past): ?>
                            <span style="background: #f1f5f9; color: #64748b; padding: 4px 12px; border-radius: 99px; font-size: 0.7rem; font-weight: 800; text-transform: uppercase; border: 1px solid #e2e8f0;">Completed</span>
                        <?php else: ?>
                            <span style="font-weight: 800; color: <?php echo $seats_full ? '#ef4444' : '#1e293b'; ?>;"><?php echo $e['booked_count']; ?></span>
                            <span style="color: #94a3b8; font-size: 0.8rem;"> / <?php echo $e['max_seats'] > 0 ? $e['max_seats'] : '∞'; ?></span>
                        <?php endif; ?>
                    </td>
                    <td style="padding: 16px 20px; text-align: center;">
                        <div style="display: flex; align-items: center; justify-content: center; gap: 6px;">
                            <!-- Preview Details -->
                            <button onclick='viewEventPreview(<?php echo json_encode($e); ?>)' title="View Details" style="width: 34px; height: 34px; border-radius: 8px; border: none; cursor: pointer; display: flex; align-items: center; justify-content: center; background: #f8fafc; color: #64748b; transition: all 0.2s;" onmouseover="this.style.background='#1e293b'; this.style.color='white';" onmouseout="this.style.background='#f8fafc'; this.style.color='#64748b';">
                                <i data-lucide="eye" style="width: 16px; height: 16px;"></i>
                            </button>
                            <!-- View Bookings -->
                            <button onclick="viewBookings(<?php echo $e['id']; ?>, '<?php echo htmlspecialchars(addslashes($e['title'])); ?>')" title="View Bookings" style="width: 34px; height: 34px; border-radius: 8px; border: none; cursor: pointer; display: flex; align-items: center; justify-content: center; background: #eff6ff; color: #3b82f6; transition: all 0.2s;" onmouseover="this.style.background='#3b82f6'; this.style.color='white';" onmouseout="this.style.background='#eff6ff'; this.style.color='#3b82f6';">
                                <i data-lucide="users" style="width: 16px; height: 16px;"></i>
                            </button>
                            <!-- Delete -->
                            <form method="POST" style="display: inline;" onsubmit="return confirm('Delete this event? All bookings will also be removed.');">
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

    <!-- Preview Modal -->
    <div id="previewModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; align-items: center; justify-content: center;">
        <div class="card animate-fade-in" style="width: 100%; max-width: 500px; padding: 32px; background: white; border-radius: 16px; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.1); position: relative;">
            <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 24px;">
                <div>
                    <span id="previewCategory" style="padding: 4px 12px; border-radius: 20px; font-size: 0.7rem; font-weight: 800; text-transform: uppercase; margin-bottom: 8px; display: inline-block;">Category</span>
                    <h3 style="font-size: 1.5rem; font-weight: 800; color: #1e293b;" id="previewTitle">Event Title</h3>
                </div>
                <button onclick="document.getElementById('previewModal').style.display='none'" style="background: none; border: none; cursor: pointer; color: #94a3b8;"><i data-lucide="x"></i></button>
            </div>
            
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 24px;">
                <div style="display: flex; align-items: center; gap: 12px;">
                    <div style="width: 40px; height: 40px; border-radius: 10px; background: #f8fafc; display: flex; align-items: center; justify-content: center; color: #64748b;">
                        <i data-lucide="calendar" style="width: 20px;"></i>
                    </div>
                    <div>
                        <p style="font-size: 0.7rem; color: #94a3b8; font-weight: 700; text-transform: uppercase;">Date</p>
                        <p id="previewDate" style="font-weight: 700; color: #1e293b; font-size: 0.9rem;">Date</p>
                    </div>
                </div>
                <div style="display: flex; align-items: center; gap: 12px;">
                    <div style="width: 40px; height: 40px; border-radius: 10px; background: #f8fafc; display: flex; align-items: center; justify-content: center; color: #64748b;">
                        <i data-lucide="clock" style="width: 20px;"></i>
                    </div>
                    <div>
                        <p style="font-size: 0.7rem; color: #94a3b8; font-weight: 700; text-transform: uppercase;">Time</p>
                        <p id="previewTime" style="font-weight: 700; color: #1e293b; font-size: 0.9rem;">Time</p>
                    </div>
                </div>
            </div>

            <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 24px; padding: 16px; background: #f8fafc; border-radius: 12px;">
                <i data-lucide="map-pin" style="width: 20px; color: #3b82f6;"></i>
                <div>
                    <p style="font-size: 0.7rem; color: #94a3b8; font-weight: 700; text-transform: uppercase;">Location</p>
                    <p id="previewLocation" style="font-weight: 700; color: #1e293b; font-size: 0.9rem;">Location Name</p>
                </div>
            </div>

            <div style="margin-bottom: 24px;">
                <p style="font-size: 0.7rem; color: #94a3b8; font-weight: 700; text-transform: uppercase; margin-bottom: 8px;">Description</p>
                <div id="previewDescription" style="font-size: 0.9rem; color: #475569; line-height: 1.6; white-space: pre-wrap; max-height: 100px; overflow-y: auto;">Description goes here...</div>
            </div>

            <div id="previewAgendaSection" style="margin-bottom: 24px;">
                <p style="font-size: 0.7rem; color: #94a3b8; font-weight: 700; text-transform: uppercase; margin-bottom: 12px;">Event Agenda</p>
                <div id="previewAgenda" style="display: flex; flex-direction: column; gap: 12px; max-height: 200px; overflow-y: auto; padding-right: 8px;">
                </div>
            </div>

            <div style="display: flex; justify-content: space-between; align-items: center; padding-top: 20px; border-top: 1px solid #f1f5f9;">
                <div>
                    <p style="font-size: 0.7rem; color: #94a3b8; font-weight: 700; text-transform: uppercase; margin-bottom: 4px;">Bookings</p>
                    <p style="font-weight: 800; color: #1e293b;"><span id="previewBooked">0</span> / <span id="previewMax">0</span> Seats</p>
                </div>
                <div id="previewStatusBadge"></div>
            </div>
        </div>
    </div>

    <!-- Create Event Modal -->
    <div id="createModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; align-items: center; justify-content: center;">
        <div class="card animate-fade-in" style="width: 100%; max-width: 540px; padding: 32px; background: white; border-radius: 16px; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.1); position: relative; max-height: 90vh; overflow-y: auto;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
                <h3 style="font-size: 1.25rem; font-weight: 800; color: #1e293b;">Create New Event</h3>
                <button onclick="document.getElementById('createModal').style.display='none'" style="background: none; border: none; cursor: pointer; color: #94a3b8;"><i data-lucide="x"></i></button>
            </div>
            <form action="event_management.php" method="POST">
                <input type="hidden" name="create_event" value="1">
                <div class="form-group">
                    <label>Event Title</label>
                    <div class="input-wrapper"><input type="text" name="title" placeholder="e.g. Annual Tech Workshop" required></div>
                </div>
                <div class="form-group">
                    <label>Category</label>
                    <div class="input-wrapper">
                        <select name="category" style="width: 100%; padding: 12px; border: none; background: #f3f4f6; border-radius: 8px; font-weight: 600;">
                            <option value="Workshop">Workshop</option>
                            <option value="Seminar">Seminar</option>
                            <option value="Conference">Conference</option>
                            <option value="Meetup">Meetup</option>
                            <option value="Training">Training</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                </div>
                <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 16px;">
                    <div class="form-group">
                        <label>Date</label>
                        <div class="input-wrapper"><input type="date" name="event_date" required></div>
                    </div>
                    <div class="form-group">
                        <label>Time</label>
                        <div class="input-wrapper"><input type="time" name="event_time" required></div>
                    </div>
                </div>
                <div class="form-group">
                    <label>Location</label>
                    <div class="input-wrapper"><input type="text" name="location" placeholder="e.g. Main Auditorium, Block A"></div>
                </div>
                <div class="form-group">
                    <label>Max Seats <span style="color: #94a3b8; font-weight: 400;">(0 = unlimited)</span></label>
                    <div class="input-wrapper"><input type="number" name="max_seats" value="0" min="0"></div>
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <div class="input-wrapper"><textarea name="description" placeholder="What is this event about?" style="width: 100%; padding: 12px; border: none; background: #f3f4f6; border-radius: 8px; font-weight: 500; height: 60px;"></textarea></div>
                </div>

                <div style="padding: 16px; background: #f8fafc; border-radius: 12px; border: 1px solid #e2e8f0;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
                        <p style="font-size: 0.85rem; font-weight: 700; color: #1e293b;">Event Agenda</p>
                        <button type="button" onclick="addAgendaRow()" style="background: white; border: 1px solid #cbd5e1; padding: 4px 8px; border-radius: 6px; font-size: 0.75rem; font-weight: 700; cursor: pointer; color: #2563eb; display: flex; align-items: center; gap: 4px;">
                            <i data-lucide="plus" style="width: 14px;"></i> Add Slot
                        </button>
                    </div>
                    <div id="agendaContainer">
                        <div class="agenda-row" style="display: grid; grid-template-columns: 100px 1fr 34px; gap: 8px; margin-bottom: 8px;">
                            <div class="input-wrapper" style="padding: 4px;"><input type="text" name="agenda_time[]" placeholder="9:00 AM"></div>
                            <div class="input-wrapper" style="padding: 4px;"><input type="text" name="agenda_topic[]" placeholder="Introduction & Welcome"></div>
                            <div></div>
                        </div>
                    </div>
                </div>
                <button type="submit" class="btn-primary" style="margin-top: 20px;">Create Event</button>
            </form>
        </div>
    </div>

    <!-- Bookings Modal -->
    <div id="bookingsModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; align-items: center; justify-content: center;">
        <div class="card animate-fade-in" style="width: 100%; max-width: 500px; padding: 32px; background: white; border-radius: 16px; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.1); position: relative;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
                <h3 style="font-size: 1.25rem; font-weight: 800; color: #1e293b;" id="bookingsTitle">Bookings</h3>
                <button onclick="document.getElementById('bookingsModal').style.display='none'" style="background: none; border: none; cursor: pointer; color: #94a3b8;"><i data-lucide="x"></i></button>
            </div>
            <div id="bookingsList" style="display: flex; flex-direction: column; gap: 12px;">
                <p style="color: #94a3b8; text-align: center;">Loading...</p>
            </div>
        </div>
    </div>

    <!-- Success Toast -->
    <?php if (isset($_GET['success']) || isset($_GET['deleted'])): ?>
    <div id="toast" style="position: fixed; bottom: 30px; right: 30px; background: #10b981; color: white; padding: 14px 24px; border-radius: 10px; font-weight: 700; font-size: 0.85rem; box-shadow: 0 10px 25px rgba(16,185,129,0.3); z-index: 9999; animation: slideUp 0.3s ease-out;">
        <?php echo isset($_GET['success']) ? '✓ Event created successfully!' : '✓ Event deleted!'; ?>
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
function filterTable() {
    const query = document.getElementById('searchInput').value.toLowerCase();
    document.querySelectorAll('.event-row').forEach(row => {
        row.style.display = row.textContent.toLowerCase().includes(query) ? '' : 'none';
    });
}

function viewEventPreview(event) {
    const date = new Date(event.event_date);
    const categoryColors = {
        'Workshop': '#f59e0b', 'Seminar': '#3b82f6', 'Conference': '#8b5cf6',
        'Meetup': '#10b981', 'Training': '#ec4899', 'Other': '#6b7280'
    };
    const color = categoryColors[event.category] || '#6b7280';
    
    document.getElementById('previewTitle').textContent = event.title;
    document.getElementById('previewCategory').textContent = event.category;
    document.getElementById('previewCategory').style.background = color + '15';
    document.getElementById('previewCategory').style.color = color;
    document.getElementById('previewDate').textContent = date.toLocaleDateString('en-GB', { day: 'numeric', month: 'long', year: 'numeric' });
    document.getElementById('previewTime').textContent = date.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' });
    document.getElementById('previewLocation').textContent = event.location || 'Not specified';
    document.getElementById('previewDescription').textContent = event.description || 'No description provided.';
    document.getElementById('previewBooked').textContent = event.booked_count;
    document.getElementById('previewMax').textContent = event.max_seats > 0 ? event.max_seats : '∞';
    
    // Handle Agenda
    const agendaContainer = document.getElementById('previewAgenda');
    const agendaSection = document.getElementById('previewAgendaSection');
    if (event.agenda) {
        try {
            const agenda = JSON.parse(event.agenda);
            if (agenda.length > 0) {
                agendaSection.style.display = 'block';
                agendaContainer.innerHTML = agenda.map(item => `
                    <div style="display: flex; gap: 12px; align-items: flex-start;">
                        <div style="min-width: 65px; font-size: 0.75rem; font-weight: 800; color: #2563eb; background: #eff6ff; padding: 2px 6px; border-radius: 4px; text-align: center;">${item.time}</div>
                        <div style="font-size: 0.85rem; color: #1e293b; font-weight: 600; line-height: 1.4;">${item.topic}</div>
                    </div>
                `).join('');
            } else {
                agendaSection.style.display = 'none';
            }
        } catch(e) { 
            agendaSection.style.display = 'none';
        }
    } else {
        agendaSection.style.display = 'none';
    }

    const isPast = date < new Date();
    const statusBadge = document.getElementById('previewStatusBadge');
    if (isPast) {
        statusBadge.innerHTML = '<span style="background: #f1f5f9; color: #64748b; padding: 6px 16px; border-radius: 99px; font-size: 0.75rem; font-weight: 800; text-transform: uppercase;">Completed</span>';
    } else {
        const full = event.max_seats > 0 && event.booked_count >= event.max_seats;
        statusBadge.innerHTML = full 
            ? '<span style="background: #fef2f2; color: #ef4444; padding: 6px 16px; border-radius: 99px; font-size: 0.75rem; font-weight: 800; text-transform: uppercase;">Full Capacity</span>'
            : '<span style="background: #f0fdf4; color: #16a34a; padding: 6px 16px; border-radius: 99px; font-size: 0.75rem; font-weight: 800; text-transform: uppercase;">Active</span>';
    }

    document.getElementById('previewModal').style.display = 'flex';
    lucide.createIcons();
}

function viewBookings(eventId, title) {
    document.getElementById('bookingsTitle').textContent = 'Bookings: ' + title;
    document.getElementById('bookingsModal').style.display = 'flex';
    
    fetch('get_bookings.php?event_id=' + eventId)
        .then(r => r.json())
        .then(data => {
            const container = document.getElementById('bookingsList');
            if (data.length === 0) {
                container.innerHTML = '<p style="color: #94a3b8; text-align: center; padding: 20px;">No bookings yet.</p>';
                return;
            }
            container.innerHTML = data.map(b => `
                <div style="display: flex; align-items: center; gap: 12px; padding: 12px; background: #f8fafc; border-radius: 10px;">
                    <div style="width: 40px; height: 40px; border-radius: 10px; background: #eff6ff; color: #3b82f6; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 0.75rem;">${b.college_name.substring(0,2).toUpperCase()}</div>
                    <div style="flex: 1;">
                        <p style="font-weight: 700; color: #1e293b; font-size: 0.85rem;">${b.college_name}</p>
                        <p style="font-size: 0.75rem; color: #94a3b8;">Booked by ${b.user_name} · ${b.booked_at}</p>
                    </div>
                </div>
            `).join('');
            if (typeof lucide !== 'undefined') lucide.createIcons();
        })
        .catch(() => {
            document.getElementById('bookingsList').innerHTML = '<p style="color: #ef4444; text-align: center;">Failed to load bookings.</p>';
        });
}

function addAgendaRow() {
    const container = document.getElementById('agendaContainer');
    const row = document.createElement('div');
    row.className = 'agenda-row';
    row.style = 'display: grid; grid-template-columns: 100px 1fr 34px; gap: 8px; margin-bottom: 8px;';
    row.innerHTML = `
        <div class="input-wrapper" style="padding: 4px;"><input type="text" name="agenda_time[]" placeholder="Time"></div>
        <div class="input-wrapper" style="padding: 4px;"><input type="text" name="agenda_topic[]" placeholder="Topic"></div>
        <button type="button" onclick="this.parentElement.remove()" style="background: #fef2f2; border: 1px solid #fee2e2; border-radius: 8px; color: #ef4444; cursor: pointer; display: flex; align-items: center; justify-content: center;"><i data-lucide="x" style="width: 14px;"></i></button>
    `;
    container.appendChild(row);
    lucide.createIcons();
}
</script>

<?php include '../includes/footer.php'; ?>
