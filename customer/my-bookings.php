<?php
session_start();
require_once '../includes/db.php';
require_once '../includes/auth.php';
requireCustomerLogin();

$user_id = $_SESSION['user_id'];

// Cancel appointment
if ($_GET['cancel'] ?? 0) {
    $appt_id = intval($_GET['cancel']);
    $stmt = mysqli_prepare($conn, "UPDATE appointments SET status='Cancelled' WHERE id=? AND user_id=? AND status='Pending'");
    mysqli_stmt_bind_param($stmt, 'ii', $appt_id, $user_id);
    mysqli_stmt_execute($stmt);
    header('Location: my-bookings.php?msg=cancelled');
    exit;
}

$filter = $_GET['filter'] ?? 'all';
$where = "WHERE a.user_id = $user_id";
if ($filter !== 'all') {
    $f = sanitize($filter);
    $where .= " AND a.status = '$f'";
}

$sql = "SELECT a.*, s.name as service_name, s.duration, st.full_name as staff_name
        FROM appointments a
        JOIN services s ON a.service_id = s.id
        LEFT JOIN staff st ON a.staff_id = st.id
        $where
        ORDER BY a.appointment_date DESC, a.appointment_time DESC";
$result = mysqli_query($conn, $sql);
$appointments = [];
while ($row = mysqli_fetch_assoc($result)) $appointments[] = $row;

// Stats
$stats_res = mysqli_query($conn, "SELECT status, COUNT(*) as c FROM appointments WHERE user_id=$user_id GROUP BY status");
$stats = ['Pending'=>0,'Confirmed'=>0,'Completed'=>0,'Cancelled'=>0,'total'=>0];
while ($r = mysqli_fetch_assoc($stats_res)) { $stats[$r['status']] = $r['c']; $stats['total'] += $r['c']; }

$icons = ['Haircut'=>'S','Beard Styling'=>'','Facial'=>'','Hair Coloring'=>'','Spa'=>'','Bridal Makeup'=>'','Skin Care'=>''];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>My Bookings - StyleSeat</title>
  <link rel="stylesheet" href="../assets/css/style.css">
  <link rel="stylesheet" href="../assets/css/customer.css">
  <style>
    .bookings-page { max-width: 900px; margin: 0 auto; padding: 36px 20px; }
    .stats-mini { display: grid; grid-template-columns: repeat(4,1fr); gap: 14px; margin-bottom: 28px; }
    .stat-mini-card { background: white; border-radius: 12px; padding: 16px; text-align: center; box-shadow: 0 2px 10px rgba(0,0,0,0.06); }
    .stat-mini-card .num { font-size: 1.6rem; font-weight: 700; color: #1a1a2e; }
    .stat-mini-card .lbl { font-size: 0.75rem; color: #6c757d; text-transform: uppercase; letter-spacing: 0.5px; }
    .filter-tabs { display: flex; gap: 8px; margin-bottom: 24px; flex-wrap: wrap; }
    .filter-tab { padding: 8px 18px; border-radius: 30px; border: 1px solid #dee2e6; background: white; color: #6c757d; font-size: 0.83rem; font-weight: 500; cursor: pointer; text-decoration: none; transition: all 0.2s; }
    .filter-tab:hover, .filter-tab.active { background: #c9a84c; border-color: #c9a84c; color: white; }
    .empty-state { text-align: center; padding: 60px 20px; }
    .empty-state .icon { font-size: 3.5rem; margin-bottom: 16px; }
    @media(max-width:600px){ .stats-mini{grid-template-columns:repeat(2,1fr);} }
  </style>
</head>
<body>
<nav class="customer-nav">
  <div class="nav-inner">
    <a href="../index.php" class="nav-logo">
      <div class="logo-mark">S</div>
      <div><div class="logo-text">StyleSeat</div><span class="logo-sub">Premium Salon</span></div>
    </a>
    <ul class="nav-links" id="navLinks">
      <li><a href="../index.php">Home</a></li>
      <li><a href="services.php">Services</a></li>
      <li><a href="book.php">Book Now</a></li>
      <li><a href="my-bookings.php" class="active">My Bookings</a></li>
      <li><a href="profile.php">Profile</a></li>
      <li><a href="logout.php" class="btn btn-sm" style="background:#e94560;color:white;border-radius:8px;">Logout</a></li>
    </ul>
    <button class="nav-hamburger" onclick="document.getElementById('navLinks').classList.toggle('open')"></button>
  </div>
</nav>

<div class="page-header">
  <h1>My Appointments</h1>
  <p>Track all your salon bookings and manage appointments</p>
</div>

<div class="bookings-page">
  <?php if (isset($_GET['msg']) && $_GET['msg'] === 'cancelled'): ?>
    <div class="alert alert-success"> Appointment cancelled successfully.</div>
  <?php endif; ?>

  <!-- Mini Stats -->
  <div class="stats-mini">
    <div class="stat-mini-card"><div class="num"><?= $stats['total'] ?></div><div class="lbl">Total</div></div>
    <div class="stat-mini-card"><div class="num" style="color:#f39c12"><?= $stats['Pending'] ?></div><div class="lbl">Pending</div></div>
    <div class="stat-mini-card"><div class="num" style="color:#2ecc71"><?= $stats['Completed'] ?></div><div class="lbl">Completed</div></div>
    <div class="stat-mini-card"><div class="num" style="color:#e74c3c"><?= $stats['Cancelled'] ?></div><div class="lbl">Cancelled</div></div>
  </div>

  <!-- Filter Tabs -->
  <div class="filter-tabs">
    <a href="?filter=all" class="filter-tab <?= $filter==='all'?'active':'' ?>">All (<?= $stats['total'] ?>)</a>
    <a href="?filter=Pending" class="filter-tab <?= $filter==='Pending'?'active':'' ?>"> Pending (<?= $stats['Pending'] ?>)</a>
    <a href="?filter=Confirmed" class="filter-tab <?= $filter==='Confirmed'?'active':'' ?>"> Confirmed (<?= $stats['Confirmed'] ?>)</a>
    <a href="?filter=Completed" class="filter-tab <?= $filter==='Completed'?'active':'' ?>"> Completed (<?= $stats['Completed'] ?>)</a>
    <a href="?filter=Cancelled" class="filter-tab <?= $filter==='Cancelled'?'active':'' ?>"> Cancelled (<?= $stats['Cancelled'] ?>)</a>
  </div>

  <!-- Appointments List -->
  <?php if (empty($appointments)): ?>
    <div class="empty-state">
      <div class="icon"></div>
      <h3>No Appointments Found</h3>
      <p class="text-muted">You haven't booked any appointments yet.</p>
      <a href="book.php" class="btn btn-primary mt-16">Book Your First Appointment</a>
    </div>
  <?php else: ?>
    <?php foreach ($appointments as $a):
      $icon = $icons[$a['service_name']] ?? '';
      $status_class = strtolower($a['status']);
    ?>
    <div class="booking-card <?= $status_class ?>">
      <div class="booking-icon"><?= $icon ?></div>
      <div class="booking-info" style="flex:1;">
        <h5><?= htmlspecialchars($a['service_name']) ?></h5>
        <div class="meta">
          <span> <?= formatDate($a['appointment_date']) ?></span>
          <span> <?= formatTime($a['appointment_time']) ?></span>
          <span> <?= htmlspecialchars($a['staff_name'] ?? 'Any Stylist') ?></span>
          <span> <?= $a['duration'] ?> min</span>
        </div>
        <?php if ($a['notes']): ?>
          <div style="font-size:0.8rem;color:#6c757d;margin-top:6px;"> <?= htmlspecialchars($a['notes']) ?></div>
        <?php endif; ?>
        <div style="margin-top:10px;display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
          <?= statusBadge($a['status']) ?>
          <?php if ($a['status'] === 'Pending'): ?>
            <a href="?cancel=<?= $a['id'] ?>" class="btn btn-sm btn-danger"
               onclick="return confirm('Cancel this appointment?')">Cancel</a>
          <?php endif; ?>
          <?php if ($a['status'] === 'Completed'): ?>
            <a href="feedback.php?appointment_id=<?= $a['id'] ?>" class="btn btn-sm btn-primary">Leave Review </a>
          <?php endif; ?>
        </div>
      </div>
      <div style="text-align:right;flex-shrink:0;">
        <div class="booking-price"><?= number_format($a['final_price'] ?? $a['total_price'], 0) ?></div>
        <div style="font-size:0.72rem;color:#adb5bd;">incl. GST</div>
        <div style="font-size:0.72rem;color:#adb5bd;margin-top:4px;">#APT<?= str_pad($a['id'],4,'0',STR_PAD_LEFT) ?></div>
      </div>
    </div>
    <?php endforeach; ?>
  <?php endif; ?>

  <div style="text-align:center;margin-top:28px;">
    <a href="book.php" class="btn btn-primary">+ New Appointment</a>
  </div>
</div>

<footer class="customer-footer">
  <p> <?= date('Y') ?> StyleSeat. All rights reserved.</p>
</footer>
</body>
</html>
