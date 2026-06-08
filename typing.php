<?php
include "db.php";

if (!isset($_SESSION['user_id'])) {
    exit();
}

$user_id = $_SESSION['user_id'];
$conversation_id = isset($_POST['conversation_id']) ? (int)$_POST['conversation_id'] : 0;
$typing = isset($_POST['typing']) ? (int)$_POST['typing'] : 0;

if ($conversation_id <= 0) {
    exit();
}

$check = $conn->query("SELECT id FROM typing_status WHERE conversation_id='$conversation_id' AND user_id='$user_id' LIMIT 1");

if ($check && $check->num_rows > 0) {
    $conn->query("UPDATE typing_status
                  SET is_typing='$typing', updated_at=NOW()
                  WHERE conversation_id='$conversation_id' AND user_id='$user_id'");
} else {
    $conn->query("INSERT INTO typing_status (conversation_id, user_id, is_typing)
                  VALUES ('$conversation_id', '$user_id', '$typing')");
}
?>