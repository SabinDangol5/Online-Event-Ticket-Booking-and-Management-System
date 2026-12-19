<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

require_once dirname(__DIR__, 2) . '/includes/db.php';

$success_message = "";
$error_message = "";


$user_id = $_SESSION['user_id'];
$user_query = mysqli_query($conn, "SELECT * FROM users WHERE user_id = $user_id");
$user = mysqli_fetch_assoc($user_query);


if (isset($_POST['update_profile'])) {
    $name = mysqli_real_escape_string($conn, trim($_POST['name']));
    $phone = mysqli_real_escape_string($conn, trim($_POST['phone']));

    if (strlen($name) <= 2) {
        $error_message = "Name must be greater than 2 characters";
    } else {
    $update_query = "UPDATE users SET name = '$name', phone = '$phone' WHERE user_id = $user_id";

        if (mysqli_query($conn, $update_query)) {
            $success_message = "Profile updated successfully!";
            $_SESSION['name'] = $name;
            $user['name'] = $name;
            $user['phone'] = $phone;
        } else {
            $error_message = "Error updating profile: " . mysqli_error($conn);
        }
    }
}


if (isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    if (password_verify($current_password, $user['password'])) {
        if ($new_password === $confirm_password) {
            if (strlen($new_password) > 6) {
                if (preg_match('/[!@#$%^&*(),.?":{}|<>]/', $new_password)) {
                    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                    $pass_query = "UPDATE users SET password = '$hashed_password' WHERE user_id = $user_id";

                    if (mysqli_query($conn, $pass_query)) {
                        $success_message = "Password changed successfully!";
                    } else {
                        $error_message = "Error changing password!";
                    }
                } else {
                    $error_message = "Password must contain at least one special character!";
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
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>User Profile - Event Sphere</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
<link rel="stylesheet" href="assets/css/profile.css?v=2" />
</head>

<body>

<?php $activeSidebar = 'profile'; include dirname(__DIR__, 2) . '/includes/user-sidebar.php'; ?>

<main class="main-content">
    <div class="page-header">
        <div>
            <h2>Account Settings</h2>
            <p>Manage your profile and password</p>
        </div>
    </div>

    <?php if (!empty($success_message)): ?>
        <div class="alert alert-success">
            <i class="fa fa-check-circle"></i> <?php echo $success_message; ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($error_message)): ?>
        <div class="alert alert-error">
            <i class="fa fa-exclamation-circle"></i> <?php echo $error_message; ?>
        </div>
    <?php endif; ?>

    <div class="profile-layout">
        <div class="settings-stack">
            <section class="card">
                <div class="card-header">
                    <i class="fa-solid fa-user-pen"></i>
                    <h3>Profile Information</h3>
                </div>
                <form method="POST" action="">
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="name">Full Name</label>
                            <input type="text" name="name" id="name" value="<?php echo htmlspecialchars($user['name']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="phone">Phone Number</label>
                            <input type="tel" name="phone" id="phone" value="<?php echo htmlspecialchars(isset($user['phone']) ? $user['phone'] : ''); ?>" placeholder="Enter your phone number">
                        </div>
                    </div>
                    <div class="form-group" style="margin-top: 18px;">
                        <label for="email">Email Address</label>
                        <input type="email" name="email" id="email" value="<?php echo htmlspecialchars($user['email']); ?>" readonly>
                    </div>
                    <div class="form-actions">
                        <button type="submit" name="update_profile" class="btn btn-primary">
                            <i class="fa-solid fa-check"></i> Save Changes
                        </button>
                    </div>
                </form>
            </section>

            <section class="card">
                <div class="card-header">
                    <i class="fa-solid fa-lock"></i>
                    <h3>Change Password</h3>
                </div>
                <form method="POST" action="">
                    <div class="form-group password-field">
                        <label for="current_password">Current Password</label>
                        <div class="password-input-wrap">
                            <input type="password" name="current_password" id="current_password" required>
                            <span class="toggle-password" onclick="togglePassword('current_password', this)">
                                <i class="fa fa-eye"></i>
                            </span>
                        </div>
                    </div>
                    <div class="form-grid">
                        <div class="form-group password-field">
                            <label for="new_password">New Password</label>
                            <div class="password-input-wrap">
                                <input type="password" name="new_password" id="new_password" required>
                                <span class="toggle-password" onclick="togglePassword('new_password', this)">
                                    <i class="fa fa-eye"></i>
                                </span>
                            </div>
                        </div>
                        <div class="form-group password-field">
                            <label for="confirm_password">Confirm Password</label>
                            <div class="password-input-wrap">
                                <input type="password" name="confirm_password" id="confirm_password" required>
                                <span class="toggle-password" onclick="togglePassword('confirm_password', this)">
                                    <i class="fa fa-eye"></i>
                                </span>
                            </div>
                        </div>
                    </div>
                    <div class="form-actions">
                        <button type="submit" name="change_password" class="btn btn-success">
                            <i class="fa-solid fa-key"></i> Update Password
                        </button>
                    </div>
                </form>
            </section>
        </div>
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


    const phoneInput = document.getElementById('phone');
    phoneInput.addEventListener('input', function() {
        this.value = this.value.replace(/[^0-9]/g, '');
    });
</script>

</body>
</html>