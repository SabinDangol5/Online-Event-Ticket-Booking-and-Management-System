<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: admin_login.php");
    exit();
}

require_once dirname(__DIR__, 2) . '/includes/db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    $description = mysqli_real_escape_string($conn, $_POST['description']);
    $datetime = mysqli_real_escape_string($conn, $_POST['date'] . ' ' . $_POST['time']);
    $venue = mysqli_real_escape_string($conn, $_POST['venue']);
    $price = floatval($_POST['price']);
    $total_tickets = intval($_POST['total_tickets']);
    $category = mysqli_real_escape_string($conn, $_POST['category']);


    if ($price <= 0) {
        $error = "Price must be greater than 0.";
    } elseif ($total_tickets <= 0) {
        $error = "Total tickets must be greater than 0.";
    } else {

        $event_timestamp = strtotime($datetime);

        if ($event_timestamp <= time()) {
            $error = "Event date and time must be in the future!";
        } else {

            $image = '';

            if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
                $target_dir = PROJECT_ROOT . '/uploads/';

                if (!file_exists($target_dir)) {
                    mkdir($target_dir, 0777, true);
                }

                $image = 'uploads/' . time() . '_' . basename($_FILES["image"]["name"]);

                if (move_uploaded_file($_FILES["image"]["tmp_name"], PROJECT_ROOT . '/' . $image)) {
                    $image = mysqli_real_escape_string($conn, $image);
                } else {
                    $error = "Failed to upload event image.";
                }
            }

            if (empty($error)) {

                $sql = "INSERT INTO events
                        (title, description, date, venue, price, total_tickets, available_tickets, category, image)
                        VALUES
                        ('$title', '$description', '$datetime', '$venue', '$price', '$total_tickets', '$total_tickets', '$category', '$image')";

                $result = mysqli_query($conn, $sql);

                if ($result) {

                    header("Location: admin_dashboard.php");
                    exit();
                } else {
                    $error = "Error adding event: " . mysqli_error($conn);
                }
            }
        }
    }
}


$current_date = date('Y-m-d');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Event</title>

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


        .form-container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            padding: 24px;
            max-width: 650px;
        }

        .form-group {
            margin-bottom: 20px;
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
            min-height: 100px;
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

        .btn-success:hover {
            background: #219150;
        }


       .btn-cancel {
    background: #e74c3c;
    color: white;
}

.btn-cancel:hover {
    background: #c0392b;
}

        .form-actions {
            display: flex;
            gap: 16px;
            margin-top: 24px;
        }


        .alert {
            padding: 16px;
            border-radius: 5px;
            margin-bottom: 24px;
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

            .form-actions {
                flex-direction: column;
            }

            .btn {
                width: 100%;
                text-align: center;
            }
        }
    </style>
</head>

<body>


    <?php $activeSidebar = 'add_event'; include dirname(__DIR__, 2) . '/includes/admin-sidebar.php'; ?>


    <main class="main-content">

        <div class="page-header">
            <h2>Add New Event</h2>
            <p>Fill in the details to create a new event</p>
        </div>

        <?php if ($error): ?>
            <div class="alert">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <div class="form-container">

            <form method="POST" enctype="multipart/form-data" id="eventForm">


                <div class="form-group">
                    <label>Event Title</label>
                    <input type="text" name="title" required>
                </div>


                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" required></textarea>
                </div>


                <div class="form-group">
                    <label>Category</label>

                    <select name="category" required>
                        <option value="">Select Category</option>
                        <option value="Sport">Sport</option>
                        <option value="Music">Music</option>
                        <option value="Other">Other</option>
                    </select>
                </div>


                <div class="form-row">

                    <div class="form-group">
                        <label>Date</label>
                        <input
                            type="date"
                            name="date"
                            id="eventDate"
                            min="<?php echo $current_date; ?>"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label>Time</label>
                        <input
                            type="time"
                            name="time"
                            id="eventTime"
                            required
                        >
                    </div>

                </div>


                <div class="form-group">
                    <label>Venue</label>
                    <input type="text" name="venue" required>
                </div>


                <div class="form-row">

                    <div class="form-group">
                        <label>Price (Rs.)</label>
                        <input
                            type="number"
                            name="price"
                            step="0.01"
                            min="0.01"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label>Total Tickets</label>
                        <input
                            type="number"
                            name="total_tickets"
                            min="1"
                            step="1"
                            required
                        >
                    </div>

                </div>


                <div class="form-group">
                    <label>Event Image</label>
                    <input
                        type="file"
                        name="image"
                        accept="image/*"
                        required
                    >
                </div>


                <div class="form-actions">

                    <button type="submit" class="btn btn-success">
                        Create Event
                    </button>

                    <a href="admin_dashboard.php" class="btn btn-cancel">
                        Cancel
                    </a>

                </div>

            </form>

        </div>

    </main>

    <script>


        document.getElementById('eventForm').addEventListener('submit', function(e) {

            const date = document.getElementById('eventDate').value;
            const time = document.getElementById('eventTime').value;
            const price = parseFloat(
                document.querySelector('[name="price"]').value
            );
            const tickets = parseInt(
                document.querySelector('[name="total_tickets"]').value
            );

            if (price <= 0) {
                e.preventDefault();
                alert('Price must be greater than 0.');
                return;
            }

            if (tickets <= 0) {
                e.preventDefault();
                alert('Total tickets must be greater than 0.');
                return;
            }

            const eventDateTime = new Date(date + 'T' + time);

            if (eventDateTime <= new Date()) {
                e.preventDefault();
                alert('Event date and time must be in the future!');
            }

        });


        document.getElementById('eventDate').addEventListener('change', function() {

            const timeInput = document.getElementById('eventTime');
            const today = new Date().toISOString().split('T')[0];

            if (this.value === today) {

                const now = new Date();

                const time =
                    String(now.getHours()).padStart(2, '0') + ':' +
                    String(now.getMinutes()).padStart(2, '0');

                timeInput.min = time;

            } else {

                timeInput.removeAttribute('min');

            }

        });

    </script>

</body>
</html>