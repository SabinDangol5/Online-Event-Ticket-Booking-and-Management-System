<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: admin_login.php");
    exit();
}
require_once dirname(__DIR__, 2) . '/includes/db.php';
$events = $conn->query("SELECT * FROM events ORDER BY event_id DESC");
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Events</title>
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
            margin-bottom: 5px;
            color: white;
            font-weight: 600;
        }

        .sidebar-header a {
            text-decoration: none;
        }

        .sidebar-header p {
            font-size: 14px;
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
            transition: all 0.3s;
            font-size: 15px;
        }

        .btn-primary {
            background: #3498db;
            color: white;
        }

        .btn-success {
            background: #27ae60;
            color: white;
        }

        .btn-danger {
            background: #e74c3c;
            color: white;
        }

        .btn-warning {
            background: #f39c12;
            color: white;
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
            font-size: 14px;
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

            .events-table {
                overflow-x: auto;
            }
        }
    </style>
</head>

<body>
    <?php $activeSidebar = 'manage_events'; include dirname(__DIR__, 2) . '/includes/admin-sidebar.php'; ?>

    <main class="main-content">
        <div class="page-header">
            <h2>Manage Events</h2>
            <p>View and manage all events</p>
        </div>

        <div class="section-header">
            <h3>All Events (<?php echo $events->num_rows; ?>)</h3>
            <a href="add_event.php" class="btn btn-success">+ Add New Event</a>
        </div>

        <div class="events-table">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Image</th>
                        <th>Title</th>
                        <th>Date & Time</th>
                        <th>Venue</th>
                        <th>Price</th>
                        <th>Tickets</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($event = $events->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $event['event_id']; ?></td>
                            <td><img src="<?php echo htmlspecialchars($event['image']); ?>" class="event-image"></td>
                            <td><?php echo htmlspecialchars($event['title']); ?></td>
                            <td><?php echo date('M d, Y h:i A', strtotime($event['date'])); ?></td>
                            <td><?php echo htmlspecialchars($event['venue']); ?></td>
                            <td>Rs. <?php echo number_format($event['price'], 2); ?></td>
                            <td><?php echo $event['available_tickets']; ?> / <?php echo $event['total_tickets']; ?></td>
                            <td>
                                <div class="actions">
                                    <a href="view_event.php?id=<?php echo $event['event_id']; ?>" class="btn btn-primary">View</a>
                                    <a href="edit_event.php?id=<?php echo $event['event_id']; ?>" class="btn btn-warning">Edit</a>
                                    <a href="delete_event.php?id=<?php echo $event['event_id']; ?>" class="btn btn-danger" onclick="return confirm('Delete?')">Delete</a>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </main>
</body>

</html>