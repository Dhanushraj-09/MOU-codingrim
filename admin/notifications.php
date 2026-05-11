<?php
// admin/notifications.php
session_start();
if ($_SESSION['role'] !== 'admin') { header("Location: ../auth/login.php"); exit(); }
require_once '../config/db.php';

$current_user_id = $_SESSION['user_id'] ?? 1;

// Handle Send Notification
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_notif'])) {
    $receiver_id = $_POST['receiver_id'];
    $message = $_POST['message'];
    $stmt = $pdo->prepare("INSERT INTO notifications (sender_id, receiver_id, message) VALUES (?, ?, ?)");
    $stmt->execute([$current_user_id, $receiver_id, $message]);
    header("Location: notifications.php?success=1");
    exit();
}

// Fetch all college users
$college_users = $pdo->query("SELECT u.id, u.name, c.college_name 
                             FROM users u 
                             JOIN colleges c ON u.college_id = c.id 
                             WHERE u.role = 'college'")->fetchAll();

// Fetch notifications (Inquiries from colleges and replies)
$notifs = $pdo->query("SELECT n.*, sender.name as sender_name, receiver.name as receiver_name 
                      FROM notifications n
                      JOIN users sender ON n.sender_id = sender.id
                      JOIN users receiver ON n.receiver_id = receiver.id
                      ORDER BY n.created_at DESC")->fetchAll();

$page_title = "System Notifications";
include '../includes/header.php';
include '../includes/sidebar.php';
?>

<main class="main-content">
    <?php include '../includes/topbar.php'; ?>

    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 2.5rem;">
        <div>
            <h1 style="font-size: 2.25rem; font-weight: 800; color: #1e293b;">Inquiries & Notifications</h1>
            <p style="color: #64748b; font-size: 1.1rem; margin-top: 8px;">Communicate with institutional partners and manage system alerts.</p>
        </div>
        <button onclick="document.getElementById('composeModal').style.display='flex'" class="btn-primary" style="width: auto; padding: 12px 24px; border-radius: 10px; display: flex; align-items: center; gap: 10px;">
            <i data-lucide="send" style="width: 20px;"></i> Compose Message
        </button>
    </div>

    <!-- Notifications List -->
    <div style="display: flex; flex-direction: column; gap: 16px;">
        <?php if (empty($notifs)): ?>
            <div class="card" style="text-align: center; padding: 60px; color: #94a3b8;">
                <i data-lucide="mail-open" style="width: 48px; height: 48px; margin-bottom: 16px; opacity: 0.5;"></i>
                <p>No notifications or inquiries found.</p>
            </div>
        <?php endif; ?>

        <?php foreach ($notifs as $n): ?>
            <?php 
                $is_from_admin = $n['sender_id'] == $current_user_id;
                $card_style = $is_from_admin ? "border-left: 4px solid #94a3b8; background: #f8fafc;" : "border-left: 4px solid #2563eb;";
            ?>
            <div class="card" style="padding: 24px; <?php echo $card_style; ?>">
                <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 12px;">
                    <div style="display: flex; align-items: center; gap: 12px;">
                        <div style="width: 32px; height: 32px; border-radius: 50%; background: <?php echo $is_from_admin ? '#cbd5e1' : '#dbeafe'; ?>; color: <?php echo $is_from_admin ? '#475569' : '#1e40af'; ?>; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 0.75rem;">
                            <?php echo substr($n['sender_name'], 0, 1); ?>
                        </div>
                        <div>
                            <p style="font-weight: 800; font-size: 0.95rem; color: #1e293b;">
                                <?php echo htmlspecialchars($n['sender_name']); ?> 
                                <span style="font-weight: 500; color: #64748b; font-size: 0.8rem;">to</span> 
                                <?php echo htmlspecialchars($n['receiver_name']); ?>
                            </p>
                            <p style="font-size: 0.75rem; color: #94a3b8; font-weight: 600;"><?php echo date('M d, Y • h:i A', strtotime($n['created_at'])); ?></p>
                        </div>
                    </div>
                    <?php if (!$is_from_admin): ?>
                        <button onclick="openReplyModal(<?php echo $n['sender_id']; ?>, '<?php echo addslashes($n['sender_name']); ?>')" class="btn-secondary" style="width: auto; padding: 6px 16px; font-size: 0.8rem; border-radius: 8px;">
                            <i data-lucide="reply" style="width: 14px; margin-right: 6px;"></i> Reply
                        </button>
                    <?php endif; ?>
                </div>
                <div style="color: #475569; font-size: 0.95rem; line-height: 1.6; padding-left: 44px;">
                    <?php echo nl2br(htmlspecialchars($n['message'])); ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Compose/Reply Modal -->
    <div id="composeModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; align-items: center; justify-content: center;">
        <div class="card" style="width: 100%; max-width: 500px; padding: 32px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
                <h3 id="modalTitle" style="font-size: 1.25rem; font-weight: 800; color: #1e293b;">Compose Message</h3>
                <button onclick="document.getElementById('composeModal').style.display='none'" style="background: none; border: none; cursor: pointer; color: #94a3b8;"><i data-lucide="x"></i></button>
            </div>
            <form action="notifications.php" method="POST">
                <input type="hidden" name="send_notif" value="1">
                <div class="form-group">
                    <label>Recipient</label>
                    <div class="input-wrapper" id="recipientWrapper">
                        <select name="receiver_id" id="receiverSelect" required style="width: 100%; padding: 12px; border: none; background: #f3f4f6; border-radius: 8px; font-weight: 600;">
                            <option value="">Select a college representative...</option>
                            <?php foreach ($college_users as $u): ?>
                                <option value="<?php echo $u['id']; ?>"><?php echo htmlspecialchars($u['name'] . ' (' . $u['college_name'] . ')'); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div id="replyToBox" style="display: none; padding: 12px; background: #f1f5f9; border-radius: 8px; font-weight: 700; color: #1e293b;"></div>
                    <input type="hidden" name="receiver_id" id="replyReceiverId" disabled>
                </div>
                <div class="form-group">
                    <label>Message Content</label>
                    <div class="input-wrapper">
                        <textarea name="message" required style="width: 100%; height: 150px; padding: 12px; border: none; background: #f3f4f6; border-radius: 8px; font-family: inherit; font-size: 0.95rem; resize: none;"></textarea>
                    </div>
                </div>
                <div style="display: flex; justify-content: flex-end; gap: 12px; margin-top: 10px;">
                    <button type="button" onclick="document.getElementById('composeModal').style.display='none'" class="btn-secondary" style="background: #f1f5f9; width: auto; padding: 10px 24px;">Cancel</button>
                    <button type="submit" class="btn-primary" style="width: auto; padding: 10px 32px;">Send Message</button>
                </div>
            </form>
        </div>
    </div>
</main>

<script>
function openReplyModal(senderId, senderName) {
    document.getElementById('modalTitle').innerText = 'Reply to ' + senderName;
    document.getElementById('recipientWrapper').style.display = 'none';
    document.getElementById('receiverSelect').disabled = true;
    
    document.getElementById('replyToBox').style.display = 'block';
    document.getElementById('replyToBox').innerText = 'To: ' + senderName;
    document.getElementById('replyReceiverId').disabled = false;
    document.getElementById('replyReceiverId').value = senderId;
    
    document.getElementById('composeModal').style.display = 'flex';
}

// Reset modal on close (optional, but good practice)
document.addEventListener('click', function(e) {
    if (e.target.id === 'composeModal') {
        document.getElementById('composeModal').style.display = 'none';
        // Reset state
        document.getElementById('modalTitle').innerText = 'Compose Message';
        document.getElementById('recipientWrapper').style.display = 'block';
        document.getElementById('receiverSelect').disabled = false;
        document.getElementById('replyToBox').style.display = 'none';
        document.getElementById('replyReceiverId').disabled = true;
    }
});
</script>

<?php include '../includes/footer.php'; ?>
