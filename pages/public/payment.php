<?php
session_start();
require_once dirname(__DIR__, 2) . '/includes/db.php';


if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}


if (!isset($_SESSION['booking_data'])) {
    header("Location: events.php");
    exit();
}

$booking_data = $_SESSION['booking_data'];
$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['name'];
$user_email = $_SESSION['email'];


$booking_code = 'BK' . time() . rand(1000, 9999);


$_SESSION['booking_code'] = $booking_code;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment | Event Sphere</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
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
            padding: 1rem 2rem;
            color: white;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            font-size: 1.5rem;
            font-weight: bold;
        }

        .container {
            max-width: 900px;
            margin: 2rem auto;
            padding: 0 2rem;
        }

        .payment-header {
            text-align: center;
            margin-bottom: 2rem;
        }

        .payment-header h1 {
            color: #2c3e50;
            margin-bottom: 0.5rem;
        }

        .payment-header p {
            color: #7f8c8d;
        }

        .payment-container {
            display: grid;
            grid-template-columns: 1fr 400px;
            gap: 2rem;
        }

        .booking-summary {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            box-shadow: 0 2px 20px rgba(0,0,0,0.1);
        }

        .booking-summary h2 {
            color: #2c3e50;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid #ecf0f1;
        }

        .event-preview {
            display: flex;
            gap: 1rem;
            margin-bottom: 1.5rem;
            padding-bottom: 1.5rem;
            border-bottom: 1px solid #ecf0f1;
        }

        .event-preview img {
            width: 120px;
            height: 120px;
            object-fit: cover;
            border-radius: 10px;
        }

        .event-info h3 {
            color: #2c3e50;
            margin-bottom: 0.5rem;
        }

        .event-info p {
            color: #7f8c8d;
            font-size: 0.9rem;
            margin: 0.3rem 0;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 1rem;
            color: #555;
        }

        .summary-row.total {
            border-top: 2px solid #ecf0f1;
            padding-top: 1rem;
            margin-top: 1rem;
            font-size: 1.3rem;
            font-weight: bold;
            color: #2c3e50;
        }

        .summary-row.total .amount {
            color: #27ae60;
        }

        .payment-card {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            box-shadow: 0 2px 20px rgba(0,0,0,0.1);
            height: fit-content;
            position: sticky;
            top: 2rem;
        }

        .payment-card h2 {
            color: #2c3e50;
            margin-bottom: 1.5rem;
        }

        .payment-methods {
            margin-bottom: 2rem;
        }

        .payment-method {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1rem;
            border: 2px solid #ecf0f1;
            border-radius: 10px;
            margin-bottom: 1rem;
            cursor: pointer;
            transition: all 0.3s;
        }

        .payment-method:hover {
            border-color: #3498db;
            background: #f8f9fa;
        }

        .payment-method.selected {
            border-color: #3498db;
            background: #e3f2fd;
        }

        .payment-method input[type="radio"] {
            width: 20px;
            height: 20px;
        }

        .payment-method img {
            width: 60px;
            height: auto;
        }

        .payment-method-info h4 {
            color: #2c3e50;
            margin-bottom: 0.3rem;
        }

        .payment-method-info p {
            color: #7f8c8d;
            font-size: 0.85rem;
        }

        .pay-btn {
            width: 100%;
            padding: 1rem;
            background: #5d2e8c;
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }

        .pay-btn:hover {
            background: #4a2470;
            transform: translateY(-2px);
        }

        .secure-badge {
            text-align: center;
            margin-top: 1rem;
            color: #27ae60;
            font-size: 0.9rem;
        }

        @media (max-width: 968px) {
            .payment-container {
                grid-template-columns: 1fr;
            }

            .payment-card {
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
        <div style="color: white;">Welcome, <?php echo htmlspecialchars($user_name); ?></div>
    </nav>

    <div class="container">
        <div class="payment-header">
            <h1>Complete Your Payment</h1>
            <p>Review your booking details and proceed to payment</p>
        </div>

        <div class="payment-container">


            <div class="booking-summary">
                <h2>Booking Summary</h2>

                <div class="event-preview">
                    <img src="<?php echo htmlspecialchars($booking_data['event_image']); ?>" alt="Event">
                    <div class="event-info">
                        <h3><?php echo htmlspecialchars($booking_data['event_title']); ?></h3>
                        <p><i class="fa-solid fa-calendar"></i> <?php echo date('F d, Y', strtotime($booking_data['event_date'])); ?></p>
                        <p><i class="fa-solid fa-location-dot"></i> <?php echo htmlspecialchars($booking_data['event_venue']); ?></p>
                    </div>
                </div>






                <div class="summary-row">
                    <span>Customer Name</span>
                    <strong><?php echo htmlspecialchars($user_name); ?></strong>
                </div>

                <div class="summary-row">
                    <span>Email</span>
                    <strong><?php echo htmlspecialchars($user_email); ?></strong>
                </div>

                <div class="summary-row">
                    <span>Price per Ticket</span>
                    <strong>RS.<?php echo number_format($booking_data['price_per_ticket'], 2); ?></strong>
                </div>

                <div class="summary-row">
                    <span>Number of Tickets</span>
                    <strong><?php echo $booking_data['quantity']; ?></strong>
                </div>

                <div class="summary-row total">
                    <span>Total Amount</span>
                    <span class="amount">RS.<?php echo number_format($booking_data['total_price'], 2); ?></span>
                </div>
            </div>


            <div class="payment-card">
                <h2>Payment Method</h2>

                <form action="process_payment.php" method="POST" id="paymentForm">

                    <input type="hidden" name="event_id" value="<?php echo $booking_data['event_id']; ?>">
                    <input type="hidden" name="quantity" value="<?php echo $booking_data['quantity']; ?>">
                    <input type="hidden" name="total_price" value="<?php echo $booking_data['total_price']; ?>">
                    <input type="hidden" name="booking_code" value="<?php echo $booking_code; ?>">

                    <div class="payment-methods">
                        <label class="payment-method selected">
                            <input type="radio" name="payment_method" value="khalti" checked>
                            <img src="./images/khalti-logo.svg" alt="Khalti">
                            <div class="payment-method-info">
                                <h4>Khalti</h4>

                            </div>
                        </label>


                    </div>

                    <button type="submit" class="pay-btn">
                        Pay RS.<?php echo number_format($booking_data['total_price'], 2); ?>
                    </button>


                </form>
            </div>

        </div>
    </div>

    <script>

        document.querySelectorAll('.payment-method').forEach(method => {
            method.addEventListener('click', function() {
                document.querySelectorAll('.payment-method').forEach(m => m.classList.remove('selected'));
                this.classList.add('selected');
                this.querySelector('input[type="radio"]').checked = true;
            });
        });
    </script>

</body>
</html>