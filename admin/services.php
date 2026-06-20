<?php
require_once '../includes/admin_header.php';

$error = '';
$success = '';

// Handle Add/Edit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $name = sanitize($_POST['name']);
    $category = sanitize($_POST['category']);
    $price = floatval($_POST['price']);
    $duration = intval($_POST['duration']);
    $desc = sanitize($_POST['description']);
    $status = $_POST['status'];
    $gst = floatval($_POST['gst_percent'] ?? 18.00);

    if ($_POST['action'] === 'add') {
        $stmt = mysqli_prepare($conn, "INSERT INTO services (name, category, description, price, duration, gst_percent, status) VALUES (?,?,?,?,?,?,?)");
        mysqli_stmt_bind_param($stmt, 'sssdids', $name, $category, $desc, $price, $duration, $gst, $status);
        if (mysqli_stmt_execute($stmt)) {
            $success = "Service added successfully.";
        } else {
            $error = "Failed to add service.";
        }
    } elseif ($_POST['action'] === 'edit') {
        $id = intval($_POST['id']);
        $stmt = mysqli_prepare($conn, "UPDATE services SET name=?, category=?, description=?, price=?, duration=?, gst_percent=?, status=? WHERE id=?");
        mysqli_stmt_bind_param($stmt, 'sssdidsi', $name, $category, $desc, $price, $duration, $gst, $status, $id);
        if (mysqli_stmt_execute($stmt)) {
            $success = "Service updated successfully.";
        } else {
            $error = "Failed to update service.";
        }
    }
}

// Handle Delete
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    mysqli_query($conn, "DELETE FROM services WHERE id=$id");
    header("Location: services.php?msg=deleted");
    exit;
}

// Fetch all services
$res = mysqli_query($conn, "SELECT * FROM services ORDER BY category, name");
$services = [];
while ($r = mysqli_fetch_assoc($res)) $services[] = $r;
?>

<div class="section-header">
  <h5>Manage Services</h5>
  <button class="btn btn-primary" onclick="openModal('addModal')">+ Add New Service</button>
</div>

<?php if ($error): ?><div class="alert alert-danger"> <?= htmlspecialchars($error) ?></div><?php endif; ?>
<?php if ($success): ?><div class="alert alert-success"> <?= htmlspecialchars($success) ?></div><?php endif; ?>
<?php if (isset($_GET['msg']) && $_GET['msg'] === 'deleted'): ?><div class="alert alert-success"> Service deleted successfully.</div><?php endif; ?>

<div class="card">
  <div class="card-body" style="padding:0;">
    <div class="table-responsive">
      <table class="table">
        <thead>
          <tr>
            <th>Name</th>
            <th>Category</th>
            <th>Duration</th>
            <th>Price</th>
            <th>GST %</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach($services as $s): ?>
          <tr>
            <td class="fw-600"><?= htmlspecialchars($s['name']) ?></td>
            <td><?= htmlspecialchars($s['category']) ?></td>
            <td> <?= $s['duration'] ?> min</td>
            <td class="fw-600 text-gold"><?= number_format($s['price'], 2) ?></td>
            <td><?= $s['gst_percent'] ?>%</td>
            <td><?= statusBadge($s['status']) ?></td>
            <td>
              <button class="btn btn-sm btn-info" onclick='editService(<?= json_encode($s) ?>)'>Edit</button>
              <a href="?delete=<?= $s['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this service?')">Delete</a>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Add Modal -->
<div class="modal-overlay" id="addModal">
  <div class="modal">
    <div class="modal-header">
      <h5>Add New Service</h5>
      <button class="modal-close" onclick="closeModal('addModal')">&times;</button>
    </div>
    <form method="POST">
      <div class="modal-body">
        <input type="hidden" name="action" value="add">
        <div class="form-row cols-2">
          <div class="form-group">
            <label>Service Name</label>
            <input type="text" name="name" class="form-control" required>
          </div>
          <div class="form-group">
            <label>Category</label>
            <input type="text" name="category" class="form-control" required placeholder="e.g. Hair, Spa, Skin">
          </div>
        </div>
        <div class="form-row cols-3">
          <div class="form-group">
            <label>Price ()</label>
            <input type="number" step="0.01" name="price" class="form-control" required>
          </div>
          <div class="form-group">
            <label>Duration (mins)</label>
            <input type="number" name="duration" class="form-control" required>
          </div>
          <div class="form-group">
            <label>GST %</label>
            <input type="number" step="0.01" name="gst_percent" class="form-control" value="18.00" required>
          </div>
        </div>
        <div class="form-group">
          <label>Description</label>
          <textarea name="description" class="form-control" rows="3"></textarea>
        </div>
        <div class="form-group">
          <label>Status</label>
          <select name="status" class="form-control">
            <option value="Active">Active</option>
            <option value="Inactive">Inactive</option>
          </select>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" onclick="closeModal('addModal')">Cancel</button>
        <button type="submit" class="btn btn-primary">Save Service</button>
      </div>
    </form>
  </div>
</div>

<!-- Edit Modal -->
<div class="modal-overlay" id="editModal">
  <div class="modal">
    <div class="modal-header">
      <h5>Edit Service</h5>
      <button class="modal-close" onclick="closeModal('editModal')">&times;</button>
    </div>
    <form method="POST">
      <div class="modal-body">
        <input type="hidden" name="action" value="edit">
        <input type="hidden" name="id" id="edit_id">
        <div class="form-row cols-2">
          <div class="form-group">
            <label>Service Name</label>
            <input type="text" name="name" id="edit_name" class="form-control" required>
          </div>
          <div class="form-group">
            <label>Category</label>
            <input type="text" name="category" id="edit_category" class="form-control" required>
          </div>
        </div>
        <div class="form-row cols-3">
          <div class="form-group">
            <label>Price ()</label>
            <input type="number" step="0.01" name="price" id="edit_price" class="form-control" required>
          </div>
          <div class="form-group">
            <label>Duration (mins)</label>
            <input type="number" name="duration" id="edit_duration" class="form-control" required>
          </div>
          <div class="form-group">
            <label>GST %</label>
            <input type="number" step="0.01" name="gst_percent" id="edit_gst" class="form-control" required>
          </div>
        </div>
        <div class="form-group">
          <label>Description</label>
          <textarea name="description" id="edit_desc" class="form-control" rows="3"></textarea>
        </div>
        <div class="form-group">
          <label>Status</label>
          <select name="status" id="edit_status" class="form-control">
            <option value="Active">Active</option>
            <option value="Inactive">Inactive</option>
          </select>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" onclick="closeModal('editModal')">Cancel</button>
        <button type="submit" class="btn btn-primary">Update Service</button>
      </div>
    </form>
  </div>
</div>

<script>
function openModal(id) { document.getElementById(id).classList.add('active'); }
function closeModal(id) { document.getElementById(id).classList.remove('active'); }
function editService(s) {
  document.getElementById('edit_id').value = s.id;
  document.getElementById('edit_name').value = s.name;
  document.getElementById('edit_category').value = s.category;
  document.getElementById('edit_price').value = s.price;
  document.getElementById('edit_duration').value = s.duration;
  document.getElementById('edit_gst').value = s.gst_percent;
  document.getElementById('edit_desc').value = s.description;
  document.getElementById('edit_status').value = s.status;
  openModal('editModal');
}
</script>

</div> <!-- end admin-content -->
</main>
</div> <!-- end admin-wrapper -->
</body>
</html>
