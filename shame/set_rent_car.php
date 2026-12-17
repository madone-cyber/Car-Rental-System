<?php
session_start();
include 'Config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

if (!isset($_POST['car_id']) || trim($_POST['car_id']) === '') {
    header("Location: cars.php");
    exit();
}

$car_id = $_POST['car_id'];

$stmt = $conn->prepare("SELECT car_id FROM car WHERE car_id = ? AND availability_status = 'Available'");
$stmt->bind_param("s", $car_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header("Location: cars.php?error=not_available");
    exit();
}

$_SESSION['selected_car_id'] = $car_id;

header("Location: rent.php");
exit();
?>