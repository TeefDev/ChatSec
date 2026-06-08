<?php
include "db.php";

if (!isset($_GET['id']) || !isset($_GET['user_id'])) {
    exit();
}

$conversation_id = (int)$_GET['id'];
$user_id = (int)$_GET['user_id'];
$authorized = isset($_GET['authorized']) ? (int)$_GET['authorized'] : 0;

$sql = "SELECT m.*, u.full_name AS sender_name
        FROM messages m
        JOIN users u ON m.sender_id = u.id
        WHERE m.conversation_id = '$conversation_id'
        ORDER BY m.id ASC";

$result = $conn->query($sql);

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $isMine = ($row['sender_id'] == $user_id);

        $message = $authorized
            ? decryptChatMessage($row['message'], $row['iv_key'])
            : "رسالة مشفرة";

        echo '<div class="msg ' . ($isMine ? 'sent' : 'received') . '">';
        echo '<div class="bubble">';
        echo htmlspecialchars($message);
        echo '<div class="msg-info">';
        echo '<span class="time">' . date("h:i A", strtotime($row['created_at'])) . '</span>';

        if ($isMine && $authorized) {
            if ((int)$row['seen'] === 1) {
                echo '<span class="ticks blue">✔✔</span>';
            } elseif ((int)$row['delivered'] === 1) {
                echo '<span class="ticks">✔✔</span>';
            } else {
                echo '<span class="ticks">✔</span>';
            }
        }

        echo '</div>';
        echo '</div>';
        echo '</div>';
    }
} else {
    echo '<div class="empty-chat">لا توجد رسائل بعد</div>';
}
?>