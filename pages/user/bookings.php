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
$userId = $_SESSION['user_id'];


$query = "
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
    WHERE b.user_id = $userId
    ORDER BY b.booking_date DESC
";


$result = mysqli_query($conn, $query);
$bookings = array();
while ($row = mysqli_fetch_assoc($result)) {
    $bookings[] = $row;
}


$totalBookings = count($bookings);
$confirmedBookings = 0;
$pendingBookings = 0;
$totalSpent = 0;

foreach ($bookings as $booking) {
    if ($booking['payment_status'] === 'success') {
        $confirmedBookings++;
        $totalSpent += $booking['total_price'];
    }
    if ($booking['payment_status'] === 'pending') {
        $pendingBookings++;
    }
}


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
<title>My Bookings - Event Sphere</title>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    background: #f5f5f5;
    display: flex;
    min-height: 100vh;
}


.sidebar {
    width: 250px;
    background: #2c3e50;
    color: white;
    padding: 2rem 0;
    position: fixed;
    height: 100vh;
    overflow-y: auto;
}

.sidebar-header {
    padding: 0 1.5rem;
    margin-bottom: 2rem;
}

.sidebar-header h1 {
    font-size: 1.3rem;
    margin-bottom: 0.5rem;
}

.sidebar-header p {
    font-size: 0.85rem;
    color: #bdc3c7;
}

.logo {
    color: white;
    text-decoration: none;
    display: block;
}

.sidebar-menu {
    list-style: none;
}

.sidebar-menu li {
    margin-bottom: 0.5rem;
}

.sidebar-menu a {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    padding: 1rem 1.5rem;
    color: white;
    text-decoration: none;
    transition: all 0.3s;
    border-left: 4px solid transparent;
}

.sidebar-menu a:hover {
    background: #34495e;
    border-left-color: #3498db;
}

.sidebar-menu a.active {
    background: #34495e;
    border-left-color: #3498db;
}

.logout-btn {
    margin-top: 2rem;
    padding: 0 1.5rem;
}

.logout-btn a {
    display: block;
    padding: 0.75rem 1rem;
    background: #e74c3c;
    color: white;
    text-decoration: none;
    text-align: center;
    border-radius: 5px;
    transition: background 0.3s;
    cursor: pointer;
}

.logout-btn a:hover {
    background: #c0392b;
}


.main-content {
    margin-left: 250px;
    flex: 1;
    padding: 2rem;
}


.page-header {
    margin-bottom: 2rem;
}

.page-header h2 {
    color: #2c3e50;
    font-size: 1.8rem;
    margin-bottom: 0.5rem;
}

.page-header p {
    color: #7f8c8d;
}


.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 1.5rem;
    margin-bottom: 2rem;
}

.stat-card {
    background: white;
    padding: 1.5rem;
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    text-align: center;
}

.stat-card h3 {
    color: #7f8c8d;
    font-size: 0.9rem;
    margin-bottom: 0.5rem;
}

.stat-card p {
    font-size: 2rem;
    font-weight: bold;
    color: #2c3e50;
}


.section-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1.5rem;
}

.section-header h3 {
    color: #2c3e50;
}

.bookings-table {
    background: white;
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    overflow: hidden;
}

table {
    width: 100%;
    border-collapse: collapse;
}

thead {
    background: #34495e;
    color: white;
}

th,
td {
    padding: 1rem;
    text-align: left;
}

tbody tr {
    border-bottom: 1px solid #ecf0f1;
}

tbody tr:hover {
    background: #f8f9fa;
}

.btn {
    padding: 0.5rem 1rem;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    text-decoration: none;
    display: inline-block;
    transition: all 0.3s;
    font-size: 0.85rem;
}

.btn-primary {
    background: #3498db;
    color: white;
}

.btn-primary:hover {
    background: #2980b9;
}

.btn-disabled {
    background: #95a5a6;
    color: white;
    cursor: not-allowed;
}

.no-bookings {
    text-align: center;
    padding: 3rem 2rem;
    color: #7f8c8d;
}

.no-bookings-icon {
    font-size: 3rem;
    margin-bottom: 1rem;
}


@media (max-width: 768px) {
    .sidebar {
        width: 100%;
        height: auto;
        position: relative;
    }

    .main-content {
        margin-left: 0;
        width: 100%;
    }

    .stats-grid {
        grid-template-columns: 1fr;
    }

    table {
        font-size: 0.85rem;
    }

    th, td {
        padding: 0.75rem 0.5rem;
    }
}
</style>

</head>
<body>

<?php $activeSidebar = 'bookings'; include dirname(__DIR__, 2) . '/includes/user-sidebar.php'; ?>

<main class="main-content">
    <div class="page-header">
        <h2>My Bookings </h2>
        <p>View all your event bookings</p>
    </div>

























    <div class="section-header">
        <h3>All Bookings</h3>
    </div>

    <div class="bookings-table">
        <?php if (empty($bookings)): ?>
            <div class="no-bookings">

                <p>No bookings yet. Start exploring events!</p>
            </div>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Booking ID</th>
                        <th>Event</th>
                        <th>Date</th>
                        <th>Tickets</th>
                        <th>Total Price</th>
                        <th>Status</th>
                        <th>Booked On</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($bookings as $booking): ?>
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
                                <div style="color: #7f8c8d; font-size: 0.85rem;">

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
                            <td style="color: #7f8c8d; font-size: 0.9rem;">
                                <?php echo date('M d, Y', strtotime($booking['booking_date'])); ?>
                            </td>
                            <td>
                                <?php if ($booking['payment_status'] === 'success'): ?>
                                    <button onclick="viewQR(<?php echo $booking['booking_id']; ?>)" class="btn btn-primary">
                                        View Tickets
                                    </button>
                                <?php else: ?>
                                    <button class="btn btn-disabled" disabled>
                                        Unavailable
                                    </button>
                                <?php endif; ?>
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