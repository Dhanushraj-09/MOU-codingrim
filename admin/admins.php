<?php
// admin/admins.php
session_start();
if ($_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}
require_once '../config/db.php';

// Handle Edit Admin
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_admin'])) {
    $user_id = $_POST['user_id'];
    $name = $_POST['name'];
    $email = $_POST['email'];
    
    if (!empty($_POST['password'])) {
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE users SET name = ?, email = ?, password = ? WHERE id = ? AND role = 'admin'");
        $stmt->execute([$name, $email, $password, $user_id]);
    } else {
        $stmt = $pdo->prepare("UPDATE users SET name = ?, email = ? WHERE id = ? AND role = 'admin'");
        $stmt->execute([$name, $email, $user_id]);
    }
    header("Location: admins.php?updated=1");
    exit();
}

$admins = $pdo->query("SELECT * FROM users WHERE role = 'admin' ORDER BY id DESC")->fetchAll();
$page_title = "Admin Management";
include '../includes/header.php';
include '../includes/sidebar.php';
?>

<main class="main-content">
    <?php include '../includes/topbar.php'; ?>

    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 2.5rem;">
        <div>
            <h1 style="font-size: 2.25rem; font-weight: 800; color: #1e293b;">Admin Management</h1>
            <p style="color: #64748b; font-size: 1.1rem; margin-top: 8px;">Control system access and manage administrative privileges.</p>
        </div>
        <button onclick="openAddModal()" class="btn-primary" style="width: auto; padding: 12px 24px; border-radius: 10px; display: flex; align-items: center; gap: 10px;">
            <i data-lucide="user-plus" style="width: 20px;"></i> Add Administrator
        </button>
    </div>

    <!-- Modals (Add / Edit) -->
    <div id="adminModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; align-items: center; justify-content: center;">
        <div class="card" style="width: 100%; max-width: 600px; padding: 32px; border: none; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.1);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
                <h3 id="modalTitle" style="font-size: 1.25rem; font-weight: 800; color: #1e293b;">Register New Admin</h3>
                <button onclick="closeModal()" style="background: none; border: none; cursor: pointer; color: #94a3b8;"><i data-lucide="x"></i></button>
            </div>
            <form id="adminForm" action="admins.php" method="POST" style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px;">
                <input type="hidden" name="user_id" id="formUserId">
                <input type="hidden" name="add_admin" id="formActionAdd" value="1">
                <input type="hidden" name="edit_admin" id="formActionEdit" value="" disabled>

                <div class="form-group">
                    <label>Full Name</label>
                    <div class="input-wrapper"><input type="text" name="name" id="formName" placeholder="Admin name" required></div>
                </div>
                <div class="form-group">
                    <label>Email Address</label>
                    <div class="input-wrapper"><input type="email" name="email" id="formEmail" placeholder="admin@mousystem.com" required></div>
                </div>
                <div class="form-group" style="grid-column: span 2;">
                    <label id="passLabel">Password</label>
                    <div class="input-wrapper"><input type="password" name="password" id="formPass" placeholder="••••••••"></div>
                    <small id="passHint" style="color: #94a3b8; display: none;">Leave blank to keep current password.</small>
                </div>
                <div style="grid-column: span 2; display: flex; justify-content: flex-end; gap: 12px; margin-top: 10px;">
                    <button type="button" onclick="closeModal()" class="btn-secondary" style="background: #f1f5f9; width: auto; padding: 12px 24px;">Cancel</button>
                    <button type="submit" id="submitBtn" class="btn-primary" style="width: auto; padding: 12px 32px;">Create Admin</button>
                </div>
            </form>
        </div>
    </div>


    <!-- Admin List -->
    <div class="card" style="padding: 0; overflow: hidden;">
        <table style="width: 100%; border-collapse: collapse; text-align: left;">
            <thead>
                <tr style="background: #f8fafc; border-bottom: 1px solid var(--border-color);">
                    <th style="padding: 16px 24px; font-size: 0.75rem; font-weight: 800; color: #64748b; text-transform: uppercase;">Team Member</th>
                    <th style="padding: 16px 24px; font-size: 0.75rem; font-weight: 800; color: #64748b; text-transform: uppercase;">System Email</th>
                    <th style="padding: 16px 24px; font-size: 0.75rem; font-weight: 800; color: #64748b; text-transform: uppercase;">Access Level</th>
                    <th style="padding: 16px 24px; font-size: 0.75rem; font-weight: 800; color: #64748b; text-transform: uppercase;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($admins as $a): ?>
                <tr style="border-bottom: 1px solid var(--border-color); transition: 0.2s;" onmouseover="this.style.background='#fcfdfe'" onmouseout="this.style.background='white'">
                    <td style="padding: 20px 24px;">
                        <div style="display: flex; align-items: center; gap: 12px;">
                            <div style="width: 36px; height: 36px; background: #ea580c1a; color: #ea580c; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 0.8rem;">
                                <?php echo substr($a['name'], 0, 1) . substr(strstr($a['name'], ' '), 1, 1); ?>
                            </div>
                            <span style="font-weight: 700; color: #1e293b;"><?php echo htmlspecialchars($a['name']); ?></span>
                        </div>
                    </td>
                    <td style="padding: 20px 24px; color: #64748b; font-size: 0.9rem; font-weight: 600;"><?php echo htmlspecialchars($a['email']); ?></td>
                    <td style="padding: 20px 24px;">
                        <?php if($a['id'] == 1): ?>
                            <span style="background: #eff6ff; color: #2563eb; padding: 4px 10px; border-radius: 99px; font-size: 0.7rem; font-weight: 800; text-transform: uppercase;">Super Admin</span>
                        <?php else: ?>
                            <span style="background: #f1f5f9; color: #64748b; padding: 4px 10px; border-radius: 99px; font-size: 0.7rem; font-weight: 800; text-transform: uppercase;">Admin</span>
                        <?php endif; ?>
                    </td>
                    <td style="padding: 20px 24px;">
                        <div style="display: flex; gap: 10px;">
                            <button onclick='openEditModal(<?php echo json_encode($a); ?>)' title="Profile/Edit" style="background: none; border: none; cursor: pointer; color: #64748b;"><i data-lucide="edit" style="width: 18px;"></i></button>
                            <?php if($a['id'] != 1): ?>
                                <button title="Remove" style="background: none; border: none; cursor: pointer; color: #ef4444;"><i data-lucide="user-minus" style="width: 18px;"></i></button>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <!-- Success Toasts -->
    <?php if (isset($_GET['success']) || isset($_GET['deleted']) || isset($_GET['updated'])): ?>
    <div id="toast" style="position: fixed; bottom: 30px; right: 30px; background: #10b981; color: white; padding: 14px 24px; border-radius: 10px; font-weight: 700; font-size: 0.85rem; box-shadow: 0 10px 25px rgba(16,185,129,0.3); z-index: 9999; animation: slideUp 0.3s ease-out;">
        <?php 
            if (isset($_GET['success'])) echo '✓ Admin account created successfully!';
            elseif (isset($_GET['deleted'])) echo '✓ Admin account deleted!';
            else echo '✓ Admin account updated successfully!';
        ?>
    </div>
    <script>setTimeout(() => document.getElementById('toast')?.remove(), 3000);</script>
    <?php endif; ?>
</main>

<script>
function openAddModal() {
    document.getElementById('modalTitle').innerText = 'Register New Admin';
    document.getElementById('formActionAdd').disabled = false;
    document.getElementById('formActionEdit').disabled = true;
    document.getElementById('formActionEdit').value = '';
    document.getElementById('formUserId').value = '';
    document.getElementById('formName').value = '';
    document.getElementById('formEmail').value = '';
    document.getElementById('formPass').required = true;
    document.getElementById('passHint').style.display = 'none';
    document.getElementById('submitBtn').innerText = 'Create Admin';
    document.getElementById('adminModal').style.display = 'flex';
}

function openEditModal(user) {
    document.getElementById('modalTitle').innerText = 'Edit Admin: ' + user.name;
    document.getElementById('formActionAdd').disabled = true;
    document.getElementById('formActionEdit').disabled = false;
    document.getElementById('formActionEdit').value = '1';
    document.getElementById('formUserId').value = user.id;
    document.getElementById('formName').value = user.name;
    document.getElementById('formEmail').value = user.email;
    document.getElementById('formPass').required = false;
    document.getElementById('passHint').style.display = 'block';
    document.getElementById('submitBtn').innerText = 'Update Admin';
    document.getElementById('adminModal').style.display = 'flex';
}

function closeModal() {
    document.getElementById('adminModal').style.display = 'none';
}
</script>

<style>
    @keyframes slideUp { from { transform: translateY(20px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }
</style>

<?php include '../includes/footer.php'; ?>
