<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: admin_login.php");
    exit();
}
require_once dirname(__DIR__, 2) . '/includes/db.php';

$success_message = "";
$error_message = "";


$admin_id = $_SESSION['user_id'];
$admin_query = $conn->query("SELECT * FROM users WHERE user_id = $admin_id");
$admin = $admin_query->fetch_assoc();


if (isset($_POST['update_profile'])) {
    $name = mysqli_real_escape_string($conn, trim($_POST['name']));
    $phone = mysqli_real_escape_string($conn, trim($_POST['phone']));

    $update_query = "UPDATE users SET name = '$name', phone = '$phone' WHERE user_id = $admin_id";

    if ($conn->query($update_query)) {
        $success_message = "Profile updated successfully!";
        $admin['name'] = $name;
        $admin['phone'] = $phone;
    } else {
        $error_message = "Error updating profile: " . $conn->error;
    }
}


if (isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    // Verify current password
    if (password_verify($current_password, $admin['password'])) {
        if ($new_password === $confirm_password) {
            if (strlen($new_password) > 6) {
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $pass_query = "UPDATE users SET password = '$hashed_password' WHERE user_id = $admin_id";

                if ($conn->query($pass_query)) {
                    $success_message = "Password changed successfully!";
                } else {
                    $error_message = "Error changing password!";
                }
            } else {
                $error_message = "Password must be greater than 6 characters!";
            }
        } else {
            $error_message = "New passwords do not match!";
        }
    } else {
        $error_message = "Current password is incorrect!";
    }
}


if (isset($_POST['update_system'])) {
    $site_name = mysqli_real_escape_string($conn, trim($_POST['site_name']));
    $contact_email = mysqli_real_escape_string($conn, trim($_POST['contact_email']));
    $contact_phone = mysqli_real_escape_string($conn, trim($_POST['contact_phone']));


    $success_message = "System settings updated successfully!";
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f5f5;
            display: flex;
            min-height: 100vh;
        }

        .sidebar {
            width: 250px;
            background: #2c3e50;
            color: white;
            padding: 2rem 0;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
        }

        .sidebar-header {
            padding: 0 1.5rem;
            margin-bottom: 2rem;
        }





        .sidebar-header h1 {
            font-size: 1.3rem;
            margin-bottom: 5px;
            color: white;
            font-weight: 600;
        }

        .sidebar-header a {
            text-decoration: none;

        }

        .sidebar-header p {
            font-size: 0.85rem;
            color: #bdc3c7;
        }

        .sidebar-menu {
            list-style: none;
        }

        .sidebar-menu li {
            margin-bottom: 0.5rem;
        }

        .sidebar-menu a {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 1rem 1.5rem;
            color: white;
            text-decoration: none;
            transition: all 0.3s;
            border-left: 4px solid transparent;
        }

        .sidebar-menu a:hover,
        .sidebar-menu a.active {
            background: #34495e;
            border-left-color: #3498db;
        }

        .logout-btn {
            margin-top: 2rem;
            padding: 0 1.5rem;
        }

        .logout-btn a {
            display: block;
            padding: 0.75rem 1rem;
            background: #e74c3c;
            color: white;
            text-decoration: none;
            text-align: center;
            border-radius: 5px;

        }

        .logout-btn a:hover {
            background: #c0392b;
        }

        .main-content {
            margin-left: 250px;
            flex: 1;
            padding: 2rem;
        }

        .page-header {
            margin-bottom: 2rem;
        }

        .page-header h2 {
            color: #2c3e50;
            font-size: 1.8rem;
            margin-bottom: 0.5rem;
        }

        .alert {
            padding: 1rem;
            border-radius: 5px;
            margin-bottom: 1rem;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .settings-container {
            display: grid;
            gap: 2rem;
        }

        .settings-card {
            background: white;
            padding: 2rem;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        .password-card {
            width: 100%;
            border: 1px solid #e5eaf1;
            border-top: 4px solid #3498db;
        }

        .password-card h3 {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .password-card h3 i {
            width: 40px;
            height: 40px;
            display: grid;
            place-items: center;
            border-radius: 10px;
            background: #eaf4fc;
            color: #2980b9;
            font-size: 1rem;
        }

        .password-intro {
            margin: -0.75rem 0 1.5rem;
            color: #718096;
            line-height: 1.5;
        }

        .settings-card h3 {
            color: #2c3e50;
            margin-bottom: 1.5rem;
            font-size: 1.3rem;
            border-bottom: 2px solid #3498db;
            padding-bottom: 0.5rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: #555;
            font-weight: 600;
        }

        .form-group input {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 0.95rem;
            transition: border-color 0.3s;
        }

        .form-group input:focus {
            outline: none;
            border-color: #3498db;
        }

        .password-field {
            min-width: 0;
        }

        .password-input-wrap {
            position: relative;
            height: 46px;
        }

        .password-field input {
            height: 100%;
            padding-right: 46px;
            display: block;
        }

        .toggle-password {
            position: absolute;
            top: 0;
            right: 0;
            bottom: 0;
            width: 44px;
            display: grid;
            place-items: center;
            border: 0;
            background: transparent;
            cursor: pointer;
            color: #718096;
        }

        .toggle-password:hover {
            color: #2980b9;
        }

        .password-submit {
            display: flex;
            justify-content: flex-end;
            margin-top: 0.5rem;
        }

        .btn {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s;
            font-size: 0.95rem;
        }

        .btn-primary {
            background: #3498db;
            color: white;
        }

        .btn-primary:hover {
            background: #2980b9;
        }

        .btn-success {
            background: #27ae60;
            color: white;
        }

        .btn-success:hover {
            background: #229954;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }

        @media (max-width: 600px) {
            .settings-card {
                padding: 1.25rem;
            }

            .form-row {
                grid-template-columns: 1fr;
                gap: 0;
            }

            .password-submit .btn {
                width: 100%;
            }
        }
    </style>
</head>

<body>
    <?php $activeSidebar = 'settings'; include dirname(__DIR__, 2) . '/includes/admin-sidebar.php'; ?>

    <main class="main-content">
        <div class="page-header">
            <h2>Settings</h2>
            <p>Manage your account and system settings</p>
        </div>

        <?php if (!empty($success_message)): ?>
            <div class="alert alert-success"><?php echo $success_message; ?></div>
        <?php endif; ?>

        <?php if (!empty($error_message)): ?>
            <div class="alert alert-error"><?php echo $error_message; ?></div>
        <?php endif; ?>

        <div class="settings-container">

            <div class="settings-card">
                <h3>Profile Settings</h3>
                <form method="POST" action="">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="name">Full Name</label>
                            <input type="text" name="name" id="name" value="<?php echo htmlspecialchars($admin['name']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="email">Email Address</label>
                            <input type="email" name="email" id="email" value="<?php echo htmlspecialchars($admin['email']); ?>" readonly style="background: #f0f0f0; cursor: not-allowed;">
                            <small style="color: #999; font-size: 0.85rem; display: block; margin-top: 0.3rem;">Email cannot be modified</small>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="phone">Phone Number</label>
                        <input type="text" name="phone" id="phone" value="<?php echo htmlspecialchars($admin['phone'] ?? ''); ?>">
                    </div>
                    <button type="submit" name="update_profile" class="btn btn-primary">Update Profile</button>
                </form>
            </div>


            <div class="settings-card password-card">
                <h3><i class="fa-solid fa-lock"></i> Change Password</h3>
                <p class="password-intro">Choose a strong password that you don't use on other sites.</p>
                <form method="POST" action="">
                    <div class="form-group password-field">
                        <label for="current_password">Current Password</label>
                        <div class="password-input-wrap">
                            <input type="password" name="current_password" id="current_password" autocomplete="current-password" required>
                            <button type="button" class="toggle-password" aria-label="Show current password" onclick="togglePassword('current_password', this)">
                                <i class="fa fa-eye"></i>
                            </button>
                        </div>
                    </div>
                    <div class="form-row password-grid">
                        <div class="form-group password-field">
                            <label for="new_password">New Password</label>
                            <div class="password-input-wrap">
                                <input type="password" name="new_password" id="new_password" autocomplete="new-password" required>
                                <button type="button" class="toggle-password" aria-label="Show new password" onclick="togglePassword('new_password', this)">
                                    <i class="fa fa-eye"></i>
                                </button>
                            </div>
                        </div>
                        <div class="form-group password-field">
                            <label for="confirm_password">Confirm Password</label>
                            <div class="password-input-wrap">
                                <input type="password" name="confirm_password" id="confirm_password" autocomplete="new-password" required>
                                <button type="button" class="toggle-password" aria-label="Show password confirmation" onclick="togglePassword('confirm_password', this)">
                                    <i class="fa fa-eye"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="password-submit">
                        <button type="submit" name="change_password" class="btn btn-success">
                            <i class="fa-solid fa-key"></i> Update Password
                        </button>
                    </div>
                </form>
            </div>


    </main>

    <script>
        function togglePassword(inputId, icon) {
            const input = document.getElementById(inputId);
            const iconElement = icon.querySelector('i');

            if (input.type === 'password') {
                input.type = 'text';
                iconElement.classList.remove('fa-eye');
                iconElement.classList.add('fa-eye-slash');
            } else {
                input.type = 'password';
                iconElement.classList.remove('fa-eye-slash');
                iconElement.classList.add('fa-eye');
            }
        }
    </script>
</body>

</html>