<?php
session_start();
require_once '../includes/db.php';
require_once '../includes/auth.php';

// Fetch active services
$services_res = mysqli_query($conn, "SELECT * FROM services WHERE status='Active' ORDER BY category, name");
$services = [];
$categories = [];
while ($row = mysqli_fetch_assoc($services_res)) {
    $services[] = $row;
    if (!in_array($row['category'], $categories)) {
        $categories[] = $row['category'];
    }
}

$service_icons = ['Haircut'=>'S','Beard Styling'=>'','Facial'=>'','Hair Coloring'=>'','Spa'=>'','Bridal Makeup'=>'','Skin Care'=>''];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Our Services - StyleSeat</title>
  <link rel="stylesheet" href="../assets/css/style.css">
  <link rel="stylesheet" href="../assets/css/customer.css">
  <style>
    .services-page { padding: 40px 20px; max-width: 1200px; margin: 0 auto; }
    .category-nav { display: flex; gap: 10px; margin-bottom: 30px; justify-content: center; flex-wrap: wrap; }
    .category-btn { padding: 8px 20px; border-radius: 30px; border: 1px solid var(--gray-300); background: white; color: var(--gray-700); cursor: pointer; transition: var(--transition); }
    .category-btn.active, .category-btn:hover { background: var(--primary); border-color: var(--primary); color: white; }
    .service-category-group { margin-bottom: 40px; }
    .category-title { font-family: 'Playfair Display', serif; font-size: 1.8rem; color: var(--secondary); margin-bottom: 20px; border-bottom: 2px solid var(--primary-light); padding-bottom: 10px; }
    .services-grid-inner { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 24px; }
  </style>
</head>
<body>

<nav class="customer-nav">
  <div class="nav-inner">
    <a href="../index.php" class="nav-logo">
      <div class="logo-mark">S</div>
      <div>
        <div class="logo-text">StyleSeat</div>
        <span class="logo-sub">Premium Salon</span>
      </div>
    </a>
    <ul class="nav-links" id="navLinks">
      <li><a href="../index.php">Home</a></li>
      <li><a href="services.php" class="active">Services</a></li>
      <li><a href="book.php">Book Now</a></li>
      <?php if (isCustomerLoggedIn()): ?>
        <li><a href="my-bookings.php">My Bookings</a></li>
        <li><a href="profile.php">Profile</a></li>
        <li><a href="logout.php" class="btn btn-sm" style="background:#e94560;color:white;border-radius:8px;">Logout</a></li>
      <?php else: ?>
        <li><a href="login.php">Login</a></li>
        <li><a href="register.php" class="btn btn-primary btn-sm">Register</a></li>
      <?php endif; ?>
    </ul>
    <button class="nav-hamburger" onclick="document.getElementById('navLinks').classList.toggle('open')"></button>
  </div>
</nav>

<div class="page-header">
  <h1>Our Services</h1>
  <p>Discover our range of premium salon treatments</p>
</div>

<div class="services-page">
  <div class="category-nav">
    <button class="category-btn active" onclick="filterCategory('All')">All Services</button>
    <?php foreach($categories as $cat): ?>
      <button class="category-btn" onclick="filterCategory('<?= htmlspecialchars($cat) ?>')"><?= htmlspecialchars($cat) ?></button>
    <?php endforeach; ?>
  </div>

  <?php foreach($categories as $cat): ?>
  <div class="service-category-group" data-category="<?= htmlspecialchars($cat) ?>">
    <h3 class="category-title"><?= htmlspecialchars($cat) ?></h3>
    <div class="services-grid-inner">
      <?php 
      foreach($services as $service): 
        if($service['category'] !== $cat) continue;
        $icon = $service_icons[$service['name']] ?? '';
      ?>
      <div class="service-card" onclick="location.href='book.php?service=<?= $service['id'] ?>'">
        <div class="service-icon"><?= $icon ?></div>
        <h4><?= htmlspecialchars($service['name']) ?></h4>
        <p><?= htmlspecialchars($service['description']) ?></p>
        <div class="service-meta">
          <span class="service-price"><?= number_format($service['price'],0) ?></span>
          <span class="service-duration"> <?= $service['duration'] ?> min</span>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endforeach; ?>
</div>

<footer class="customer-footer">
  <p> <?= date('Y') ?> StyleSeat. Premium Salon Management System. All rights reserved.</p>
</footer>

<script>
function filterCategory(cat) {
  document.querySelectorAll('.category-btn').forEach(btn => btn.classList.remove('active'));
  event.target.classList.add('active');
  
  document.querySelectorAll('.service-category-group').forEach(group => {
    if (cat === 'All' || group.dataset.category === cat) {
      group.style.display = 'block';
    } else {
      group.style.display = 'none';
    }
  });
}
</script>

</body>
</html>
