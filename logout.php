<?php
include "db.php";

if (isset($_SESSION['user_id'])) {
    setUserOffline($conn, $_SESSION['user_id']);
}

session_unset();
session_destroy();

header("Location: login.php");
exit();
?>