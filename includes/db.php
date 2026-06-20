<?php
// StyleSeat Database Configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'styleseat_db');

$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if (!$conn) {
    die('<div style="font-family:sans-serif;padding:20px;background:#fee;border:1px solid #c00;border-radius:8px;color:#c00;">
    <strong>Database Connection Failed!</strong><br>
    ' . mysqli_connect_error() . '<br><br>
    Please ensure WAMP is running and the database <b>styleseat_db</b> is imported.
    </div>');
} 

mysqli_set_charset($conn, 'utf8mb4');

// Site Configuration
define('SITE_NAME', 'StyleSeat');
define('SITE_TAGLINE', 'Premium Salon Experience');
define('CURRENCY', '');
define('GST_PERCENT', 18);

// Helper: Sanitize input
function sanitize($data) {
    global $conn;
    return mysqli_real_escape_string($conn, htmlspecialchars(strip_tags(trim($data))));
}

// Helper: Format currency
function formatCurrency($amount) {
    return CURRENCY . number_format($amount, 2);
}

// Helper: Format date
function formatDate($date) {
    return date('d M Y', strtotime($date));
}

// Helper: Format time
function formatTime($time) {
    return date('h:i A', strtotime($time));
}

// Helper: Status badge HTML
function statusBadge($status) {
    $classes = [
        'Pending'   => 'badge-warning',
        'Confirmed' => 'badge-info',
        'Completed' => 'badge-success',
        'Cancelled' => 'badge-danger',
        'Active'    => 'badge-success',
        'Inactive'  => 'badge-secondary',
        'Paid'      => 'badge-success',
        'Unpaid'    => 'badge-danger',
        'Approved'  => 'badge-success',
        'Rejected'  => 'badge-danger',
    ];
    $cls = $classes[$status] ?? 'badge-secondary';
    return "<span class=\"badge $cls\">$status</span>";
}
?>
