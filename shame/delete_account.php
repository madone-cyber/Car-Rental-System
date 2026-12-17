<?php

if (session_status() === PHP_SESSION_NONE) {

    session_start();

}

include 'Config.php';



if (!isset($_SESSION['user_id'])) {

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

