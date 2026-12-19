<?php
session_start();
require_once dirname(__DIR__, 2) . '/includes/db.php';
require_once dirname(__DIR__, 2) . '/phpqrcode/qrlib.php';

$success = false;
$error = null;

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$pidx = isset($_GET['pidx']) ? $_GET['pidx'] : null;
$amount = isset($_GET['amount']) ? $_GET['amount'] : null;
$purchase_order_id = isset($_GET['purchase_order_id']) ? $_GET['purchase_order_id'] : null;

$khalti_secret_key = getenv('KHALTI_PRIVATE_KEY');
if ($khalti_secret_key === false || $khalti_secret_key === '') {
    http_response_code(500);
    exit('Khalti private key is not configured.');
}

$curl = curl_init();
curl_setopt_array($curl, [
    CURLOPT_URL => "https://a.khalti.com/api/v2/epayment/lookup/",
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CUSTOMREQUEST => "POST",
    CURLOPT_POSTFIELDS => json_encode(["pidx" => $pidx]),
    CURLOPT_HTTPHEADER => [
        "Authorization: Key " . $khalti_secret_key,
        "Content-Type: application/json"
    ],
    CURLOPT_SSL_VERIFYPEER => false
]);

$response = curl_exec($curl);
curl_close($curl);

$payment_info = json_decode($response, true);

if (isset($payment_info['status']) && $payment_info['status'] === 'Completed') {
    if (isset($_SESSION['pending_booking'])) {
        $booking = $_SESSION['pending_booking'];

        $insert_query = "INSERT INTO bookings (user_id, event_id, ticket_quantity, total_price, payment_status, booking_date)
                        VALUES (?, ?, ?, ?, 'success', NOW())";
        $stmt = $conn->prepare($insert_query);
        $stmt->bind_param(
            "iiid",
            $booking['user_id'],
            $booking['event_id'],
            $booking['quantity'],
            $booking['total_price']
        );

        if ($stmt->execute()) {

            $booking_id = $stmt->insert_id;

            $booking['booking_id'] = $booking_id;

            $qrDir = 'uploads/qr/';
            $qrFilesystemDir = PROJECT_ROOT . '/' . $qrDir;
            if (!is_dir($qrFilesystemDir)) mkdir($qrFilesystemDir, 0777, true);

            $ticketList = [];
            for ($i = 1; $i <= $booking['quantity']; $i++) {
                $ticketToken = bin2hex(random_bytes(16));
                $qrFileName = 'ticket_' . $booking_id . '_' . $i . '.png';
                $qrFilePath = $qrDir . $qrFileName;

                // Store a web-relative path while writing the QR file to its absolute filesystem path.
                QRcode::png($ticketToken, PROJECT_ROOT . '/' . $qrFilePath, QR_ECLEVEL_L, 10);

                $stmtTicket = $conn->prepare("
                    INSERT INTO tickets (booking_id, qr_token, qr_code_path)
                    VALUES (?, ?, ?)
                ");
                $stmtTicket->bind_param("iss", $booking_id, $ticketToken, $qrFilePath);
                $stmtTicket->execute();
            }

            $booking['tickets'] = $ticketList;

            $update_query = "UPDATE events SET available_tickets = available_tickets - ? WHERE event_id = ?";
            $update_stmt = $conn->prepare($update_query);
            $update_stmt->bind_param("ii", $booking['quantity'], $booking['event_id']);
            $update_stmt->execute();

            unset($_SESSION['booking_data']);
            unset($_SESSION['pending_booking']);
            unset($_SESSION['booking_code']);
            unset($_SESSION['pidx']);

            $success = true;

        } else {
            $success = false;
            $error = "Database error: " . $conn->error;
        }
    } else {
        $success = false;
        $error = "No pending booking found. Session may have expired.";
    }
} else {
    $success = false;
    $error = isset($payment_info['status'])
        ? "Payment status: " . $payment_info['status']
        : "Unable to verify payment. Please contact support.";
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment <?php echo $success ? 'Success' : 'Failed'; ?> | Event Sphere</title>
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
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            padding: 2rem;
        }

        .success-container {
            background: white;
            border-radius: 20px;
            padding: 3rem;
            max-width: 600px;
            text-align: center;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
        }

        .success-icon {
            width: 100px;
            height: 100px;
            background: #27ae60;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 2rem;
            animation: scaleIn 0.5s ease;
        }

        .success-icon i {
            color: white;
            font-size: 3rem;
        }

        .error-icon {
            background: #e74c3c;
        }

        h1 {
            color: #2c3e50;
            margin-bottom: 1rem;
            font-size: 2rem;
        }

        .success-message {
            color: #27ae60;
            font-size: 1.2rem;
            margin-bottom: 2rem;
        }

        .error-message {
            color: #e74c3c;
            font-size: 1.2rem;
            margin-bottom: 2rem;
        }

        .booking-details {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            text-align: left;
        }

        .detail-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.8rem;
            color: #555;
        }

        .detail-row strong {
            color: #2c3e50;
        }

        .buttons {
            display: flex;
            gap: 1rem;
            justify-content: center;
        }

        .btn {
            padding: 0.9rem 2rem;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s;
        }

        .btn-primary {
            background: #3498db;
            color: white;
        }

        .btn-primary:hover {
            background: #2980b9;
        }

        .btn-secondary {
            background: #ecf0f1;
            color: #2c3e50;
        }

        .btn-secondary:hover {
            background: #bdc3c7;
        }

        @keyframes scaleIn {
            from {
                transform: scale(0);
            }
            to {
                transform: scale(1);
            }
        }
    </style>
</head>
<body>

    <div class="success-container">
        <?php if ($success): ?>
            <div class="success-icon">
                <i class="fa-solid fa-check"></i>
            </div>

            <h1>Payment Successful!</h1>
            <p class="success-message">
                Your booking has been confirmed.
            </p>

            <div class="booking-details">
                <div class="detail-row">
                    <span>Booking ID:</span>
                    <strong>#<?php echo str_pad($booking['booking_id'], 6, '0', STR_PAD_LEFT); ?></strong>
                </div>
                <?php if (isset($booking['event_title'])): ?>
                <div class="detail-row">
                    <span>Event:</span>
                    <strong><?php echo htmlspecialchars($booking['event_title']); ?></strong>
                </div>
                <?php endif; ?>
                <div class="detail-row">
                    <span>Tickets:</span>
                    <strong><?php echo $booking['quantity']; ?></strong>
                </div>
                <div class="detail-row">
                    <span>Total Paid:</span>
                    <strong>RS.<?php echo number_format($booking['total_price'], 2); ?></strong>
                </div>
            </div>

            <div class="buttons">
                <a href="userDashboard.php" class="btn btn-primary">
                     View My Tickets
                </a>
                <a href="events.php" class="btn btn-secondary">
                    Browse More Events
                </a>
            </div>
        <?php else: ?>
            <div class="success-icon error-icon">
                <i class="fa-solid fa-xmark"></i>
            </div>

            <h1>Payment Failed</h1>
            <p class="error-message">
                <?php echo isset($error) ? htmlspecialchars($error) : 'Something went wrong with your payment.'; ?>
            </p>

            <div class="buttons">
                <a href="payment.php" class="btn btn-primary">Try Again</a>
                <a href="events.php" class="btn btn-secondary">Back to Events</a>
            </div>
        <?php endif; ?>
    </div>

</body>
</html>