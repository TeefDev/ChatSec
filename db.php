<?php

session_start();

date_default_timezone_set('Asia/Riyadh');

$host = "localhost";
$username = "root";
$password = "";
$database = "chatsec_db";

$conn = new mysqli("localhost", "root", "", "chatsec_db", 3307);

if ($conn->connect_error) {
    die("فشل الاتصال بقاعدة البيانات: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");
$conn->query("SET time_zone = '+03:00'");

function setFlash($key, $value) {
    $_SESSION[$key] = $value;
}

function getFlash($key) {
    if (isset($_SESSION[$key])) {
        $value = $_SESSION[$key];
        unset($_SESSION[$key]);
        return $value;
    }
    return "";
}

function encryptChatMessage($plainText) {
    $key = "1234567890123456";
    $iv = openssl_random_pseudo_bytes(16);

    $encrypted = openssl_encrypt($plainText, "AES-128-CBC", $key, 0, $iv);

    return [
        'encrypted' => $encrypted,
        'iv' => base64_encode($iv)
    ];
}

function decryptChatMessage($encryptedText, $ivBase64) {
    $key = "1234567890123456";
    $iv = base64_decode($ivBase64);

    return openssl_decrypt($encryptedText, "AES-128-CBC", $key, 0, $iv);
}

function updateOnlineStatus($conn, $user_id) {
    $user_id = (int)$user_id;

    $conn->query("UPDATE users
                  SET is_online = 1, last_seen = NOW()
                  WHERE id = '$user_id'");
}

function setUserOffline($conn, $user_id) {
    $user_id = (int)$user_id;

    $conn->query("UPDATE users
                  SET is_online = 0, last_seen = NOW()
                  WHERE id = '$user_id'");
}

function isUserOnlineStatus($user) {
    if (!isset($user['is_online']) || !isset($user['last_seen'])) {
        return false;
    }

    if ((int)$user['is_online'] !== 1) {
        return false;
    }

    $lastSeen = strtotime($user['last_seen']);
    if (!$lastSeen) {
        return false;
    }

    return (time() - $lastSeen) <= 120;
}

function autoDeleteExpiredConversations($conn) {
    $now = date("Y-m-d H:i:s");

    $expired = $conn->query("SELECT id FROM conversations WHERE expires_at <= '$now'");

    if ($expired && $expired->num_rows > 0) {
        while ($row = $expired->fetch_assoc()) {
            $conversation_id = (int)$row['id'];

            $conn->query("DELETE FROM messages WHERE conversation_id = '$conversation_id'");
            $conn->query("DELETE FROM typing_status WHERE conversation_id = '$conversation_id'");
            $conn->query("DELETE FROM conversations WHERE id = '$conversation_id'");
        }
    }
}
?>