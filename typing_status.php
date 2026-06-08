<?php
include "db.php";

if (!isset($_SESSION['user_id'])) {
    exit();
}

$user_id = $_SESSION['user_id'];
$action = $_GET['action'] ?? '';
$conversation_id = (int)($_GET['conversation_id'] ?? 0);

if ($action === 'set') {
    $is_typing = (int)($_GET['is_typing'] ?? 0);

    $check = $conn->query("SELECT id FROM typing_status WHERE conversation_id='$conversation_id' AND user_id='$user_id' LIMIT 1");

    if ($check && $check->num_rows > 0) {
        $conn->query("UPDATE typing_status 
                      SET is_typing='$is_typing', updated_at=NOW()
                      WHERE conversation_id='$conversation_id' AND user_id='$user_id'");
    } else {
        $conn->query("INSERT INTO typing_status (conversation_id, user_id, is_typing)
                      VALUES ('$conversation_id', '$user_id', '$is_typing')");
    }

    exit();
}

if ($action === 'get') {
    $other_user_id = (int)($_GET['other_user_id'] ?? 0);

    $typing = $conn->query("SELECT * FROM typing_status
                            WHERE conversation_id='$conversation_id'
                            AND user_id='$other_user_id'
                            AND is_typing=1
                            AND updated_at >= (NOW() - INTERVAL 3 SECOND)
                            LIMIT 1");

    if ($typing && $typing->num_rows > 0) {
        echo "يكتب الآن...";
    } else {
        $userResult = $conn->query("SELECT is_online, last_seen FROM users WHERE id='$other_user_id' LIMIT 1");
        if ($userResult && $userResult->num_rows > 0) {
            $user = $userResult->fetch_assoc();
            echo isUserOnlineStatus($user) ? "Online" : "Offline";
        } else {
            echo "";
        }
    }

    exit();
}
?>