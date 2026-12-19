<?php
$activeSidebar = isset($activeSidebar) ? $activeSidebar : '';
$userSidebarItems = [
    'dashboard' => ['userDashboard.php', 'Dashboard'],
    'bookings' => ['bookings.php', 'My Bookings'],
    'book-ticket' => ['book-ticket.php', 'Book Ticket'],
    'profile' => ['profile.php', 'Profile']
];
?>
<aside class="sidebar">
    <div class="sidebar-header">
        <a href="homepage.php" class="logo"><h1>🎟️ Event Sphere</h1></a>
    </div>
    <ul class="sidebar-menu">
        <?php foreach ($userSidebarItems as $key => $item): ?>
            <li><a href="<?php echo htmlspecialchars($item[0], ENT_QUOTES, 'UTF-8'); ?>" class="nav-item<?php echo $activeSidebar === $key ? ' active' : ''; ?>"><?php echo htmlspecialchars($item[1], ENT_QUOTES, 'UTF-8'); ?></a></li>
        <?php endforeach; ?>
    </ul>
    <div class="logout-btn">
        <a href="logout.php" class="nav-item" onclick="return confirm('Are you sure you want to logout?')">Logout</a>
    </div>
</aside>
