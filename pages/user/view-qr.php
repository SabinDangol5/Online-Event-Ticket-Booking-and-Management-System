<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}


require_once dirname(__DIR__, 2) . '/includes/db.php';

$userId = $_SESSION['user_id'];
$bookingId = isset($_GET['booking_id']) ? intval($_GET['booking_id']) : 0;



$query = "
    SELECT
        b.booking_id,
        b.ticket_quantity,
        b.total_price,
        b.payment_status,
        b.booking_date,
        e.title,
        e.description,
        e.date as event_date,
        e.venue,
        e.price,
        u.name as user_name,
        u.email as user_email
    FROM bookings b
    JOIN events e ON b.event_id = e.event_id
    JOIN users u ON b.user_id = u.user_id
    WHERE b.booking_id = $bookingId AND b.user_id = $userId
";

$result = mysqli_query($conn, $query);
$booking = mysqli_fetch_assoc($result);


if (!$booking) {
    header("Location: userDashboard.php");
    exit();
}


$queryTickets = "
    SELECT ticket_id, qr_token, qr_code_path
    FROM tickets
    WHERE booking_id = $bookingId
    ORDER BY ticket_id ASC
";
$resultTickets = mysqli_query($conn, $queryTickets);
$tickets = array();
while ($row = mysqli_fetch_assoc($resultTickets)) {
    $tickets[] = $row;
}

$userName = htmlspecialchars($_SESSION['name'], ENT_QUOTES, 'UTF-8');
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>View Tickets - Event Sphere</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
<link rel="stylesheet" href="assets/css/view-qr.css">



</head>
<body>

<div class="container">

    <div class="header">
        <h1><a href="homepage.php" aria-label="Event Sphere home" style="color: inherit; text-decoration: none;">🎟️ Event Sphere</a></h1>
        <a href="userDashboard.php" class="back-btn">← Back to Dashboard</a>
    </div>


    <div class="ticket-container">

        <div class="ticket-header">
            <h2><?php echo htmlspecialchars($booking['title']); ?></h2>
            <p>Booking ID: #<?php echo $booking['booking_id'] ?></p>
        </div>


        <div class="ticket-body">

            <div class="booking-summary">
                <div class="summary-grid">
                    <div class="summary-item">
                        <div class="summary-label">Ticket Holder</div>
                        <div class="summary-value"><?php echo htmlspecialchars($booking['user_name']); ?></div>
                    </div>
                    <div class="summary-item">
                        <div class="summary-label">Total Tickets</div>
                        <div class="summary-value"><?php echo $booking['ticket_quantity']; ?></div>
                    </div>
                    <div class="summary-item">
                        <div class="summary-label">Total Paid</div>
                        <div class="summary-value">Rs <?php echo number_format($booking['total_price'], 2); ?></div>
                    </div>
                    <div class="summary-item">
                        <div class="summary-label">Status</div>
                        <div>
                            <?php if ($booking['payment_status'] == 'success'): ?>
                                <span class="status-badge status-success">Confirmed</span>
                            <?php else: ?>
                                <span class="status-badge status-pending">Pending</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <div class="divider"></div>


            <div class="event-details">
    <h3></i> Event Details</h3>

    <div class="detail-item">
        <div class="detail-icon"><i class="fa-solid fa-location-dot"></i></div>
        <div class="detail-text">
            <div class="detail-label">Venue</div>
            <div class="detail-value"><?php echo htmlspecialchars($booking['venue']); ?></div>
        </div>
    </div>

    <div class="detail-item">
        <div class="detail-icon"><i class="fa-solid fa-calendar-check"></i></div>
        <div class="detail-text">
            <div class="detail-label">Date & Time</div>
            <div class="detail-value"><?php echo date('l, F d, Y - h:i A', strtotime($booking['event_date'])); ?></div>
        </div>
    </div>

    <div class="detail-item">
        <div class="detail-icon"><i class="fa-solid fa-money-bill-wave"></i></div>
        <div class="detail-text">
            <div class="detail-label">Price Per Ticket</div>
            <div class="detail-value">Rs <?php echo number_format($booking['price'], 2); ?></div>
        </div>
    </div>

    <?php if (!empty($booking['description'])): ?>
        <div class="detail-item">
            <div class="detail-icon"><i class="fa-solid fa-circle-info"></i></div>
            <div class="detail-text">
                <div class="detail-label">Event Description</div>
                <div class="detail-value" style="font-weight: normal; line-height: 1.6;">
                    <?php echo nl2br(htmlspecialchars($booking['description'])); ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

            <div class="divider"></div>


            <div class="tickets-section">
                <h3> Tickets (<?php echo count($tickets); ?>)</h3>

                <?php if (empty($tickets)): ?>
                    <div class="no-tickets">
                        <p><i class="fa-solid fa-circle-exclamation"></i> No tickets found for this booking.</p>
                    </div>
                <?php else: ?>
                    <div class="tickets-grid">
                        <?php
                        $index = 0;
                        foreach($tickets as $ticket):
                        ?>
                            <div class="ticket-card">
                                <div class="ticket-number">
                                    Ticket #<?php echo ($index + 1); ?>
                                </div>

                                <div class="qr-code-wrapper">
                                    <?php if (!empty($ticket['qr_code_path']) && file_exists(PROJECT_ROOT . '/' . ltrim($ticket['qr_code_path'], '/\\'))): ?>
                                        <img src="<?php echo htmlspecialchars($ticket['qr_code_path']); ?>" alt="QR Code <?php echo ($index + 1); ?>">
                                    <?php else: ?>
                                        <div style="width: 200px; height: 200px; display: flex; align-items: center; justify-content: center; background: #ecf0f1; border-radius: 5px;">
                                            <p style="color: #95a5a6; font-size: 0.9rem;">QR Not Available</p>
                                        </div>
                                    <?php endif; ?>
                                </div>





                                <?php if (!empty($ticket['qr_code_path']) && file_exists(PROJECT_ROOT . '/' . ltrim($ticket['qr_code_path'], '/\\'))): ?>
                                    <div class="ticket-actions">

                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php
                        $index++;
                        endforeach;
                        ?>
                    </div>
                <?php endif; ?>
            </div>


        </div>
    </div>
</div>

<script>


</script>

</body>
</html>