<?php
require_once '../includes/admin_header.php';

$error = '';
$success = '';

// Handle Status Change
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $action = $_GET['action'];
    if ($action === 'activate') {
        mysqli_query($conn, "UPDATE users SET status='Active' WHERE id=$id");
        $success = "Customer account activated.";
    } elseif ($action === 'deactivate') {
        mysqli_query($conn, "UPDATE users SET status='Inactive' WHERE id=$id");
        $success = "Customer account deactivated.";
    }
}

// Fetch all customers with their appointment stats
$query = "
    SELECT u.*, 
           COUNT(a.id) as total_appointments,
           MAX(a.appointment_date) as last_visit
    FROM users u
    LEFT JOIN appointments a ON u.id = a.user_id AND a.status = 'Completed'
    GROUP BY u.id
    ORDER BY u.created_at DESC
";
$res = mysqli_query($conn, $query);
$customers = [];
while ($r = mysqli_fetch_assoc($res)) $customers[] = $r;

?>

<div class="section-header">
  <h5>Manage Customers</h5>
</div>

<?php if ($error): ?><div class="alert alert-danger"> <?= htmlspecialchars($error) ?></div><?php endif; ?>
<?php if ($success): ?><div class="alert alert-success"> <?= htmlspecialchars($success) ?></div><?php endif; ?>

<div class="card">
  <div class="card-body" style="padding:0;">
    <div class="table-responsive">
      <table class="table">
        <thead>
          <tr>
            <th>Customer Info</th>
            <th>Contact Details</th>
            <th>Registered On</th>
            <th>Completed Visits</th>
            <th>Last Visit</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach($customers as $c): ?>
          <tr>
            <td>
                <div class="fw-600"><?= htmlspecialchars($c['full_name']) ?></div>
                <div class="fs-sm text-muted"><?= htmlspecialchars($c['gender']) ?></div>
            </td>
            <td>
                <div class="fs-sm"> <?= htmlspecialchars($c['phone']) ?></div>
                <div class="fs-sm"> <?= htmlspecialchars($c['email']) ?></div>
            </td>
            <td><?= formatDate($c['created_at']) ?></td>
            <td><?= $c['total_appointments'] ?></td>
            <td><?= $c['last_visit'] ? formatDate($c['last_visit']) : 'Never' ?></td>
            <td><?= statusBadge($c['status']) ?></td>
            <td>
                <?php if($c['status'] == 'Active'): ?>
                    <a href="?action=deactivate&id=<?= $c['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Deactivate this account?')">Deactivate</a>
                <?php else: ?>
                    <a href="?action=activate&id=<?= $c['id'] ?>" class="btn btn-sm btn-success">Activate</a>
                <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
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
