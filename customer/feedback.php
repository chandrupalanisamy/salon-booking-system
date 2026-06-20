<?php
session_start();
require_once '../includes/db.php';
require_once '../includes/auth.php';
requireCustomerLogin();

$user_id = $_SESSION['user_id'];
$error = ''; $success = '';

$appt_id = intval($_GET['appointment_id'] ?? 0);

// Verify appointment belongs to this user and is Completed
$appt = null;
if ($appt_id) {
    $stmt = mysqli_prepare($conn, "SELECT a.*, s.name as service_name, s.id as service_id, a.staff_id FROM appointments a JOIN services s ON a.service_id=s.id WHERE a.id=? AND a.user_id=? AND a.status='Completed'");
    mysqli_stmt_bind_param($stmt, 'ii', $appt_id, $user_id);
    mysqli_stmt_execute($stmt);
    $appt = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rating = intval($_POST['rating'] ?? 0);
    $text   = sanitize($_POST['review_text'] ?? '');
    $sid    = intval($_POST['service_id'] ?? 0);
    $stid   = intval($_POST['staff_id'] ?? 0);
    $aid    = intval($_POST['appointment_id'] ?? 0);

    if ($rating < 1 || $rating > 5) { $error = 'Please select a rating.'; }
    elseif (!$text) { $error = 'Please write a review.'; }
    else {
        // Check not already reviewed
        $chk = mysqli_prepare($conn, "SELECT id FROM reviews WHERE user_id=? AND appointment_id=?");
        mysqli_stmt_bind_param($chk, 'ii', $user_id, $aid);
        mysqli_stmt_execute($chk);
        mysqli_stmt_store_result($chk);
        if (mysqli_stmt_num_rows($chk) > 0) {
            $error = 'You have already submitted a review for this appointment.';
        } else {
            $ins = mysqli_prepare($conn, "INSERT INTO reviews (user_id, appointment_id, service_id, staff_id, rating, review_text) VALUES (?,?,?,?,?,?)");
            mysqli_stmt_bind_param($ins, 'iiiiis', $user_id, $aid, $sid, $stid, $rating, $text);
            if (mysqli_stmt_execute($ins)) {
                $success = 'Thank you for your feedback! Your review is pending approval.';
            } else { $error = 'Failed to submit review.'; }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Leave Review - StyleSeat</title>
  <link rel="stylesheet" href="../assets/css/style.css">
  <link rel="stylesheet" href="../assets/css/customer.css">
  <style>
    .feedback-page { max-width: 560px; margin: 40px auto; padding: 0 20px; }
    .star-rating { display: flex; gap: 8px; flex-direction: row-reverse; justify-content: flex-end; margin-top: 8px; }
    .star-rating input { display: none; }
    .star-rating label { font-size: 2rem; cursor: pointer; color: #dee2e6; transition: color 0.2s; }
    .star-rating input:checked ~ label,
    .star-rating label:hover,
    .star-rating label:hover ~ label { color: #f39c12; }
  </style>
</head>
<body>
<nav class="customer-nav">
  <div class="nav-inner">
    <a href="../index.php" class="nav-logo"><div class="logo-mark">S</div><div><div class="logo-text">StyleSeat</div></div></a>
    <ul class="nav-links" id="navLinks">
      <li><a href="../index.php">Home</a></li>
      <li><a href="my-bookings.php" class="active">My Bookings</a></li>
      <li><a href="logout.php" class="btn btn-sm" style="background:#e94560;color:white;border-radius:8px;">Logout</a></li>
    </ul>
  </div>
</nav>

<div class="page-header"><h1>Share Your Experience</h1><p>Help us improve by leaving a review</p></div>

<div class="feedback-page">
  <?php if ($error): ?><div class="alert alert-danger"> <?= htmlspecialchars($error) ?></div><?php endif; ?>
  <?php if ($success): ?>
    <div class="alert alert-success"> <?= htmlspecialchars($success) ?></div>
    <div style="text-align:center;margin-top:20px;"><a href="my-bookings.php" class="btn btn-primary"> Back to Bookings</a></div>
  <?php else: ?>

  <?php if ($appt): ?>
  <div class="card">
    <div class="card-header"><h5>Review: <?= htmlspecialchars($appt['service_name']) ?></h5></div>
    <div class="card-body">
      <form method="POST">
        <input type="hidden" name="appointment_id" value="<?= $appt['id'] ?>">
        <input type="hidden" name="service_id" value="<?= $appt['service_id'] ?>">
        <input type="hidden" name="staff_id" value="<?= $appt['staff_id'] ?>">

        <div class="form-group">
          <label>Your Rating *</label>
          <div class="star-rating">
            <?php for ($i=5; $i>=1; $i--): ?>
              <input type="radio" name="rating" id="star<?= $i ?>" value="<?= $i ?>">
              <label for="star<?= $i ?>" title="<?= $i ?> star<?= $i>1?'s':'' ?>"></label>
            <?php endfor; ?>
          </div>
        </div>
        <div class="form-group">
          <label>Your Review *</label>
          <textarea name="review_text" class="form-control" rows="5" placeholder="Tell us about your experience..." required></textarea>
        </div>
        <button type="submit" class="btn btn-primary btn-block">Submit Review </button>
      </form>
    </div>
  </div>
  <?php else: ?>
    <div class="alert alert-warning"> Invalid appointment or it hasn't been completed yet.</div>
    <a href="my-bookings.php" class="btn btn-primary"> My Bookings</a>
  <?php endif; ?>

  <?php endif; ?>
</div>

<footer class="customer-footer"><p> <?= date('Y') ?> StyleSeat. All rights reserved.</p></footer>
</body>
</html>
