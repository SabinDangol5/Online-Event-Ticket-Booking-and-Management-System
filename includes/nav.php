<nav class="navbar">
  <div class="logo">
    <a href="homepage.php" aria-label="Event Sphere home" style="color: inherit; text-decoration: none;">🎟️ Event Sphere</a>
  </div>
  <ul class="nav-links">
    <li><a href="homepage.php">Home</a></li>
    <li><a href="events.php">Events</a></li>
    <li><a href="about.php">About</a></li>
    <li><a href="contact.php">Contact</a></li>

    <?php if ($is_logged_in): ?>
      <li class="user-section">
        <a href="userDashboard.php" class="dashboard-btn">Dashboard</a>

        <div class="profile-dropdown" id="profileDropdown">
          <div class="profile-toggle" onclick="toggleDropdown()">
            <div class="profile-avatar">
              <?php echo htmlspecialchars(strtoupper(substr($user_name, 0, 1))); ?>
            </div>
            <i class="fas fa-chevron-down profile-chevron"></i>
          </div>

          <div class="dropdown-menu">
            <div class="dropdown-header">
              <p><?php echo htmlspecialchars($user_name); ?></p>
              <small>Welcome back!</small>
            </div>

            <a href="profile.php">
              <i class="fas fa-user"></i> My Profile
            </a>
            <a href="bookings.php">
              <i class="fas fa-calendar-check"></i> My Bookings
            </a>

            <div class="dropdown-divider"></div>

            <a href="logout.php" class="logout-link">
              <i class="fas fa-sign-out-alt"></i> Logout
            </a>
          </div>
        </div>
      </li>
    <?php else: ?>
      <li><a href="login.php">Login</a></li>
      <li><a href="register.php" class="btn">Register</a></li>
    <?php endif; ?>
  </ul>
</nav>

<script>
  function toggleDropdown() {
    const dropdown = document.getElementById('profileDropdown');
    if (dropdown) {
      dropdown.classList.toggle('active');
    }
  }

  document.addEventListener('click', function(event) {
    const dropdown = document.getElementById('profileDropdown');
    if (dropdown && !dropdown.contains(event.target)) {
      dropdown.classList.remove('active');
    }
  });
</script>
