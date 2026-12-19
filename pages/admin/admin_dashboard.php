<?php
session_start();


if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: admin_login.php");
    exit();
}


require_once dirname(__DIR__, 2) . '/includes/db.php';


$stats = array();
$stats['total_events'] = 0;
$stats['total_users'] = 0;
$stats['total_bookings'] = 0;
$stats['total_revenue'] = 0;


$events_query = "SELECT COUNT(*) as count FROM events";
$events_result = mysqli_query($conn, $events_query);
if ($events_result) {
    $events_row = mysqli_fetch_assoc($events_result);
    $stats['total_events'] = $events_row['count'];
}


$users_query = "SELECT COUNT(*) as count FROM users WHERE role='user'";
$users_result = mysqli_query($conn, $users_query);
if ($users_result) {
    $users_row = mysqli_fetch_assoc($users_result);
    $stats['total_users'] = $users_row['count'];
}


$bookings_query = "SELECT COUNT(*) as count FROM bookings";
$bookings_result = mysqli_query($conn, $bookings_query);
if ($bookings_result) {
    $bookings_row = mysqli_fetch_assoc($bookings_result);
    $stats['total_bookings'] = $bookings_row['count'];
}


$revenue_query = "SELECT SUM(total_price) as revenue FROM bookings";
$revenue_result = mysqli_query($conn, $revenue_query);
if ($revenue_result) {
    $revenue_row = mysqli_fetch_assoc($revenue_result);
    $stats['total_revenue'] = $revenue_row['revenue'] ? $revenue_row['revenue'] : 0;
}


$recent_events_query = "SELECT * FROM events ORDER BY created_at DESC LIMIT 5";
$events = mysqli_query($conn, $recent_events_query);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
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
            padding: 32px 0;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
        }

        .sidebar-header {
            padding: 0 24px;
            margin-bottom: 32px;
        }

        .sidebar-header h1 {
            font-size: 20px;
            margin-bottom: 4px;
            color: white;
            font-weight: 600;
        }

        .sidebar-header a {
            text-decoration: none;
        }

        .sidebar-header p {
            font-size: 13px;
            color: #bdc3c7;
        }

        .sidebar-menu {
            list-style: none;
        }

        .sidebar-menu li {
            margin-bottom: 8px;
        }

        .sidebar-menu a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 16px 24px;
            color: white;
            text-decoration: none;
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
            margin-top: 32px;
            padding: 0 24px;
        }

        .logout-btn a {
            display: block;
            padding: 12px 16px;
            background: #e74c3c;
            color: white;
            text-decoration: none;
            text-align: center;
            border-radius: 5px;
        }

        .logout-btn a:hover {
            background: #c0392b;
        }

        .main-content {
            margin-left: 250px;
            flex: 1;
            padding: 32px;
        }

        .page-header {
            margin-bottom: 32px;
        }

        .page-header h2 {
            color: #2c3e50;
            font-size: 28px;
            margin-bottom: 8px;
        }

        .page-header p {
            color: #7f8c8d;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 24px;
            margin-bottom: 32px;
        }

        .stat-card {
            background: white;
            padding: 24px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            text-align: center;
        }

        .stat-card h3 {
            color: #7f8c8d;
            font-size: 14px;
            margin-bottom: 8px;
        }

        .stat-card p {
            font-size: 32px;
            font-weight: bold;
            color: #2c3e50;
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
        }

        .section-header h3 {
            color: #2c3e50;
        }

        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            font-size: 15px;
        }

        .btn-primary {
            background: #3498db;
            color: white;
        }

        .btn-primary:hover {
            background: #2980b9;
        }

        .btn-success {
            background: #27ae60;
            color: white;
        }

        .btn-success:hover {
            background: #229954;
        }

        .btn-danger {
            background: #e74c3c;
            color: white;
        }

        .btn-danger:hover {
            background: #c0392b;
        }

        .btn-warning {
            background: #f39c12;
            color: white;
        }

        .btn-warning:hover {
            background: #e67e22;
        }

        .events-table {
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
            padding: 16px;
            text-align: left;
        }

        tbody tr {
            border-bottom: 1px solid #ecf0f1;
        }

        tbody tr:hover {
            background: #f8f9fa;
        }

        .event-image {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 5px;
        }

        .actions {
            display: flex;
            gap: 8px;
        }

        .actions .btn {
            padding: 8px 16px;
            font-size: 13px;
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
        }
    </style>
</head>

<body>
    <?php $activeSidebar = 'dashboard'; include dirname(__DIR__, 2) . '/includes/admin-sidebar.php'; ?>

    <main class="main-content">
        <div class="page-header">
            <h2>Dashboard Overview</h2>
            <p>Welcome back! </p>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <h3>Total Events</h3>
                <p><?php echo $stats['total_events']; ?></p>
            </div>
            <div class="stat-card">
                <h3>Total Users</h3>
                <p><?php echo $stats['total_users']; ?></p>
            </div>
            <div class="stat-card">
                <h3>Total Bookings</h3>
                <p><?php echo $stats['total_bookings']; ?></p>
            </div>
            <div class="stat-card">
                <h3>Total Revenue</h3>
                <p>Rs. <?php echo number_format($stats['total_revenue'], 2); ?></p>
            </div>
        </div>

        <div class="section-header">
            <h3>Recent Events</h3>
            <a href="add_event.php" class="btn btn-success">+ Add New Event</a>
        </div>

        <div class="events-table">
            <table>
                <thead>
                    <tr>
                        <th>Image</th>
                        <th>Title</th>
                        <th>Date & Time</th>
                        <th>Venue</th>
                        <th>Price</th>
                        <th>Available</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    if ($events && mysqli_num_rows($events) > 0) {
                        while ($event = mysqli_fetch_assoc($events)) {
                    ?>
                        <tr>
                            <td><img src="<?php echo htmlspecialchars($event['image']); ?>" class="event-image" alt="Event"></td>
                            <td><?php echo htmlspecialchars($event['title']); ?></td>
                            <td><?php echo date('M d, Y h:i A', strtotime($event['date'])); ?></td>
                            <td><?php echo htmlspecialchars($event['venue']); ?></td>
                            <td>Rs. <?php echo number_format($event['price'], 2); ?></td>
                            <td><?php echo $event['available_tickets']; ?> / <?php echo $event['total_tickets']; ?></td>
                            <td>
                                <div class="actions">
                                    <a href="view_event.php?id=<?php echo $event['event_id']; ?>" class="btn btn-primary">View</a>
                                    <a href="edit_event.php?id=<?php echo $event['event_id']; ?>" class="btn btn-warning">Edit</a>
                                    <a href="delete_event.php?id=<?php echo $event['event_id']; ?>" class="btn btn-danger" onclick="return confirm('Delete this event?')">Delete</a>
                                </div>
                            </td>
                        </tr>
                    <?php
                        }
                    } else {
                        echo "<tr><td colspan='7' style='text-align: center; padding: 32px;'>No events found</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </main>
</body>

</html>