<?php
session_start();
require_once dirname(__DIR__, 2) . '/includes/db.php';


$events_query = "SELECT * FROM events ORDER BY created_at DESC LIMIT 3";
$events_result = mysqli_query($conn, $events_query);


$is_logged_in = isset($_SESSION['user_id']);
$user_name = '';
if ($is_logged_in) {
  $user_id = $_SESSION['user_id'];
  $user_query = "SELECT name FROM users WHERE user_id = $user_id";
  $result = mysqli_query($conn, $user_query);
  if ($result && mysqli_num_rows($result) > 0) {
    $row = mysqli_fetch_assoc($result);
    $user_name = $row['name'];
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Event Sphere</title>
  <link rel="stylesheet" href="assets/css/style.css" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
  <link rel="stylesheet" href="assets/footer.css" />
  <style>


    .user-section {
      display: flex;
      align-items: center;
      gap: 12px;
      margin-left: auto;
    }

    .nav-links {
      display: flex;
      align-items: center;
      gap: 24px;
      list-style: none;
      margin: 0;
      padding: 0;
    }

    .dashboard-btn {
      background: #1a73e8;
      color: white;
      padding: 8px 20px;
      border-radius: 20px;
      text-decoration: none;
      font-weight: 500;
      font-size: 14px;
      white-space: nowrap;
    }

    .dashboard-btn:hover {
      background: #1557b0;
    }

    .profile-dropdown {
      position: relative;
    }

    .profile-toggle {
      display: flex;
      align-items: center;
      gap: 8px;
      cursor: pointer;
      padding: 5px;
      border-radius: 50px;
    }

    .profile-toggle:hover {
      background: rgba(255, 255, 255, 0.1);
    }

    .profile-avatar {
      width: 38px;
      height: 38px;
      border-radius: 50%;
      background: #6c757d;
      display: flex;
      align-items: center;
      justify-content: center;
      color: white;
      font-weight: 600;
      font-size: 15px;
      border: 2px solid white;
      cursor: pointer;
    }

    .profile-chevron {
      color: white;
      font-size: 11px;
    }

    .profile-dropdown.active .profile-chevron {
      display: inline-block;
    }

    .dropdown-menu {
      position: absolute;
      top: calc(100% + 12px);
      right: 0;
      background: white;
      border-radius: 8px;
      box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
      min-width: 180px;
      opacity: 0;
      visibility: hidden;
      z-index: 1000;
      overflow: hidden;
    }

    .profile-dropdown.active .dropdown-menu {
      opacity: 1;
      visibility: visible;
    }

    .dropdown-header {
      padding: 12px 16px;
      border-bottom: 1px solid #eee;
      background: #f8f9fa;
    }

    .dropdown-header p {
      margin: 0;
      font-size: 14px;
      font-weight: 600;
      color: #333;
    }

    .dropdown-header small {
      font-size: 12px;
      color: #6c757d;
    }

    .dropdown-menu a {
      display: flex;
      align-items: center;
      gap: 10px;
      padding: 10px 16px;
      color: #333;
      text-decoration: none;
      font-size: 14px;
    }

    .dropdown-menu a:hover {
      background: #f8f9fa;
    }

    .dropdown-menu a i {
      width: 16px;
      color: #6c757d;
      font-size: 14px;
    }

    .dropdown-divider {
      height: 1px;
      background: #eee;
      margin: 5px 0;
    }

    .logout-link {
      color: #dc3545 !important;
    }

    .logout-link i {
      color: #dc3545 !important;
    }

  </style>

</head>
<body>

  <?php include dirname(__DIR__, 2) . '/includes/nav.php'; ?>


  <main class="hero">
    <div class="hero-content">
      <h1>Welcome to Event Sphere</h1>
      <p>
        Discover amazing events, book tickets instantly, and get secure QR code entry passes.<br />
        Your gateway to unforgettable experiences!
      </p>
      <div class="hero-buttons">
        <a href="events.php" class="btn browse">Browse Events</a>
        <a href="register.php" class="btn start">Get Started</a>
      </div>
    </div>
  </main>


  <div class="container">
    <h1>Why Choose Event Sphere?</h1>
    <div class="features">
      <div class="feature">
        <i class="fas fa-calendar-check"></i>
        <h3>Easy Booking</h3>
        <p>Book tickets for your favorite events in just a few clicks. Simple and fast!</p>
      </div>
      <div class="feature">
        <i class="fas fa-shield-alt"></i>
        <h3>Secure Payments</h3>
        <p>Multiple payment options with secure transaction processing.</p>
      </div>
      <div class="feature">
        <i class="fas fa-ticket-alt"></i>
        <h3>QR Code Tickets</h3>
        <p>Instant digital tickets with unique QR codes for quick event entry.</p>
      </div>
      <div class="feature">
        <i class="fas fa-map-marker-alt"></i>
        <h3>Diverse Events</h3>
        <p>From concerts to conferences, discover events that match your interests.</p>
      </div>
    </div>
  </div>

  <section class="upcoming-events">
    <h2>Upcoming Events</h2>

    <div class="events-container">

      <?php
      if ($events_result && mysqli_num_rows($events_result) > 0) {
        while ($event = mysqli_fetch_assoc($events_result)):
      ?>
        <div class="event-box">
          <img src="<?php echo htmlspecialchars($event['image']); ?>" alt="<?php echo htmlspecialchars($event['title']); ?>">
          <div class="event-info">
            <h3><?php echo htmlspecialchars($event['title']); ?></h3>
            <p><i class="fa-solid fa-calendar-days"></i> <?php echo date('M d, Y', strtotime($event['date'])); ?></p>
            <p><i class="fa-solid fa-location-dot"></i> <?php echo htmlspecialchars($event['venue']); ?></p>
            <div class="event-footer">
              <span class="price">RS.<?php echo number_format($event['price'], 0); ?></span>
              <a href="event_details.php?id=<?php echo $event['event_id']; ?>" class="details-btn">View Details</a>
            </div>
          </div>
        </div>
      <?php
        endwhile;
      } else {
        echo '<p style="text-align:center; width:100%; padding: 32px;">No events available at the moment.</p>';
      }
      ?>

    </div>

    <a href="events.php" class="view-all-btn">View All Events</a>
  </section>

  <?php include dirname(__DIR__, 2) . '/includes/footer.php'; ?>

</body>
</html>