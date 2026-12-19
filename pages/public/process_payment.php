<?php
session_start();
$conn = require_once dirname(__DIR__, 2) . '/includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: events.php");
    exit();
}

$event_id = intval($_POST['event_id']);
$quantity = intval($_POST['quantity']);
$total_price = floatval($_POST['total_price']);
$booking_code = $_POST['booking_code'];
$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['name'];
$user_email = $_SESSION['email'];


$query = "SELECT * FROM events WHERE event_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $event_id);
$stmt->execute();
$result = $stmt->get_result();
$event = $result->fetch_assoc();

if (!$event) {
    die("Event not found");
}


$amount_in_paisa = intval($total_price * 100);


$khalti_secret_key = getenv('KHALTI_PRIVATE_KEY');
if ($khalti_secret_key === false || $khalti_secret_key === '') {
    http_response_code(500);
    exit('Khalti private key is not configured.');
}
$website_url = "http://localhost/event/";
$return_url = "http://localhost/event/payment_success.php";


$post_data = [
    "return_url" => $return_url,
    "website_url" => $website_url,
    "amount" => $amount_in_paisa,
    "purchase_order_id" => $booking_code,
    "purchase_order_name" => $event['title'],
    "customer_info" => [
        "name" => $user_name,
        "email" => $user_email,
        "phone" => "9800000000"
    ]
];

$_SESSION['pending_booking'] = [
    'event_id' => $event_id,
    'user_id' => $user_id,
    'quantity' => $quantity,
    'total_price' => $total_price,
    'booking_code' => $booking_code,
    'event_title' => $event['title']
];


$curl = curl_init();

curl_setopt_array($curl, [
    CURLOPT_URL => "https://a.khalti.com/api/v2/epayment/initiate/",
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CUSTOMREQUEST => "POST",
    CURLOPT_POSTFIELDS => json_encode($post_data),
    CURLOPT_HTTPHEADER => [
        "Authorization: Key " . $khalti_secret_key,
        "Content-Type: application/json"
    ],
    CURLOPT_SSL_VERIFYPEER => false
]);

$response = curl_exec($curl);

if (curl_errno($curl)) {
    echo "cURL Error: " . curl_error($curl);
    curl_close($curl);
    exit;
}

curl_close($curl);


$data = json_decode($response, true);


if (isset($data['payment_url'])) {

    $_SESSION['pidx'] = $data['pidx'];


    header("Location: " . $data['payment_url']);
    exit;
} else {

    echo "<h2>Payment Initiation Failed</h2>";
    echo "<pre>";
    print_r($data);
    echo "</pre>";
    echo '<br><a href="payment.php">Go Back</a>';
}
?>