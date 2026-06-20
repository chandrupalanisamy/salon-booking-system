<?php
require_once '../includes/admin_header.php';

$error = '';
$success = '';

// Handle Add/Edit Product
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $name = sanitize($_POST['name']);
    $category = sanitize($_POST['category']);
    $price = floatval($_POST['price']);
    $cost_price = floatval($_POST['cost_price']);
    $stock = intval($_POST['stock']);
    $unit = sanitize($_POST['unit']);
    $status = $_POST['status'];
    $desc = sanitize($_POST['description']);
    $gst = floatval($_POST['gst_percent'] ?? 18.00);

    if ($_POST['action'] === 'add') {
        $stmt = mysqli_prepare($conn, "INSERT INTO products (name, category, description, price, cost_price, stock, unit, gst_percent, status) VALUES (?,?,?,?,?,?,?,?,?)");
        mysqli_stmt_bind_param($stmt, 'sssdidsds', $name, $category, $desc, $price, $cost_price, $stock, $unit, $gst, $status);
        if (mysqli_stmt_execute($stmt)) {
            $success = "Product added successfully.";
        } else {
            $error = "Failed to add product. " . mysqli_error($conn);
        }
    } elseif ($_POST['action'] === 'edit') {
        $id = intval($_POST['id']);
        $stmt = mysqli_prepare($conn, "UPDATE products SET name=?, category=?, description=?, price=?, cost_price=?, stock=?, unit=?, gst_percent=?, status=? WHERE id=?");
        mysqli_stmt_bind_param($stmt, 'sssdidsdsi', $name, $category, $desc, $price, $cost_price, $stock, $unit, $gst, $status, $id);
        if (mysqli_stmt_execute($stmt)) {
            $success = "Product updated successfully.";
        } else {
            $error = "Failed to update product.";
        }
    }
}

// Fetch products
$res = mysqli_query($conn, "SELECT * FROM products ORDER BY category, name");
$products = [];
while ($r = mysqli_fetch_assoc($res)) $products[] = $r;

?>

<div class="section-header">
  <h5>Manage Products</h5>
  <button class="btn btn-primary" onclick="openModal('addModal')">+ Add Product</button>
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
            <th>Category</th>
            <th>Stock</th>
            <th>Selling Price</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach($products as $p): ?>
          <tr>
            <td>
                <div class="fw-600"><?= htmlspecialchars($p['name']) ?></div>
                <div class="fs-sm text-muted">Cost: <?= number_format($p['cost_price'], 2) ?></div>
            </td>
            <td><?= htmlspecialchars($p['category']) ?></td>
            <td>
                <span class="<?= $p['stock'] < $p['min_stock'] ? 'text-danger fw-600' : '' ?>">
                    <?= $p['stock'] ?> <?= htmlspecialchars($p['unit']) ?>
                </span>
            </td>
            <td class="fw-600 text-gold"><?= number_format($p['price'], 2) ?></td>
            <td><?= statusBadge($p['status']) ?></td>
            <td>
              <button class="btn btn-sm btn-info" onclick='editProduct(<?= json_encode($p) ?>)'>Edit</button>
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
      <h5>Add Product</h5>
      <button class="modal-close" onclick="closeModal('addModal')">&times;</button>
    </div>
    <form method="POST">
      <div class="modal-body">
        <input type="hidden" name="action" value="add">
        <div class="form-row cols-2">
          <div class="form-group">
            <label>Product Name</label>
            <input type="text" name="name" class="form-control" required>
          </div>
          <div class="form-group">
            <label>Category</label>
            <input type="text" name="category" class="form-control" required>
          </div>
        </div>
        <div class="form-row cols-2">
          <div class="form-group">
            <label>Selling Price ()</label>
            <input type="number" step="0.01" name="price" class="form-control" required>
          </div>
          <div class="form-group">
            <label>Cost Price ()</label>
            <input type="number" step="0.01" name="cost_price" class="form-control">
          </div>
        </div>
        <div class="form-row cols-3">
          <div class="form-group">
            <label>Stock Qty</label>
            <input type="number" name="stock" class="form-control" value="0">
          </div>
          <div class="form-group">
            <label>Unit</label>
            <input type="text" name="unit" class="form-control" value="piece">
          </div>
          <div class="form-group">
            <label>GST %</label>
            <input type="number" step="0.01" name="gst_percent" class="form-control" value="18.00">
          </div>
        </div>
        <div class="form-group">
            <label>Description</label>
            <textarea name="description" class="form-control" rows="2"></textarea>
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
        <button type="submit" class="btn btn-primary">Save Product</button>
      </div>
    </form>
  </div>
</div>

<!-- Edit Modal -->
<div class="modal-overlay" id="editModal">
  <div class="modal">
    <div class="modal-header">
      <h5>Edit Product</h5>
      <button class="modal-close" onclick="closeModal('editModal')">&times;</button>
    </div>
    <form method="POST">
      <div class="modal-body">
        <input type="hidden" name="action" value="edit">
        <input type="hidden" name="id" id="edit_id">
        <div class="form-row cols-2">
          <div class="form-group">
            <label>Product Name</label>
            <input type="text" name="name" id="edit_name" class="form-control" required>
          </div>
          <div class="form-group">
            <label>Category</label>
            <input type="text" name="category" id="edit_category" class="form-control" required>
          </div>
        </div>
        <div class="form-row cols-2">
          <div class="form-group">
            <label>Selling Price ()</label>
            <input type="number" step="0.01" name="price" id="edit_price" class="form-control" required>
          </div>
          <div class="form-group">
            <label>Cost Price ()</label>
            <input type="number" step="0.01" name="cost_price" id="edit_cost_price" class="form-control">
          </div>
        </div>
        <div class="form-row cols-3">
          <div class="form-group">
            <label>Stock Qty</label>
            <input type="number" name="stock" id="edit_stock" class="form-control">
          </div>
          <div class="form-group">
            <label>Unit</label>
            <input type="text" name="unit" id="edit_unit" class="form-control">
          </div>
          <div class="form-group">
            <label>GST %</label>
            <input type="number" step="0.01" name="gst_percent" id="edit_gst" class="form-control">
          </div>
        </div>
        <div class="form-group">
            <label>Description</label>
            <textarea name="description" id="edit_desc" class="form-control" rows="2"></textarea>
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
        <button type="submit" class="btn btn-primary">Update Product</button>
      </div>
    </form>
  </div>
</div>

<script>
function openModal(id) { document.getElementById(id).classList.add('active'); }
function closeModal(id) { document.getElementById(id).classList.remove('active'); }
function editProduct(p) {
  document.getElementById('edit_id').value = p.id;
  document.getElementById('edit_name').value = p.name;
  document.getElementById('edit_category').value = p.category;
  document.getElementById('edit_price').value = p.price;
  document.getElementById('edit_cost_price').value = p.cost_price;
  document.getElementById('edit_stock').value = p.stock;
  document.getElementById('edit_unit').value = p.unit;
  document.getElementById('edit_gst').value = p.gst_percent;
  document.getElementById('edit_desc').value = p.description;
  document.getElementById('edit_status').value = p.status;
  openModal('editModal');
}
</script>

</div> <!-- end admin-content -->
</main>
</div> <!-- end admin-wrapper -->
</body>
</html>
