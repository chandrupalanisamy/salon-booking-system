<?php
require_once '../includes/admin_header.php';

// Fetch overall stats
$today = date('Y-m-d');
$total_customers = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM users"))['c'];
$total_staff = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM staff WHERE status='Active'"))['c'];
$total_services = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM services WHERE status='Active'"))['c'];

// Today's appointments
$today_appts = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM appointments WHERE appointment_date='$today'"))['c'];
$pending_appts = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM appointments WHERE status='Pending'"))['c'];

// Revenue
$total_revenue = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(total_amount) as r FROM invoices WHERE payment_status='Paid'"))['r'] ?? 0;
$today_revenue = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(total_amount) as r FROM invoices WHERE payment_status='Paid' AND DATE(issued_at)='$today'"))['r'] ?? 0;

// Recent Appointments
$recent_res = mysqli_query($conn, "
    SELECT a.id, a.appointment_date, a.appointment_time, a.status, u.full_name as customer, s.name as service
    FROM appointments a
    JOIN users u ON a.user_id = u.id
    JOIN services s ON a.service_id = s.id
    ORDER BY a.created_at DESC LIMIT 6
");
$recent_appts = [];
while ($r = mysqli_fetch_assoc($recent_res)) $recent_appts[] = $r;
?>

<div class="stats-grid">
  <div class="stat-card gold">
    <div class="stat-icon"></div>
    <div class="stat-info">
      <div class="label">Total Revenue</div>
      <div class="value"><?= number_format($total_revenue, 0) ?></div>
      <div class="sub">Today: <?= number_format($today_revenue, 0) ?></div>
    </div>
  </div>
  <div class="stat-card blue">
    <div class="stat-icon"></div>
    <div class="stat-info">
      <div class="label">Today's Appointments</div>
      <div class="value"><?= number_format($today_appts) ?></div>
      <div class="sub"><?= number_format($pending_appts) ?> Pending overall</div>
    </div>
  </div>
  <div class="stat-card green">
    <div class="stat-icon"></div>
    <div class="stat-info">
      <div class="label">Total Customers</div>
      <div class="value"><?= number_format($total_customers) ?></div>
      <div class="sub">Registered Users</div>
    </div>
  </div>
  <div class="stat-card purple">
    <div class="stat-icon"></div>
    <div class="stat-info">
      <div class="label">Active Staff</div>
      <div class="value"><?= number_format($total_staff) ?></div>
      <div class="sub"><?= number_format($total_services) ?> Services Offered</div>
    </div>
  </div>
</div>

<div class="content-grid-2">
  <div class="card">
    <div class="card-header">
      <h5>Recent Appointments</h5>
      <a href="appointments.php" class="btn btn-sm btn-outline">View All</a>
    </div>
    <div class="card-body" style="padding: 0;">
      <div class="table-responsive">
        <table class="table">
          <thead>
            <tr>
              <th>Customer</th>
              <th>Service</th>
              <th>Date & Time</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php if(empty($recent_appts)): ?>
            <tr><td colspan="4" class="text-center">No recent appointments</td></tr>
            <?php else: foreach($recent_appts as $a): ?>
            <tr>
              <td><span class="fw-600"><?= htmlspecialchars($a['customer']) ?></span></td>
              <td><?= htmlspecialchars($a['service']) ?></td>
              <td>
                <div class="fs-sm"> <?= formatDate($a['appointment_date']) ?></div>
                <div class="fs-sm text-muted"> <?= formatTime($a['appointment_time']) ?></div>
              </td>
              <td><?= statusBadge($a['status']) ?></td>
            </tr>
            <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="card">
    <div class="card-header">
      <h5>Quick Actions</h5>
    </div>
    <div class="card-body">
      <div style="display:grid;gap:14px;">
        <a href="appointments.php" class="btn btn-primary btn-block" style="justify-content:flex-start;padding:16px;">
          <span style="font-size:1.4rem;margin-right:12px;"></span> Manage Appointments
        </a>
        <a href="billing.php" class="btn btn-success btn-block" style="justify-content:flex-start;padding:16px;">
          <span style="font-size:1.4rem;margin-right:12px;"></span> Generate Invoice
        </a>
        <a href="services.php" class="btn btn-info btn-block" style="justify-content:flex-start;padding:16px;">
          <span style="font-size:1.4rem;margin-right:12px;"></span> Add New Service
        </a>
        <a href="staff.php" class="btn btn-warning btn-block" style="justify-content:flex-start;padding:16px;">
          <span style="font-size:1.4rem;margin-right:12px;"></span> View Staff Schedule
        </a>
      </div>
    </div>
  </div>
</div>

</div> <!-- end admin-content -->
</main>
</div> <!-- end admin-wrapper -->

</body>
</html>
