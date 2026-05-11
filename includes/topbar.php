<?php
// includes/topbar.php
$user_name = $_SESSION['name'] ?? 'User';
$user_role = $_SESSION['role'] === 'admin' ? 'System Admin' : 'Institutional Partner';
$user_title = $_SESSION['role'] === 'admin' ? 'Compliance Officer' : 'College Representative';

// Fetch User Profile Image from DB
$user_id_for_avatar = $_SESSION['user_id'] ?? 0;
$stmt_avatar = $pdo->prepare("SELECT profile_image FROM users WHERE id = ?");
$stmt_avatar->execute([$user_id_for_avatar]);
$db_profile_img = $stmt_avatar->fetchColumn();

$avatar_url = $db_profile_img ? '../' . $db_profile_img : ($_SESSION['role'] === 'admin' ? 'https://i.pravatar.cc/150?u=admin2' : 'https://i.pravatar.cc/150?u=college_user');
?>
<header class="top-header">
    <div style="position: relative; flex: 1; max-width: 400px;">
        <i data-lucide="search" style="position: absolute; left: 14px; top: 10px; width: 18px; color: var(--text-muted);"></i>
        <input type="text" placeholder="Search..." class="search-input" id="globalSearch" onkeyup="if(typeof filterPage === 'function') filterPage(this.value)">
    </div>
    
    <div style="display: flex; align-items: center; gap: 24px;">
        <div style="position: relative; cursor: pointer;" onclick="toggleNotifications()">
            <i data-lucide="bell" style="width: 20px; color: var(--text-muted);"></i>
            <div id="notif-dot" style="position: absolute; top: -2px; right: -2px; width: 8px; height: 8px; background: #ef4444; border-radius: 50%; border: 2px solid white;"></div>
        </div>
        
        <div style="height: 24px; width: 1px; background: var(--border-color);"></div>
        
        <div style="display: flex; align-items: center; gap: 12px; position: relative; cursor: pointer;" onclick="toggleProfileMenu()">
            <div style="text-align: right;">
                <p style="font-weight: 700; font-size: 0.85rem; color: #1e293b;"><?php echo htmlspecialchars($user_name); ?></p>
                <p style="font-size: 0.75rem; color: var(--text-muted);"><?php echo $user_title; ?></p>
            </div>
            <div style="width: 36px; height: 36px; border-radius: 50%; background: #eee url('<?php echo $avatar_url; ?>') no-repeat center center; background-size: cover; border: 2px solid white; box-shadow: 0 2px 4px rgba(0,0,0,0.1);"></div>
            
            <!-- Profile Dropdown (Simplified) -->
            <div id="profileDropdown" style="display: none; position: absolute; top: 100%; right: 0; margin-top: 10px; background: white; border: 1px solid var(--border-color); border-radius: 12px; box-shadow: 0 10px 15px -3px rgba(0,0,0,0.1); width: 180px; z-index: 1000; padding: 8px;">
                <a href="profile.php" class="sidebar-link" style="padding: 8px 12px; margin: 0; font-size: 0.8rem;"><i data-lucide="user" style="width: 14px;"></i> Profile</a>
                <hr style="margin: 8px 0; border: none; border-top: 1px solid var(--border-color);">
                <a href="../auth/logout.php" class="sidebar-link" style="padding: 8px 12px; margin: 0; font-size: 0.8rem; color: #ef4444;"><i data-lucide="log-out" style="width: 14px;"></i> Logout</a>
            </div>
        </div>
    </div>
</header>

<script>
function toggleNotifications() {
    window.location.href = 'notifications.php';
}

function toggleProfileMenu() {
    const dropdown = document.getElementById('profileDropdown');
    dropdown.style.display = dropdown.style.display === 'none' ? 'block' : 'none';
}

// Close dropdown when clicking outside
document.addEventListener('click', function(event) {
    const profileSection = document.querySelector('[onclick="toggleProfileMenu()"]');
    if (profileSection && !profileSection.contains(event.target)) {
        document.getElementById('profileDropdown').style.display = 'none';
    }
});
</script>
