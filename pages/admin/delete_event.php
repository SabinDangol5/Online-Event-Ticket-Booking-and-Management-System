<?php
session_start();


if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: admin_login.php");
    exit();
}

require_once dirname(__DIR__, 2) . '/includes/db.php';

if (isset($_GET['id'])) {
    $id = intval($_GET['id']);


    $query = "SELECT image FROM events WHERE event_id = $id";
    $result = mysqli_query($conn, $query);

    if ($result && mysqli_num_rows($result) > 0) {
        $row = mysqli_fetch_assoc($result);
        $image = $row['image'];


        $delete_query = "DELETE FROM events WHERE event_id = $id";
        mysqli_query($conn, $delete_query);


        $image_path = PROJECT_ROOT . '/' . ltrim($image, '/\\');
        if (!empty($image) && file_exists($image_path)) {
            unlink($image_path);
        }
    }
}

header("Location: manage_events.php");
exit();
?>