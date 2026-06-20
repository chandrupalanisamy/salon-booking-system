<?php
session_start();
require_once '../includes/db.php';
require_once '../includes/auth.php';

if (isCustomerLoggedIn()) { header('Location: ../index.php'); exit; }

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $phone     = trim($_POST['phone'] ?? '');
    $gender    = $_POST['gender'] ?? 'Other';
    $password  = $_POST['password'] ?? '';
    $confirm   = $_POST['confirm_password'] ?? '';

    if (!$full_name || !$email || !$phone || !$password) {
        $error = 'All fields are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } elseif (!preg_match('/^[0-9]{10}$/', $phone)) {
        $error = 'Enter a valid 10-digit phone number.';
    } else {
        // Check if email exists
        $stmt = mysqli_prepare($conn, "SELECT id FROM users WHERE email = ?");
        mysqli_stmt_bind_param($stmt, 's', $email);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);

        if (mysqli_stmt_num_rows($stmt) > 0) {
            $error = 'An account with this email already exists.';
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt2 = mysqli_prepare($conn, "INSERT INTO users (full_name, email, phone, gender, password) VALUES (?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt2, 'sssss', $full_name, $email, $phone, $gender, $hashed);
            if (mysqli_stmt_execute($stmt2)) {
                $success = 'Account created successfully! Please login.';
            } else {
                $error = 'Registration failed. Please try again.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Register - StyleSeat</title>
  <link rel="stylesheet" href="../assets/css/style.css">
  <link rel="stylesheet" href="../assets/css/customer.css">
</head>
<body>
<div class="auth-page">
  <div class="auth-card" style="max-width:520px;">
    <div class="auth-logo">
      <div class="logo-icon">S</div>
      <h4>Create Account</h4>
      <p>Join StyleSeat for premium salon experiences</p>
    </div>

    <?php if ($error): ?>
      <div class="alert alert-danger"> <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
      <div class="alert alert-success"> <?= htmlspecialchars($success) ?>
        <a href="login.php" style="color:#155724;font-weight:700;margin-left:8px;">Login </a>
      </div>
    <?php endif; ?>

    <form method="POST" id="registerForm" novalidate>
      <div class="form-row cols-2">
        <div class="form-group">
          <label>Full Name *</label>
          <input type="text" name="full_name" id="full_name" class="form-control" placeholder="Riya Sharma" value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>" required>
        </div>
        <div class="form-group">
          <label>Gender</label>
          <select name="gender" class="form-control">
            <option value="Female" <?= ($_POST['gender']??'')=='Female'?'selected':'' ?>>Female</option>
            <option value="Male"   <?= ($_POST['gender']??'')=='Male'?'selected':'' ?>>Male</option>
            <option value="Other"  <?= ($_POST['gender']??'')=='Other'?'selected':'' ?>>Other</option>
          </select>
        </div>
      </div>
      <div class="form-group">
        <label>Email Address *</label>
        <input type="email" name="email" id="reg_email" class="form-control" placeholder="riya@example.com" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
      </div>
      <div class="form-group">
        <label>Phone Number *</label>
        <input type="tel" name="phone" id="reg_phone" class="form-control" placeholder="9876543210" maxlength="10" value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>" required>
      </div>
      <div class="form-row cols-2">
        <div class="form-group">
          <label>Password *</label>
          <input type="password" name="password" id="reg_pass" class="form-control" placeholder="Min 6 characters" required>
        </div>
        <div class="form-group">
          <label>Confirm Password *</label>
          <input type="password" name="confirm_password" id="reg_confirm" class="form-control" placeholder="Repeat password" required>
        </div>
      </div>
      <button type="submit" class="btn btn-primary btn-block btn-lg">Create Account </button>
    </form>

    <div class="auth-footer">
      Already have an account? <a href="login.php">Login here</a>
      <br><a href="../index.php" style="color:#6c757d;margin-top:8px;display:inline-block;"> Back to Home</a>
    </div>
  </div>
</div>

<script>
document.getElementById('registerForm').addEventListener('submit', function(e) {
  const pass = document.getElementById('reg_pass').value;
  const confirm = document.getElementById('reg_confirm').value;
  const phone = document.getElementById('reg_phone').value;
  if (pass !== confirm) { e.preventDefault(); alert('Passwords do not match!'); return; }
  if (!/^\d{10}$/.test(phone)) { e.preventDefault(); alert('Enter a valid 10-digit phone number!'); return; }
});
</script>
</body>
</html>
