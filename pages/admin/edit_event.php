<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: admin_login.php");
    exit();
}

require_once dirname(__DIR__, 2) . '/includes/db.php';

$error = '';
$event = null;


if (!isset($_GET['id'])) {
    header("Location: manage_events.php");
    exit();
}

$event_id = mysqli_real_escape_string($conn, $_GET['id']);


$sql = "SELECT * FROM events WHERE event_id = '$event_id'";
$result = mysqli_query($conn, $sql);
$event = mysqli_fetch_assoc($result);

if (!$event) {
    header("Location: manage_events.php");
    exit();
}


if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    $description = mysqli_real_escape_string($conn, $_POST['description']);
    $datetime = mysqli_real_escape_string($conn, $_POST['date'] . ' ' . $_POST['time']);
    $venue = mysqli_real_escape_string($conn, $_POST['venue']);
    $price = floatval($_POST['price']);
    $total_tickets = intval($_POST['total_tickets']);
    $category = mysqli_real_escape_string($conn, $_POST['category']);


    if ($price < 1) {
        $error = "Price must be at least Rs. 1!";
    } elseif ($total_tickets < 1) {
        $error = "Total tickets must be at least 1!";
    }


    $event_timestamp = strtotime($datetime);

    if (!$error && $event_timestamp <= time()) {
        $error = "Event date and time must be in the future!";
    }

    if (!$error) {

        $booked_tickets = $event['total_tickets'] - $event['available_tickets'];


        if ($total_tickets < $booked_tickets) {
            $error = "Total tickets cannot be less than already booked tickets (" . $booked_tickets . " tickets already booked)!";
        } else {

            $old_total_tickets = $event['total_tickets'];
            $ticket_difference = $total_tickets - $old_total_tickets;


            $new_available_tickets = $event['available_tickets'] + $ticket_difference;

            if ($new_available_tickets < 0) {
                $new_available_tickets = 0;
            }


            $image = $event['image'];

            if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
                $target_dir = PROJECT_ROOT . '/uploads/';

                if (!file_exists($target_dir)) {
                    mkdir($target_dir, 0777, true);
                }

                $image = 'uploads/' . time() . '_' . basename($_FILES["image"]["name"]);

                if (move_uploaded_file($_FILES["image"]["tmp_name"], PROJECT_ROOT . '/' . $image)) {

                    $old_image_path = PROJECT_ROOT . '/' . ltrim($event['image'], '/\\');
                    if (!empty($event['image']) && file_exists($old_image_path)) {
                        unlink($old_image_path);
                    }
                } else {
                    $error = "Failed to upload event image.";
                }
            }

            if (!$error) {
                $image = mysqli_real_escape_string($conn, $image);


                $sql = "UPDATE events SET
                        title='$title',
                        description='$description',
                        date='$datetime',
                        venue='$venue',
                        price='$price',
                        total_tickets='$total_tickets',
                        available_tickets='$new_available_tickets',
                        category='$category',
                        image='$image'
                        WHERE event_id='$event_id'";

                $update_result = mysqli_query($conn, $sql);

                if ($update_result) {

                    header("Location: admin_dashboard.php");
                    exit();
                } else {
                    $error = "Error updating event: " . mysqli_error($conn);
                }
            }
        }
    }
}


$event_date = date('Y-m-d', strtotime($event['date']));
$event_time = date('H:i', strtotime($event['date']));


$current_date = date('Y-m-d');

$booked_tickets = $event['total_tickets'] - $event['available_tickets'];
$min_tickets = max(1, $booked_tickets);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Event</title>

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

        .sidebar-menu a:hover,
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

        .form-container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            padding: 32px;
            max-width: 800px;
        }

        .form-group {
            margin-bottom: 24px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #2c3e50;
            font-weight: 500;
        }

        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 16px;
        }

        .form-group textarea {
            resize: vertical;
            min-height: 120px;
            font-family: inherit;
        }

        .form-group select {
            cursor: pointer;
            background-color: white;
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

        .btn-success {
            background: #27ae60;
            color: white;
        }

        .btn-danger {
            background: #e74c3c;
            color: white;
        }

        .form-actions {
            display: flex;
            gap: 16px;
            margin-top: 32px;
        }

        .alert {
            padding: 16px;
            border-radius: 5px;
            margin-bottom: 24px;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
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

            .form-row {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>
    <?php $activeSidebar = 'manage_events'; include dirname(__DIR__, 2) . '/includes/admin-sidebar.php'; ?>

    <main class="main-content">
        <div class="page-header">
            <h2>Edit Event</h2>
            <p>Update event details</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-error">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <div class="form-container">
            <form method="POST" enctype="multipart/form-data" id="eventForm">

                <div class="form-group">
                    <label>Event Title *</label>
                    <input type="text" name="title"
                           value="<?php echo htmlspecialchars($event['title']); ?>" required>
                </div>

                <div class="form-group">
                    <label>Description *</label>
                    <textarea name="description" required><?php echo htmlspecialchars($event['description']); ?></textarea>
                </div>

                <div class="form-group">
                    <label>Category *</label>
                    <select name="category" required>
                        <option value="">Select Category</option>
                        <option value="Sport" <?php echo ($event['category'] === 'Sport') ? 'selected' : ''; ?>>Sport</option>
                        <option value="Music" <?php echo ($event['category'] === 'Music') ? 'selected' : ''; ?>>Music</option>
                        <option value="Other" <?php echo ($event['category'] === 'Other') ? 'selected' : ''; ?>>Other</option>
                    </select>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Date *</label>
                        <input type="date" name="date" id="eventDate"
                               value="<?php echo $event_date; ?>"
                               min="<?php echo $current_date; ?>" required>
                    </div>

                    <div class="form-group">
                        <label>Time *</label>
                        <input type="time" name="time" id="eventTime"
                               value="<?php echo $event_time; ?>" required>
                    </div>
                </div>

                <div class="form-group">
                    <label>Venue *</label>
                    <input type="text" name="venue"
                           value="<?php echo htmlspecialchars($event['venue']); ?>" required>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Price (Rs.) *</label>
                        <input type="number" name="price"
                               step="0.01" min="1"
                               value="<?php echo $event['price']; ?>" required>
                    </div>

                    <div class="form-group">
                        <label>Total Tickets *</label>
                        <input type="number" name="total_tickets"
                               id="totalTickets"
                               value="<?php echo $event['total_tickets']; ?>"
                               min="<?php echo $min_tickets; ?>"
                               required>
                    </div>
                </div>

                <div class="form-group">
                    <label>Event Image (Leave empty to keep current)</label>
                    <input type="file" name="image" accept="image/*">
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-success">Update Event</button>
                    <a href="manage_events.php" class="btn btn-danger">Cancel</a>
                </div>

            </form>
        </div>
    </main>

    <script>
        const bookedTickets = <?php echo $booked_tickets; ?>;
        const minTickets = <?php echo $min_tickets; ?>;


        document.getElementById('eventForm').addEventListener('submit', function(e) {
            const dateInput = document.getElementById('eventDate').value;
            const timeInput = document.getElementById('eventTime').value;
            const totalTickets = parseInt(document.getElementById('totalTickets').value);
            const price = parseFloat(document.querySelector('input[name="price"]').value);

            if (price < 1) {
                e.preventDefault();
                alert('Price must be at least Rs. 1!');
                return false;
            }

            if (totalTickets < 1) {
                e.preventDefault();
                alert('Total tickets must be at least 1!');
                return false;
            }

            if (totalTickets < minTickets) {
                e.preventDefault();
                alert('Total tickets cannot be less than ' + minTickets +
                      ' (already booked: ' + bookedTickets + ' tickets)!');
                return false;
            }

            const eventDateTime = new Date(dateInput + 'T' + timeInput);

            if (eventDateTime <= new Date()) {
                e.preventDefault();
                alert('Event date and time must be in the future!');
                return false;
            }
        });


        document.getElementById('eventDate').addEventListener('change', function() {
            const selectedDate = this.value;
            const today = new Date().toISOString().split('T')[0];
            const timeInput = document.getElementById('eventTime');

            if (selectedDate === today) {
                const now = new Date();
                const currentTime =
                    now.getHours().toString().padStart(2, '0') + ':' +
                    now.getMinutes().toString().padStart(2, '0');

                timeInput.setAttribute('min', currentTime);
            } else {
                timeInput.removeAttribute('min');
            }
        });
    </script>
</body>
</html>