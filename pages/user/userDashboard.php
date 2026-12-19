<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}


require_once dirname(__DIR__, 2) . '/includes/db.php';


$userName = htmlspecialchars($_SESSION['name'], ENT_QUOTES, 'UTF-8');
$userEmail = htmlspecialchars($_SESSION['email'], ENT_QUOTES, 'UTF-8');
$userInitial = strtoupper(substr($userName, 0, 1));
$userId = intval($_SESSION['user_id']);

$stats = array(
    'total_bookings' => 0,
    'upcoming_events' => 0,
    'past_events' => 0,
    'total_spent' => 0
);

$stmt = mysqli_prepare($conn, "SELECT COUNT(*) as total FROM bookings WHERE user_id = ?");
mysqli_stmt_bind_param($stmt, "i", $userId);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$row = mysqli_fetch_assoc($result);
$stats['total_bookings'] = $row['total'];
mysqli_stmt_close($stmt);

$stmt = mysqli_prepare($conn, "
    SELECT COUNT(*) as total
    FROM bookings b
    JOIN events e ON b.event_id = e.event_id
    WHERE b.user_id = ? AND e.date > NOW() AND b.payment_status = 'success'
");
mysqli_stmt_bind_param($stmt, "i", $userId);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$row = mysqli_fetch_assoc($result);
$stats['upcoming_events'] = $row['total'];
mysqli_stmt_close($stmt);

$stmt = mysqli_prepare($conn, "
    SELECT COUNT(*) as total
    FROM bookings b
    JOIN events e ON b.event_id = e.event_id
    WHERE b.user_id = ? AND e.date < NOW() AND b.payment_status = 'success'
");
mysqli_stmt_bind_param($stmt, "i", $userId);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$row = mysqli_fetch_assoc($result);
$stats['past_events'] = $row['total'];
mysqli_stmt_close($stmt);

$stmt = mysqli_prepare($conn, "
    SELECT COALESCE(SUM(total_price), 0) as total
    FROM bookings
    WHERE user_id = ? AND payment_status = 'success'
");
mysqli_stmt_bind_param($stmt, "i", $userId);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$row = mysqli_fetch_assoc($result);
$stats['total_spent'] = $row['total'];
mysqli_stmt_close($stmt);

$stmt = mysqli_prepare($conn, "
    SELECT
        b.booking_id,
        b.booking_date,
        b.ticket_quantity,
        b.total_price,
        b.payment_status,
        e.title,
        e.date as event_date,
        e.venue
    FROM bookings b
    JOIN events e ON b.event_id = e.event_id
    WHERE b.user_id = ?
    ORDER BY b.booking_date DESC
    LIMIT 5
");
mysqli_stmt_bind_param($stmt, "i", $userId);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$recentBookings = array();
while ($row = mysqli_fetch_assoc($result)) {
    $recentBookings[] = $row;
}
mysqli_stmt_close($stmt);

function getStatusBadge($status) {
    $badges = array(
        'success' => '<span style="background: #27ae60; color: white; padding: 6px 12px; border-radius: 6px; font-size: 12px; font-weight: 600;">Confirmed</span>',
        'pending' => '<span style="background: #f39c12; color: white; padding: 6px 12px; border-radius: 6px; font-size: 12px; font-weight: 600;">Pending</span>',
        'failed' => '<span style="background: #e74c3c; color: white; padding: 6px 12px; border-radius: 6px; font-size: 12px; font-weight: 600;">Failed</span>'
    );
    return isset($badges[$status]) ? $badges[$status] : $badges['pending'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>User Dashboard - Event Sphere</title>
<link rel="stylesheet" href="assets/css/userDashboard.css">



</head>
<body>

<?php $activeSidebar = 'dashboard'; include dirname(__DIR__, 2) . '/includes/user-sidebar.php'; ?>

<main class="main-content">
    <div class="page-header">
        <h2>Welcome, <?php echo $userName; ?> 👋</h2>

    </div>


    <div class="stats-grid">
        <div class="stat-card">
            <h3>Total Bookings</h3>
            <p><?php echo $stats['total_bookings']; ?></p>
        </div>

        <div class="stat-card">
            <h3>Upcoming Events</h3>
            <p><?php echo $stats['upcoming_events']; ?></p>
        </div>

        <div class="stat-card">
            <h3>Past Events</h3>
            <p><?php echo $stats['past_events']; ?></p>
        </div>

        <div class="stat-card">
            <h3>Total Spent</h3>
            <p>Rs <?php echo number_format($stats['total_spent'], 2); ?></p>
        </div>
    </div>


    <div class="section-header">
        <h3>Recent Bookings</h3>
    </div>

    <div class="bookings-table">
        <?php if (empty($recentBookings)): ?>
            <div class="no-bookings">
                <p>No bookings yet. Start exploring events!</p>
            </div>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Booking ID</th>
                        <th>Event</th>
                        <th>Date </th>
                        <th>Tickets</th>
                        <th>Total Price</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentBookings as $booking): ?>
                        <tr>
                            <td style="font-weight: 600; color: #2c3e50;">
                                #<?php echo $booking['booking_id']; ?>
                            </td>
                            <td style="font-weight: 600; color: #2c3e50;">
                                <?php echo htmlspecialchars($booking['title']); ?>
                            </td>
                            <td>
                                <div style="color: #2c3e50; margin-bottom: 4px;">
                                    <?php echo date('M d, Y h:i A', strtotime($booking['event_date'])); ?>
                                </div>



                            </td>
                            <td style="text-align: center; font-weight: 600; color: #2c3e50;">
                                <?php echo $booking['ticket_quantity']; ?>
                            </td>
                            <td style="font-weight: 600; color: #2c3e50;">
                                Rs <?php echo number_format($booking['total_price'], 2); ?>
                            </td>
                            <td>
                                <?php echo getStatusBadge($booking['payment_status']); ?>
                            </td>
                            <td>
                                <button onclick="viewQR(<?php echo $booking['booking_id']; ?>)" class="btn btn-primary">
                                    View QR
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</main>

<script>
function logout() {
    if (confirm("Are you sure you want to logout?")) {
        window.location.href = "logout.php";
    }
}

function viewQR(bookingId) {
    window.location.href = "view-qr.php?booking_id=" + bookingId;
}
</script>

</body>
</html>