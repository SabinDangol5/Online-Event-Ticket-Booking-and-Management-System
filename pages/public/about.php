<?php
session_start();
require_once dirname(__DIR__, 2) . '/includes/db.php';


$is_logged_in = isset($_SESSION['user_id']);
$user_name = '';
if ($is_logged_in) {
  $user_id = $_SESSION['user_id'];
  $user_query = "SELECT name FROM users WHERE user_id = ?";
  $stmt = $conn->prepare($user_query);
  $stmt->bind_param("i", $user_id);
  $stmt->execute();
  $result = $stmt->get_result();
  if ($row = $result->fetch_assoc()) {
    $user_name = $row['name'];
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>About Us | Event Sphere</title>
  <link rel="stylesheet" href="assets/css/about.css">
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
      gap: 1.5rem;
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
      transition: all 0.3s ease;
      white-space: nowrap;
    }

    .dashboard-btn:hover {
      background: #1557b0;
      transform: translateY(-1px);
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
      transition: background 0.3s ease;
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
      transition: transform 0.3s ease;
    }

    .profile-dropdown.active .profile-chevron {
      transform: rotate(180deg);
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
      transform: translateY(-10px);
      transition: all 0.3s ease;
      z-index: 1000;
      overflow: hidden;
    }

    .profile-dropdown.active .dropdown-menu {
      opacity: 1;
      visibility: visible;
      transform: translateY(0);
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
      transition: background 0.2s ease;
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


  <section class="about-section">
    <div class="about-container">

      <div class="about-text">
        <h2>About Event Sphere</h2>
        <p>
          Event Sphere is an online event ticket booking platform designed to
          help users discover, explore, and book tickets for a wide range of
          events including concerts, sports, workshops, seminars, and cultural
          programs.
        </p>

        <p>
          Our mission is to make event booking simple, fast, and accessible
          for everyone. We connect event organizers and attendees through
          a secure and user-friendly platform.
        </p>

        <h3>Why Choose Us?</h3>
        <ul>
          <li>✔ Easy and secure ticket booking</li>
          <li>✔ Wide variety of events</li>
          <li>✔ Trusted by organizers and users</li>
          <li>✔ 24/7 customer support</li>
        </ul>
      </div>

      <div class="about-image">
        <img src="images/about_event.jpg" alt="About Event Sphere">
      </div>

    </div>
  </section>


  <section class="vision-section">
    <h2>Our Vision</h2>
    <p>
      To become Nepal's leading event discovery and ticketing platform by
      providing innovative solutions and exceptional user experiences.
    </p>
  </section>

  <?php include dirname(__DIR__, 2) . '/includes/footer.php'; ?>

</body>
</html>