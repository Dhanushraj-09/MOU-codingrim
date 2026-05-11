<?php
// college/profile.php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'college') {
    header("Location: ../auth/login.php");
    exit();
}
require_once '../config/db.php';

$user_id = $_SESSION['user_id'];
$college_id = $_SESSION['college_id'] ?? 0;
$success_msg = "";
$error_msg = "";

// Handle Profile Updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profile'])) {
        $contact_person = $_POST['contact_person'];
        $phone = $_POST['phone'];
        $email = $_POST['email'];
        $address = $_POST['address'];
        
        $pdo->beginTransaction();
        try {
            // Update College Table
            $stmt = $pdo->prepare("UPDATE colleges SET contact_person = ?, phone = ?, email = ?, address = ? WHERE id = ?");
            $stmt->execute([$contact_person, $phone, $email, $address, $college_id]);
            
            // Handle Logo Upload
            if (isset($_FILES['logo']) && $_FILES['logo']['error'] === 0) {
                $ext = pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION);
                $logo_name = 'logo_' . $college_id . '_' . time() . '.' . $ext;
                $target = '../uploads/logos/' . $logo_name;
                
                if (move_uploaded_file($_FILES['logo']['tmp_name'], $target)) {
                    $stmt = $pdo->prepare("UPDATE colleges SET logo_url = ? WHERE id = ?");
                    $stmt->execute(['uploads/logos/' . $logo_name, $college_id]);
                }
            }
            
            // Handle Profile Image Upload
            if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === 0) {
                $ext = pathinfo($_FILES['profile_image']['name'], PATHINFO_EXTENSION);
                $img_name = 'user_' . $user_id . '_' . time() . '.' . $ext;
                $target = '../uploads/profiles/' . $img_name;
                
                if (move_uploaded_file($_FILES['profile_image']['tmp_name'], $target)) {
                    $stmt = $pdo->prepare("UPDATE users SET profile_image = ? WHERE id = ?");
                    $stmt->execute(['uploads/profiles/' . $img_name, $user_id]);
                }
            }
            $pdo->commit();
            $success_msg = "Profile updated successfully!";
        } catch (Exception $e) {
            $pdo->rollBack();
            $error_msg = "Error updating profile: " . $e->getMessage();
        }
    }

    if (isset($_POST['update_security'])) {
        $current_pw = $_POST['current_pw'];
        $new_pw = $_POST['new_pw'];
        $confirm_pw = $_POST['confirm_pw'];
        $two_fa = isset($_POST['two_fa']) ? 1 : 0;
        
        // Fetch current password
        $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $user_data = $stmt->fetch();
        
        if ($new_pw) {
            if (!password_verify($current_pw, $user_data['password'])) {
                $error_msg = "Current password is incorrect.";
            } elseif ($new_pw !== $confirm_pw) {
                $error_msg = "New passwords do not match.";
            } else {
                $hashed = password_hash($new_pw, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET password = ?, two_fa_enabled = ? WHERE id = ?");
                $stmt->execute([$hashed, $two_fa, $user_id]);
                $success_msg = "Security settings updated!";
            }
        } else {
            $stmt = $pdo->prepare("UPDATE users SET two_fa_enabled = ? WHERE id = ?");
            $stmt->execute([$two_fa, $user_id]);
            $success_msg = "2FA settings updated!";
        }
    }
    
    if (isset($_POST['update_settings'])) {
        $theme = $_POST['theme_mode'];
        $email_notif = isset($_POST['email_notifications']) ? 1 : 0;
        $appt_alerts = isset($_POST['appointment_alerts']) ? 1 : 0;
        $mou_alerts = isset($_POST['mou_expiry_alerts']) ? 1 : 0;
        
        $stmt = $pdo->prepare("UPDATE users SET theme_mode = ?, email_notifications = ?, appointment_alerts = ?, mou_expiry_alerts = ? WHERE id = ?");
        $stmt->execute([$theme, $email_notif, $appt_alerts, $mou_alerts, $user_id]);
        $_SESSION['theme_mode'] = $theme;
        $success_msg = "Preferences saved!";
    }
}

// Fetch all unified data
$stmt = $pdo->prepare("
    SELECT u.*, c.* 
    FROM users u 
    LEFT JOIN colleges c ON u.college_id = c.id 
    WHERE u.id = ?");
$stmt->execute([$user_id]);
$data = $stmt->fetch();

// Fetch Latest MOU
$stmt = $pdo->prepare("SELECT * FROM mou WHERE college_id = ? ORDER BY end_date DESC LIMIT 1");
$stmt->execute([$college_id]);
$mou = $stmt->fetch();

$page_title = "Account & Settings";
include '../includes/header.php';
include '../includes/sidebar.php';
?>

<main class="main-content">
    <?php include '../includes/topbar.php'; ?>

    <div style="margin-bottom: 2.5rem;">
        <h1 style="font-size: 2.25rem; font-weight: 800; color: #1e293b;">Account & Settings</h1>
        <p style="color: #64748b; font-size: 1.1rem; margin-top: 8px;">Manage your profile, preferences, and security settings.</p>
    </div>

    <!-- Tabs Header -->
    <div style="display: flex; gap: 32px; border-bottom: 1px solid #e2e8f0; margin-bottom: 32px;">
        <button onclick="switchTab('overview')" class="tab-btn active" id="tab-overview-btn">Overview</button>
        <button onclick="switchTab('edit')" class="tab-btn" id="tab-edit-btn">Edit Profile</button>
        <button onclick="switchTab('security')" class="tab-btn" id="tab-security-btn">Security</button>
        <button onclick="switchTab('settings')" class="tab-btn" id="tab-settings-btn">Preferences</button>
    </div>

    <!-- Tab: Overview -->
    <div id="tab-overview" class="tab-content active">
        <div style="display: grid; grid-template-columns: 1.5fr 1fr; gap: 24px;">
            <div class="card" style="padding: 32px;">
                <div style="display: flex; align-items: center; gap: 24px; margin-bottom: 32px; padding-bottom: 32px; border-bottom: 1px solid #f1f5f9;">
                    <div style="width: 100px; height: 100px; border-radius: 20px; background: #eff6ff; overflow: hidden; display: flex; align-items: center; justify-content: center; border: 1px solid #dbeafe;">
                        <?php if ($data['logo_url']): ?>
                            <img src="../<?php echo $data['logo_url']; ?>" style="width: 100%; height: 100%; object-fit: cover;">
                        <?php else: ?>
                            <i data-lucide="building-2" style="width: 48px; height: 48px; color: #2563eb;"></i>
                        <?php endif; ?>
                    </div>
                    <div>
                        <h2 style="font-size: 1.5rem; font-weight: 800; color: #1e293b;"><?php echo htmlspecialchars($data['college_name']); ?></h2>
                        <p style="color: #64748b; font-weight: 600; margin-top: 4px;"><?php echo htmlspecialchars($data['address']); ?></p>
                        <span style="display: inline-block; margin-top: 12px; font-size: 0.75rem; background: #dcfce7; color: #166534; padding: 4px 12px; border-radius: 99px; font-weight: 800;">ACTIVE INSTITUTION</span>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 32px;">
                    <div>
                        <h3 style="font-size: 0.75rem; color: #94a3b8; font-weight: 800; text-transform: uppercase; margin-bottom: 12px;">Contact Information</h3>
                        <div style="display: flex; flex-direction: column; gap: 16px;">
                            <div style="display: flex; align-items: center; gap: 12px;">
                                <i data-lucide="user" style="width: 18px; color: #2563eb;"></i>
                                <span style="font-weight: 700; color: #1e293b;"><?php echo htmlspecialchars($data['contact_person'] ?? 'No Contact Specified'); ?></span>
                            </div>
                            <div style="display: flex; align-items: center; gap: 12px;">
                                <i data-lucide="phone" style="width: 18px; color: #2563eb;"></i>
                                <span style="font-weight: 700; color: #1e293b;"><?php echo htmlspecialchars($data['phone']); ?></span>
                            </div>
                            <div style="display: flex; align-items: center; gap: 12px;">
                                <i data-lucide="mail" style="width: 18px; color: #2563eb;"></i>
                                <span style="font-weight: 700; color: #1e293b;"><?php echo htmlspecialchars($data['email']); ?></span>
                            </div>
                        </div>
                    </div>
                    <div>
                        <h3 style="font-size: 0.75rem; color: #94a3b8; font-weight: 800; text-transform: uppercase; margin-bottom: 12px;">Account Details</h3>
                        <div style="display: flex; flex-direction: column; gap: 16px;">
                            <div>
                                <p style="font-size: 0.7rem; color: #94a3b8; margin-bottom: 2px;">Username</p>
                                <p style="font-weight: 800; color: #1e293b;"><?php echo htmlspecialchars($data['email']); ?></p>
                            </div>
                            <div>
                                <p style="font-size: 0.7rem; color: #94a3b8; margin-bottom: 2px;">Account Status</p>
                                <p style="font-weight: 800; color: <?php echo $data['status'] === 'active' ? '#166534' : '#991b1b'; ?>; text-transform: uppercase;">
                                    <?php echo htmlspecialchars($data['status'] ?? 'active'); ?>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div style="display: flex; flex-direction: column; gap: 24px;">
                <!-- MOU Card -->
                <div class="card" style="padding: 24px; background: #1e293b; color: white;">
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 24px;">
                        <div style="width: 44px; height: 44px; background: rgba(255,255,255,0.1); border-radius: 12px; display: flex; align-items: center; justify-content: center;">
                            <i data-lucide="file-check" style="width: 24px;"></i>
                        </div>
                        <?php 
                        $is_active = $mou && strtotime($mou['end_date']) > time();
                        ?>
                        <span style="background: <?php echo $is_active ? '#16a34a' : '#ef4444'; ?>; padding: 4px 10px; border-radius: 6px; font-size: 0.65rem; font-weight: 800;">
                            <?php echo $is_active ? 'ACTIVE' : ($mou ? 'EXPIRED' : 'NO MOU'); ?>
                        </span>
                    </div>
                    <h3 style="font-size: 1.1rem; font-weight: 800; margin-bottom: 8px;">Partnership Status</h3>
                    <p style="font-size: 0.85rem; opacity: 0.8; line-height: 1.5; margin-bottom: 20px;">Your MOU governs the collaboration between the hub and your company.</p>
                    
                    <?php if ($mou): ?>
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; padding-top: 16px; border-top: 1px solid rgba(255,255,255,0.1);">
                            <div>
                                <p style="font-size: 0.6rem; opacity: 0.6; text-transform: uppercase;">Joined</p>
                                <p style="font-size: 0.85rem; font-weight: 700;"><?php echo date('M Y', strtotime($mou['start_date'])); ?></p>
                            </div>
                            <div>
                                <p style="font-size: 0.6rem; opacity: 0.6; text-transform: uppercase;">Expires</p>
                                <p style="font-size: 0.85rem; font-weight: 700;"><?php echo date('M Y', strtotime($mou['end_date'])); ?></p>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <button onclick="switchTab('edit')" class="btn-primary" style="padding: 16px; border-radius: 16px; display: flex; align-items: center; justify-content: center; gap: 12px;">
                    <i data-lucide="edit-3" style="width: 20px;"></i> Edit My Profile
                </button>
            </div>
        </div>
    </div>

    <!-- Tab: Edit Profile -->
    <div id="tab-edit" class="tab-content" style="display: none;">
        <div class="card" style="max-width: 800px; padding: 40px;">
            <form action="profile.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="update_profile" value="1">
                
                <div style="display: flex; gap: 40px; margin-bottom: 40px;">
                    <div style="width: 150px; text-align: center;">
                        <div id="logo-preview" style="width: 150px; height: 150px; border-radius: 20px; background: #f8fafc; border: 2px dashed #e2e8f0; display: flex; align-items: center; justify-content: center; overflow: hidden; position: relative;">
                             <?php if ($data['logo_url']): ?>
                                <img src="../<?php echo $data['logo_url']; ?>" style="width: 100%; height: 100%; object-fit: cover;">
                            <?php else: ?>
                                <i data-lucide="image-plus" style="width: 48px; height: 48px; color: #94a3b8;"></i>
                            <?php endif; ?>
                        </div>
                        <label class="btn-secondary" style="display: block; margin-top: 16px; font-size: 0.8rem; cursor: pointer;">
                            Change Logo
                            <input type="file" name="logo" style="display: none;" onchange="previewLogo(this)">
                        </label>
                    </div>

                    <!-- Profile Image Upload -->
                    <div style="width: 150px; text-align: center;">
                        <div id="profile-preview" style="width: 150px; height: 150px; border-radius: 50%; background: #eff6ff; border: 2px dashed #dbeafe; display: flex; align-items: center; justify-content: center; overflow: hidden; position: relative;">
                             <?php if ($data['profile_image']): ?>
                                <img src="../<?php echo $data['profile_image']; ?>" style="width: 100%; height: 100%; object-fit: cover;">
                            <?php else: ?>
                                <i data-lucide="user" style="width: 48px; height: 48px; color: #94a3b8;"></i>
                            <?php endif; ?>
                        </div>
                        <label class="btn-secondary" style="display: block; margin-top: 16px; font-size: 0.8rem; cursor: pointer;">
                            Change Profile Ph.
                            <input type="file" name="profile_image" style="display: none;" onchange="previewProfile(this)">
                        </label>
                    </div>

                    <div style="flex: 1; display: grid; grid-template-columns: 1fr 1fr; gap: 24px;">
                         <div class="form-group" style="grid-column: span 2;">
                            <label>Company/Institution Name (Locked)</label>
                            <input type="text" value="<?php echo htmlspecialchars($data['college_name']); ?>" disabled style="background: #f1f5f9; color: #94a3b8;">
                        </div>
                        <div class="form-group">
                            <label>Contact Person Name</label>
                            <input type="text" name="contact_person" value="<?php echo htmlspecialchars($data['contact_person']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Contact Phone</label>
                            <input type="text" name="phone" value="<?php echo htmlspecialchars($data['phone']); ?>" required>
                        </div>
                        <div class="form-group" style="grid-column: span 2;">
                            <label>Official Email</label>
                            <input type="email" name="email" value="<?php echo htmlspecialchars($data['email']); ?>" required>
                        </div>
                        <div class="form-group" style="grid-column: span 2;">
                            <label>Company Address</label>
                            <textarea name="address" style="width: 100%; padding: 12px; border: 1px solid #e2e8f0; border-radius: 8px; height: 80px;"><?php echo htmlspecialchars($data['address']); ?></textarea>
                        </div>
                    </div>
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 16px; border-top: 1px solid #f1f5f9; padding-top: 32px;">
                    <button type="button" onclick="switchTab('overview')" class="btn-secondary" style="width: auto; padding: 12px 24px;">Cancel</button>
                    <button type="submit" class="btn-primary" style="width: auto; padding: 12px 32px;">Save Profile Updates</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Tab: Security -->
    <div id="tab-security" class="tab-content" style="display: none;">
        <div style="display: grid; grid-template-columns: 1.5fr 1fr; gap: 24px;">
             <div class="card" style="padding: 40px;">
                <h3 style="font-size: 1.25rem; font-weight: 800; color: #1e293b; margin-bottom: 32px;">Change Password</h3>
                <form action="profile.php" method="POST">
                    <input type="hidden" name="update_security" value="1">
                    <div class="form-group">
                        <label>Current Password</label>
                        <input type="password" name="current_pw" required>
                    </div>
                    <div class="form-group">
                        <label>New Password</label>
                        <input type="password" name="new_pw" required>
                    </div>
                    <div class="form-group">
                        <label>Confirm New Password</label>
                        <input type="password" name="confirm_pw" required>
                    </div>

                    <div style="margin-top: 40px; padding: 24px; background: #fffbeb; border-radius: 12px; display: flex; gap: 16px; align-items: center; margin-bottom: 24px;">
                        <input type="checkbox" name="two_fa" id="two_fa" <?php echo $data['two_fa_enabled'] ? 'checked' : ''; ?> style="width: 20px; height: 20px;">
                        <div>
                            <label for="two_fa" style="font-weight: 800; color: #92400e; display: block; margin: 0;">Enable Two-Factor Authentication</label>
                            <p style="font-size: 0.8rem; color: #b45309; margin-top: 4px;">Recommended for higher security. Adds an extra verification step during login.</p>
                        </div>
                    </div>

                    <button type="submit" class="btn-primary" style="width: auto; padding: 12px 32px;">Update Security Settings</button>
                </form>
             </div>
             <div>
                 <div class="card" style="padding: 32px; background: #f8fafc; border: 1px solid #e2e8f0; text-align: center;">
                    <div style="width: 60px; height: 60px; background: #eff6ff; color: #2563eb; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px;">
                        <i data-lucide="shield-check" style="width: 32px;"></i>
                    </div>
                    <h4 style="font-weight: 800; color: #1e293b; margin-bottom: 12px;">Security Health</h4>
                    <p style="font-size: 0.85rem; color: #64748b; line-height: 1.6; margin-bottom: 24px;">Ensure your password is strong and changed regularly.</p>
                    <div style="height: 8px; background: #e2e8f0; border-radius: 4px; overflow: hidden;">
                        <div style="height: 100%; width: 85%; background: #16a34a;"></div>
                    </div>
                    <p style="font-size: 0.75rem; font-weight: 700; color: #166534; margin-top: 8px;">Strong Security Rating</p>
                 </div>
             </div>
        </div>
    </div>

    <!-- Tab: Preferences -->
    <div id="tab-settings" class="tab-content" style="display: none;">
        <div class="card" style="max-width: 800px; padding: 40px;">
            <form action="profile.php" method="POST">
                <input type="hidden" name="update_settings" value="1">
                
                <h3 style="font-size: 1.25rem; font-weight: 800; color: #1e293b; margin-bottom: 32px;">Notification Preferences</h3>
                <div style="display: flex; flex-direction: column; gap: 24px; margin-bottom: 48px;">
                    <div style="display: flex; justify-content: space-between; align-items: center; padding-bottom: 16px; border-bottom: 1px solid #f1f5f9;">
                         <div>
                            <p style="font-weight: 700; color: #1e293b; margin-bottom: 4px;">Email Notifications</p>
                            <p style="font-size: 0.8rem; color: #64748b;">Receive official updates and correspondence via email.</p>
                        </div>
                        <label class="switch"><input type="checkbox" name="email_notifications" <?php echo $data['email_notifications'] ? 'checked' : ''; ?>><span class="slider"></span></label>
                    </div>
                    <div style="display: flex; justify-content: space-between; align-items: center; padding-bottom: 16px; border-bottom: 1px solid #f1f5f9;">
                         <div>
                            <p style="font-weight: 700; color: #1e293b; margin-bottom: 4px;">Appointment Alerts</p>
                            <p style="font-size: 0.8rem; color: #64748b;">Get notified of upcoming events and meeting slots.</p>
                        </div>
                        <label class="switch"><input type="checkbox" name="appointment_alerts" <?php echo $data['appointment_alerts'] ? 'checked' : ''; ?>><span class="slider"></span></label>
                    </div>
                    <div style="display: flex; justify-content: space-between; align-items: center; padding-bottom: 16px; border-bottom: 1px solid #f1f5f9;">
                         <div>
                            <p style="font-weight: 700; color: #1e293b; margin-bottom: 4px;">MOU Expiry Alerts</p>
                            <p style="font-size: 0.8rem; color: #64748b;">Receive warnings 30-60 days before your MOU expires.</p>
                        </div>
                        <label class="switch"><input type="checkbox" name="mou_expiry_alerts" <?php echo $data['mou_expiry_alerts'] ? 'checked' : ''; ?>><span class="slider"></span></label>
                    </div>
                </div>

                <h3 style="font-size: 1.25rem; font-weight: 800; color: #1e293b; margin-bottom: 24px;">Theme Settings</h3>
                <div style="display: flex; gap: 24px; margin-bottom: 48px;">
                    <label style="flex: 1; cursor: pointer;">
                        <input type="radio" name="theme_mode" value="light" style="display: none;" <?php echo $data['theme_mode'] === 'light' ? 'checked' : ''; ?> onchange="updateThemePreview('light')">
                        <div id="theme-light-preview" style="padding: 16px; border-radius: 12px; border: 2px solid <?php echo $data['theme_mode'] === 'light' ? '#2563eb' : '#e2e8f0'; ?>; background: white; text-align: center;">
                             <i data-lucide="sun" style="width: 24px; color: #f59e0b; margin-bottom: 8px;"></i>
                             <p style="font-weight: 800; font-size: 0.8rem;">Light Mode</p>
                        </div>
                    </label>
                    <label style="flex: 1; cursor: pointer;">
                        <input type="radio" name="theme_mode" value="dark" style="display: none;" <?php echo $data['theme_mode'] === 'dark' ? 'checked' : ''; ?> onchange="updateThemePreview('dark')">
                        <div id="theme-dark-preview" style="padding: 16px; border-radius: 12px; border: 2px solid <?php echo $data['theme_mode'] === 'dark' ? '#2563eb' : '#e2e8f0'; ?>; background: #1e293b; color: white; text-align: center;">
                             <i data-lucide="moon" style="width: 24px; color: #3b82f6; margin-bottom: 8px;"></i>
                             <p style="font-weight: 800; font-size: 0.8rem;">Dark Mode</p>
                        </div>
                    </label>
                </div>

                <div style="display: flex; justify-content: flex-end; padding-top: 32px; border-top: 1px solid #f1f5f9;">
                    <button type="submit" class="btn-primary" style="width: auto; padding: 12px 32px;">Save Preferences</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Messages -->
    <?php if ($success_msg): ?>
    <div id="toast" style="position: fixed; bottom: 30px; right: 30px; background: #10b981; color: white; padding: 14px 24px; border-radius: 10px; font-weight: 700; font-size: 0.85rem; box-shadow: 0 10px 25px rgba(16,185,129,0.3); z-index: 9999; animation: slideUp 0.3s ease-out;">✓ <?php echo $success_msg; ?></div>
    <script>setTimeout(() => document.getElementById('toast')?.remove(), 3000);</script>
    <?php elseif ($error_msg): ?>
    <div id="toast" style="position: fixed; bottom: 30px; right: 30px; background: #ef4444; color: white; padding: 14px 24px; border-radius: 10px; font-weight: 700; font-size: 0.85rem; box-shadow: 0 10px 25px rgba(239,68,68,0.3); z-index: 9999; animation: slideUp 0.3s ease-out;">⚠ <?php echo $error_msg; ?></div>
    <script>setTimeout(() => document.getElementById('toast')?.remove(), 3000);</script>
    <?php endif; ?>
</main>

<style>
    .tab-btn { background: none; border: none; padding: 12px 4px; font-size: 0.95rem; font-weight: 700; color: #64748b; cursor: pointer; position: relative; transition: all 0.2s; }
    .tab-btn:hover { color: #1e293b; }
    .tab-btn.active { color: #2563eb; }
    .tab-btn.active::after { content: ''; position: absolute; bottom: -1px; left: 0; width: 100%; height: 2px; background: #2563eb; }
    
    .form-group label { display: block; font-size: 0.75rem; font-weight: 800; color: #64748b; margin-bottom: 10px; text-transform: uppercase; letter-spacing: 0.025em; }
    .form-group input, .form-group textarea { width: 100%; padding: 12px 16px; border: 1px solid #e2e8f0; border-radius: 10px; font-weight: 600; color: #1e293b; font-size: 0.95rem; transition: all 0.2s; }
    .form-group input:focus { outline: none; border-color: #2563eb; box-shadow: 0 0 0 4px #eff6ff; }
    
    .switch { position: relative; display: inline-block; width: 44px; height: 24px; }
    .switch input { opacity: 0; width: 0; height: 0; }
    .slider { position: absolute; cursor: pointer; top: 0; left: 0; right: 0; bottom: 0; background-color: #e2e8f0; transition: .4s; border-radius: 34px; }
    .slider:before { position: absolute; content: ""; height: 18px; width: 18px; left: 3px; bottom: 3px; background-color: white; transition: .4s; border-radius: 50%; }
    input:checked + .slider { background-color: #2563eb; }
    input:checked + .slider:before { transform: translateX(20px); }
    
    @keyframes slideUp { from { transform: translateY(20px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }
</style>

<script>
function switchTab(tabId) {
    document.querySelectorAll('.tab-content').forEach(el => el.style.display = 'none');
    document.querySelectorAll('.tab-btn').forEach(el => el.classList.remove('active'));
    document.getElementById('tab-' + tabId).style.display = 'block';
    document.getElementById('tab-' + tabId + '-btn').classList.add('active');
}

function previewLogo(input) {
    if (input.files && input.files[0]) {
        var reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('logo-preview').innerHTML = '<img src="' + e.target.result + '" style="width: 100%; height: 100%; object-fit: cover;">';
        };
        reader.readAsDataURL(input.files[0]);
    }
}

function updateThemePreview(mode) {
    const light = document.getElementById('theme-light-preview');
    const dark = document.getElementById('theme-dark-preview');
    if (mode === 'light') {
        light.style.borderColor = '#2563eb';
        dark.style.borderColor = '#e2e8f0';
    } else {
        light.style.borderColor = '#e2e8f0';
        dark.style.borderColor = '#2563eb';
    }
}
function previewProfile(input) {
    if (input.files && input.files[0]) {
        var reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('profile-preview').innerHTML = '<img src="' + e.target.result + '" style="width: 100%; height: 100%; object-fit: cover;">';
        };
        reader.readAsDataURL(input.files[0]);
    }
}
</script>

<?php include '../includes/footer.php'; ?>
