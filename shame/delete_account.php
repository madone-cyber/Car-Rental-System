<?php

if (session_status() === PHP_SESSION_NONE) {

    session_start();

}

include 'Config.php';



if (empty($_SESSION['user_id']) || !in_array(($_SESSION['role'] ?? ''), ['admin', 'customer'], true)) {
    header("Location: index.php");
    exit();
}



$user_id = $_SESSION['user_id'];



$stmt = $conn->prepare("DELETE FROM user WHERE user_id = ?");

$stmt->bind_param("s", $user_id);



if ($stmt->execute()) {

    $_SESSION = array();



    if (ini_get("session_use_cookies")) {

        $params = session_get_cookie_params();

        setcookie(session_name(), '', time() - 42000,

            $params["path"], $params["domain"],

            $params["secure"], $params["httponly"]

        );

    }



    session_destroy();

    header("Location: index.php?status=account_deleted");

    exit();

} else {

    echo "Error deleting account: " . $conn->error;

}



$stmt->close();

$conn->close();

?> 

