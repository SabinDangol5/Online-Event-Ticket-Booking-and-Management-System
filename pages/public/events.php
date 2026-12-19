<?php
session_start();
require_once dirname(__DIR__, 2) . '/includes/db.php';

// Prevent admin from accessing user pages
if (isset($_SESSION['user_id']) && isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
    header("Location: admin_dashboard.php");
    exit();
}


$selected_category = isset($_GET['category']) ? $_GET['category'] : 'all';


if ($selected_category === 'all') {
    $events_query = "SELECT * FROM events WHERE date >= CURDATE() ORDER BY created_at DESC LIMIT 9";
} else {
    $events_query = "SELECT * FROM events WHERE category = '" . mysqli_real_escape_string($conn, $selected_category) . "' AND date >= CURDATE() ORDER BY created_at DESC LIMIT 9";
}

$events_result = mysqli_query($conn, $events_query);


$upcoming_query = "SELECT * FROM events WHERE date >= CURDATE() ORDER BY date ASC LIMIT 5";
$upcoming_result = mysqli_query($conn, $upcoming_query);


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
  <title>Events | Event Sphere</title>

  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
  <link rel="stylesheet" href="assets/footer.css" />
  <style>

    body {
      margin: 0;
      font-family: 'Segoe UI', sans-serif;
      background-color: #f9f9f9;
    }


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
      color: #000000 !important;
      text-decoration: none;
      font-size: 14px;
    }

    .dropdown-menu a:hover {
      background: #f8f8fa;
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


    .navbar {
      display: flex;
      justify-content: space-between;
      align-items: center;
      background-color: #1e1e2f;
      padding: 15px 50px;
      color: white;
    }

    .logo {
      font-size: 24px;
      font-weight: bold;
    }

    .nav-links a {
      color: white;
      text-decoration: none;
      font-size: 16px;
      transition: 0.3s;
    }

    .nav-links a:hover {
      color: #00bcd4;
    }

    .nav-links .btn {
      background-color: #00bcd4;
      padding: 6px 15px;
      border-radius: 5px;
    }

    .nav-links .btn:hover {
      background-color: #008c9e;
    }


    .events-main-container {
      padding: 40px 40px;
      margin: 0 auto;
      max-width: 1400px;
    }


    .category-filter {
      display: flex;
      gap: 15px;
      margin-bottom: 30px;
      flex-wrap: wrap;
      align-items: center;
    }

    .filter-label {
      font-size: 1.1em;
      font-weight: 600;
      color: #333;
      margin-right: 10px;
    }

    .category-btn {
      padding: 10px 24px;
      background: white;
      color: #333;
      border: 2px solid #ddd;
      border-radius: 25px;
      text-decoration: none;
      font-weight: 500;
      font-size: 0.95em;
      transition: all 0.3s ease;
      cursor: pointer;
    }

    .category-btn:hover {
      background: #f0f0f0;
      border-color: #00bcd4;
    }

    .category-btn.active {
      background: #00bcd4;
      color: white;
      border-color: #00bcd4;
    }


    .section-title {
      font-size: 1.8em;
      font-weight: 600;
      color: #333;
      margin: 0 0 30px 0;
    }


    .events-grid {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 20px;
    }


    .event-card {
      background: white;
      border-radius: 8px;
      box-shadow: 0 2px 8px rgba(0,0,0,0.1);
      padding: 16px;
      text-align: center;
      height: 420px;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
    }

    .event-card:hover {
      box-shadow: 0 4px 12px rgba(0,0,0,0.15);
    }

    .event-card img {
      width: 100%;
      border-radius: 6px;
      height: 180px;
      object-fit: cover;
    }

    .event-card h3 {
      margin: 12px 0 8px;
      font-size: 1.2em;
      color: #333;
    }

    .event-description {
      font-size: 0.95em;
      color: #666;
      margin-bottom: 8px;
    }

    .event-meta {
      display: block;
      font-size: 0.85em;
      color: #888;
      margin-bottom: 6px;
    }

    .event-meta i {
      color: #00bcd4;
      font-size: 11px;
      margin-right: 3px;
    }

    .event-price {
      display: block;
      font-weight: bold;
      color: #2c3e50;
      margin-bottom: 10px;
    }


    .event-btn {
      display: inline-block;
      background-color: #000000;
      color: white;
      padding: 10px 18px;
      border-radius: 4px;
      text-decoration: none;
      transition: background-color 0.3s ease;
    }

    .event-btn:hover {
      background-color: #333333;
    }


    .no-events {
      grid-column: 1/-1;
      text-align: center;
      padding: 40px 20px;
      background: white;
      border-radius: 8px;
      box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    }

    .no-events i {
      font-size: 40px;
      color: #ccc;
      margin-bottom: 10px;
    }

    .no-events p {
      font-size: 16px;
      color: #666;
      margin: 0 0 5px 0;
    }

    .no-events small {
      font-size: 13px;
      color: #999;
    }


    @media (max-width: 992px) {
      .events-grid {
        grid-template-columns: repeat(2, 1fr);
      }
    }

    @media (max-width: 768px) {
      .events-grid {
        grid-template-columns: 1fr;
      }

      .events-main-container {
        padding: 20px;
      }
    }
  </style>
</head>
<body>
  <?php include dirname(__DIR__, 2) . '/includes/nav.php'; ?>


  <div class="events-main-container">

    <h2 class="section-title">Upcoming Events</h2>


    <div class="category-filter">

      <a href="events.php?category=all" class="category-btn <?php echo $selected_category === 'all' ? 'active' : ''; ?>">All</a>
      <a href="events.php?category=Sport" class="category-btn <?php echo $selected_category === 'Sport' ? 'active' : ''; ?>">Sport</a>
      <a href="events.php?category=Music" class="category-btn <?php echo $selected_category === 'Music' ? 'active' : ''; ?>">Music</a>
      <a href="events.php?category=Other" class="category-btn <?php echo $selected_category === 'Other' ? 'active' : ''; ?>">Other</a>
    </div>


    <div class="events-grid">
      <?php
      if ($events_result && mysqli_num_rows($events_result) > 0) {
        while ($event = mysqli_fetch_assoc($events_result)):
      ?>

        <div class="event-card">
          <img src="<?php echo htmlspecialchars($event['image']); ?>" alt="<?php echo htmlspecialchars($event['title']); ?>" />
          <h3><?php echo htmlspecialchars(substr($event['title'], 0, 30)); if (strlen($event['title']) > 30) echo '...'; ?></h3>
          <p class="event-description">
            <?php
              echo htmlspecialchars(substr($event['description'], 0, 70));
              if (strlen($event['description']) > 70) echo '...';
            ?>
          </p>
          <span class="event-meta">
            <i class="fa-solid fa-calendar-days"></i> <?php echo date('M d, Y', strtotime($event['date'])); ?>
          </span>
          <span class="event-meta">
            <i class="fa-solid fa-location-dot"></i> <?php echo htmlspecialchars(substr($event['venue'], 0, 22)); if (strlen($event['venue']) > 22) echo '...'; ?>
          </span>
          <span class="event-price">RS.<?php echo number_format($event['price'], 0); ?></span>
          <a href="event_details.php?id=<?php echo $event['event_id']; ?>" class="event-btn">Book Now</a>
        </div>
      <?php
        endwhile;
      } else {
        echo '<div class="no-events">
                <p>No events available at the moment.</p>
              </div>';
      }
      ?>
    </div>
  </div>

  <?php include dirname(__DIR__, 2) . '/includes/footer.php'; ?>

</body>
</html>