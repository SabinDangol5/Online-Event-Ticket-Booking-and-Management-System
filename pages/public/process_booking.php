<?php
session_start();
require_once dirname(__DIR__, 2) . '/includes/db.php';


if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Only allow POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: events.php");
    exit();
}


$event_id = isset($_POST['event_id']) ? intval($_POST['event_id']) : 0;
$quantity = isset($_POST['quantity']) ? intval($_POST['quantity']) : 0;

$user_id = $_SESSION['user_id'];


if ($event_id <= 0) {
    $_SESSION['error'] = "Invalid event.";
    header("Location: events.php");
    exit();
}

// Maximum 6 tickets per booking
if ($quantity < 1 || $quantity > 6) {
    $_SESSION['error'] = "You can book a maximum of 6 tickets.";
    header("Location: event_details.php?id=" . $event_id);
    exit();
}


$query = "SELECT * FROM events WHERE event_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $event_id);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $_SESSION['error'] = "Event not found.";
    header("Location: events.php");
    exit();
}

$event = $result->fetch_assoc();


if ($event['available_tickets'] <= 0) {
    $_SESSION['error'] = "Sorry, this event is sold out.";
    header("Location: event_details.php?id=" . $event_id);
    exit();
}


if ($quantity > $event['available_tickets']) {
    $_SESSION['error'] =
        "Only " . $event['available_tickets'] . " tickets are available.";

    header("Location: event_details.php?id=" . $event_id);
    exit();
}


$event_price = floatval($event['price']);


$total_price = $event_price * $quantity;

// Store booking information in session
$_SESSION['booking_data'] = [
    'event_id' => $event_id,
    'event_title' => $event['title'],
    'event_image' => $event['image'],
    'event_date' => $event['date'],
    'event_venue' => $event['venue'],
    'quantity' => $quantity,
    'price_per_ticket' => $event_price,
    'total_price' => $total_price
];


header("Location: payment.php");
exit();
?>