<?php
// college/notifications.php
session_start();
if ($_SESSION['role'] !== 'college') { header("Location: ../auth/login.php"); exit(); }
require_once '../config/db.php';

$current_user_id = $_SESSION['user_id'];
$college_id = $_SESSION['college_id'];

// Handle Send Inquiry
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_inquiry'])) {
    $message = $_POST['message'];
    // Send to a default admin (id 1) or all admins
    $admin_id = 1; 
    $stmt = $pdo->prepare("INSERT INTO notifications (sender_id, receiver_id, message) VALUES (?, ?, ?)");
    $stmt->execute([$current_user_id, $admin_id, $message]);
    header("Location: notifications.php?success=1");
    exit();
}

// Fetch notifications (Inquiries sent and replies received)
$notifs = $pdo->prepare("SELECT n.*, sender.name as sender_name 
                        FROM notifications n
                        JOIN users sender ON n.sender_id = sender.id
                        WHERE n.sender_id = ? OR n.receiver_id = ?
                        ORDER BY n.created_at DESC");
$notifs->execute([$current_user_id, $current_user_id]);
$notifs = $notifs->fetchAll();

$page_title = "Inquiries & Notifications";
include '../includes/header.php';
include '../includes/sidebar.php';
?>

<main class="main-content">
    <?php include '../includes/topbar.php'; ?>

    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 2.5rem;">
        <div>
            <h1 style="font-size: 2.25rem; font-weight: 800; color: #1e293b;">Inquiries & Notifications</h1>
            <p style="color: #64748b; font-size: 1.1rem; margin-top: 8px;">Direct communication channel with system administrators.</p>
        </div>
        <button onclick="document.getElementById('composeModal').style.display='flex'" class="btn-primary" style="width: auto; padding: 12px 24px; border-radius: 10px; display: flex; align-items: center; gap: 10px;">
            <i data-lucide="plus-circle" style="width: 20px;"></i> Send New Inquiry
        </button>
    </div>

    <!-- Notifications List -->
    <div style="display: flex; flex-direction: column; gap: 16px;">
        <?php if (empty($notifs)): ?>
            <div class="card" style="text-align: center; padding: 60px; color: #94a3b8;">
                <i data-lucide="message-square" style="width: 48px; height: 48px; margin-bottom: 16px; opacity: 0.5;"></i>
                <p>No messages or inquiries yet. Need help? Send an inquiry above.</p>
            </div>
        <?php endif; ?>

        <?php foreach ($notifs as $n): ?>
            <?php 
                $is_from_me = $n['sender_id'] == $current_user_id;
                $card_style = $is_from_me ? "border-left: 4px solid #94a3b8; background: #f8fafc;" : "border-left: 4px solid #2563eb;";
            ?>
            <div class="card" style="padding: 24px; <?php echo $card_style; ?>">
                <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 12px;">
                    <div style="display: flex; align-items: center; gap: 12px;">
                        <div style="width: 32px; height: 32px; border-radius: 50%; background: <?php echo $is_from_me ? '#cbd5e1' : '#dbeafe'; ?>; color: <?php echo $is_from_me ? '#475569' : '#1e40af'; ?>; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 0.75rem;">
                            <?php echo substr($n['sender_name'], 0, 1); ?>
                        </div>
                        <div>
                            <p style="font-weight: 800; font-size: 0.95rem; color: #1e293b;">
                                <?php echo $is_from_me ? 'You' : htmlspecialchars($n['sender_name']); ?>
                                <span style="font-weight: 500; color: #64748b; font-size: 0.8rem;"><?php echo $is_from_me ? '(Sent Inquiry)' : '(Admin Response)'; ?></span>
                            </p>
                            <p style="font-size: 0.75rem; color: #94a3b8; font-weight: 600;"><?php echo date('M d, Y • h:i A', strtotime($n['created_at'])); ?></p>
                        </div>
                    </div>
                </div>
                <div style="color: #475569; font-size: 0.95rem; line-height: 1.6; padding-left: 44px;">
                    <?php echo nl2br(htmlspecialchars($n['message'])); ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Compose Modal -->
    <div id="composeModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; align-items: center; justify-content: center;">
        <div class="card" style="width: 100%; max-width: 500px; padding: 32px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
                <h3 style="font-size: 1.25rem; font-weight: 800; color: #1e293b;">New Inquiry</h3>
                <button onclick="document.getElementById('composeModal').style.display='none'" style="background: none; border: none; cursor: pointer; color: #94a3b8;"><i data-lucide="x"></i></button>
            </div>
            <form action="notifications.php" method="POST">
                <input type="hidden" name="send_inquiry" value="1">
                <div class="form-group">
                    <label>Briefly describe your inquiry/issue</label>
                    <div class="input-wrapper">
                        <textarea name="message" required placeholder="Type your message here..." style="width: 100%; height: 150px; padding: 12px; border: none; background: #f3f4f6; border-radius: 8px; font-family: inherit; font-size: 0.95rem; resize: none;"></textarea>
                    </div>
                </div>
                <div style="display: flex; justify-content: flex-end; gap: 12px; margin-top: 10px;">
                    <button type="button" onclick="document.getElementById('composeModal').style.display='none'" class="btn-secondary" style="background: #f1f5f9; width: auto; padding: 10px 24px;">Cancel</button>
                    <button type="submit" class="btn-primary" style="width: auto; padding: 10px 32px;">Submit Inquiry</button>
                </div>
            </form>
        </div>
    </div>
</main>

<?php include '../includes/footer.php'; ?>
