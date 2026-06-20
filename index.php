<?php
session_start();
require_once 'includes/db.php';
require_once 'includes/auth.php';

// Fetch active services
$services_res = mysqli_query($conn, "SELECT * FROM services WHERE status='Active' ORDER BY id LIMIT 7");
$services = [];
while ($row = mysqli_fetch_assoc($services_res)) $services[] = $row;

// Stats
$total_customers = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) as c FROM users"))['c'];
$total_appointments = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) as c FROM appointments WHERE status='Completed'"))['c'];
$total_staff = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) as c FROM staff WHERE status='Active'"))['c'];

// Approved reviews
$reviews_res = mysqli_query($conn,"SELECT r.*, u.full_name, s.name as service_name FROM reviews r JOIN users u ON r.user_id=u.id LEFT JOIN services s ON r.service_id=s.id WHERE r.status='Approved' ORDER BY r.created_at DESC LIMIT 4");
$reviews = [];
while($row = mysqli_fetch_assoc($reviews_res)) $reviews[] = $row;

$service_icons = ['Haircut'=>'S','Beard Styling'=>'','Facial'=>'','Hair Coloring'=>'','Spa'=>'','Bridal Makeup'=>'','Skin Care'=>''];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>StyleSeat - Premium Salon Experience</title>
  <meta name="description" content="StyleSeat - Book premium salon services online. Haircut, facial, spa, bridal makeup and more. Easy booking with top stylists.">
  <link rel="stylesheet" href="assets/css/style.css">
  <link rel="stylesheet" href="assets/css/customer.css">
  <style>
    .testimonials { padding: 80px 40px; background: white; }
    .reviews-grid { display: grid; grid-template-columns: repeat(auto-fit,minmax(260px,1fr)); gap: 24px; max-width: 1100px; margin: 0 auto; }
    .review-card { background: #f8f4ee; border-radius: 18px; padding: 24px; border: 1px solid #f0e8d0; transition: all 0.3s; }
    .review-card:hover { transform: translateY(-4px); box-shadow: 0 8px 28px rgba(0,0,0,0.08); }
    .reviewer { display: flex; align-items: center; gap: 12px; margin-bottom: 14px; }
    .reviewer-avatar { width: 44px; height: 44px; border-radius: 50%; background: linear-gradient(135deg, #c9a84c, #a8872e); display: flex; align-items: center; justify-content: center; color: white; font-weight: 700; font-size: 1rem; }
    .reviewer-name { font-weight: 600; font-size: 0.9rem; color: #1a1a2e; }
    .reviewer-service { font-size: 0.75rem; color: #6c757d; }
    .review-text { font-size: 0.88rem; color: #495057; line-height: 1.7; font-style: italic; }

    .cta-section { padding: 80px 40px; background: linear-gradient(135deg, #c9a84c 0%, #a8872e 100%); text-align: center; }
    .cta-section h2 { font-size: 2.2rem; color: #1a1a2e; margin-bottom: 14px; }
    .cta-section p { color: rgba(26,26,46,0.7); margin-bottom: 30px; font-size: 1.05rem; }
    .btn-dark { background: #1a1a2e; color: white; }
    .btn-dark:hover { background: #16213e; color: white; }
  </style>
</head>
<body>

<!-- ===== NAVBAR ===== -->
<nav class="customer-nav">
  <div class="nav-inner">
    <a href="index.php" class="nav-logo">
      <div class="logo-mark">S</div>
      <div>
        <div class="logo-text">StyleSeat</div>
        <span class="logo-sub">Premium Salon</span>
      </div>
    </a>
    <ul class="nav-links" id="navLinks">
      <li><a href="index.php" class="active">Home</a></li>
      <li><a href="customer/services.php">Services</a></li>
      <li><a href="customer/book.php">Book Now</a></li>
      <li><a href="#reviews">Reviews</a></li>
      <?php if (isCustomerLoggedIn()): ?>
        <li><a href="customer/my-bookings.php">My Bookings</a></li>
        <li><a href="customer/profile.php">Profile</a></li>
        <li><a href="customer/logout.php" class="btn btn-sm" style="background:#e94560;color:white;border-radius:8px;">Logout</a></li>
      <?php else: ?>
        <li><a href="customer/login.php">Login</a></li>
        <li><a href="customer/register.php" class="btn btn-primary btn-sm">Register</a></li>
      <?php endif; ?>
    </ul>
    <button class="nav-hamburger" onclick="document.getElementById('navLinks').classList.toggle('open')"></button>
  </div>
</nav>

<!-- ===== HERO ===== -->
<section class="hero">
  <div class="hero-content">
    <div class="hero-left">
      <div class="hero-badge"> Premium Salon Experience</div>
      <h1>Your Beauty,<br>Our <span>Passion</span></h1>
      <p>Experience world-class salon services with our expert stylists. From haircuts to bridal makeup  we make you look and feel extraordinary.</p>
      <div class="hero-btns">
        <a href="customer/book.php" class="btn btn-primary btn-lg">Book Appointment</a>
        <a href="customer/services.php" class="btn btn-lg" style="background:rgba(255,255,255,0.1);color:white;border:1px solid rgba(255,255,255,0.2);">View Services</a>
      </div>
      <div class="hero-stats">
        <div class="hero-stat"><div class="num"><?= number_format($total_customers) ?>+</div><div class="lbl">Happy Clients</div></div>
        <div class="hero-stat"><div class="num"><?= number_format($total_appointments) ?>+</div><div class="lbl">Appointments</div></div>
        <div class="hero-stat"><div class="num"><?= $total_staff ?>+</div><div class="lbl">Expert Stylists</div></div>
      </div>
    </div>
    <div class="hero-visual">
      <div class="hero-card-stack">
        <div class="floating-card card-main">
          <div style="display:flex;align-items:center;gap:12px;margin-bottom:16px;">
            <div style="width:44px;height:44px;background:linear-gradient(135deg,#c9a84c,#a8872e);border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:1.2rem;">S</div>
            <div><div style="font-weight:600;font-size:0.9rem;">Hair Styling</div><div style="font-size:0.75rem;color:rgba(255,255,255,0.5);">30-60 mins</div></div>
          </div>
          <div style="background:rgba(255,255,255,0.08);border-radius:10px;padding:12px;margin-bottom:12px;">
            <div style="font-size:0.75rem;color:rgba(255,255,255,0.5);margin-bottom:4px;">Next Available</div>
            <div style="font-weight:600;color:#c9a84c;">Today, 10:00 AM</div>
          </div>
          <a href="customer/book.php" class="btn btn-primary btn-sm btn-block">Book Now </a>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ===== SERVICES ===== -->
<section class="services-section" id="services">
  <div class="section-title">
    <div class="pre-title">What We Offer</div>
    <h2>Our Premium Services</h2>
    <p>Explore our wide range of professional salon treatments designed to enhance your natural beauty</p>
  </div>
  <div class="services-grid">
    <?php foreach ($services as $service): 
      $icon = $service_icons[$service['name']] ?? '';
    ?>
    <div class="service-card" onclick="location.href='customer/book.php?service=<?= $service['id'] ?>'">
      <div class="service-icon"><?= $icon ?></div>
      <h4><?= htmlspecialchars($service['name']) ?></h4>
      <p><?= htmlspecialchars(substr($service['description'], 0, 80)) ?>...</p>
      <div class="service-meta">
        <span class="service-price"><?= number_format($service['price'],0) ?></span>
        <span class="service-duration"> <?= $service['duration'] ?> min</span>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <div style="text-align:center;margin-top:36px;">
    <a href="customer/services.php" class="btn btn-outline btn-lg">View All Services </a>
  </div>
</section>

<!-- ===== REVIEWS ===== -->
<?php if (!empty($reviews)): ?>
<section class="testimonials" id="reviews">
  <div class="section-title">
    <div class="pre-title">Testimonials</div>
    <h2>What Clients Say</h2>
    <p>Real experiences from our valued customers</p>
  </div>
  <div class="reviews-grid">
    <?php foreach ($reviews as $r): ?>
    <div class="review-card">
      <div class="reviewer">
        <div class="reviewer-avatar"><?= strtoupper(substr($r['full_name'],0,1)) ?></div>
        <div>
          <div class="reviewer-name"><?= htmlspecialchars($r['full_name']) ?></div>
          <div class="reviewer-service"><?= htmlspecialchars($r['service_name'] ?? 'Salon Service') ?></div>
        </div>
        <div class="stars ml-auto" style="margin-left:auto;">
          <?= str_repeat('', $r['rating']) ?>
        </div>
      </div>
      <p class="review-text">"<?= htmlspecialchars($r['review_text']) ?>"</p>
    </div>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<!-- ===== CTA ===== -->
<section class="cta-section">
  <h2>Ready for a New Look?</h2>
  <p>Book your appointment today and experience the StyleSeat difference</p>
  <div style="display:flex;gap:14px;justify-content:center;flex-wrap:wrap;">
    <a href="customer/book.php" class="btn btn-dark btn-lg">Book Your Appointment</a>
    <a href="customer/register.php" class="btn btn-lg" style="background:rgba(26,26,46,0.15);color:#1a1a2e;border:2px solid rgba(26,26,46,0.3);">Create Account</a>
  </div>
</section>

<!-- ===== FOOTER ===== -->
<footer class="customer-footer">
  <div class="footer-logo">StyleSeat S</div>
  <div class="footer-links">
    <a href="index.php">Home</a>
    <a href="customer/services.php">Services</a>
    <a href="customer/book.php">Book Now</a>
    <a href="customer/login.php">Login</a>
    <a href="admin/login.php">Admin</a>
  </div>
  <p> <?= date('Y') ?> StyleSeat. Premium Salon Management System. All rights reserved.</p>
</footer>

</body>
</html>
