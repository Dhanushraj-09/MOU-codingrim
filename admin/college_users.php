<?php
// admin/college_users.php
session_start();
if ($_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}
require_once '../config/db.php';

// Handle Add College User
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_user'])) {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $college_id = $_POST['college_id'];
    $phone = $_POST['phone'] ?? '';
    $designation = $_POST['designation'] ?? '';
    $department = $_POST['department'] ?? '';
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    
    $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role, college_id, phone, designation, department) VALUES (?, ?, ?, 'college', ?, ?, ?, ?)");
    $stmt->execute([$name, $email, $password, $college_id, $phone, $designation, $department]);
    header("Location: college_users.php?success=1");
    exit();
}

// Handle Edit College User
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_user'])) {
    $user_id = $_POST['user_id'];
    $name = $_POST['name'];
    $email = $_POST['email'];
    $college_id = $_POST['college_id'];
    $phone = $_POST['phone'] ?? '';
    $designation = $_POST['designation'] ?? '';
    $department = $_POST['department'] ?? '';
    
    if (!empty($_POST['password'])) {
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE users SET name = ?, email = ?, password = ?, college_id = ?, phone = ?, designation = ?, department = ? WHERE id = ?");
        $stmt->execute([$name, $email, $password, $college_id, $phone, $designation, $department, $user_id]);
    } else {
        $stmt = $pdo->prepare("UPDATE users SET name = ?, email = ?, college_id = ?, phone = ?, designation = ?, department = ? WHERE id = ?");
        $stmt->execute([$name, $email, $college_id, $phone, $designation, $department, $user_id]);
    }
    header("Location: college_users.php?updated=1");
    exit();
}

// Handle Delete User
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_user'])) {
    $user_id = $_POST['user_id'];
    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ? AND role = 'college'");
    $stmt->execute([$user_id]);
    header("Location: college_users.php?deleted=1");
    exit();
}

$users = $pdo->query("SELECT u.*, c.college_name 
                      FROM users u 
                      JOIN colleges c ON u.college_id = c.id 
                      WHERE u.role = 'college' 
                      ORDER BY u.id DESC")->fetchAll();
$colleges = $pdo->query("SELECT id, college_name FROM colleges ORDER BY college_name ASC")->fetchAll();

$page_title = "College User Management";
include '../includes/header.php';
include '../includes/sidebar.php';
?>

<main class="main-content">
    <?php include '../includes/topbar.php'; ?>

    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 2.5rem;">
        <div>
            <h1 style="font-size: 2.25rem; font-weight: 800; color: #1e293b;">College User Management</h1>
            <p style="color: #64748b; font-size: 1.1rem; margin-top: 8px;">Create and manage login credentials for institutional partners.</p>
        </div>
        <button onclick="openAddModal()" class="btn-primary" style="width: auto; padding: 12px 24px; border-radius: 10px; display: flex; align-items: center; gap: 10px;">
            <i data-lucide="user-plus" style="width: 20px;"></i> Add College User
        </button>
    </div>

    <!-- Modals (Add / Edit) -->
    <div id="userModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; align-items: center; justify-content: center;">
        <div class="card" style="width: 100%; max-width: 600px; padding: 32px; border: none; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.1);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
                <h3 id="modalTitle" style="font-size: 1.25rem; font-weight: 800; color: #1e293b;">Register New User</h3>
                <button onclick="closeModal()" style="background: none; border: none; cursor: pointer; color: #94a3b8;"><i data-lucide="x"></i></button>
            </div>
            <form id="userForm" action="college_users.php" method="POST" style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px;">
                <input type="hidden" name="user_id" id="formUserId">
                <input type="hidden" name="add_user" id="formActionAdd" value="1">
                <input type="hidden" name="edit_user" id="formActionEdit" value="" disabled>

                <div class="form-group" style="grid-column: span 2;">
                    <label>Associated Institution</label>
                    <div class="input-wrapper">
                        <select name="college_id" id="formCollegeId" required style="width: 100%; padding: 12px; border: none; background: #f3f4f6; border-radius: 8px; font-weight: 600;">
                            <option value="">Select a college...</option>
                            <?php foreach($colleges as $c): ?>
                                <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['college_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label>Representative Name</label>
                    <div class="input-wrapper"><input type="text" name="name" id="formName" placeholder="Contact person name" required></div>
                </div>
                <div class="form-group">
                    <label>Email (Username)</label>
                    <div class="input-wrapper"><input type="email" name="email" id="formEmail" placeholder="user@college.edu" required></div>
                </div>
                <div class="form-group">
                    <label>Phone Number</label>
                    <div class="input-wrapper"><input type="text" name="phone" id="formPhone" placeholder="+1 (555) 000-0000"></div>
                </div>
                <div class="form-group">
                    <label>Designation / Role</label>
                    <div class="input-wrapper"><input type="text" name="designation" id="formDesignation" placeholder="e.g. HOD"></div>
                </div>
                <div class="form-group" style="grid-column: span 2;">
                    <label>Department</label>
                    <div class="input-wrapper"><input type="text" name="department" id="formDepartment" placeholder="e.g. Computer Science"></div>
                </div>
                <div class="form-group" style="grid-column: span 2;">
                    <label id="passLabel">Password</label>
                    <div class="input-wrapper"><input type="password" name="password" id="formPass" placeholder="••••••••"></div>
                    <small id="passHint" style="color: #94a3b8; display: none;">Leave blank to keep current password.</small>
                </div>
                <div style="grid-column: span 2; display: flex; justify-content: flex-end; gap: 12px; margin-top: 10px;">
                    <button type="button" onclick="closeModal()" class="btn-secondary" style="background: #f1f5f9; width: auto; padding: 12px 24px;">Cancel</button>
                    <button type="submit" id="submitBtn" class="btn-primary" style="width: auto; padding: 12px 32px;">Create Account</button>
                </div>
            </form>
        </div>
    </div>


    <!-- User List -->
    <div class="card" style="padding: 0; overflow: hidden;">
        <table style="width: 100%; border-collapse: collapse; text-align: left;">
            <thead>
                <tr style="background: #f8fafc; border-bottom: 1px solid var(--border-color);">
                    <th style="padding: 16px 24px; font-size: 0.75rem; font-weight: 800; color: #64748b; text-transform: uppercase;">User</th>
                    <th style="padding: 16px 24px; font-size: 0.75rem; font-weight: 800; color: #64748b; text-transform: uppercase;">Institution</th>
                    <th style="padding: 16px 24px; font-size: 0.75rem; font-weight: 800; color: #64748b; text-transform: uppercase;">Username</th>
                    <th style="padding: 16px 24px; font-size: 0.75rem; font-weight: 800; color: #64748b; text-transform: uppercase;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($users)): ?>
                    <tr><td colspan="4" style="padding: 40px; text-align: center; color: #94a3b8;">No college users registered yet.</td></tr>
                <?php endif; ?>
                <?php foreach($users as $u): ?>
                <tr style="border-bottom: 1px solid var(--border-color); transition: 0.2s;" onmouseover="this.style.background='#fcfdfe'" onmouseout="this.style.background='white'">
                    <td style="padding: 20px 24px;">
                        <div style="font-weight: 700; color: #1e293b;"><?php echo htmlspecialchars($u['name']); ?></div>
                        <div style="font-size: 0.75rem; color: #94a3b8;"><?php echo htmlspecialchars($u['designation'] ?? 'N/A'); ?> | <?php echo htmlspecialchars($u['department'] ?? 'N/A'); ?></div>
                    </td>
                    <td style="padding: 20px 24px; color: #64748b; font-size: 0.9rem; font-weight: 600;">
                        <i data-lucide="building-2" style="width: 14px; display: inline; vertical-align: -2px; margin-right: 4px;"></i>
                        <?php echo htmlspecialchars($u['college_name']); ?>
                    </td>
                    <td style="padding: 20px 24px;">
                        <div style="color: #2563eb; font-size: 0.9rem; font-weight: 700;"><?php echo htmlspecialchars($u['email']); ?></div>
                        <div style="font-size: 0.75rem; color: #94a3b8;"><?php echo htmlspecialchars($u['phone'] ?? 'No Phone'); ?></div>
                    </td>
                    <td style="padding: 20px 24px;">
                        <div style="display: flex; gap: 10px;">
                            <button onclick='openEditModal(<?php echo json_encode($u); ?>)' title="Edit/View" style="background: none; border: none; cursor: pointer; color: #64748b;"><i data-lucide="eye" style="width: 18px;"></i></button>
                            <form method="POST" style="display: inline;" onsubmit="return confirm('Delete this user account? Access will be revoked immediately.');">
                                <input type="hidden" name="delete_user" value="1">
                                <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                                <button type="submit" title="Remove" style="background: none; border: none; cursor: pointer; color: #ef4444;"><i data-lucide="user-minus" style="width: 18px;"></i></button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Success Toasts -->
    <?php if (isset($_GET['success']) || isset($_GET['deleted']) || isset($_GET['updated'])): ?>
    <div id="toast" style="position: fixed; bottom: 30px; right: 30px; background: #10b981; color: white; padding: 14px 24px; border-radius: 10px; font-weight: 700; font-size: 0.85rem; box-shadow: 0 10px 25px rgba(16,185,129,0.3); z-index: 9999; animation: slideUp 0.3s ease-out;">
        <?php 
            if (isset($_GET['success'])) echo '✓ User account created successfully!';
            elseif (isset($_GET['deleted'])) echo '✓ User account deleted!';
            else echo '✓ User account updated successfully!';
        ?>
    </div>
    <script>setTimeout(() => document.getElementById('toast')?.remove(), 3000);</script>
    <?php endif; ?>
</main>

<script>
function openAddModal() {
    document.getElementById('modalTitle').innerText = 'Register New User';
    document.getElementById('formActionAdd').disabled = false;
    document.getElementById('formActionEdit').disabled = true;
    document.getElementById('formActionEdit').value = '';
    document.getElementById('formUserId').value = '';
    document.getElementById('formName').value = '';
    document.getElementById('formEmail').value = '';
    document.getElementById('formPhone').value = '';
    document.getElementById('formDesignation').value = '';
    document.getElementById('formDepartment').value = '';
    document.getElementById('formCollegeId').value = '';
    document.getElementById('formPass').required = true;
    document.getElementById('passHint').style.display = 'none';
    document.getElementById('submitBtn').innerText = 'Create Account';
    document.getElementById('userModal').style.display = 'flex';
}

function openEditModal(user) {
    document.getElementById('modalTitle').innerText = 'Edit User: ' + user.name;
    document.getElementById('formActionAdd').disabled = true;
    document.getElementById('formActionEdit').disabled = false;
    document.getElementById('formActionEdit').value = '1';
    document.getElementById('formUserId').value = user.id;
    document.getElementById('formName').value = user.name;
    document.getElementById('formEmail').value = user.email;
    document.getElementById('formPhone').value = user.phone || '';
    document.getElementById('formDesignation').value = user.designation || '';
    document.getElementById('formDepartment').value = user.department || '';
    document.getElementById('formCollegeId').value = user.college_id;
    document.getElementById('formPass').required = false;
    document.getElementById('passHint').style.display = 'block';
    document.getElementById('submitBtn').innerText = 'Update Account';
    document.getElementById('userModal').style.display = 'flex';
}

function closeModal() {
    document.getElementById('userModal').style.display = 'none';
}
</script>

<style>
    @keyframes slideUp { from { transform: translateY(20px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }
</style>

<?php include '../includes/footer.php'; ?>
