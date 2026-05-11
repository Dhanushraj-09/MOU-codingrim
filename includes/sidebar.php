<?php
// includes/sidebar.php
$current_page = basename($_SERVER['PHP_SELF']);
$role = $_SESSION['role'] ?? 'college';
?>
<aside class="sidebar">
    <div style="margin-bottom: 2rem;">
        <img src="../assets/images/logo.png" alt="Coding Rim Logo" style="max-width: 160px; height: auto;">
    </div>


    <nav class="sidebar-nav" style="margin-top: 0;">
        <div style="margin: 20px 0 10px 12px; font-size: 0.65rem; font-weight: 800; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.05em;">Main Menu</div>
        <?php if ($role === 'admin'): ?>
            <a href="dashboard.php" class="sidebar-link <?php echo $current_page == 'dashboard.php' ? 'active' : ''; ?>">
                <i data-lucide="layout-dashboard"></i> Dashboard
            </a>
            <a href="colleges.php" class="sidebar-link <?php echo $current_page == 'colleges.php' ? 'active' : ''; ?>">
                <i data-lucide="building-2"></i> College Management
            </a>
            <a href="mou.php" class="sidebar-link <?php echo $current_page == 'mou.php' ? 'active' : ''; ?>">
                <i data-lucide="file-text"></i> MOU Management
            </a>
            <a href="admins.php" class="sidebar-link <?php echo $current_page == 'admins.php' ? 'active' : ''; ?>">
                <i data-lucide="users"></i> Admin Management
            </a>
            <a href="college_users.php" class="sidebar-link <?php echo $current_page == 'college_users.php' ? 'active' : ''; ?>">
                <i data-lucide="user-cog"></i> User Management
            </a>
            <a href="profile.php" class="sidebar-link <?php echo $current_page == 'profile.php' ? 'active' : ''; ?>">
                <i data-lucide="user"></i> My Profile
            </a>
            <a href="fixed_event_management.php" class="sidebar-link <?php echo $current_page == 'fixed_event_management.php' ? 'active' : ''; ?>">
                <i data-lucide="check-square"></i> Fixed Events Progress
            </a>

            <div style="margin: 24px 0 10px 12px; font-size: 0.65rem; font-weight: 800; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.05em;">Event Management</div>
            <a href="events.php" class="sidebar-link <?php echo $current_page == 'events.php' ? 'active' : ''; ?>">
                <i data-lucide="calendar"></i> Event Calendar
            </a>
            <a href="event_management.php" class="sidebar-link <?php echo $current_page == 'event_management.php' ? 'active' : ''; ?>">
                <i data-lucide="ticket"></i> Create & Manage
            </a>
        <?php else: ?>
            <a href="dashboard.php" class="sidebar-link <?php echo $current_page == 'dashboard.php' ? 'active' : ''; ?>">
                <i data-lucide="layout-dashboard"></i> Dashboard
            </a>
            <a href="my_mou.php" class="sidebar-link <?php echo $current_page == 'my_mou.php' ? 'active' : ''; ?>">
                <i data-lucide="file-check"></i> My MOU
            </a>
            <a href="my_events.php" class="sidebar-link <?php echo $current_page == 'my_events.php' ? 'active' : ''; ?>">
                <i data-lucide="calendar-days"></i> My Events
            </a>

            <div style="margin: 24px 0 10px 12px; font-size: 0.65rem; font-weight: 800; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.05em;">Event Management</div>
            <a href="fixed_events.php" class="sidebar-link <?php echo $current_page == 'fixed_events.php' ? 'active' : ''; ?>">
                <i data-lucide="list-checks"></i> My Fixed Events
            </a>
            <a href="browse_events.php" class="sidebar-link <?php echo $current_page == 'browse_events.php' ? 'active' : ''; ?>">
                <i data-lucide="ticket"></i> Browse Events
            </a>
            <a href="notifications.php" class="sidebar-link <?php echo $current_page == 'notifications.php' ? 'active' : ''; ?>">
                <i data-lucide="bell"></i> Notifications
            </a>
            <a href="profile.php" class="sidebar-link <?php echo $current_page == 'profile.php' ? 'active' : ''; ?>">
                <i data-lucide="user"></i> Profile
            </a>
<?php endif; ?>
    </nav>

    <div style="margin-top: auto; border-top: 1px solid var(--border-color); padding-top: 20px;">
        <a href="#" class="sidebar-link"><i data-lucide="help-circle"></i> Support</a>
        <a href="../auth/logout.php" class="sidebar-link" style="color: #ef4444;"><i data-lucide="log-out"></i> Logout</a>
    </div>
</aside>
