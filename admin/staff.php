<?php
require_once '../includes/admin_header.php';

$error = '';
$success = '';

// Handle Add/Edit Staff
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $name = sanitize($_POST['full_name']);
    $email = sanitize($_POST['email']);
    $phone = sanitize($_POST['phone']);
    $specialization = sanitize($_POST['specialization']);
    $gender = $_POST['gender'];
    $experience = intval($_POST['experience']);
    $salary = floatval($_POST['salary']);
    $status = $_POST['status'];
    $joined_date = $_POST['joined_date'] ? sanitize($_POST['joined_date']) : date('Y-m-d');

    if ($_POST['action'] === 'add') {
        $stmt = mysqli_prepare($conn, "INSERT INTO staff (full_name, email, phone, specialization, gender, experience, salary, status, joined_date) VALUES (?,?,?,?,?,?,?,?,?)");
        mysqli_stmt_bind_param($stmt, 'sssssidss', $name, $email, $phone, $specialization, $gender, $experience, $salary, $status, $joined_date);
        if (mysqli_stmt_execute($stmt)) {
            $success = "Staff member added successfully.";
        } else {
            $error = "Failed to add staff. " . mysqli_error($conn);
        }
    } elseif ($_POST['action'] === 'edit') {
        $id = intval($_POST['id']);
        $stmt = mysqli_prepare($conn, "UPDATE staff SET full_name=?, email=?, phone=?, specialization=?, gender=?, experience=?, salary=?, status=? WHERE id=?");
        mysqli_stmt_bind_param($stmt, 'sssssidsi', $name, $email, $phone, $specialization, $gender, $experience, $salary, $status, $id);
        if (mysqli_stmt_execute($stmt)) {
            $success = "Staff updated successfully.";
        } else {
            $error = "Failed to update staff.";
        }
    }
}

// Fetch staff
$res = mysqli_query($conn, "SELECT * FROM staff ORDER BY full_name");
$staff = [];
while ($r = mysqli_fetch_assoc($res)) $staff[] = $r;

?>

<div class="section-header">
  <h5>Manage Staff</h5>
  <button class="btn btn-primary" onclick="openModal('addModal')">+ Add Staff Member</button>
</div>

<?php if ($error): ?><div class="alert alert-danger"> <?= htmlspecialchars($error) ?></div><?php endif; ?>
<?php if ($success): ?><div class="alert alert-success"> <?= htmlspecialchars($success) ?></div><?php endif; ?>

<div class="card">
  <div class="card-body" style="padding:0;">
    <div class="table-responsive">
      <table class="table">
        <thead>
          <tr>
            <th>Name</th>
            <th>Specialization</th>
            <th>Contact</th>
            <th>Experience</th>
            <th>Salary</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach($staff as $s): ?>
          <tr>
            <td>
                <div class="fw-600"><?= htmlspecialchars($s['full_name']) ?></div>
                <div class="fs-sm text-muted"><?= htmlspecialchars($s['gender']) ?></div>
            </td>
            <td><?= htmlspecialchars($s['specialization']) ?></td>
            <td>
                <div class="fs-sm"> <?= htmlspecialchars($s['phone']) ?></div>
                <div class="fs-sm"> <?= htmlspecialchars($s['email']) ?></div>
            </td>
            <td><?= $s['experience'] ?> Years</td>
            <td class="fw-600"><?= number_format($s['salary'], 2) ?></td>
            <td><?= statusBadge($s['status']) ?></td>
            <td>
              <button class="btn btn-sm btn-info" onclick='editStaff(<?= json_encode($s) ?>)'>Edit</button>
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
      <h5>Add Staff Member</h5>
      <button class="modal-close" onclick="closeModal('addModal')">&times;</button>
    </div>
    <form method="POST">
      <div class="modal-body">
        <input type="hidden" name="action" value="add">
        <div class="form-row cols-2">
          <div class="form-group">
            <label>Full Name</label>
            <input type="text" name="full_name" class="form-control" required>
          </div>
          <div class="form-group">
            <label>Email</label>
            <input type="email" name="email" class="form-control">
          </div>
        </div>
        <div class="form-row cols-2">
          <div class="form-group">
            <label>Phone</label>
            <input type="text" name="phone" class="form-control">
          </div>
          <div class="form-group">
            <label>Specialization</label>
            <input type="text" name="specialization" class="form-control" placeholder="e.g. Hair Stylist">
          </div>
        </div>
        <div class="form-row cols-3">
          <div class="form-group">
            <label>Gender</label>
            <select name="gender" class="form-control">
                <option value="Male">Male</option>
                <option value="Female">Female</option>
                <option value="Other">Other</option>
            </select>
          </div>
          <div class="form-group">
            <label>Experience (Yrs)</label>
            <input type="number" name="experience" class="form-control" value="0">
          </div>
          <div class="form-group">
            <label>Salary ()</label>
            <input type="number" step="0.01" name="salary" class="form-control" value="0">
          </div>
        </div>
        <div class="form-row cols-2">
            <div class="form-group">
            <label>Joined Date</label>
            <input type="date" name="joined_date" class="form-control">
            </div>
            <div class="form-group">
            <label>Status</label>
            <select name="status" class="form-control">
                <option value="Active">Active</option>
                <option value="Inactive">Inactive</option>
                <option value="On Leave">On Leave</option>
            </select>
            </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" onclick="closeModal('addModal')">Cancel</button>
        <button type="submit" class="btn btn-primary">Save Staff</button>
      </div>
    </form>
  </div>
</div>

<!-- Edit Modal -->
<div class="modal-overlay" id="editModal">
  <div class="modal">
    <div class="modal-header">
      <h5>Edit Staff Member</h5>
      <button class="modal-close" onclick="closeModal('editModal')">&times;</button>
    </div>
    <form method="POST">
      <div class="modal-body">
        <input type="hidden" name="action" value="edit">
        <input type="hidden" name="id" id="edit_id">
        <div class="form-row cols-2">
          <div class="form-group">
            <label>Full Name</label>
            <input type="text" name="full_name" id="edit_name" class="form-control" required>
          </div>
          <div class="form-group">
            <label>Email</label>
            <input type="email" name="email" id="edit_email" class="form-control">
          </div>
        </div>
        <div class="form-row cols-2">
          <div class="form-group">
            <label>Phone</label>
            <input type="text" name="phone" id="edit_phone" class="form-control">
          </div>
          <div class="form-group">
            <label>Specialization</label>
            <input type="text" name="specialization" id="edit_spec" class="form-control">
          </div>
        </div>
        <div class="form-row cols-3">
          <div class="form-group">
            <label>Gender</label>
            <select name="gender" id="edit_gender" class="form-control">
                <option value="Male">Male</option>
                <option value="Female">Female</option>
                <option value="Other">Other</option>
            </select>
          </div>
          <div class="form-group">
            <label>Experience (Yrs)</label>
            <input type="number" name="experience" id="edit_exp" class="form-control">
          </div>
          <div class="form-group">
            <label>Salary ()</label>
            <input type="number" step="0.01" name="salary" id="edit_salary" class="form-control">
          </div>
        </div>
        <div class="form-group">
          <label>Status</label>
          <select name="status" id="edit_status" class="form-control">
            <option value="Active">Active</option>
            <option value="Inactive">Inactive</option>
            <option value="On Leave">On Leave</option>
          </select>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" onclick="closeModal('editModal')">Cancel</button>
        <button type="submit" class="btn btn-primary">Update Staff</button>
      </div>
    </form>
  </div>
</div>

<script>
function openModal(id) { document.getElementById(id).classList.add('active'); }
function closeModal(id) { document.getElementById(id).classList.remove('active'); }
function editStaff(s) {
  document.getElementById('edit_id').value = s.id;
  document.getElementById('edit_name').value = s.full_name;
  document.getElementById('edit_email').value = s.email;
  document.getElementById('edit_phone').value = s.phone;
  document.getElementById('edit_spec').value = s.specialization;
  document.getElementById('edit_gender').value = s.gender;
  document.getElementById('edit_exp').value = s.experience;
  document.getElementById('edit_salary').value = s.salary;
  document.getElementById('edit_status').value = s.status;
  openModal('editModal');
}
</script>

</div> <!-- end admin-content -->
</main>
</div> <!-- end admin-wrapper -->
</body>
</html>
