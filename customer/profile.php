<?php
session_start();
require_once '../includes/db.php';
require_once '../includes/auth.php';
requireCustomerLogin();

$user_id = $_SESSION['user_id'];
$error = ''; $success = '';

// Get user data
$user_stmt = mysqli_prepare($conn, "SELECT * FROM users WHERE id=?");
mysqli_stmt_bind_param($user_stmt, 'i', $user_id);
mysqli_stmt_execute($user_stmt);
$user = mysqli_fetch_assoc(mysqli_stmt_get_result($user_stmt));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $phone     = trim($_POST['phone'] ?? '');
    $gender    = $_POST['gender'] ?? 'Other';
    $new_pass  = $_POST['new_password'] ?? '';
    $cur_pass  = $_POST['current_password'] ?? '';

    if (!$full_name || !$phone) { $error = 'Name and phone are required.'; }
    elseif (!preg_match('/^[0-9]{10}$/', $phone)) { $error = 'Enter valid 10-digit phone.'; }
    else {
        if ($new_pass) {
            if (!password_verify($cur_pass, $user['password'])) {
                $error = 'Current password is incorrect.';
            } elseif (strlen($new_pass) < 6) {
                $error = 'New password must be at least 6 characters.';
            } else {
                $hashed = password_hash($new_pass, PASSWORD_DEFAULT);
                $upd = mysqli_prepare($conn, "UPDATE users SET full_name=?, phone=?, gender=?, password=? WHERE id=?");
                mysqli_stmt_bind_param($upd, 'ssssi', $full_name, $phone, $gender, $hashed, $user_id);
                if (mysqli_stmt_execute($upd)) { $success = 'Profile updated successfully!'; $_SESSION['user_name'] = $full_name; }
                else $error = 'Update failed.';
            }
        } else {
            $upd = mysqli_prepare($conn, "UPDATE users SET full_name=?, phone=?, gender=? WHERE id=?");
            mysqli_stmt_bind_param($upd, 'sssi', $full_name, $phone, $gender, $user_id);
            if (mysqli_stmt_execute($upd)) { $success = 'Profile updated successfully!'; $_SESSION['user_name'] = $full_name; }
            else $error = 'Update failed.';
        }
        // Reload user
        mysqli_stmt_execute($user_stmt);
        $user = mysqli_fetch_assoc(mysqli_stmt_get_result($user_stmt));
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>My Profile - StyleSeat</title>
  <link rel="stylesheet" href="../assets/css/style.css">
  <link rel="stylesheet" href="../assets/css/customer.css">
  <style>
    .profile-page { max-width: 680px; margin: 40px auto; padding: 0 20px; }
    .profile-header { background: linear-gradient(135deg, #1a1a2e, #0f3460); border-radius: 20px; padding: 32px; text-align: center; color: white; margin-bottom: 24px; }
    .profile-avatar { width: 80px; height: 80px; border-radius: 50%; background: linear-gradient(135deg, #c9a84c, #a8872e); display: flex; align-items: center; justify-content: center; font-size: 2rem; font-weight: 700; color: white; margin: 0 auto 14px; border: 3px solid rgba(201,168,76,0.5); }
  </style>
</head>
<body>
<nav class="customer-nav">
  <div class="nav-inner">
    <a href="../index.php" class="nav-logo"><div class="logo-mark">S</div><div><div class="logo-text">StyleSeat</div></div></a>
    <ul class="nav-links" id="navLinks">
      <li><a href="../index.php">Home</a></li>
      <li><a href="my-bookings.php">My Bookings</a></li>
      <li><a href="profile.php" class="active">Profile</a></li>
      <li><a href="logout.php" class="btn btn-sm" style="background:#e94560;color:white;border-radius:8px;">Logout</a></li>
    </ul>
  </div>
</nav>

<div class="page-header"><h1>My Profile</h1><p>Manage your account settings</p></div>

<div class="profile-page">
  <?php if ($error): ?><div class="alert alert-danger"> <?= htmlspecialchars($error) ?></div><?php endif; ?>
  <?php if ($success): ?><div class="alert alert-success"> <?= htmlspecialchars($success) ?></div><?php endif; ?>

  <div class="profile-header">
    <div class="profile-avatar"><?= strtoupper(substr($user['full_name'],0,1)) ?></div>
    <h3 style="color:white;margin-bottom:4px;"><?= htmlspecialchars($user['full_name']) ?></h3>
    <div style="color:rgba(255,255,255,0.6);font-size:0.85rem;"><?= htmlspecialchars($user['email']) ?></div>
    <div style="margin-top:10px;"><span class="badge badge-success">Active Customer</span></div>
  </div>

  <div class="card">
    <div class="card-header"><h5>Edit Profile</h5></div>
    <div class="card-body">
      <form method="POST">
        <div class="form-row cols-2">
          <div class="form-group">
            <label>Full Name</label>
            <input type="text" name="full_name" class="form-control" value="<?= htmlspecialchars($user['full_name']) ?>" required>
          </div>
          <div class="form-group">
            <label>Gender</label>
            <select name="gender" class="form-control">
              <option value="Female" <?= $user['gender']==='Female'?'selected':'' ?>>Female</option>
              <option value="Male"   <?= $user['gender']==='Male'?'selected':'' ?>>Male</option>
              <option value="Other"  <?= $user['gender']==='Other'?'selected':'' ?>>Other</option>
            </select>
          </div>
        </div>
        <div class="form-group">
          <label>Phone Number</label>
          <input type="tel" name="phone" class="form-control" maxlength="10" value="<?= htmlspecialchars($user['phone']) ?>" required>
        </div>
        <div class="form-group">
          <label>Email Address (read-only)</label>
          <input type="email" class="form-control" value="<?= htmlspecialchars($user['email']) ?>" disabled style="background:#f8f9fa;">
        </div>

        <div style="border-top:1px solid #e9ecef;padding-top:20px;margin-top:10px;margin-bottom:20px;">
          <h6 style="color:#6c757d;font-size:0.82rem;text-transform:uppercase;letter-spacing:1px;margin-bottom:16px;">Change Password (optional)</h6>
          <div class="form-group">
            <label>Current Password</label>
            <input type="password" name="current_password" class="form-control" placeholder="Enter current password">
          </div>
          <div class="form-group">
            <label>New Password</label>
            <input type="password" name="new_password" class="form-control" placeholder="Min 6 characters">
          </div>
        </div>

        <button type="submit" class="btn btn-primary btn-block">Save Changes</button>
      </form>
    </div>
  </div>

  <div style="text-align:center;margin-top:20px;">
    <a href="my-bookings.php" class="btn btn-outline">View My Bookings</a>
    <a href="book.php" class="btn btn-primary" style="margin-left:10px;">Book Appointment</a>
  </div>
</div>

<footer class="customer-footer"><p> <?= date('Y') ?> StyleSeat. All rights reserved.</p></footer>
</body>
</html>
