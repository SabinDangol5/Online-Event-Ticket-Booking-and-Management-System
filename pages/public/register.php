<?php
require_once dirname(__DIR__, 2) . '/includes/db.php';


$error_message = "";
$success_message = "";


$check_column = "SHOW COLUMNS FROM users LIKE 'phone'";
$result = mysqli_query($conn, $check_column);

if (mysqli_num_rows($result) == 0) {

    $add_column = "ALTER TABLE users ADD COLUMN phone VARCHAR(15) NULL AFTER email";
    if (mysqli_query($conn, $add_column)) {

    } else {
        $error_message = "Error adding phone column: " . mysqli_error($conn);
    }
}


if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name']);
    $phone = trim($_POST['phone']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];


    $errors = [];


    if (strlen($name) <= 2) {
        $errors[] = "Name must be greater than 2 characters";
    }


    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address";
    }


    if (!empty($phone)) {
        if (!preg_match('/^9\d{9}$/', $phone)) {
            $errors[] = "Phone number must start with 9 and contain exactly 10 digits";
        }
    } else {
        $errors[] = "Phone number is required";
    }


    if (strlen($password) <= 6) {
        $errors[] = "Password must be greater than 6 characters";
    }
    if (!preg_match('/[!@#$%^&*(),.?":{}|<>]/', $password)) {
        $errors[] = "Password must contain at least one special character";
    }


    if ($password !== $confirm_password) {
        $errors[] = "Passwords do not match";
    }

    $email_check = mysqli_real_escape_string($conn, $email);
    $check_query = "SELECT * FROM users WHERE email = '$email_check' LIMIT 1";
    $result = mysqli_query($conn, $check_query);
    if (mysqli_num_rows($result) > 0) {
        $errors[] = "Email already registered";
    }

    if (empty($errors)) {

        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        // Escape variables to prevent SQL injection
        $name = mysqli_real_escape_string($conn, $name);
        $email = mysqli_real_escape_string($conn, $email);
        $phone = mysqli_real_escape_string($conn, $phone);


        $sql = "INSERT INTO users (name, email, phone, password) VALUES ('$name', '$email', '$phone', '$hashed_password')";

        if (mysqli_query($conn, $sql)) {
            $success_message = "Registration successful! Redirecting to login...";
            echo "<script>
                    setTimeout(function() {
                        window.location.href = 'login.php';
                    }, 2000);
                  </script>";
        } else {
            $errors[] = "Error: " . mysqli_error($conn);
        }
    }

    if (!empty($errors)) {
        $error_message = implode("<br>", $errors);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Register | Event Sphere</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
  <style>

    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
      font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
    }

    body {
      background: #f9f9f9;
      color: #333;
      display: flex;
      justify-content: center;
      align-items: center;
      min-height: 100vh;
      padding: 20px;
    }


    .form-container {
      background: #ffffff;
      padding: 32px;
      border-radius: 10px;
      width: 100%;
      max-width: 450px;
      text-align: center;
      box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
    }


    .logo {
      display: inline-block;
      font-size: 24px;
      font-weight: bold;
      margin-bottom: 16px;
      color: #00bfa6;
      text-decoration: none;
    }


    h2 {
      margin-bottom: 8px;
      color: #222;
    }

    .subtitle {
      font-size: 14px;
      color: #666;
      margin-bottom: 24px;
    }


    .alert {
      padding: 12px;
      border-radius: 5px;
      margin-bottom: 20px;
      font-size: 14px;
      text-align: left;
    }

    .alert-error {
      background-color: #ffe6e6;
      color: #d63031;
      border: 1px solid #ff7675;
    }

    .alert-success {
      background-color: #d4edda;
      color: #155724;
      border: 1px solid #c3e6cb;
    }


    form {
      display: flex;
      flex-direction: column;
      text-align: left;
    }

    label {
      font-size: 13px;
      color: #444;
      margin: 8px 0 4px;
    }

    input {
      padding: 10px;
      font-size: 14px;
      border: 1px solid #ccc;
      border-radius: 5px;
      width: 100%;
      margin-bottom: 4px;
      box-sizing: border-box;
      background: #fff;
      color: #333;
      transition: border-color 0.3s;
    }

    input:focus {
      outline: none;
      border-color: #00bfa6;
    }

    input.error {
      border-color: #d63031;
    }

    input::placeholder {
      color: #999;
    }

    .error-text {
      color: #d63031;
      font-size: 12px;
      margin-bottom: 12px;
      display: none;
    }

    .error-text.show {
      display: block;
    }


    button {
      background: #00bfa6;
      color: #fff;
      padding: 12px;
      font-size: 15px;
      border: none;
      border-radius: 5px;
      cursor: pointer;
      margin-top: 10px;
      transition: background 0.3s ease;
    }

    button:hover {
      background: #009e8a;
    }

    button:disabled {
      background: #ccc;
      cursor: not-allowed;
    }


    .login-link {
      margin-top: 20px;
      font-size: 13px;
      color: #555;
    }

    .login-link a {
      color: #00bfa6;
      text-decoration: none;
      font-weight: bold;
    }

    .login-link a:hover {
      text-decoration: underline;
    }
  </style>
</head>
<body>
  <div class="form-container">
    <a class="logo" href="homepage.php" aria-label="Event Sphere home">🎟️ Event Sphere</a>
    <h2>Create Account</h2>
    <p class="subtitle">Join Event Sphere and start booking amazing events</p>

    <?php if (!empty($error_message)): ?>
      <div class="alert alert-error">
        <?php echo $error_message; ?>
      </div>
    <?php endif; ?>

    <?php if (!empty($success_message)): ?>
      <div class="alert alert-success">
        <?php echo $success_message; ?>
      </div>
    <?php endif; ?>

    <form action="register.php" method="POST" id="registerForm">
      <label for="name">Name</label>
      <input type="text" name="name" id="name" placeholder="Enter Your Name" value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>" />
      <span class="error-text" id="nameError"></span>

      <label for="email">Email</label>
      <input type="email" name="email" id="email" placeholder="Enter your Email" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" />
      <span class="error-text" id="emailError"></span>

      <label for="phone">Phone Number</label>
      <input type="text" name="phone" id="phone" placeholder="Enter Your Phone Number" value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>" />
      <span class="error-text" id="phoneError"></span>

      <label for="password">Password</label>
      <div style="position: relative;">
        <input type="password" name="password" id="password" placeholder="Enter a Password " style="padding-right: 40px;" />
        <span onclick="togglePassword('password', 'togglePasswordIcon')" style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); cursor: pointer; color: #666;">
          <i class="fa fa-eye" id="togglePasswordIcon"></i>
        </span>
      </div>
      <span class="error-text" id="passwordError"></span>

      <label for="confirm_password">Confirm Password</label>
      <div style="position: relative;">
        <input type="password" name="confirm_password" id="confirm_password" placeholder="Confirm Your Password" style="padding-right: 40px;" />
        <span onclick="togglePassword('confirm_password', 'toggleConfirmPasswordIcon')" style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); cursor: pointer; color: #666;">
          <i class="fa fa-eye" id="toggleConfirmPasswordIcon"></i>
        </span>
      </div>
      <span class="error-text" id="confirmPasswordError"></span>

      <button type="submit" name="register">Create Account</button>
    </form>

    <p class="login-link">Already have an account? <a href="login.php">Sign In</a></p>
  </div>

  <script>

    const form = document.getElementById('registerForm');
    const nameInput = document.getElementById('name');
    const emailInput = document.getElementById('email');
    const phoneInput = document.getElementById('phone');
    const passwordInput = document.getElementById('password');
    const confirmPasswordInput = document.getElementById('confirm_password');

    const nameError = document.getElementById('nameError');
    const emailError = document.getElementById('emailError');
    const phoneError = document.getElementById('phoneError');
    const passwordError = document.getElementById('passwordError');
    const confirmPasswordError = document.getElementById('confirmPasswordError');

    function validateName() {
      const name = nameInput.value.trim();
      if (name.length === 0) {
        showError(nameInput, nameError, 'Name is required');
        return false;
      }
      if (name.length <= 2) {
        showError(nameInput, nameError, 'Name must be greater than 2 characters');
        return false;
      }
      clearError(nameInput, nameError);
      return true;
    }

    function validateEmail() {
      const email = emailInput.value.trim();
      if (email.length === 0) {
        showError(emailInput, emailError, 'Email is required');
        return false;
      }
      const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
      if (!emailRegex.test(email)) {
        showError(emailInput, emailError, 'Please enter a valid email address');
        return false;
      }
      clearError(emailInput, emailError);
      return true;
    }

    function validatePhone() {
      const phone = phoneInput.value.trim();
      if (phone.length === 0) {
        showError(phoneInput, phoneError, 'Phone number is required');
        return false;
      }
      const phoneRegex = /^9\d{9}$/;
      if (!phoneRegex.test(phone)) {
        showError(phoneInput, phoneError, 'Phone must start with 9 and have exactly 10 digits');
        return false;
      }
      clearError(phoneInput, phoneError);
      return true;
    }

    function validatePassword() {
      const password = passwordInput.value;

      if (password.length === 0) {
        showError(passwordInput, passwordError, 'Password is required');
        return false;
      }
      if (password.length <= 6) {
        showError(passwordInput, passwordError, 'Password must be greater than 6 characters');
        return false;
      }

      const specialCharRegex = /[!@#$%^&*(),.?":{}|<>]/;
      if (!specialCharRegex.test(password)) {
        showError(passwordInput, passwordError, 'Password must contain at least one special character');
        return false;
      }
      clearError(passwordInput, passwordError);
      return true;
    }

    function validateConfirmPassword() {
      const password = passwordInput.value;
      const confirmPassword = confirmPasswordInput.value;

      if (confirmPassword.length === 0) {
        showError(confirmPasswordInput, confirmPasswordError, 'Please confirm your password');
        return false;
      }
      if (password !== confirmPassword) {
        showError(confirmPasswordInput, confirmPasswordError, 'Passwords do not match');
        return false;
      }
      clearError(confirmPasswordInput, confirmPasswordError);
      return true;
    }

    function showError(input, errorElement, message) {
      input.classList.add('error');
      errorElement.textContent = message;
      errorElement.classList.add('show');
    }

    function clearError(input, errorElement) {
      input.classList.remove('error');
      errorElement.textContent = '';
      errorElement.classList.remove('show');
    }


    phoneInput.addEventListener('input', function() {
      this.value = this.value.replace(/[^0-9]/g, '');
    });


    function togglePassword(inputId, iconId) {
      const input = document.getElementById(inputId);
      const icon = document.getElementById(iconId);

      if (input.type === 'password') {
        input.type = 'text';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
      } else {
        input.type = 'password';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
      }
    }


    form.addEventListener('submit', function(e) {

      const isNameValid = validateName();
      const isEmailValid = validateEmail();
      const isPhoneValid = validatePhone();
      const isPasswordValid = validatePassword();
      const isConfirmPasswordValid = validateConfirmPassword();


      if (!isNameValid || !isEmailValid || !isPhoneValid || !isPasswordValid || !isConfirmPasswordValid) {
        e.preventDefault();
        return false;
      }


      return true;
    });
  </script>
</body>
</html>