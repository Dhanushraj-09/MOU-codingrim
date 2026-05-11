<?php
// college/browse_events.php
session_start();
if ($_SESSION['role'] !== 'college') {
    header("Location: ../auth/login.php");
    exit();
}
require_once '../config/db.php';

$college_id = $_SESSION['college_id'];
$user_id = $_SESSION['user_id'];

// Handle Book Event
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['book_event'])) {
    $event_id = (int)$_POST['event_listing_id'];
    
    // Check if already booked
    $check = $pdo->prepare("SELECT id FROM event_bookings WHERE event_listing_id = ? AND college_id = ? AND status = 'Booked'");
    $check->execute([$event_id, $college_id]);
    
    if (!$check->fetch()) {
        // Check if seats available
        $evt = $pdo->prepare("SELECT max_seats, (SELECT COUNT(*) FROM event_bookings WHERE event_listing_id = ? AND status = 'Booked') as booked FROM event_listings WHERE id = ?");
        $evt->execute([$event_id, $event_id]);
        $edata = $evt->fetch();
        
        if ($edata && ($edata['max_seats'] == 0 || $edata['booked'] < $edata['max_seats'])) {
            $stmt = $pdo->prepare("INSERT INTO event_bookings (event_listing_id, college_id, user_id) VALUES (?, ?, ?)");
            $stmt->execute([$event_id, $college_id, $user_id]);
            header("Location: browse_events.php?booked=1");
            exit();
        } else {
            header("Location: browse_events.php?full=1");
            exit();
        }
    }
    header("Location: browse_events.php?already=1");
    exit();
}

// Handle Cancel Booking
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_booking'])) {
    $event_id = (int)$_POST['event_listing_id'];
    $stmt = $pdo->prepare("DELETE FROM event_bookings WHERE event_listing_id = ? AND college_id = ?");
    $stmt->execute([$event_id, $college_id]);
    header("Location: browse_events.php?cancelled=1");
    exit();
}

// Fetch all upcoming events with booking status
$events = $pdo->query("
    SELECT el.*, 
           (SELECT COUNT(*) FROM event_bookings eb WHERE eb.event_listing_id = el.id AND eb.status = 'Booked') as booked_count
    FROM event_listings el 
    WHERE el.event_date > NOW()
    ORDER BY el.event_date ASC
")->fetchAll();

// Get user's bookings
$my_bookings = $pdo->prepare("SELECT event_listing_id FROM event_bookings WHERE college_id = ? AND status = 'Booked'");
$my_bookings->execute([$college_id]);
$booked_ids = array_column($my_bookings->fetchAll(), 'event_listing_id');

$page_title = "Browse Events";
include '../includes/header.php';
include '../includes/sidebar.php';

$category_colors = [
    'Workshop' => ['bg' => '#fffbeb', 'text' => '#f59e0b', 'accent' => '#f59e0b'],
    'Seminar' => ['bg' => '#eff6ff', 'text' => '#3b82f6', 'accent' => '#3b82f6'],
    'Conference' => ['bg' => '#f5f3ff', 'text' => '#8b5cf6', 'accent' => '#8b5cf6'],
    'Meetup' => ['bg' => '#ecfdf5', 'text' => '#10b981', 'accent' => '#10b981'],
    'Training' => ['bg' => '#fdf2f8', 'text' => '#ec4899', 'accent' => '#ec4899'],
    'Other' => ['bg' => '#f3f4f6', 'text' => '#6b7280', 'accent' => '#6b7280'],
];
?>

<main class="main-content">
    <?php include '../includes/topbar.php'; ?>

    <div style="display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 2rem;">
        <div>
            <h1 style="font-size: 2.25rem; font-weight: 800; color: #1e293b;">Browse Events</h1>
            <p style="color: #64748b; font-size: 1.1rem; margin-top: 8px;">Discover and book upcoming events organized by the administration.</p>
        </div>
        <div class="card" style="padding: 12px 20px; display: flex; align-items: center; gap: 12px; background: #f8fafc; border: 1px solid var(--border-color); border-radius: 12px;">
            <div style="width: 40px; height: 40px; border-radius: 10px; background: #eff6ff; color: #3b82f6; display: flex; align-items: center; justify-content: center;">
                <i data-lucide="ticket" style="width: 20px;"></i>
            </div>
            <div>
                <p style="font-size: 0.7rem; color: #64748b; font-weight: 700; text-transform: uppercase;">Your Bookings</p>
                <p style="font-size: 1.1rem; font-weight: 800; color: #1e293b;"><?php echo count($booked_ids); ?> <span style="font-size: 0.8rem; color: #94a3b8; font-weight: 500;">Active</span></p>
            </div>
        </div>
    </div>

    <!-- Category Filters -->
    <div style="display: flex; gap: 8px; margin-bottom: 24px; flex-wrap: wrap;">
        <button class="cat-filter active" data-cat="all" onclick="filterCategory('all')" style="padding: 8px 16px; border-radius: 20px; border: 1px solid var(--border-color); font-weight: 600; font-size: 0.8rem; cursor: pointer; background: #1e293b; color: white; transition: all 0.2s;">All Events</button>
        <?php foreach($category_colors as $cat => $colors): ?>
        <button class="cat-filter" data-cat="<?php echo $cat; ?>" onclick="filterCategory('<?php echo $cat; ?>')" style="padding: 8px 16px; border-radius: 20px; border: 1px solid var(--border-color); font-weight: 600; font-size: 0.8rem; cursor: pointer; background: white; color: #64748b; transition: all 0.2s;"><?php echo $cat; ?></button>
        <?php endforeach; ?>
    </div>

    <!-- Events Grid -->
    <?php if (empty($events)): ?>
    <div class="card" style="padding: 60px; text-align: center;">
        <i data-lucide="calendar-x2" style="width: 48px; height: 48px; margin-bottom: 16px; color: #94a3b8;"></i>
        <p style="font-weight: 700; font-size: 1.1rem; color: #64748b; margin-bottom: 4px;">No Upcoming Events</p>
        <p style="font-size: 0.85rem; color: #94a3b8;">Check back later for new events from the administration.</p>
    </div>
    <?php else: ?>
    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(340px, 1fr)); gap: 20px;" id="eventsGrid">
        <?php foreach($events as $e): 
            $is_booked = in_array($e['id'], $booked_ids);
            $seats_full = $e['max_seats'] > 0 && $e['booked_count'] >= $e['max_seats'];
            $cat = $category_colors[$e['category']] ?? $category_colors['Other'];
            $seats_left = $e['max_seats'] > 0 ? ($e['max_seats'] - $e['booked_count']) : null;
        ?>
        <div class="card event-card" data-category="<?php echo $e['category']; ?>" style="padding: 0; overflow: hidden; transition: transform 0.2s, box-shadow 0.2s; cursor: default;" onmouseover="this.style.transform='translateY(-4px)'; this.style.boxShadow='0 12px 24px rgba(0,0,0,0.08)';" onmouseout="this.style.transform=''; this.style.boxShadow='';">
            <!-- Category Bar -->
            <div style="height: 4px; background: <?php echo $cat['accent']; ?>;"></div>
            <div style="padding: 24px;">
                <!-- Header -->
                <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 16px;">
                    <span style="display: inline-flex; align-items: center; gap: 6px; padding: 4px 12px; border-radius: 20px; background: <?php echo $cat['bg']; ?>; font-size: 0.7rem; font-weight: 700; color: <?php echo $cat['text']; ?>;">
                        <span style="width: 6px; height: 6px; border-radius: 50%; background: <?php echo $cat['accent']; ?>;"></span>
                        <?php echo $e['category']; ?>
                    </span>
                    <?php if ($is_booked): ?>
                    <span style="display: inline-flex; align-items: center; gap: 4px; padding: 4px 10px; border-radius: 6px; background: #ecfdf5; color: #10b981; font-size: 0.7rem; font-weight: 800;">
                        <i data-lucide="check-circle" style="width: 12px;"></i> Booked
                    </span>
                    <?php endif; ?>
                </div>

                <!-- Title -->
                <h3 onclick="showEventDetail(<?php echo htmlspecialchars(json_encode($e), ENT_QUOTES); ?>)" style="font-size: 1.15rem; font-weight: 800; color: #1e293b; margin-bottom: 8px; line-height: 1.3; cursor: pointer; transition: color 0.2s;" onmouseover="this.style.color='#2563eb'" onmouseout="this.style.color='#1e293b'"><?php echo htmlspecialchars($e['title']); ?></h3>
                
                <?php if ($e['description']): ?>
                <p style="font-size: 0.85rem; color: #64748b; line-height: 1.5; margin-bottom: 16px;"><?php echo htmlspecialchars(substr($e['description'], 0, 120)); ?><?php echo strlen($e['description']) > 120 ? '...' : ''; ?></p>
                <?php endif; ?>

                <!-- Info -->
                <div style="display: flex; flex-direction: column; gap: 10px; margin-bottom: 20px; padding: 16px; background: #f8fafc; border-radius: 10px;">
                    <div style="display: flex; align-items: center; gap: 10px; font-size: 0.85rem;">
                        <i data-lucide="calendar" style="width: 16px; color: <?php echo $cat['accent']; ?>;"></i>
                        <span style="font-weight: 600; color: #1e293b;"><?php echo date('l, d M Y', strtotime($e['event_date'])); ?></span>
                    </div>
                    <div style="display: flex; align-items: center; gap: 10px; font-size: 0.85rem;">
                        <i data-lucide="clock" style="width: 16px; color: <?php echo $cat['accent']; ?>;"></i>
                        <span style="font-weight: 600; color: #1e293b;"><?php echo date('h:i A', strtotime($e['event_date'])); ?></span>
                    </div>
                    <?php if ($e['location']): ?>
                    <div style="display: flex; align-items: center; gap: 10px; font-size: 0.85rem;">
                        <i data-lucide="map-pin" style="width: 16px; color: <?php echo $cat['accent']; ?>;"></i>
                        <span style="font-weight: 600; color: #1e293b;"><?php echo htmlspecialchars($e['location']); ?></span>
                    </div>
                    <?php endif; ?>
                    <div style="display: flex; align-items: center; gap: 10px; font-size: 0.85rem;">
                        <i data-lucide="users" style="width: 16px; color: <?php echo $cat['accent']; ?>;"></i>
                        <span style="font-weight: 600; color: #1e293b;">
                            <?php if ($e['max_seats'] > 0): ?>
                                <?php echo $seats_left; ?> seat<?php echo $seats_left !== 1 ? 's' : ''; ?> left
                                <span style="color: #94a3b8; font-weight: 400;"> · <?php echo $e['booked_count']; ?>/<?php echo $e['max_seats']; ?> booked</span>
                            <?php else: ?>
                                <?php echo $e['booked_count']; ?> booked <span style="color: #94a3b8; font-weight: 400;">· No seat limit</span>
                            <?php endif; ?>
                        </span>
                    </div>
                </div>

                <!-- Seats Progress (if limited) -->
                <?php if ($e['max_seats'] > 0): ?>
                <div style="margin-bottom: 16px;">
                    <div style="width: 100%; height: 6px; background: #e2e8f0; border-radius: 3px; overflow: hidden;">
                        <div style="height: 100%; width: <?php echo min(100, ($e['booked_count'] / $e['max_seats']) * 100); ?>%; background: <?php echo $seats_full ? '#ef4444' : $cat['accent']; ?>; border-radius: 3px; transition: width 0.3s;"></div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Action Button -->
                <?php if ($is_booked): ?>
                <form method="POST">
                    <input type="hidden" name="cancel_booking" value="1">
                    <input type="hidden" name="event_listing_id" value="<?php echo $e['id']; ?>">
                    <button type="submit" onclick="return confirm('Cancel your booking for this event?')" style="width: 100%; padding: 12px; border-radius: 10px; border: 1px solid #fecaca; background: #fff5f5; color: #ef4444; font-weight: 700; font-size: 0.85rem; cursor: pointer; transition: all 0.2s; display: flex; align-items: center; justify-content: center; gap: 8px;" onmouseover="this.style.background='#ef4444'; this.style.color='white';" onmouseout="this.style.background='#fff5f5'; this.style.color='#ef4444';">
                        <i data-lucide="x-circle" style="width: 16px;"></i> Cancel Booking
                    </button>
                </form>
                <?php elseif ($seats_full): ?>
                <button disabled style="width: 100%; padding: 12px; border-radius: 10px; border: 1px solid #e2e8f0; background: #f1f5f9; color: #94a3b8; font-weight: 700; font-size: 0.85rem; cursor: not-allowed;">
                    Fully Booked
                </button>
                <?php else: ?>
                <form method="POST">
                    <input type="hidden" name="book_event" value="1">
                    <input type="hidden" name="event_listing_id" value="<?php echo $e['id']; ?>">
                    <button type="submit" style="width: 100%; padding: 12px; border-radius: 10px; border: none; background: <?php echo $cat['accent']; ?>; color: white; font-weight: 700; font-size: 0.85rem; cursor: pointer; transition: all 0.2s; display: flex; align-items: center; justify-content: center; gap: 8px; box-shadow: 0 4px 12px <?php echo $cat['accent']; ?>33;" onmouseover="this.style.transform='scale(1.02)';" onmouseout="this.style.transform='';">
                        <i data-lucide="ticket" style="width: 16px;"></i> Book Now
                    </button>
                </form>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- Toasts -->
    <?php if (isset($_GET['booked'])): ?>
    <div id="toast" style="position: fixed; bottom: 30px; right: 30px; background: #10b981; color: white; padding: 14px 24px; border-radius: 10px; font-weight: 700; font-size: 0.85rem; box-shadow: 0 10px 25px rgba(16,185,129,0.3); z-index: 9999; animation: slideUp 0.3s ease-out;">✓ Event booked successfully!</div>
    <script>setTimeout(() => document.getElementById('toast')?.remove(), 3000);</script>
    <?php elseif (isset($_GET['cancelled'])): ?>
    <div id="toast" style="position: fixed; bottom: 30px; right: 30px; background: #f59e0b; color: white; padding: 14px 24px; border-radius: 10px; font-weight: 700; font-size: 0.85rem; box-shadow: 0 10px 25px rgba(245,158,11,0.3); z-index: 9999; animation: slideUp 0.3s ease-out;">Booking cancelled.</div>
    <script>setTimeout(() => document.getElementById('toast')?.remove(), 3000);</script>
    <?php elseif (isset($_GET['full'])): ?>
    <div id="toast" style="position: fixed; bottom: 30px; right: 30px; background: #ef4444; color: white; padding: 14px 24px; border-radius: 10px; font-weight: 700; font-size: 0.85rem; box-shadow: 0 10px 25px rgba(239,68,68,0.3); z-index: 9999; animation: slideUp 0.3s ease-out;">⚠ This event is fully booked.</div>
    <script>setTimeout(() => document.getElementById('toast')?.remove(), 3000);</script>
    <?php elseif (isset($_GET['already'])): ?>
    <div id="toast" style="position: fixed; bottom: 30px; right: 30px; background: #3b82f6; color: white; padding: 14px 24px; border-radius: 10px; font-weight: 700; font-size: 0.85rem; box-shadow: 0 10px 25px rgba(59,130,246,0.3); z-index: 9999; animation: slideUp 0.3s ease-out;">You've already booked this event.</div>
    <script>setTimeout(() => document.getElementById('toast')?.remove(), 3000);</script>
    <?php endif; ?>

    <!-- Event Details Modal -->
    <div id="eventDetailModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; align-items: center; justify-content: center;">
        <div class="card animate-fade-in" style="width: 100%; max-width: 640px; padding: 0; background: white; border-radius: 16px; position: relative; max-height: 90vh; overflow-y: auto;">
            <!-- Color Bar -->
            <div id="ed_colorbar" style="height: 5px; border-radius: 16px 16px 0 0;"></div>
            <div style="padding: 32px;">
                <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 20px;">
                    <div>
                        <span id="ed_category" style="font-size: 0.7rem; font-weight: 700; padding: 4px 12px; border-radius: 20px; display: inline-block; margin-bottom: 10px;"></span>
                        <h3 id="ed_title" style="font-size: 1.5rem; font-weight: 800; color: #1e293b;"></h3>
                    </div>
                    <button onclick="document.getElementById('eventDetailModal').style.display='none'" style="background: none; border: none; cursor: pointer; color: #94a3b8; padding: 8px;"><i data-lucide="x"></i></button>
                </div>

                <div style="display: flex; gap: 10px; flex-wrap: wrap; margin-bottom: 24px;">
                    <span id="ed_status" style="font-size: 0.75rem; padding: 4px 12px; border-radius: 99px; font-weight: 800; text-transform: uppercase;"></span>
                    <span id="ed_datetime" style="font-size: 0.75rem; background: #f1f5f9; color: #475569; padding: 4px 12px; border-radius: 99px; font-weight: 700;"></span>
                    <span id="ed_location" style="display: none; font-size: 0.75rem; background: #f1f5f9; color: #475569; padding: 4px 12px; border-radius: 99px; font-weight: 700;"></span>
                </div>

                <div style="margin-bottom: 24px;">
                    <h4 style="font-size: 0.8rem; font-weight: 800; color: #94a3b8; text-transform: uppercase; margin-bottom: 10px;">Description</h4>
                    <p id="ed_description" style="color: #475569; font-size: 0.95rem; line-height: 1.7; background: #f8fafc; padding: 16px; border-radius: 12px; border: 1px solid #f1f5f9;"></p>
                </div>

                <!-- Seats Info -->
                <div id="ed_seats_section" style="margin-bottom: 24px; padding: 16px; background: #f8fafc; border-radius: 12px; border: 1px solid #f1f5f9;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                        <span style="font-size: 0.8rem; font-weight: 800; color: #94a3b8; text-transform: uppercase;">Availability</span>
                        <span id="ed_seats_text" style="font-size: 0.85rem; font-weight: 700; color: #1e293b;"></span>
                    </div>
                    <div style="width: 100%; height: 8px; background: #e2e8f0; border-radius: 4px; overflow: hidden;">
                        <div id="ed_seats_bar" style="height: 100%; border-radius: 4px; transition: width 0.4s;"></div>
                    </div>
                </div>

                <!-- Agenda -->
                <div id="ed_agenda_section" style="display: none;">
                    <h4 style="font-size: 0.8rem; font-weight: 800; color: #94a3b8; text-transform: uppercase; margin-bottom: 20px;">Event Agenda</h4>
                    <div id="ed_agenda" style="display: flex; flex-direction: column;"></div>
                </div>
            </div>
        </div>
    </div>
</main>

<style>
    @keyframes slideUp {
        from { transform: translateY(20px); opacity: 0; }
        to { transform: translateY(0); opacity: 1; }
    }
</style>

<script>
function filterCategory(cat) {
    document.querySelectorAll('.cat-filter').forEach(btn => {
        const isActive = btn.getAttribute('data-cat') === cat;
        btn.style.background = isActive ? '#1e293b' : 'white';
        btn.style.color = isActive ? 'white' : '#64748b';
    });
    document.querySelectorAll('.event-card').forEach(card => {
        card.style.display = (cat === 'all' || card.getAttribute('data-category') === cat) ? '' : 'none';
    });
}

function filterCards() {
    const query = document.getElementById('searchInput').value.toLowerCase();
    document.querySelectorAll('.event-card').forEach(card => {
        card.style.display = card.textContent.toLowerCase().includes(query) ? '' : 'none';
    });
}

const catColors = {
    'Workshop': {bg: '#fffbeb', text: '#f59e0b', accent: '#f59e0b'},
    'Seminar': {bg: '#eff6ff', text: '#3b82f6', accent: '#3b82f6'},
    'Conference': {bg: '#f5f3ff', text: '#8b5cf6', accent: '#8b5cf6'},
    'Meetup': {bg: '#ecfdf5', text: '#10b981', accent: '#10b981'},
    'Training': {bg: '#fdf2f8', text: '#ec4899', accent: '#ec4899'},
    'Other': {bg: '#f3f4f6', text: '#6b7280', accent: '#6b7280'}
};

function showEventDetail(e) {
    const colors = catColors[e.category] || catColors['Other'];
    
    document.getElementById('ed_colorbar').style.background = colors.accent;
    document.getElementById('ed_title').innerText = e.title;
    document.getElementById('ed_description').innerText = e.description || 'No additional description provided.';
    
    // Category
    const catEl = document.getElementById('ed_category');
    catEl.innerText = e.category;
    catEl.style.background = colors.bg;
    catEl.style.color = colors.text;
    
    // Status
    const statusEl = document.getElementById('ed_status');
    statusEl.innerText = e.status || 'Open';
    statusEl.style.background = colors.bg;
    statusEl.style.color = colors.accent;
    
    // Date/Time
    const dt = new Date(e.event_date);
    document.getElementById('ed_datetime').innerText = dt.toLocaleDateString('en-US', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' }) + ' · ' + dt.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' });
    
    // Location
    const locEl = document.getElementById('ed_location');
    if (e.location) {
        locEl.style.display = '';
        locEl.innerText = '📍 ' + e.location;
    } else {
        locEl.style.display = 'none';
    }
    
    // Seats
    const seatsSection = document.getElementById('ed_seats_section');
    if (e.max_seats > 0) {
        seatsSection.style.display = '';
        const booked = parseInt(e.booked_seats) || 0;
        const pct = Math.min(100, (booked / e.max_seats) * 100);
        document.getElementById('ed_seats_text').innerText = (e.max_seats - booked) + ' of ' + e.max_seats + ' seats available';
        const bar = document.getElementById('ed_seats_bar');
        bar.style.width = pct + '%';
        bar.style.background = pct >= 100 ? '#ef4444' : colors.accent;
    } else {
        seatsSection.style.display = 'none';
    }
    
    // Agenda
    const agendaSection = document.getElementById('ed_agenda_section');
    const agendaList = document.getElementById('ed_agenda');
    agendaList.innerHTML = '';
    
    if (e.agenda) {
        try {
            const agenda = JSON.parse(e.agenda);
            if (agenda && agenda.length > 0) {
                agendaSection.style.display = 'block';
                agenda.forEach((item, index) => {
                    const isLast = index === agenda.length - 1;
                    agendaList.innerHTML += `
                        <div style="display: flex; gap: 20px;">
                            <div style="display: flex; flex-direction: column; align-items: center; width: 60px;">
                                <div style="width: 12px; height: 12px; border-radius: 50%; background: ${colors.accent}; border: 3px solid ${colors.bg}; z-index: 1;"></div>
                                ${!isLast ? `<div style="flex: 1; width: 2px; background: #e2e8f0; margin: 4px 0;"></div>` : ''}
                            </div>
                            <div style="padding-bottom: 24px; flex: 1;">
                                <p style="font-size: 0.75rem; font-weight: 800; color: ${colors.accent}; margin-bottom: 4px;">${item.time}</p>
                                <p style="font-size: 0.95rem; font-weight: 700; color: #1e293b;">${item.topic}</p>
                            </div>
                        </div>
                    `;
                });
            } else { agendaSection.style.display = 'none'; }
        } catch(err) { agendaSection.style.display = 'none'; }
    } else { agendaSection.style.display = 'none'; }
    
    document.getElementById('eventDetailModal').style.display = 'flex';
    lucide.createIcons();
}
</script>

<?php include '../includes/footer.php'; ?>
