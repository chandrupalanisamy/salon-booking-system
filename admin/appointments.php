<?php
require_once '../includes/admin_header.php';

$error = '';
$success = '';

// Update Status
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $action = $_GET['action'];
    $valid_actions = ['Confirmed', 'Completed', 'Cancelled'];
    
    if (in_array($action, $valid_actions)) {
        $stmt = mysqli_prepare($conn, "UPDATE appointments SET status=? WHERE id=?");
        mysqli_stmt_bind_param($stmt, 'si', $action, $id);
        if (mysqli_stmt_execute($stmt)) {
            $success = "Appointment status updated to $action.";
            // If completed, maybe auto-generate invoice? Basic implementation won't do it automatically here for simplicity, will let billing handle it or generate on fly.
        } else {
            $error = "Failed to update status.";
        }
    }
}

// Fetch appointments
$filter = $_GET['filter'] ?? 'all';
$where = "1";
if ($filter !== 'all') {
    $where = "a.status = '" . sanitize($filter) . "'";
}

$query = "
    SELECT a.*, u.full_name as customer_name, u.phone, s.name as service_name, st.full_name as staff_name 
    FROM appointments a
    JOIN users u ON a.user_id = u.id
    JOIN services s ON a.service_id = s.id
    LEFT JOIN staff st ON a.staff_id = st.id
    WHERE $where
    ORDER BY a.appointment_date DESC, a.appointment_time DESC
";
$res = mysqli_query($conn, $query);
$appointments = [];
while ($r = mysqli_fetch_assoc($res)) $appointments[] = $r;

?>

<div class="section-header">
  <h5>Manage Appointments</h5>
</div>

<?php if ($error): ?><div class="alert alert-danger"> <?= htmlspecialchars($error) ?></div><?php endif; ?>
<?php if ($success): ?><div class="alert alert-success"> <?= htmlspecialchars($success) ?></div><?php endif; ?>

<div class="filter-bar">
    <a href="?filter=all" class="btn btn-sm <?= $filter == 'all' ? 'btn-primary' : 'btn-outline' ?>">All</a>
    <a href="?filter=Pending" class="btn btn-sm <?= $filter == 'Pending' ? 'btn-warning' : 'btn-outline' ?>">Pending</a>
    <a href="?filter=Confirmed" class="btn btn-sm <?= $filter == 'Confirmed' ? 'btn-info' : 'btn-outline' ?>">Confirmed</a>
    <a href="?filter=Completed" class="btn btn-sm <?= $filter == 'Completed' ? 'btn-success' : 'btn-outline' ?>">Completed</a>
    <a href="?filter=Cancelled" class="btn btn-sm <?= $filter == 'Cancelled' ? 'btn-danger' : 'btn-outline' ?>">Cancelled</a>
</div>

<div class="card">
  <div class="card-body" style="padding:0;">
    <div class="table-responsive">
      <table class="table">
        <thead>
          <tr>
            <th>ID</th>
            <th>Customer</th>
            <th>Service</th>
            <th>Staff</th>
            <th>Date & Time</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php if(empty($appointments)): ?>
            <tr><td colspan="7" class="text-center">No appointments found.</td></tr>
          <?php else: foreach($appointments as $a): ?>
          <tr>
            <td>#APT<?= str_pad($a['id'], 4, '0', STR_PAD_LEFT) ?></td>
            <td>
                <div class="fw-600"><?= htmlspecialchars($a['customer_name']) ?></div>
                <div class="fs-sm text-muted"> <?= htmlspecialchars($a['phone']) ?></div>
            </td>
            <td><?= htmlspecialchars($a['service_name']) ?></td>
            <td><?= htmlspecialchars($a['staff_name'] ?? 'Any') ?></td>
            <td>
                <div class="fw-600"> <?= formatDate($a['appointment_date']) ?></div>
                <div class="fs-sm text-muted"> <?= formatTime($a['appointment_time']) ?></div>
            </td>
            <td><?= statusBadge($a['status']) ?></td>
            <td>
                <?php if($a['status'] == 'Pending'): ?>
                    <a href="?action=Confirmed&id=<?= $a['id'] ?>&filter=<?= $filter ?>" class="btn btn-sm btn-info">Confirm</a>
                    <a href="?action=Cancelled&id=<?= $a['id'] ?>&filter=<?= $filter ?>" class="btn btn-sm btn-danger" onclick="return confirm('Cancel this appointment?')">Cancel</a>
                <?php elseif($a['status'] == 'Confirmed'): ?>
                    <a href="?action=Completed&id=<?= $a['id'] ?>&filter=<?= $filter ?>" class="btn btn-sm btn-success">Complete</a>
                    <a href="?action=Cancelled&id=<?= $a['id'] ?>&filter=<?= $filter ?>" class="btn btn-sm btn-danger" onclick="return confirm('Cancel this appointment?')">Cancel</a>
                <?php elseif($a['status'] == 'Completed'): ?>
                    <a href="billing.php?appt_id=<?= $a['id'] ?>" class="btn btn-sm btn-primary">Generate Invoice</a>
                <?php else: ?>
                    <span class="text-muted fs-sm">No actions</span>
                <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

</div> <!-- end admin-content -->
</main>
</div> <!-- end admin-wrapper -->
</body>
</html>
