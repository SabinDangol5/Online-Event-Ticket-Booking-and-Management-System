<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: admin_login.php");
    exit();
}

require_once dirname(__DIR__, 2) . '/includes/db.php';

if (!isset($_GET['id'])) {
    header("Location: manage_events.php");
    exit();
}

$id = intval($_GET['id']);

$sql = "SELECT * FROM events WHERE event_id = $id";
$result = mysqli_query($conn, $sql);
$event = mysqli_fetch_assoc($result);

if (!$event) {
    header("Location: manage_events.php");
    exit();
}


$sql = "SELECT
        COUNT(*) AS total_bookings,
        COALESCE(SUM(ticket_quantity), 0) AS tickets_sold,
        COALESCE(SUM(total_price), 0) AS revenue
        FROM bookings
        WHERE event_id = $id
        AND payment_status = 'success'";

$result = mysqli_query($conn, $sql);
$stats = mysqli_fetch_assoc($result);

$tickets_sold = $stats['tickets_sold'];
$percentage_sold = $event['total_tickets'] > 0
    ? ($tickets_sold / $event['total_tickets']) * 100
    : 0;


$sql = "SELECT b.*, u.name, u.email
        FROM bookings b
        JOIN users u ON b.user_id = u.user_id
        WHERE b.event_id = $id
        ORDER BY b.booking_date DESC
        LIMIT 10";

$bookings = mysqli_query($conn, $sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>View Event - <?php echo htmlspecialchars($event['title']); ?></title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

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

.sidebar-menu a:hover,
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
}

.main-content {
    margin-left: 250px;
    flex: 1;
    padding: 2rem;
}

.page-header {
    margin-bottom: 2rem;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.page-header h2 {
    color: #2c3e50;
    font-size: 1.8rem;
}

.btn {
    padding: 0.75rem 1.5rem;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    text-decoration: none;
    display: inline-block;
    transition: all 0.3s;
    font-size: 0.95rem;
}

.btn-primary {
    background: #3498db;
    color: white;
}

.btn-secondary {
    background: #7f8c8d;
    color: white;
}

.btn:hover {
    opacity: 0.9;
    transform: translateY(-2px);
}

.action-btns {
    display: flex;
    gap: 0.5rem;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 1.5rem;
    margin-bottom: 2rem;
}

.stat-card {
    background: white;
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    padding: 1.5rem;
    text-align: center;
}

.stat-card .icon {
    width: 60px;
    height: 60px;
    background: #000;
    color: white;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 24px;
    margin: 0 auto 1rem;
}

.stat-card .label {
    color: #7f8c8d;
    font-size: 0.9rem;
    margin-bottom: 0.5rem;
}

.stat-card .value {
    color: #2c3e50;
    font-size: 2rem;
    font-weight: bold;
}

.event-details,
.bookings-section {
    background: white;
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    padding: 2rem;
    margin-bottom: 2rem;
}

.event-header {
    display: grid;
    grid-template-columns: 300px 1fr;
    gap: 2rem;
}

.event-image {
    width: 100%;
    height: 300px;
    object-fit: cover;
    border-radius: 10px;
}

.event-info h1 {
    color: #2c3e50;
    margin-bottom: 1rem;
}

.event-description {
    color: #7f8c8d;
    line-height: 1.6;
}

.event-meta {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 1rem;
    margin-top: 1rem;
}

.meta-item {
    padding: 1rem;
    background: #f8f9fa;
    border-radius: 8px;
    display: flex;
    align-items: center;
    gap: 12px;
}

.meta-icon {
    width: 45px;
    height: 45px;
    background: #000;
    color: white;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
    flex-shrink: 0;
}

.meta-content {
    flex: 1;
}

.meta-item label {
    display: block;
    color: #7f8c8d;
    font-size: 0.85rem;
    margin-bottom: 0.25rem;
}

.meta-item span {
    display: block;
    color: #2c3e50;
    font-weight: 600;
    font-size: 1.1rem;
}

.bookings-section h3 {
    color: #2c3e50;
    margin-bottom: 1.5rem;
}

.table-container {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
}

table thead {
    background: #f8f9fa;
}

table th {
    padding: 1rem;
    text-align: left;
    color: #2c3e50;
    font-weight: 600;
}

table td {
    padding: 1rem;
    border-bottom: 1px solid #ecf0f1;
}

.status-badge {
    padding: 0.25rem 0.75rem;
    border-radius: 20px;
    font-size: 0.85rem;
    font-weight: 500;
}

.status-success {
    background: #d4edda;
    color: #155724;
}

.status-pending {
    background: #fff3cd;
    color: #856404;
}

.status-failed {
    background: #f8d7da;
    color: #721c24;
}

.no-bookings {
    text-align: center;
    padding: 2rem;
    color: #7f8c8d;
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

    .page-header {
        flex-direction: column;
        align-items: flex-start;
        gap: 1rem;
    }

    .event-header {
        grid-template-columns: 1fr;
    }

    .stats-grid {
        grid-template-columns: 1fr;
    }

    .event-meta {
        grid-template-columns: 1fr;
    }
}
</style>
</head>

<body>

<?php $activeSidebar = 'manage_events'; include dirname(__DIR__, 2) . '/includes/admin-sidebar.php'; ?>

<main class="main-content">

    <div class="page-header">
        <h2>Event Details</h2>

        <div class="action-btns">
            <a href="edit_event.php?id=<?php echo $event['event_id']; ?>" class="btn btn-primary">
                Edit Event
            </a>

            <a href="manage_events.php" class="btn btn-secondary">
                Back to List
            </a>
        </div>
    </div>

    <div class="stats-grid">

        <div class="stat-card">




            <div class="label">Total Bookings</div>

            <div class="value">
                <?php echo number_format($stats['total_bookings']); ?>
            </div>
        </div>

        <div class="stat-card">




            <div class="label">Tickets Sold</div>

            <div class="value">
                <?php echo number_format($tickets_sold); ?>
                /
                <?php echo number_format($event['total_tickets']); ?>
            </div>
        </div>

        <div class="stat-card">




            <div class="label">Revenue</div>

            <div class="value">
                Rs. <?php echo number_format($stats['revenue'], 2); ?>
            </div>
        </div>

    </div>

    <div class="event-details">

        <div class="event-header">

            <?php if (!empty($event['image'])): ?>

                <img
                    src="<?php echo htmlspecialchars($event['image']); ?>"
                    alt="Event Image"
                    class="event-image"
                >

            <?php else: ?>

                <div class="event-image" style="background:#ecf0f1;display:flex;align-items:center;justify-content:center;color:#7f8c8d;">
                    No Image
                </div>

            <?php endif; ?>

            <div class="event-info">

                <h1>
                    <?php echo htmlspecialchars($event['title']); ?>
                </h1>

                <p class="event-description">
                    <?php echo nl2br(htmlspecialchars($event['description'])); ?>
                </p>

                <div class="event-meta">

                    <div class="meta-item">
                        <div class="meta-icon">
                            <i class="fa-solid fa-calendar"></i>
                        </div>

                        <div class="meta-content">
                            <label>Date & Time</label>
                            <span>
                                <?php echo date('M d, Y - h:i A', strtotime($event['date'])); ?>
                            </span>
                        </div>
                    </div>

                    <div class="meta-item">
                        <div class="meta-icon">
                            <i class="fa-solid fa-location-dot"></i>
                        </div>

                        <div class="meta-content">
                            <label>Venue</label>
                            <span>
                                <?php echo htmlspecialchars($event['venue']); ?>
                            </span>
                        </div>
                    </div>

                    <div class="meta-item">
                        <div class="meta-icon">
                            <i class="fa-solid fa-tag"></i>
                        </div>

                        <div class="meta-content">
                            <label>Price</label>
                            <span>
                                Rs. <?php echo number_format($event['price'], 2); ?>
                            </span>
                        </div>
                    </div>

                    <div class="meta-item">
                        <div class="meta-icon">
                            <i class="fa-solid fa-ticket"></i>
                        </div>

                        <div class="meta-content">
                            <label>Available Tickets</label>
                            <span>
                                <?php echo number_format($event['available_tickets']); ?>
                            </span>
                        </div>
                    </div>

                </div>

            </div>

        </div>

    </div>

    <div class="bookings-section">

        <h3>Recent Bookings</h3>

        <div class="table-container">

            <?php if (mysqli_num_rows($bookings) > 0): ?>

                <table>

                    <thead>
                        <tr>
                            <th>Booking ID</th>
                            <th>User</th>
                            <th>Email</th>
                            <th>Tickets</th>
                            <th>Total Price</th>
                            <th>Payment Status</th>
                            <th>Booking Date</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php while ($booking = mysqli_fetch_assoc($bookings)): ?>

                        <tr>

                            <td>
                                #<?php echo $booking['booking_id']; ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($booking['name']); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($booking['email']); ?>
                            </td>

                            <td>
                                <?php echo $booking['ticket_quantity']; ?>
                            </td>

                            <td>
                                Rs. <?php echo number_format($booking['total_price'], 2); ?>
                            </td>

                            <td>

                                <?php
                                if ($booking['payment_status'] === 'success') {
                                    echo '<span class="status-badge status-success">Confirmed</span>';
                                } elseif ($booking['payment_status'] === 'pending') {
                                    echo '<span class="status-badge status-pending">Pending</span>';
                                } else {
                                    echo '<span class="status-badge status-failed">' .
                                        htmlspecialchars($booking['payment_status']) .
                                        '</span>';
                                }
                                ?>

                            </td>

                            <td>
                                <?php echo date('M d, Y h:i A', strtotime($booking['booking_date'])); ?>
                            </td>

                        </tr>

                    <?php endwhile; ?>

                    </tbody>

                </table>

            <?php else: ?>

                <div class="no-bookings">
                    No bookings found for this event.
                </div>

            <?php endif; ?>

        </div>

    </div>

</main>

</body>
</html>