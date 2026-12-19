<?php
session_start();
require_once dirname(__DIR__, 2) . '/includes/db.php';


if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: events.php");
    exit();
}

$event_id = intval($_GET['id']);


$query = "SELECT * FROM events WHERE event_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $event_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header("Location: events.php");
    exit();
}

$event = $result->fetch_assoc();


$event_timestamp = strtotime($event['date']);
$current_timestamp = time();
$is_event_past = $event_timestamp < $current_timestamp;
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        <?php echo htmlspecialchars($event['title']); ?> | Event Sphere
    </title>

    <link rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f5f5;
        }


        .navbar {
            background: #2c3e50;
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        .logo {
            color: white;
            font-size: 24px;
            font-weight: bold;
        }

        .nav-links {
            display: flex;
            gap: 30px;
            list-style: none;
        }

        .nav-links a {
            color: white;
            text-decoration: none;
        }

        .nav-links a:hover {
            color: #3498db;
        }


        .container {
            max-width: 1000px;
            margin: 30px auto;
            padding: 0 30px;
            display: grid;
            grid-template-columns: 1fr 350px;
            gap: 25px;
        }


        .event-details {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 2px 20px rgba(0, 0, 0, 0.1);
        }

        .event-image {
            width: 100%;
            height: 400px;
            object-fit: cover;
        }

        .event-content {
            padding: 30px;
        }

        .event-title {
            font-size: 40px;
            color: #2c3e50;
            margin-bottom: 25px;
        }

        .event-info {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 25px;
            margin-bottom: 30px;
        }

        .info-item {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .info-icon {
            width: 50px;
            height: 50px;
            background: #000000;
            color: white;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
        }

        .info-text h4 {
            color: #7f8c8d;
            font-size: 14px;
            margin-bottom: 5px;
        }

        .info-text p {
            color: #2c3e50;
            font-weight: 600;
            font-size: 18px;
        }

        .about-section {
            margin-top: 30px;
            padding-top: 30px;
            border-top: 2px solid #ecf0f1;
        }

        .about-section h2 {
            color: #2c3e50;
            margin-bottom: 15px;
        }

        .about-section p {
            color: #555;
            line-height: 1.8;
            font-size: 17px;
        }


        .booking-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 2px 20px rgba(0, 0, 0, 0.1);
            position: sticky;
            top: 30px;
            height: fit-content;
        }

        .booking-card h3 {
            font-size: 24px;
            color: #2c3e50;
            margin-bottom: 25px;
        }

        .ticket-selector {
            margin-bottom: 25px;
        }

        .ticket-selector label {
            display: block;
            color: #7f8c8d;
            margin-bottom: 8px;
            font-weight: 500;
        }

        .ticket-selector select {
            width: 100%;
            padding: 12px;
            border: 2px solid #ddd;
            border-radius: 8px;
            font-size: 16px;
            cursor: pointer;
        }

        .price-details {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 25px;
        }

        .price-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
            color: #555;
        }

        .total-row {
            display: flex;
            justify-content: space-between;
            padding-top: 15px;
            border-top: 2px solid #ddd;
            font-size: 19px;
            font-weight: bold;
            color: #2c3e50;
        }

        .total-row .amount {
            color: #3498db;
            font-size: 24px;
        }

        .info-box {
            background: #e3f2fd;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 25px;
            font-weight: 500;
        }

        .info-box p {
            color: #1976d2;
            font-size: 14px;
            line-height: 1.5;
        }

        .proceed-btn {
            width: 100%;
            padding: 15px;
            background: #2c3e50;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 18px;
            font-weight: 600;
            cursor: pointer;
        }

        .proceed-btn:hover {
            background: #34495e;
        }

        .proceed-btn:disabled {
            background: #95a5a6;
            cursor: not-allowed;
        }

        .event-past-message {
            background: #f8d7da;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            color: #721c24;
            text-align: center;
        }

        .event-past-message p {
            margin: 0;
            font-weight: 500;
        }

        @media (max-width: 968px) {

            .container {
                grid-template-columns: 1fr;
            }

            .booking-card {
                position: static;
            }
        }
    </style>
</head>

<body>


    <nav class="navbar">

        <div class="logo">
            <a href="homepage.php" aria-label="Event Sphere home" style="color: inherit; text-decoration: none;">🎟️ Event Sphere</a>
        </div>

        <ul class="nav-links">

            <li>
                <a href="homepage.php">Home</a>
            </li>

            <li>
                <a href="events.php">Events</a>
            </li>

            <li>
                <a href="about.php">About</a>
            </li>

            <li>
                <a href="contact.php">Contact</a>
            </li>

            <?php if (isset($_SESSION['user_id'])): ?>

                <li>
                    <a href="userDashboard.php">Dashboard</a>
                </li>

                <li>
                    <a href="logout.php">Logout</a>
                </li>

            <?php else: ?>

                <li>
                    <a href="login.php">Login</a>
                </li>

                <li>
                    <a href="register.php">Register</a>
                </li>

            <?php endif; ?>

        </ul>

    </nav>



    <div class="container">


        <div class="event-details">

            <img
                src="<?php echo htmlspecialchars($event['image']); ?>"
                alt="<?php echo htmlspecialchars($event['title']); ?>"
                class="event-image"
            >

            <div class="event-content">

                <h1 class="event-title">
                    <?php echo htmlspecialchars($event['title']); ?>
                </h1>


                <div class="event-info">

                    <div class="info-item">

                        <div class="info-icon">
                            <i class="fa-solid fa-calendar"></i>
                        </div>

                        <div class="info-text">
                            <h4>Date & Time</h4>

                            <p>
                                <?php
                                echo date(
                                    'l, F d, Y',
                                    strtotime($event['date'])
                                );
                                ?>
                            </p>
                        </div>

                    </div>


                    <div class="info-item">

                        <div class="info-icon">
                            <i class="fa-solid fa-location-dot"></i>
                        </div>

                        <div class="info-text">

                            <h4>Venue</h4>

                            <p>
                                <?php
                                echo htmlspecialchars($event['venue']);
                                ?>
                            </p>

                        </div>

                    </div>


                    <div class="info-item">

                        <div class="info-icon">
                            <i class="fa-solid fa-ticket"></i>
                        </div>

                        <div class="info-text">

                            <h4>Available Tickets</h4>

                            <p>
                                <?php echo $event['available_tickets']; ?>
                                /
                                <?php echo $event['total_tickets']; ?>
                            </p>

                        </div>

                    </div>


                    <div class="info-item">

                        <div class="info-icon">
                            <i class="fa-solid fa-tag"></i>
                        </div>

                        <div class="info-text">

                            <h4>Ticket Price</h4>

                            <p>
                                RS.
                                <?php
                                echo number_format($event['price'], 0);
                                ?>
                            </p>

                        </div>

                    </div>

                </div>



                <div class="about-section">

                    <h2>About This Event</h2>

                    <p>
                        <?php
                        echo nl2br(
                            htmlspecialchars($event['description'])
                        );
                        ?>
                    </p>

                </div>

            </div>

        </div>



        <div class="booking-card">

            <h3>Book Your Tickets</h3>


            <?php if ($is_event_past): ?>

                <div class="event-past-message">

                    <p>
                        This event has already passed.
                        Booking is no longer available.
                    </p>

                </div>

                <button
                    type="button"
                    class="proceed-btn"
                    disabled
                >
                    Event Has Passed
                </button>


            <?php else: ?>


                <form
                    id="bookingForm"
                    method="POST"
                    action="process_booking.php"
                >

                    <input
                        type="hidden"
                        name="event_id"
                        value="<?php echo $event['event_id']; ?>"
                    >

                    <input
                        type="hidden"
                        name="event_price"
                        value="<?php echo $event['price']; ?>"
                    >

                    <input
                        type="hidden"
                        id="availableTickets"
                        value="<?php echo $event['available_tickets']; ?>"
                    >



                    <div class="ticket-selector">

                        <label>
                            Number of Tickets (Max 6)
                        </label>

                        <select
                            name="quantity"
                            id="ticketQuantity"
                            onchange="updateTotal()"
                        >

                            <option value="1">1</option>
                            <option value="2">2</option>
                            <option value="3">3</option>
                            <option value="4">4</option>
                            <option value="5">5</option>
                            <option value="6">6</option>

                        </select>

                    </div>



                    <div class="price-details">

                        <div class="price-row">

                            <span>
                                Price per ticket
                            </span>

                            <span>
                                RS.
                                <span id="pricePerTicket">
                                    <?php
                                    echo number_format(
                                        $event['price'],
                                        0
                                    );
                                    ?>
                                </span>
                            </span>

                        </div>


                        <div class="price-row">

                            <span>
                                Quantity
                            </span>

                            <span id="displayQuantity">
                                1
                            </span>

                        </div>


                        <div class="total-row">

                            <span>
                                Total
                            </span>

                            <span class="amount">

                                RS.

                                <span id="totalPrice">
                                    <?php
                                    echo number_format(
                                        $event['price'],
                                        0
                                    );
                                    ?>
                                </span>

                            </span>

                        </div>

                    </div>



                    <div class="info-box">

                        <p>
                            Maximum 6 tickets per booking.
                        </p>

                    </div>



                    <button
                        type="submit"
                        class="proceed-btn"
                    >
                        Proceed to Payment
                    </button>

                </form>

            <?php endif; ?>

        </div>

    </div>


    <script>

        const basePrice =
            <?php echo $event['price']; ?>;

        const availableTickets =
            parseInt(
                document.getElementById(
                    'availableTickets'
                )?.value || 0
            );

        const isEventPast =
            <?php echo $is_event_past ? 'true' : 'false'; ?>;


        function updateTotal() {

            const quantity =
                parseInt(
                    document.getElementById(
                        'ticketQuantity'
                    ).value
                );

            const total =
                basePrice * quantity;


            document.getElementById(
                'displayQuantity'
            ).textContent = quantity;


            document.getElementById(
                'totalPrice'
            ).textContent =
                total.toLocaleString();

        }



        document
            .getElementById('bookingForm')
            ?.addEventListener(
                'submit',
                function (e) {

                    e.preventDefault();



                    if (isEventPast) {

                        alert(
                            'This event has already passed. Booking is no longer available.'
                        );

                        return false;
                    }



                    const quantity =
                        parseInt(
                            document.getElementById(
                                'ticketQuantity'
                            ).value
                        );



                    if (quantity > 6) {

                        alert(
                            'Maximum 6 tickets are allowed per booking.'
                        );

                        return false;
                    }



                    if (quantity > availableTickets) {

                        alert(
                            'Sorry, only ' +
                            availableTickets +
                            ' ticket' +
                            (
                                availableTickets !== 1
                                    ? 's are'
                                    : ' is'
                            ) +
                            ' available. Please select ' +
                            availableTickets +
                            ' or fewer tickets.'
                        );

                        return false;
                    }



                    if (availableTickets === 0) {

                        alert(
                            'Sorry, this event is sold out. No tickets are currently available.'
                        );

                        return false;
                    }


                    <?php if (!isset($_SESSION['user_id'])): ?>


                        alert(
                            'Please login to book tickets'
                        );

                        window.location.href =
                            'login.php?redirect=event_details.php?id=<?php echo $event['event_id']; ?>';

                    <?php else: ?>


                        this.submit();

                    <?php endif; ?>

                }
            );

    </script>

</body>

</html>