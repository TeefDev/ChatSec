<?php
include "db.php";

if (!isset($_SESSION['user_id'])) {
    exit();
}

$user_id = (int)$_SESSION['user_id'];

$conn->query("UPDATE users 
              SET is_online = 1, last_seen = NOW()
              WHERE id = '$user_id'");

echo "ok";
?>