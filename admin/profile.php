<?php
// admin/profile.php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') { header("Location: ../auth/login.php"); exit(); }
require_once '../config/db.php';

$current_user_id = $_SESSION['user_id'] ?? 1;
$success_msg = "";
$error_msg = "";

// Handle Profile Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $phone = $_POST['phone'] ?? '';
    
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("UPDATE users SET name = ?, email = ?, phone = ? WHERE id = ?");
        $stmt->execute([$name, $email, $phone, $current_user_id]);
        
        // Handle profile image upload
        if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === 0) {
            $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            $ext = strtolower(pathinfo($_FILES['profile_image']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, $allowed)) {
                $upload_dir = '../uploads/profiles/';
                if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
                $filename = 'admin_' . $current_user_id . '_' . time() . '.' . $ext;
                if (move_uploaded_file($_FILES['profile_image']['tmp_name'], $upload_dir . $filename)) {
                    $stmt = $pdo->prepare("UPDATE users SET profile_image = ? WHERE id = ?");
                    $stmt->execute(['uploads/profiles/' . $filename, $current_user_id]);
                }
            }
        }
        
        $_SESSION['name'] = $name;
        $pdo->commit();
        $success_msg = "Profile updated successfully!";
    } catch (Exception $e) {
        $pdo->rollBack();
        $error_msg = "Error updating profile.";
    }
}

// Handle Password Change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current_pw = $_POST['current_pw'];
    $new_pw = $_POST['new_pw'];
    $confirm_pw = $_POST['confirm_pw'];
    
    $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
    $stmt->execute([$current_user_id]);
    $pwd_data = $stmt->fetch();
    
    if (!password_verify($current_pw, $pwd_data['password'])) {
        $error_msg = "Current password is incorrect.";
    } elseif (strlen($new_pw) < 6) {
        $error_msg = "New password must be at least 6 characters.";
    } elseif ($new_pw !== $confirm_pw) {
        $error_msg = "New passwords do not match.";
    } else {
        $hashed = password_hash($new_pw, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
        $stmt->execute([$hashed, $current_user_id]);
        $success_msg = "Password changed successfully!";
    }
}

// Handle System Settings Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_settings'])) {
    foreach ($_POST['settings'] as $key => $value) {
        $stmt = $pdo->prepare("UPDATE settings SET setting_value = ? WHERE setting_key = ?");
        $stmt->execute([$value, $key]);
    }
    if (isset($_FILES['company_logo']) && $_FILES['company_logo']['error'] === 0) {
        $upload_dir = '../uploads/branding/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
        $filename = 'logo_' . time() . '_' . $_FILES['company_logo']['name'];
        if (move_uploaded_file($_FILES['company_logo']['tmp_name'], $upload_dir . $filename)) {
            $stmt = $pdo->prepare("UPDATE settings SET setting_value = ? WHERE setting_key = 'company_logo'");
            $stmt->execute([$filename]);
        }
    }
    $success_msg = "System settings updated!";
}

// Update last activity
$pdo->prepare("UPDATE users SET last_activity = NOW() WHERE id = ?")->execute([$current_user_id]);

// Fetch user data
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$current_user_id]);
$user = $stmt->fetch();

// Fetch all settings
$settings_raw = $pdo->query("SELECT * FROM settings")->fetchAll();
$settings = [];
foreach ($settings_raw as $s) {
    $settings[$s['setting_key']] = $s['setting_value'];
}

$page_title = "Admin Profile & Settings";
include '../includes/header.php';
include '../includes/sidebar.php';

$active_tab = $_GET['tab'] ?? 'profile';
?>

<main class="main-content">
    <?php include '../includes/topbar.php'; ?>

    <div style="margin-bottom: 2.5rem;">
        <h1 style="font-size: 2.25rem; font-weight: 800; color: #1e293b;">Settings & Profile</h1>
        <p style="color: #64748b; font-size: 1.1rem; margin-top: 8px;">Manage your account, security, and system preferences.</p>
    </div>

    <!-- Tab Navigation -->
    <div style="display: flex; gap: 32px; border-bottom: 1px solid #e2e8f0; margin-bottom: 32px;">
        <button onclick="switchTab('profile')" class="profile-tab active" id="tab-profile">
            <i data-lucide="user" style="width: 18px; display: inline-block; vertical-align: -3px; margin-right: 8px;"></i> My Profile
        </button>
        <button onclick="switchTab('security')" class="profile-tab" id="tab-security">
            <i data-lucide="shield" style="width: 18px; display: inline-block; vertical-align: -3px; margin-right: 8px;"></i> Security
        </button>
        <button onclick="switchTab('settings')" class="profile-tab" id="tab-settings">
            <i data-lucide="settings" style="width: 18px; display: inline-block; vertical-align: -3px; margin-right: 8px;"></i> System Settings
        </button>
    </div>

    <!-- ===================== -->
    <!--   TAB 1: MY PROFILE   -->
    <!-- ===================== -->
    <div id="content-profile" class="tab-panel" style="display: <?php echo $active_tab === 'profile' ? 'block' : 'none'; ?>;">
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 24px;">

            <!-- Left Column: Profile Info -->
            <div style="display: flex; flex-direction: column; gap: 24px;">
                <!-- Profile Card -->
                <div class="card" style="padding: 40px; text-align: center;">
                    <div style="position: relative; display: inline-block; margin-bottom: 24px;">
                        <div id="avatar-display" style="width: 120px; height: 120px; border-radius: 50%; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); display: flex; align-items: center; justify-content: center; margin: 0 auto; font-size: 2.5rem; font-weight: 800; color: white; overflow: hidden; border: 4px solid white; box-shadow: 0 8px 24px rgba(0,0,0,0.12);">
                            <?php if ($user['profile_image']): ?>
                                <img src="../<?php echo $user['profile_image']; ?>" style="width: 100%; height: 100%; object-fit: cover;">
                            <?php else: ?>
                                <?php echo strtoupper(substr($user['name'], 0, 1)); ?>
                            <?php endif; ?>
                        </div>
                        <div style="position: absolute; bottom: 4px; right: -4px; width: 32px; height: 32px; background: #10b981; border-radius: 50%; border: 3px solid white; display: flex; align-items: center; justify-content: center;">
                            <i data-lucide="check" style="width: 14px; color: white;"></i>
                        </div>
                    </div>
                    <h2 style="font-size: 1.5rem; font-weight: 800; color: #1e293b; margin-bottom: 4px;"><?php echo htmlspecialchars($user['name']); ?></h2>
                    <p style="color: #64748b; font-weight: 600; margin-bottom: 16px;"><?php echo htmlspecialchars($user['email']); ?></p>
                    <div style="display: flex; gap: 8px; justify-content: center;">
                        <span style="font-size: 0.7rem; background: #eff6ff; color: #2563eb; padding: 4px 12px; border-radius: 99px; font-weight: 800; text-transform: uppercase;">Administrator</span>
                        <span style="font-size: 0.7rem; background: #dcfce7; color: #166534; padding: 4px 12px; border-radius: 99px; font-weight: 800; text-transform: uppercase;"><?php echo $user['status'] ?? 'Active'; ?></span>
                    </div>
                </div>

                <!-- Basic Information -->
                <div class="card" style="padding: 32px;">
                    <h3 style="font-size: 1rem; font-weight: 800; color: #1e293b; margin-bottom: 24px; display: flex; align-items: center; gap: 10px;">
                        <div style="width: 32px; height: 32px; background: #eff6ff; color: #2563eb; border-radius: 8px; display: flex; align-items: center; justify-content: center;"><i data-lucide="contact" style="width: 18px;"></i></div>
                        Basic Information
                    </h3>
                    <div style="display: flex; flex-direction: column; gap: 20px;">
                        <div style="display: flex; justify-content: space-between; align-items: center; padding-bottom: 16px; border-bottom: 1px solid #f1f5f9;">
                            <span style="font-size: 0.85rem; color: #64748b; font-weight: 600;">Full Name</span>
                            <span style="font-weight: 700; color: #1e293b;"><?php echo htmlspecialchars($user['name']); ?></span>
                        </div>
                        <div style="display: flex; justify-content: space-between; align-items: center; padding-bottom: 16px; border-bottom: 1px solid #f1f5f9;">
                            <span style="font-size: 0.85rem; color: #64748b; font-weight: 600;">Email Address</span>
                            <span style="font-weight: 700; color: #1e293b;"><?php echo htmlspecialchars($user['email']); ?></span>
                        </div>
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <span style="font-size: 0.85rem; color: #64748b; font-weight: 600;">Phone Number</span>
                            <span style="font-weight: 700; color: #1e293b;"><?php echo htmlspecialchars($user['phone'] ?? 'Not set'); ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column: Account Info + Activity + Edit -->
            <div style="display: flex; flex-direction: column; gap: 24px;">
                <!-- Account Information -->
                <div class="card" style="padding: 32px;">
                    <h3 style="font-size: 1rem; font-weight: 800; color: #1e293b; margin-bottom: 24px; display: flex; align-items: center; gap: 10px;">
                        <div style="width: 32px; height: 32px; background: #f0fdf4; color: #16a34a; border-radius: 8px; display: flex; align-items: center; justify-content: center;"><i data-lucide="fingerprint" style="width: 18px;"></i></div>
                        Account Information
                    </h3>
                    <div style="display: flex; flex-direction: column; gap: 20px;">
                        <div style="display: flex; justify-content: space-between; align-items: center; padding-bottom: 16px; border-bottom: 1px solid #f1f5f9;">
                            <span style="font-size: 0.85rem; color: #64748b; font-weight: 600;">Username</span>
                            <span style="font-weight: 700; color: #1e293b;"><?php echo htmlspecialchars($user['email']); ?></span>
                        </div>
                        <div style="display: flex; justify-content: space-between; align-items: center; padding-bottom: 16px; border-bottom: 1px solid #f1f5f9;">
                            <span style="font-size: 0.85rem; color: #64748b; font-weight: 600;">Role</span>
                            <span style="font-size: 0.75rem; background: #eff6ff; color: #2563eb; padding: 4px 12px; border-radius: 99px; font-weight: 800; text-transform: uppercase;">Administrator</span>
                        </div>
                        <div style="display: flex; justify-content: space-between; align-items: center; padding-bottom: 16px; border-bottom: 1px solid #f1f5f9;">
                            <span style="font-size: 0.85rem; color: #64748b; font-weight: 600;">Account Status</span>
                            <span style="font-size: 0.75rem; background: <?php echo ($user['status'] ?? 'active') === 'active' ? '#dcfce7' : '#fee2e2'; ?>; color: <?php echo ($user['status'] ?? 'active') === 'active' ? '#166534' : '#991b1b'; ?>; padding: 4px 12px; border-radius: 99px; font-weight: 800; text-transform: uppercase;"><?php echo $user['status'] ?? 'Active'; ?></span>
                        </div>
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <span style="font-size: 0.85rem; color: #64748b; font-weight: 600;">Account Created</span>
                            <span style="font-weight: 700; color: #1e293b;"><?php echo date('M d, Y', strtotime($user['created_at'])); ?></span>
                        </div>
                    </div>
                </div>

                <!-- Activity Info -->
                <div class="card" style="padding: 32px;">
                    <h3 style="font-size: 1rem; font-weight: 800; color: #1e293b; margin-bottom: 24px; display: flex; align-items: center; gap: 10px;">
                        <div style="width: 32px; height: 32px; background: #fff7ed; color: #ea580c; border-radius: 8px; display: flex; align-items: center; justify-content: center;"><i data-lucide="activity" style="width: 18px;"></i></div>
                        Activity Info
                    </h3>
                    <div style="display: flex; flex-direction: column; gap: 20px;">
                        <div style="display: flex; justify-content: space-between; align-items: center; padding-bottom: 16px; border-bottom: 1px solid #f1f5f9;">
                            <span style="font-size: 0.85rem; color: #64748b; font-weight: 600;">Last Login</span>
                            <span style="font-weight: 700; color: #1e293b;">
                                <?php echo $user['last_login'] ? date('M d, Y · h:i A', strtotime($user['last_login'])) : 'Never'; ?>
                            </span>
                        </div>
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <span style="font-size: 0.85rem; color: #64748b; font-weight: 600;">Last Activity</span>
                            <span style="font-weight: 700; color: #1e293b;">
                                <?php echo $user['last_activity'] ? date('M d, Y · h:i A', strtotime($user['last_activity'])) : 'Never'; ?>
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Edit Profile Button -->
                <button onclick="switchTab('edit')" class="btn-primary" style="padding: 16px; border-radius: 16px; display: flex; align-items: center; justify-content: center; gap: 12px; font-size: 1rem;">
                    <i data-lucide="edit-3" style="width: 20px;"></i> Edit My Profile
                </button>
            </div>
        </div>
    </div>

    <!-- ======================== -->
    <!--   TAB: EDIT PROFILE      -->
    <!-- ======================== -->
    <div id="content-edit" class="tab-panel" style="display: none;">
        <div class="card" style="max-width: 700px; padding: 40px;">
            <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 32px;">
                <button onclick="switchTab('profile')" style="background: none; border: none; cursor: pointer; color: #64748b;"><i data-lucide="arrow-left" style="width: 20px;"></i></button>
                <h2 style="font-size: 1.5rem; font-weight: 800; color: #1e293b;">Edit Profile</h2>
            </div>
            <form action="profile.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="update_profile" value="1">
                
                <!-- Profile Image Upload -->
                <div style="display: flex; align-items: center; gap: 24px; margin-bottom: 40px; padding-bottom: 32px; border-bottom: 1px solid #f1f5f9;">
                    <div id="edit-avatar" style="width: 100px; height: 100px; border-radius: 50%; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); display: flex; align-items: center; justify-content: center; font-size: 2rem; font-weight: 800; color: white; overflow: hidden; border: 3px solid white; box-shadow: 0 4px 16px rgba(0,0,0,0.1); flex-shrink: 0;">
                        <?php if ($user['profile_image']): ?>
                            <img src="../<?php echo $user['profile_image']; ?>" style="width: 100%; height: 100%; object-fit: cover;">
                        <?php else: ?>
                            <?php echo strtoupper(substr($user['name'], 0, 1)); ?>
                        <?php endif; ?>
                    </div>
                    <div>
                        <p style="font-weight: 700; color: #1e293b; margin-bottom: 8px;">Profile Photo</p>
                        <p style="font-size: 0.8rem; color: #94a3b8; margin-bottom: 12px;">JPG, PNG or GIF. Max 2MB.</p>
                        <label class="btn-secondary" style="display: inline-block; font-size: 0.8rem; cursor: pointer; padding: 8px 16px;">
                            <i data-lucide="upload" style="width: 14px; display: inline-block; vertical-align: -2px; margin-right: 6px;"></i> Upload Photo
                            <input type="file" name="profile_image" accept="image/*" style="display: none;" onchange="previewAvatar(this)">
                        </label>
                    </div>
                </div>

                <!-- Editable Fields -->
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 24px; margin-bottom: 32px;">
                    <div class="form-group" style="grid-column: span 2;">
                        <label>Full Name</label>
                        <div class="input-wrapper"><input type="text" name="name" value="<?php echo htmlspecialchars($user['name']); ?>" required></div>
                    </div>
                    <div class="form-group">
                        <label>Email Address</label>
                        <div class="input-wrapper"><input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required></div>
                    </div>
                    <div class="form-group">
                        <label>Phone Number</label>
                        <div class="input-wrapper"><input type="text" name="phone" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" placeholder="Enter phone number"></div>
                    </div>
                </div>

                <!-- Non-editable fields notice -->
                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 16px 20px; margin-bottom: 32px; display: flex; gap: 12px; align-items: center;">
                    <i data-lucide="info" style="width: 18px; color: #94a3b8; flex-shrink: 0;"></i>
                    <p style="font-size: 0.8rem; color: #64748b;"><strong>Username</strong> and <strong>Role</strong> cannot be changed for security reasons.</p>
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 16px; padding-top: 24px; border-top: 1px solid #f1f5f9;">
                    <button type="button" onclick="switchTab('profile')" class="btn-secondary" style="width: auto; padding: 12px 24px;">Cancel</button>
                    <button type="submit" class="btn-primary" style="width: auto; padding: 12px 32px;">Save Changes</button>
                </div>
            </form>
        </div>
    </div>

    <!-- ===================== -->
    <!--   TAB 2: SECURITY     -->
    <!-- ===================== -->
    <div id="content-security" class="tab-panel" style="display: <?php echo $active_tab === 'security' ? 'block' : 'none'; ?>;">
        <div style="display: grid; grid-template-columns: 1.5fr 1fr; gap: 24px;">
            <div class="card" style="padding: 40px;">
                <h3 style="font-size: 1.25rem; font-weight: 800; color: #1e293b; margin-bottom: 8px; display: flex; align-items: center; gap: 10px;">
                    <i data-lucide="lock" style="width: 22px; color: #2563eb;"></i> Change Password
                </h3>
                <p style="color: #64748b; font-size: 0.85rem; margin-bottom: 32px;">Ensure your account stays secure by using a strong password.</p>
                
                <form action="profile.php" method="POST">
                    <input type="hidden" name="change_password" value="1">
                    <div class="form-group">
                        <label>Current Password</label>
                        <div class="input-wrapper"><input type="password" name="current_pw" required placeholder="Enter current password"></div>
                    </div>
                    <div class="form-group" style="margin-top: 20px;">
                        <label>New Password</label>
                        <div class="input-wrapper"><input type="password" name="new_pw" id="new_pw" required placeholder="Minimum 6 characters" oninput="checkPwStrength(this.value)"></div>
                        <div id="pw-strength" style="margin-top: 8px; display: flex; gap: 4px;">
                            <div style="flex: 1; height: 4px; border-radius: 2px; background: #e2e8f0;" id="pw-bar-1"></div>
                            <div style="flex: 1; height: 4px; border-radius: 2px; background: #e2e8f0;" id="pw-bar-2"></div>
                            <div style="flex: 1; height: 4px; border-radius: 2px; background: #e2e8f0;" id="pw-bar-3"></div>
                            <div style="flex: 1; height: 4px; border-radius: 2px; background: #e2e8f0;" id="pw-bar-4"></div>
                        </div>
                        <p id="pw-label" style="font-size: 0.7rem; font-weight: 700; margin-top: 4px; color: #94a3b8;">Enter a password</p>
                    </div>
                    <div class="form-group" style="margin-top: 20px;">
                        <label>Confirm New Password</label>
                        <div class="input-wrapper"><input type="password" name="confirm_pw" required placeholder="Re-enter new password"></div>
                    </div>
                    <button type="submit" class="btn-primary" style="width: auto; padding: 12px 32px; margin-top: 32px;">Update Password</button>
                </form>
            </div>

            <!-- Security Tips -->
            <div style="display: flex; flex-direction: column; gap: 24px;">
                <div class="card" style="padding: 32px; text-align: center;">
                    <div style="width: 64px; height: 64px; background: #eff6ff; color: #2563eb; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px;">
                        <i data-lucide="shield-check" style="width: 32px;"></i>
                    </div>
                    <h4 style="font-weight: 800; color: #1e293b; margin-bottom: 8px;">Security Health</h4>
                    <p style="font-size: 0.85rem; color: #64748b; line-height: 1.6;">Your account is protected. Change your password regularly for better security.</p>
                </div>

                <div class="card" style="padding: 24px;">
                    <h4 style="font-weight: 800; color: #1e293b; margin-bottom: 16px; font-size: 0.9rem;">🔐 Password Tips</h4>
                    <ul style="list-style: none; padding: 0; display: flex; flex-direction: column; gap: 12px;">
                        <li style="display: flex; gap: 10px; align-items: flex-start; font-size: 0.8rem; color: #475569;">
                            <i data-lucide="check-circle-2" style="width: 16px; color: #10b981; flex-shrink: 0; margin-top: 1px;"></i>
                            Use at least 8 characters
                        </li>
                        <li style="display: flex; gap: 10px; align-items: flex-start; font-size: 0.8rem; color: #475569;">
                            <i data-lucide="check-circle-2" style="width: 16px; color: #10b981; flex-shrink: 0; margin-top: 1px;"></i>
                            Include uppercase & lowercase letters
                        </li>
                        <li style="display: flex; gap: 10px; align-items: flex-start; font-size: 0.8rem; color: #475569;">
                            <i data-lucide="check-circle-2" style="width: 16px; color: #10b981; flex-shrink: 0; margin-top: 1px;"></i>
                            Add numbers and special characters
                        </li>
                        <li style="display: flex; gap: 10px; align-items: flex-start; font-size: 0.8rem; color: #475569;">
                            <i data-lucide="check-circle-2" style="width: 16px; color: #10b981; flex-shrink: 0; margin-top: 1px;"></i>
                            Avoid using personal information
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <!-- ========================= -->
    <!--   TAB 3: SYSTEM SETTINGS  -->
    <!-- ========================= -->
    <div id="content-settings" class="tab-panel" style="display: <?php echo $active_tab === 'settings' ? 'block' : 'none'; ?>;">
        <form action="profile.php" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="update_settings" value="1">
            <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 24px;">
                
                <!-- System branding -->
                <div class="card" style="padding: 24px;">
                    <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 20px;">
                        <div style="width: 32px; height: 32px; background: #eff6ff; color: #3b82f6; border-radius: 8px; display: flex; align-items: center; justify-content: center;"><i data-lucide="building-2" style="width: 18px;"></i></div>
                        <h3 style="font-size: 1rem; font-weight: 800;">🏢 System Branding</h3>
                    </div>
                    <div class="form-group">
                        <label>Company Name</label>
                        <div class="input-wrapper"><input type="text" name="settings[company_name]" value="<?php echo htmlspecialchars($settings['company_name'] ?? ''); ?>"></div>
                    </div>
                    <div class="form-group">
                        <label>Company Logo</label>
                        <div class="input-wrapper" style="padding: 8px;">
                            <input type="file" name="company_logo" accept="image/*">
                        </div>
                        <?php if (!empty($settings['company_logo'])): ?>
                            <img src="../uploads/branding/<?php echo $settings['company_logo']; ?>" style="height: 40px; margin-top: 10px; border-radius: 4px;">
                        <?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label>Default Timezone</label>
                        <div class="input-wrapper">
                            <select name="settings[timezone]" style="width: 100%; border: none; background: #f3f4f6; border-radius: 8px; padding: 12px;">
                                <option value="UTC" <?php echo ($settings['timezone'] ?? '') === 'UTC' ? 'selected' : ''; ?>>UTC</option>
                                <option value="Asia/Kolkata" <?php echo ($settings['timezone'] ?? '') === 'Asia/Kolkata' ? 'selected' : ''; ?>>Asia/Kolkata</option>
                                <option value="America/New_York" <?php echo ($settings['timezone'] ?? '') === 'America/New_York' ? 'selected' : ''; ?>>America/New_York</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Security & Access -->
                <div class="card" style="padding: 24px;">
                    <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 20px;">
                        <div style="width: 32px; height: 32px; background: #f0fdf4; color: #16a34a; border-radius: 8px; display: flex; align-items: center; justify-content: center;"><i data-lucide="shield-check" style="width: 18px;"></i></div>
                        <h3 style="font-size: 1rem; font-weight: 800;">🔐 Security & Access</h3>
                    </div>
                    <div class="form-group">
                        <label>User Registration</label>
                        <div class="input-wrapper">
                            <select name="settings[enable_registration]" style="width: 100%; border: none; background: #f3f4f6; border-radius: 8px; padding: 12px;">
                                <option value="1" <?php echo ($settings['enable_registration'] ?? '') === '1' ? 'selected' : ''; ?>>Enabled</option>
                                <option value="0" <?php echo ($settings['enable_registration'] ?? '') === '0' ? 'selected' : ''; ?>>Disabled</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Min Password Length</label>
                        <div class="input-wrapper"><input type="number" name="settings[password_min_length]" value="<?php echo htmlspecialchars($settings['password_min_length'] ?? '6'); ?>" min="6"></div>
                    </div>
                    <div class="form-group">
                        <label>Password Special Characters</label>
                        <div class="input-wrapper">
                            <select name="settings[password_require_special]" style="width: 100%; border: none; background: #f3f4f6; border-radius: 8px; padding: 12px;">
                                <option value="1" <?php echo ($settings['password_require_special'] ?? '') === '1' ? 'selected' : ''; ?>>Required</option>
                                <option value="0" <?php echo ($settings['password_require_special'] ?? '') === '0' ? 'selected' : ''; ?>>Optional</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- File Upload -->
                <div class="card" style="padding: 24px;">
                    <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 20px;">
                        <div style="width: 32px; height: 32px; background: #fff7ed; color: #f59e0b; border-radius: 8px; display: flex; align-items: center; justify-content: center;"><i data-lucide="file-up" style="width: 18px;"></i></div>
                        <h3 style="font-size: 1rem; font-weight: 800;">📂 File Upload Settings</h3>
                    </div>
                    <div class="form-group">
                        <label>Max MOU File Size (MB)</label>
                        <div class="input-wrapper"><input type="number" name="settings[max_mou_size]" value="<?php echo htmlspecialchars($settings['max_mou_size'] ?? '10'); ?>" min="1"></div>
                    </div>
                    <div class="form-group">
                        <label>Allowed MOU Extensions</label>
                        <div class="input-wrapper"><input type="text" name="settings[allowed_mou_types]" value="<?php echo htmlspecialchars($settings['allowed_mou_types'] ?? 'pdf'); ?>" placeholder="pdf, docx"></div>
                        <small style="color: #94a3b8; font-size: 0.75rem;">Comma separated (e.g. pdf, docx)</small>
                    </div>
                </div>

                <!-- Data Settings -->
                <div class="card" style="padding: 24px;">
                    <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 20px;">
                        <div style="width: 32px; height: 32px; background: #fef2f2; color: #ef4444; border-radius: 8px; display: flex; align-items: center; justify-content: center;"><i data-lucide="database" style="width: 18px;"></i></div>
                        <h3 style="font-size: 1rem; font-weight: 800;">📊 Data & Backup</h3>
                    </div>
                    <div style="display: flex; flex-direction: column; gap: 12px;">
                        <a href="backup.php" class="btn-secondary" style="width: 100%; display: flex; align-items: center; justify-content: center; gap: 10px; background: #f8fafc; border: 1px solid #e2e8f0; color: #1e293b;">
                            <i data-lucide="download-cloud" style="width: 18px;"></i> Backup Database (.sql)
                        </a>
                        <a href="export_colleges.php" class="btn-secondary" style="width: 100%; display: flex; align-items: center; justify-content: center; gap: 10px; background: #f8fafc; border: 1px solid #e2e8f0; color: #1e293b;">
                            <i data-lucide="table" style="width: 18px;"></i> Export Institutions (CSV)
                        </a>
                    </div>
                </div>

                <div style="grid-column: span 2; display: flex; justify-content: flex-end; margin-top: 10px;">
                    <button type="submit" class="btn-primary" style="width: auto; padding: 12px 40px;">Apply All Settings</button>
                </div>
            </div>
        </form>
    </div>

    <!-- Toast Messages -->
    <?php if ($success_msg): ?>
    <div id="toast" style="position: fixed; bottom: 30px; right: 30px; background: #10b981; color: white; padding: 14px 24px; border-radius: 10px; font-weight: 700; font-size: 0.85rem; box-shadow: 0 10px 25px rgba(16,185,129,0.3); z-index: 9999; animation: slideUp 0.3s ease-out;">✓ <?php echo $success_msg; ?></div>
    <script>setTimeout(() => document.getElementById('toast')?.remove(), 3000);</script>
    <?php elseif ($error_msg): ?>
    <div id="toast" style="position: fixed; bottom: 30px; right: 30px; background: #ef4444; color: white; padding: 14px 24px; border-radius: 10px; font-weight: 700; font-size: 0.85rem; box-shadow: 0 10px 25px rgba(239,68,68,0.3); z-index: 9999; animation: slideUp 0.3s ease-out;">⚠ <?php echo $error_msg; ?></div>
    <script>setTimeout(() => document.getElementById('toast')?.remove(), 3000);</script>
    <?php endif; ?>
</main>

<style>
    .profile-tab {
        background: none; border: none; padding: 12px 4px; font-size: 1rem; font-weight: 700;
        color: #64748b; cursor: pointer; position: relative; transition: all 0.2s;
    }
    .profile-tab:hover { color: #1e293b; }
    .profile-tab.active { color: #2563eb; }
    .profile-tab.active::after {
        content: ''; position: absolute; bottom: -1px; left: 0; width: 100%; height: 2px; background: #2563eb;
    }

    .form-group label { display: block; font-size: 0.75rem; font-weight: 800; color: #64748b; margin-bottom: 10px; text-transform: uppercase; letter-spacing: 0.025em; }
    .form-group input, .form-group textarea { width: 100%; padding: 12px 16px; border: 1px solid #e2e8f0; border-radius: 10px; font-weight: 600; color: #1e293b; font-size: 0.95rem; transition: all 0.2s; }
    .form-group input:focus { outline: none; border-color: #2563eb; box-shadow: 0 0 0 4px #eff6ff; }
    
    @keyframes slideUp { from { transform: translateY(20px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }
</style>

<script>
const allTabs = ['profile', 'edit', 'security', 'settings'];
function switchTab(tabId) {
    allTabs.forEach(t => {
        const el = document.getElementById('content-' + t);
        if (el) el.style.display = 'none';
    });
    document.querySelectorAll('.profile-tab').forEach(b => b.classList.remove('active'));
    
    const panel = document.getElementById('content-' + tabId);
    if (panel) panel.style.display = 'block';
    
    const btn = document.getElementById('tab-' + tabId);
    if (btn) btn.classList.add('active');
    
    const url = new URL(window.location);
    url.searchParams.set('tab', tabId);
    window.history.pushState({}, '', url);
}

function previewAvatar(input) {
    if (input.files && input.files[0]) {
        var reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('edit-avatar').innerHTML = '<img src="' + e.target.result + '" style="width: 100%; height: 100%; object-fit: cover;">';
        };
        reader.readAsDataURL(input.files[0]);
    }
}

function checkPwStrength(pw) {
    let score = 0;
    if (pw.length >= 6) score++;
    if (pw.length >= 8) score++;
    if (/[A-Z]/.test(pw) && /[a-z]/.test(pw)) score++;
    if (/[0-9]/.test(pw) && /[^a-zA-Z0-9]/.test(pw)) score++;
    
    const colors = ['#ef4444', '#f59e0b', '#10b981', '#10b981'];
    const labels = ['Weak', 'Fair', 'Good', 'Strong'];
    
    for (let i = 1; i <= 4; i++) {
        document.getElementById('pw-bar-' + i).style.background = i <= score ? colors[score - 1] : '#e2e8f0';
    }
    document.getElementById('pw-label').innerText = pw.length > 0 ? labels[Math.max(0, score - 1)] + ' password' : 'Enter a password';
    document.getElementById('pw-label').style.color = pw.length > 0 ? colors[Math.max(0, score - 1)] : '#94a3b8';
}
</script>

<?php include '../includes/footer.php'; ?>
