<?php
session_start();
require_once '../includes/db.php';
require_once '../includes/auth.php';

if (isCustomerLoggedIn()) { header('Location: ../index.php'); exit; }

$error = '';
$redirect = $_GET['redirect'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!$email || !$password) {
        $error = 'Please enter both email and password.';
    } else {
        $stmt = mysqli_prepare($conn, "SELECT id, full_name, email, password, status FROM users WHERE email = ?");
        mysqli_stmt_bind_param($stmt, 's', $email);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $user = mysqli_fetch_assoc($result);

        if ($user && password_verify($password, $user['password'])) {
            if ($user['status'] === 'Inactive') {
                $error = 'Your account has been disabled. Please contact support.';
            } else {
                $_SESSION['user_id']   = $user['id'];
                $_SESSION['user_name'] = $user['full_name'];
                $_SESSION['user_email']= $user['email'];
                $_SESSION['user_role'] = 'customer';
                $dest = $redirect ? '../' . $redirect : '../index.php';
                header("Location: $dest");
                exit;
            }
        } else {
            $error = 'Invalid email or password. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login - StyleSeat</title>
  <link rel="stylesheet" href="../assets/css/style.css">
  <link rel="stylesheet" href="../assets/css/customer.css">
</head>
<body>
<div class="auth-page">
  <div class="auth-card">
    <div class="auth-logo">
      <div class="logo-icon">S</div>
      <h4>Welcome Back</h4>
      <p>Sign in to your StyleSeat account</p>
    </div>

    <?php if ($error): ?>
      <div class="alert alert-danger"> <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <?php if (isset($_GET['msg']) && $_GET['msg'] === 'login_required'): ?>
      <div class="alert alert-warning"> Please login to access this page.</div>
    <?php endif; ?>
    <?php if (isset($_GET['msg']) && $_GET['msg'] === 'logout'): ?>
      <div class="alert alert-success"> You have been logged out successfully.</div>
    <?php endif; ?>

    <form method="POST" id="loginForm">
      <input type="hidden" name="redirect" value="<?= htmlspecialchars($redirect) ?>">
      <div class="form-group">
        <label>Email Address</label>
        <input type="email" name="email" id="login_email" class="form-control" placeholder="your@email.com" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
      </div>
      <div class="form-group">
        <label>Password</label>
        <input type="password" name="password" id="login_pass" class="form-control" placeholder="Enter your password" required>
      </div>
      <button type="submit" class="btn btn-primary btn-block btn-lg">Login to StyleSeat</button>
    </form>

    <div class="auth-divider">Admin Access</div>
    <div style="background:#f8f4ee;border-radius:10px;padding:14px;font-size:0.82rem;color:#6c757d;text-align:center;">
      Are you a salon administrator?
      <a href="../admin/login.php" class="btn btn-sm btn-primary" style="display:block;margin-top:10px;padding:8px;font-weight:600;">Go to Admin Login Panel</a>
    </div>

    <div class="auth-footer">
      Don't have an account? <a href="register.php">Register here</a>
      <br><a href="../index.php" style="color:#6c757d;margin-top:8px;display:inline-block;"> Back to Home</a>
    </div>
  </div>
</div>
</body>
</html>
