<?php
session_start();
require_once dirname(__DIR__, 2) . '/includes/db.php';


if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'admin') {
        header("Location: admin_dashboard.php");
    } else {
        header("Location: userDashboard.php");
    }
    exit();
}

$error_message = '';


if (isset($_POST['login'])) {

    $email = trim($_POST['email']);
    $password = $_POST['password'];


    $stmt = mysqli_prepare($conn, "SELECT user_id, name, email, password, role FROM users WHERE email = ? AND role = 'user'");

    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if (mysqli_num_rows($result) == 1) {
            $user = mysqli_fetch_assoc($result);

            if (password_verify($password, $user['password'])) {

                // Regenerate session ID for security
                session_regenerate_id(true);


                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['name'] = $user['name'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['role'] = $user['role'];


                if (isset($_GET['redirect']) && !empty($_GET['redirect'])) {
                    $redirect = $_GET['redirect'];
                    // Basic validation - only allow internal URLs
                    if (strpos($redirect, 'http') === false && strpos($redirect, '//') === false) {
                        header("Location: " . $redirect);
                        exit();
                    }
                }


                header("Location: userDashboard.php");
                exit();

            } else {
                $error_message = "Invalid email or password.";
            }

        } else {
            $error_message = "Invalid email or password.";
        }

        mysqli_stmt_close($stmt);
    } else {
        $error_message = "Database error: " . mysqli_error($conn);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Login | Event Sphere</title>
  <link rel="stylesheet" href="assets/css/login.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
  <style>
    .form-container {
      font-size: 16px;
      position: relative;
    }

    .logo {
      font-size: 32px !important;
    }

    h2 {
      font-size: 26px !important;
    }

    form label {
      font-size: 15px !important;
    }

    form input {
      font-size: 15px !important;
      padding: 14px !important;
    }

    button[type="submit"] {
      font-size: 16px !important;
      padding: 14px !important;
    }

    .register-link {
      font-size: 15px !important;
    }

    .back-btn {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      background: #00bfa6;
      color: white;
      padding: 10px 20px;
      border-radius: 6px;
      text-decoration: none;
      font-size: 15px;
      font-weight: 500;
      transition: background 0.3s ease;
      margin-bottom: 20px;
    }

    .back-btn:hover {
      background: #009e8a;
    }

    .back-btn i {
      font-size: 14px;
    }

    .error-message {
      background: #fee;
      color: #c33;
      padding: 12px;
      border-radius: 6px;
      margin-bottom: 15px;
      font-size: 14px;
    }
  </style>
</head>
<body>

<div class="form-container">

  <div class="logo">
    <a href="homepage.php" aria-label="Event Sphere home" style="color: inherit; text-decoration: none;">🎟️ Event Sphere</a>
  </div>
  <h2>Login</h2>

  <?php if (!empty($error_message)): ?>
    <div class="error-message"><?php echo htmlspecialchars($error_message); ?></div>
  <?php endif; ?>

  <form method="POST">
    <label>Email</label>
    <input type="email" name="email" placeholder="Enter your email" required>

    <label>Password</label>
    <input type="password" name="password" placeholder="Enter your password" required>

    <button type="submit" name="login">Login</button>
  </form>

  <div class="register-link">
    Don't have an account? <a href="register.php">Register</a>
  </div>
</div>

</body>
</html>