<?php
$activeSidebar = isset($activeSidebar) ? $activeSidebar : '';
$adminSidebarItems = [
    'dashboard' => ['admin_dashboard.php', 'Dashboard'],
    'add_event' => ['add_event.php', 'Add Event'],
    'manage_events' => ['manage_events.php', 'Manage Events'],
    'manage_users' => ['manage_users.php', 'Manage Users'],
    'settings' => ['settings.php', 'Settings']
];
?>
<aside class="sidebar">
    <div class="sidebar-header">
        <a href="homepage.php" aria-label="Event Sphere home" style="color: inherit; text-decoration: none;">
            <h1>🎟️ Event Sphere</h1>
        </a>
        <p>Admin Panel</p>
    </div>
    <ul class="sidebar-menu">
        <?php foreach ($adminSidebarItems as $key => $item): ?>
            <li><a href="<?php echo htmlspecialchars($item[0], ENT_QUOTES, 'UTF-8'); ?>"<?php echo $activeSidebar === $key ? ' class="active"' : ''; ?>><?php echo htmlspecialchars($item[1], ENT_QUOTES, 'UTF-8'); ?></a></li>
        <?php endforeach; ?>
    </ul>
    <div class="logout-btn"><a href="admin_logout.php">Logout</a></div>
</aside>
