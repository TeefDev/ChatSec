<?php
include "db.php";

if (!isset($_SESSION['user_id'])) {
    exit();
}

$conversation_id = isset($_GET['conversation_id']) ? (int)$_GET['conversation_id'] : 0;
$other_user_id = isset($_GET['other_user_id']) ? (int)$_GET['other_user_id'] : 0;

if ($conversation_id <= 0 || $other_user_id <= 0) {
    echo "0";
    exit();
}

$sql = "SELECT id FROM typing_status
        WHERE conversation_id='$conversation_id'
        AND user_id='$other_user_id'
        AND is_typing=1
        AND updated_at >= (NOW() - INTERVAL 3 SECOND)
        LIMIT 1";

$result = $conn->query($sql);

echo ($result && $result->num_rows > 0) ? "1" : "0";
?>