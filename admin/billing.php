<?php
require_once '../includes/admin_header.php';

$error = '';
$success = '';

// Generate Invoice from Appointment
if (isset($_GET['appt_id'])) {
    $appt_id = intval($_GET['appt_id']);
    
    // Check if invoice already exists
    $chk = mysqli_query($conn, "SELECT id FROM invoices WHERE appointment_id=$appt_id");
    if (mysqli_num_rows($chk) > 0) {
        $error = "Invoice already exists for this appointment.";
    } else {
        // Fetch appointment details
        $res = mysqli_query($conn, "
            SELECT a.*, s.gst_percent 
            FROM appointments a 
            JOIN services s ON a.service_id = s.id 
            WHERE a.id=$appt_id AND a.status='Completed'
        ");
        
        if ($appt = mysqli_fetch_assoc($res)) {
            $inv_no = 'INV-' . date('Ymd') . '-' . rand(1000, 9999);
            $user_id = $appt['user_id'];
            $subtotal = $appt['total_price'];
            $gst_pct = $appt['gst_percent'];
            $gst_amt = $appt['gst_amount'];
            $total = $appt['final_price'];
            
            $stmt = mysqli_prepare($conn, "INSERT INTO invoices (invoice_no, appointment_id, user_id, subtotal, gst_percent, gst_amount, total_amount) VALUES (?,?,?,?,?,?,?)");
            mysqli_stmt_bind_param($stmt, 'siidddd', $inv_no, $appt_id, $user_id, $subtotal, $gst_pct, $gst_amt, $total);
            if (mysqli_stmt_execute($stmt)) {
                $success = "Invoice generated successfully! Invoice No: $inv_no";
            } else {
                $error = "Failed to generate invoice.";
            }
        } else {
            $error = "Invalid appointment or appointment not completed.";
        }
    }
}

// Update Payment Status
if (isset($_POST['action']) && $_POST['action'] == 'update_payment') {
    $inv_id = intval($_POST['invoice_id']);
    $method = $_POST['payment_method'];
    $status = $_POST['payment_status'];
    
    $stmt = mysqli_prepare($conn, "UPDATE invoices SET payment_method=?, payment_status=? WHERE id=?");
    mysqli_stmt_bind_param($stmt, 'ssi', $method, $status, $inv_id);
    if (mysqli_stmt_execute($stmt)) {
        $success = "Payment details updated successfully.";
    } else {
        $error = "Failed to update payment details.";
    }
}

// Fetch all invoices
$query = "
    SELECT i.*, u.full_name as customer_name, a.appointment_date, s.name as service_name
    FROM invoices i
    JOIN users u ON i.user_id = u.id
    LEFT JOIN appointments a ON i.appointment_id = a.id
    LEFT JOIN services s ON a.service_id = s.id
    ORDER BY i.issued_at DESC
";
$res = mysqli_query($conn, $query);
$invoices = [];
while ($r = mysqli_fetch_assoc($res)) $invoices[] = $r;

?>

<div class="section-header">
  <h5>Billing & Invoices</h5>
</div>

<?php if ($error): ?><div class="alert alert-danger"> <?= htmlspecialchars($error) ?></div><?php endif; ?>
<?php if ($success): ?><div class="alert alert-success"> <?= htmlspecialchars($success) ?></div><?php endif; ?>

<div class="card">
  <div class="card-body" style="padding:0;">
    <div class="table-responsive">
      <table class="table">
        <thead>
          <tr>
            <th>Invoice No</th>
            <th>Customer</th>
            <th>Service Details</th>
            <th>Amount (Inc. GST)</th>
            <th>Payment Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php if(empty($invoices)): ?>
            <tr><td colspan="6" class="text-center">No invoices found.</td></tr>
          <?php else: foreach($invoices as $inv): ?>
          <tr>
            <td class="fw-600"><?= htmlspecialchars($inv['invoice_no']) ?></td>
            <td><?= htmlspecialchars($inv['customer_name']) ?></td>
            <td>
                <div><?= htmlspecialchars($inv['service_name'] ?? 'Custom Service') ?></div>
                <div class="fs-sm text-muted">Appt: <?= $inv['appointment_date'] ? formatDate($inv['appointment_date']) : 'N/A' ?></div>
            </td>
            <td class="fw-600 text-gold"><?= number_format($inv['total_amount'], 2) ?></td>
            <td>
                <?= statusBadge($inv['payment_status']) ?>
                <div class="fs-sm text-muted mt-1"><?= $inv['payment_method'] ?></div>
            </td>
            <td>
                <button class="btn btn-sm btn-info" onclick='updatePayment(<?= json_encode($inv) ?>)'>Update Payment</button>
                <button class="btn btn-sm btn-outline" onclick="printInvoice('<?= $inv['invoice_no'] ?>')">Print</button>
            </td>
          </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Update Payment Modal -->
<div class="modal-overlay" id="paymentModal">
  <div class="modal">
    <div class="modal-header">
      <h5>Update Payment Details</h5>
      <button class="modal-close" onclick="closeModal('paymentModal')">&times;</button>
    </div>
    <form method="POST">
      <div class="modal-body">
        <input type="hidden" name="action" value="update_payment">
        <input type="hidden" name="invoice_id" id="pay_inv_id">
        
        <div class="mb-16">
            <strong>Invoice:</strong> <span id="pay_inv_no"></span><br>
            <strong>Total Amount:</strong> <span id="pay_amt" class="text-gold fw-600"></span>
        </div>

        <div class="form-group">
          <label>Payment Method</label>
          <select name="payment_method" id="pay_method" class="form-control">
            <option value="Cash">Cash</option>
            <option value="Card">Card</option>
            <option value="UPI">UPI</option>
            <option value="Online">Online</option>
          </select>
        </div>
        <div class="form-group">
          <label>Payment Status</label>
          <select name="payment_status" id="pay_status" class="form-control">
            <option value="Unpaid">Unpaid</option>
            <option value="Partial">Partial</option>
            <option value="Paid">Paid</option>
          </select>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" onclick="closeModal('paymentModal')">Cancel</button>
        <button type="submit" class="btn btn-primary">Save Changes</button>
      </div>
    </form>
  </div>
</div>

<script>
function openModal(id) { document.getElementById(id).classList.add('active'); }
function closeModal(id) { document.getElementById(id).classList.remove('active'); }
function updatePayment(inv) {
  document.getElementById('pay_inv_id').value = inv.id;
  document.getElementById('pay_inv_no').textContent = inv.invoice_no;
  document.getElementById('pay_amt').textContent = '' + parseFloat(inv.total_amount).toFixed(2);
  document.getElementById('pay_method').value = inv.payment_method;
  document.getElementById('pay_status').value = inv.payment_status;
  openModal('paymentModal');
}
function printInvoice(invNo) {
    alert("Print functionality for " + invNo + " will open a new window with a printable format. (Mock)");
}
</script>

</div> <!-- end admin-content -->
</main>
</div> <!-- end admin-wrapper -->
</body>
</html>
