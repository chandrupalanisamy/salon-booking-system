<?php
require_once '../includes/db.php';
require_once '../includes/auth.php';

requireAdminLogin();

$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Dashboard - StyleSeat</title>
  <link rel="stylesheet" href="../assets/css/style.css">
  <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>

<div class="admin-wrapper">
  <!-- SIDEBAR -->
  <aside class="admin-sidebar" id="sidebar">
    <div class="sidebar-logo">
      <div class="logo-icon">S</div>
      <h5>StyleSeat</h5>
      <span>Admin Portal</span>
    </div>

    <div class="sidebar-nav">
      <div class="nav-section-label">Main</div>
      <a href="index.php" class="<?= $current_page == 'index.php' ? 'active' : '' ?>">
        <span class="nav-icon"></span> Dashboard
      </a>
      <a href="appointments.php" class="<?= $current_page == 'appointments.php' ? 'active' : '' ?>">
        <span class="nav-icon"></span> Appointments
      </a>

      <div class="nav-section-label">Management</div>
      <a href="services.php" class="<?= $current_page == 'services.php' ? 'active' : '' ?>">
        <span class="nav-icon"></span> Services
      </a>
      <a href="staff.php" class="<?= $current_page == 'staff.php' ? 'active' : '' ?>">
        <span class="nav-icon"></span> Staff Members
      </a>
      <a href="products.php" class="<?= $current_page == 'products.php' ? 'active' : '' ?>">
        <span class="nav-icon"></span> Products
      </a>
      
      <div class="nav-section-label">Financial & CRM</div>
      <a href="billing.php" class="<?= $current_page == 'billing.php' ? 'active' : '' ?>">
        <span class="nav-icon"></span> Billing
      </a>
      <a href="customers.php" class="<?= $current_page == 'customers.php' ? 'active' : '' ?>">
        <span class="nav-icon"></span> Customers
      </a>
    </div>

    <div class="sidebar-footer">
      <a href="logout.php">
        <span class="nav-icon"></span> Logout
      </a>
    </div>
  </aside>

  <!-- MAIN CONTENT -->
  <main class="admin-main">
    <!-- TOPBAR -->
    <header class="admin-topbar">
      <div class="topbar-left">
        <button class="sidebar-toggle" onclick="document.getElementById('sidebar').classList.toggle('open')"></button>
        <div class="page-title">
          <?php
            $titles = [
              'index.php' => 'Dashboard Overview',
              'appointments.php' => 'Manage Appointments',
              'services.php' => 'Services Management',
              'staff.php' => 'Staff Directory',
              'products.php' => 'Product Inventory',
              'billing.php' => 'Billing & Invoices',
              'customers.php' => 'Customer Management'
            ];
            echo $titles[$current_page] ?? 'Admin Panel';
          ?>
        </div>
      </div>
      <div class="topbar-right">
        <div class="admin-user-info">
          <div class="name"><?= htmlspecialchars($_SESSION['admin_name'] ?? 'Admin') ?></div>
          <div class="role"><?= htmlspecialchars($_SESSION['admin_role'] ?? 'Administrator') ?></div>
        </div>
        <div class="admin-avatar">
          <?= strtoupper(substr($_SESSION['admin_name'] ?? 'A', 0, 1)) ?>
        </div>
      </div>
    </header>

    <!-- CONTENT WRAPPER -->
    <div class="admin-content">
