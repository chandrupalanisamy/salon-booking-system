<?php
session_start();
require_once '../includes/db.php';
require_once '../includes/auth.php';

requireCustomerLogin();

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Load services, staff
$services_res = mysqli_query($conn, "SELECT * FROM services WHERE status='Active' ORDER BY name");
$services = [];
while ($r = mysqli_fetch_assoc($services_res)) $services[] = $r;

$staff_res = mysqli_query($conn, "SELECT * FROM staff WHERE status='Active' ORDER BY full_name");
$staffs = [];
while ($r = mysqli_fetch_assoc($staff_res)) $staffs[] = $r;

// Selected service from URL
$pre_service = intval($_GET['service'] ?? 0);

// Fetch booked slots for AJAX
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['get_slots'])) {
    $service_id = intval($_GET['service_id']);
    $staff_id   = intval($_GET['staff_id']);
    $date       = sanitize($_GET['date'] ?? '');

    $service_data = mysqli_fetch_assoc(mysqli_query($conn, "SELECT duration FROM services WHERE id=$service_id"));
    $duration = $service_data ? $service_data['duration'] : 30;

    // Get all booked times for this staff+date
    $booked_res = mysqli_query($conn, "SELECT appointment_time, end_time FROM appointments 
        WHERE staff_id=$staff_id AND appointment_date='$date' AND status NOT IN ('Cancelled')");
    $booked = [];
    while ($b = mysqli_fetch_assoc($booked_res)) $booked[] = $b;

    // All available slots
    $slots_res = mysqli_query($conn, "SELECT * FROM time_slots WHERE is_active=1 ORDER BY slot_time");
    $slots = [];
    while ($s = mysqli_fetch_assoc($slots_res)) {
        $slot_time = $s['slot_time'];
        $is_booked = false;
        foreach ($booked as $b) {
            if ($slot_time >= $b['appointment_time'] && $slot_time < $b['end_time']) {
                $is_booked = true; break;
            }
        }
        $slots[] = ['time' => $slot_time, 'label' => $s['slot_label'], 'available' => !$is_booked];
    }
    header('Content-Type: application/json');
    echo json_encode($slots);
    exit;
}

// BOOK APPOINTMENT
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $service_id = intval($_POST['service_id'] ?? 0);
    $staff_id   = intval($_POST['staff_id'] ?? 0);
    $app_date   = sanitize($_POST['appointment_date'] ?? '');
    $app_time   = sanitize($_POST['appointment_time'] ?? '');
    $notes      = sanitize($_POST['notes'] ?? '');

    if (!$service_id || !$staff_id || !$app_date || !$app_time) {
        $error = 'Please fill all required fields.';
    } elseif ($app_date < date('Y-m-d')) {
        $error = 'Please select a future date.';
    } else {
        // Check double booking
        $chk = mysqli_prepare($conn, "SELECT id FROM appointments 
            WHERE staff_id=? AND appointment_date=? AND appointment_time=? AND status NOT IN ('Cancelled')");
        mysqli_stmt_bind_param($chk, 'iss', $staff_id, $app_date, $app_time);
        mysqli_stmt_execute($chk);
        mysqli_stmt_store_result($chk);

        if (mysqli_stmt_num_rows($chk) > 0) {
            $error = 'This time slot is already booked. Please choose another slot.';
        } else {
            // Get service price and duration
            $svc = mysqli_fetch_assoc(mysqli_query($conn, "SELECT price, duration, gst_percent FROM services WHERE id=$service_id"));
            $subtotal  = $svc['price'];
            $gst_amt   = round($subtotal * $svc['gst_percent'] / 100, 2);
            $final     = $subtotal + $gst_amt;
            $end_time  = date('H:i:s', strtotime($app_time) + $svc['duration'] * 60);
            $ins = mysqli_prepare($conn, "INSERT INTO appointments (user_id, service_id, staff_id, appointment_date, appointment_time, end_time, notes, total_price, gst_amount, final_price) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($ins, 'iiissssddd', $user_id, $service_id, $staff_id, $app_date, $app_time, $end_time, $notes, $subtotal, $gst_amt, $final);
            
            if (mysqli_stmt_execute($ins)) {
                $success = 'Appointment booked successfully! We will confirm shortly.';
            } else {
                $error = 'Booking failed. Please try again.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Book Appointment - StyleSeat</title>
  <link rel="stylesheet" href="../assets/css/style.css">
  <link rel="stylesheet" href="../assets/css/customer.css">
  <style>
    .booking-page { max-width: 1100px; margin: 0 auto; padding: 40px 20px; }
    .booking-layout { display: grid; grid-template-columns: 1fr 360px; gap: 28px; }
    .booking-form-card { background: white; border-radius: 20px; padding: 32px; box-shadow: 0 4px 24px rgba(0,0,0,0.08); }
    .booking-summary-card { background: linear-gradient(135deg, #1a1a2e, #16213e); border-radius: 20px; padding: 28px; color: white; height: fit-content; position: sticky; top: 80px; }
    .booking-summary-card h4 { color: #c9a84c; margin-bottom: 20px; }
    .summary-row { display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid rgba(255,255,255,0.1); font-size: 0.88rem; }
    .summary-row:last-child { border: none; }
    .summary-label { color: rgba(255,255,255,0.6); }
    .summary-value { font-weight: 600; color: white; }
    .summary-total { background: rgba(201,168,76,0.15); border-radius: 10px; padding: 14px; margin-top: 16px; }
    .summary-total .label { color: rgba(255,255,255,0.7); font-size: 0.85rem; }
    .summary-total .amount { font-size: 1.6rem; font-weight: 700; color: #c9a84c; }
    .step-indicator { display: flex; gap: 0; margin-bottom: 32px; }
    .step { flex: 1; text-align: center; }
    .step-num { width: 32px; height: 32px; border-radius: 50%; background: #e9ecef; color: #6c757d; font-weight: 700; font-size: 0.85rem; display: inline-flex; align-items: center; justify-content: center; margin-bottom: 6px; transition: all 0.3s; }
    .step.active .step-num { background: linear-gradient(135deg, #c9a84c, #a8872e); color: white; box-shadow: 0 4px 12px rgba(201,168,76,0.4); }
    .step-label { font-size: 0.72rem; color: #6c757d; text-transform: uppercase; letter-spacing: 0.5px; }
    .step.active .step-label { color: #c9a84c; font-weight: 600; }
    @media(max-width:768px){ .booking-layout{grid-template-columns:1fr;} .booking-summary-card{position:static;} }
  </style>
</head>
<body>

<!-- Navbar -->
<nav class="customer-nav">
  <div class="nav-inner">
    <a href="../index.php" class="nav-logo">
      <div class="logo-mark">S</div>
      <div><div class="logo-text">StyleSeat</div><span class="logo-sub">Premium Salon</span></div>
    </a>
    <ul class="nav-links" id="navLinks">
      <li><a href="../index.php">Home</a></li>
      <li><a href="services.php">Services</a></li>
      <li><a href="book.php" class="active">Book Now</a></li>
      <li><a href="my-bookings.php">My Bookings</a></li>
      <li><a href="profile.php">Profile</a></li>
      <li><a href="logout.php" class="btn btn-sm" style="background:#e94560;color:white;border-radius:8px;">Logout</a></li>
    </ul>
    <button class="nav-hamburger" onclick="document.getElementById('navLinks').classList.toggle('open')"></button>
  </div>
</nav>

<!-- Page Header -->
<div class="page-header">
  <h1>Book an Appointment</h1>
  <p>Choose your service, stylist, and preferred time slot</p>
</div>

<div class="booking-page">
  <?php if ($error): ?>
    <div class="alert alert-danger"> <?= htmlspecialchars($error) ?></div>
  <?php endif; ?>
  <?php if ($success): ?>
    <div class="alert alert-success"> <?= htmlspecialchars($success) ?> <a href="my-bookings.php">View Bookings </a></div>
  <?php endif; ?>

  <div class="booking-layout">
    <div class="booking-form-card">
      <div class="step-indicator">
        <div class="step active"><div class="step-num">1</div><div class="step-label">Service</div></div>
        <div class="step active"><div class="step-num">2</div><div class="step-label">Stylist</div></div>
        <div class="step active"><div class="step-num">3</div><div class="step-label">Date & Time</div></div>
        <div class="step active"><div class="step-num">4</div><div class="step-label">Confirm</div></div>
      </div>

      <form method="POST" id="bookingForm">
        <!-- Service Selection -->
        <div class="form-group">
          <label>Select Service *</label>
          <select name="service_id" id="service_id" class="form-control" required onchange="updateSummary()">
            <option value="">-- Choose a Service --</option>
            <?php foreach ($services as $s): ?>
              <option value="<?= $s['id'] ?>" data-price="<?= $s['price'] ?>" data-duration="<?= $s['duration'] ?>" data-gst="<?= $s['gst_percent'] ?>"
                <?= ($pre_service == $s['id'] || ($_POST['service_id'] ?? 0) == $s['id']) ? 'selected' : '' ?>>
                <?= htmlspecialchars($s['name']) ?>  <?= number_format($s['price'],0) ?> (<?= $s['duration'] ?> min)
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <!-- Staff Selection -->
        <div class="form-group">
          <label>Select Stylist *</label>
          <select name="staff_id" id="staff_id" class="form-control" required onchange="loadSlots()">
            <option value="">-- Choose a Stylist --</option>
            <?php foreach ($staffs as $st): ?>
              <option value="<?= $st['id'] ?>" <?= ($_POST['staff_id'] ?? 0) == $st['id'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($st['full_name']) ?>  <?= htmlspecialchars($st['specialization']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <!-- Date Selection -->
        <div class="form-group">
          <label>Appointment Date *</label>
          <input type="date" name="appointment_date" id="app_date" class="form-control"
            min="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d', strtotime('+30 days')) ?>"
            value="<?= htmlspecialchars($_POST['appointment_date'] ?? '') ?>" required onchange="loadSlots()">
        </div>

        <!-- Time Slots -->
        <div class="form-group">
          <label>Select Time Slot *</label>
          <input type="hidden" name="appointment_time" id="appointment_time" value="<?= htmlspecialchars($_POST['appointment_time'] ?? '') ?>">
          <div id="slots-container">
            <div style="color:#adb5bd;font-size:0.85rem;padding:12px 0;"> Select a stylist and date to see available slots</div>
          </div>
        </div>

        <!-- Notes -->
        <div class="form-group">
          <label>Special Instructions (optional)</label>
          <textarea name="notes" class="form-control" placeholder="Any special requests or notes for the stylist..."><?= htmlspecialchars($_POST['notes'] ?? '') ?></textarea>
        </div>

        <button type="submit" class="btn btn-primary btn-block btn-lg" onclick="return validateBooking()">
           Confirm Booking
        </button>
      </form>
    </div>

    <!-- Summary Sidebar -->
    <div class="booking-summary-card">
      <h4> Booking Summary</h4>
      <div class="summary-row">
        <span class="summary-label">Service</span>
        <span class="summary-value" id="sum-service"></span>
      </div>
      <div class="summary-row">
        <span class="summary-label">Duration</span>
        <span class="summary-value" id="sum-duration"></span>
      </div>
      <div class="summary-row">
        <span class="summary-label">Stylist</span>
        <span class="summary-value" id="sum-stylist"></span>
      </div>
      <div class="summary-row">
        <span class="summary-label">Date</span>
        <span class="summary-value" id="sum-date"></span>
      </div>
      <div class="summary-row">
        <span class="summary-label">Time</span>
        <span class="summary-value" id="sum-time"></span>
      </div>
      <div class="summary-row">
        <span class="summary-label">Base Price</span>
        <span class="summary-value" id="sum-price"></span>
      </div>
      <div class="summary-row">
        <span class="summary-label">GST (18%)</span>
        <span class="summary-value" id="sum-gst"></span>
      </div>
      <div class="summary-total">
        <div class="label">Total Amount</div>
        <div class="amount" id="sum-total"></div>
      </div>

      <div style="margin-top:20px;padding:14px;background:rgba(255,255,255,0.05);border-radius:10px;font-size:0.8rem;color:rgba(255,255,255,0.5);">
        <div> StyleSeat Salon</div>
        <div style="margin-top:4px;"> +91 98765 43210</div>
        <div style="margin-top:4px;"> Open: 9AM  7PM</div>
      </div>
    </div>
  </div>
</div>

<script>
const staffs = <?= json_encode(array_column($staffs, 'full_name', 'id')) ?>;

function updateSummary() {
  const sel = document.getElementById('service_id');
  const opt = sel.options[sel.selectedIndex];
  if (!opt.value) { resetSummary(); return; }
  document.getElementById('sum-service').textContent = opt.text.split('  ')[0];
  const price = parseFloat(opt.dataset.price);
  const gstP  = parseFloat(opt.dataset.gst || 18);
  const gst   = (price * gstP / 100).toFixed(2);
  const total = (price + parseFloat(gst)).toFixed(2);
  document.getElementById('sum-duration').textContent = opt.dataset.duration + ' min';
  document.getElementById('sum-price').textContent = '' + price.toLocaleString('en-IN');
  document.getElementById('sum-gst').textContent = '' + gst;
  document.getElementById('sum-total').textContent = '' + parseFloat(total).toLocaleString('en-IN');
  loadSlots();
}

function resetSummary() {
  ['sum-service','sum-duration','sum-stylist','sum-date','sum-time','sum-price','sum-gst','sum-total'].forEach(id => {
    document.getElementById(id).textContent = '';
  });
}

function loadSlots() {
  const service_id = document.getElementById('service_id').value;
  const staff_id   = document.getElementById('staff_id').value;
  const date       = document.getElementById('app_date').value;
  const stylistSel = document.getElementById('staff_id');
  
  if (stylistSel.selectedIndex > 0) {
    document.getElementById('sum-stylist').textContent = stylistSel.options[stylistSel.selectedIndex].text.split('  ')[0];
  }
  if (date) document.getElementById('sum-date').textContent = new Date(date).toLocaleDateString('en-IN', {day:'2-digit',month:'short',year:'numeric'});

  if (!service_id || !staff_id || !date) return;

  const container = document.getElementById('slots-container');
  container.innerHTML = '<div style="color:#c9a84c;font-size:0.85rem;padding:12px 0;">Loading available slots...</div>';

  fetch(`book.php?get_slots=1&service_id=${service_id}&staff_id=${staff_id}&date=${date}`)
    .then(r => r.json())
    .then(slots => {
      let html = '<div class="time-slots-grid">';
      let hasAvailable = false;
      slots.forEach(slot => {
        const cls = slot.available ? 'time-slot-btn' : 'time-slot-btn disabled';
        html += `<button type="button" class="${cls}" onclick="${slot.available ? 'selectSlot(this, \''+slot.time+'\', \''+slot.label+'\')' : ''}">${slot.label}</button>`;
        if (slot.available) hasAvailable = true;
      });
      html += '</div>';
      if (!hasAvailable) html = '<div class="alert alert-warning">No available slots for this date. Please choose another date.</div>';
      container.innerHTML = html;
    });
}

function selectSlot(btn, time, label) {
  document.querySelectorAll('.time-slot-btn').forEach(b => b.classList.remove('selected'));
  btn.classList.add('selected');
  document.getElementById('appointment_time').value = time;
  document.getElementById('sum-time').textContent = label;
}

function validateBooking() {
  const time = document.getElementById('appointment_time').value;
  if (!document.getElementById('service_id').value) { alert('Please select a service.'); return false; }
  if (!document.getElementById('staff_id').value) { alert('Please select a stylist.'); return false; }
  if (!document.getElementById('app_date').value) { alert('Please select a date.'); return false; }
  if (!time) { alert('Please select a time slot.'); return false; }
  return true;
}

// Initialize
updateSummary();
</script>

</body>
</html>
