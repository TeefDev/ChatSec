<?php
include "db.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: dashboard.php");
    exit();
}

$conversation_id = (int)$_GET['id'];
$message_status = "";
$successMessage = getFlash("success_message");

$conversation_sql = "SELECT c.*,
                     u1.full_name AS user1_name,
                     u1.is_online AS user1_online,
                     u1.last_seen AS user1_last_seen,
                     u2.full_name AS user2_name,
                     u2.is_online AS user2_online,
                     u2.last_seen AS user2_last_seen
                     FROM conversations c
                     JOIN users u1 ON c.user1_id = u1.id
                     JOIN users u2 ON c.user2_id = u2.id
                     WHERE c.id = '$conversation_id'
                     LIMIT 1";

$conversation_result = $conn->query($conversation_sql);

if (!$conversation_result || $conversation_result->num_rows == 0) {
    header("Location: dashboard.php");
    exit();
}

$conversation = $conversation_result->fetch_assoc();

if (strtotime($conversation['expires_at']) <= time()) {
    $conn->query("DELETE FROM messages WHERE conversation_id = '$conversation_id'");
    $conn->query("DELETE FROM typing_status WHERE conversation_id = '$conversation_id'");
    $conn->query("DELETE FROM conversations WHERE id = '$conversation_id'");

    setFlash("success_message", "لقد انتهت مدة المحادثة");
    header("Location: dashboard.php");
    exit();
}

$is_sender = ($user_id == $conversation['user1_id']);
$is_receiver = ($user_id == $conversation['user2_id']);

$can_view_chat = false;
$show_otp_form = false;

if ($is_sender) {
    $can_view_chat = true;
} elseif ($is_receiver) {
    if ((int)$conversation['is_verified'] === 1) {
        $can_view_chat = true;
    } else {
        $show_otp_form = true;
    }
} else {
    header("Location: dashboard.php");
    exit();
}

if (isset($_POST['verify_otp']) && $is_receiver && (int)$conversation['is_verified'] === 0) {
    $entered_otp = trim($_POST['chat_otp']);

    if ($entered_otp === $conversation['chat_otp']) {
        $conn->query("UPDATE conversations SET is_verified = 1 WHERE id = '$conversation_id'");
        setFlash("success_message", "تم فتح المحادثة بنجاح");
        header("Location: chat_room.php?id=" . $conversation_id);
        exit();
    } else {
        $message_status = "رمز التحقق غير صحيح";
        $show_otp_form = true;
    }
}

if (isset($_POST['send_message']) && $can_view_chat) {
    $new_message = trim($_POST['new_message']);

    if (!empty($new_message)) {
        $enc = encryptChatMessage($new_message);
        $encrypted_message = $conn->real_escape_string($enc['encrypted']);
        $iv_key = $conn->real_escape_string($enc['iv']);

        $insert_sql = "INSERT INTO messages 
            (conversation_id, sender_id, message, iv_key, delivered, seen) 
            VALUES 
            ('$conversation_id', '$user_id', '$encrypted_message', '$iv_key', 0, 0)";

        if ($conn->query($insert_sql)) {
            setFlash("success_message", "تم إرسال رسالتك بنجاح ✨");
            header("Location: chat_room.php?id=" . $conversation_id);
            exit();
        } else {
            $message_status = "تعذر إرسال الرسالة: " . $conn->error;
        }
    } else {
        $message_status = "اكتب رسالة أولًا";
    }
}

if ($can_view_chat) {
    $conn->query("UPDATE messages
                  SET delivered = 1
                  WHERE conversation_id = '$conversation_id'
                  AND sender_id != '$user_id'");

    $conn->query("UPDATE messages
                  SET seen = 1
                  WHERE conversation_id = '$conversation_id'
                  AND sender_id != '$user_id'");
}

if ($is_sender) {
    $other_name = $conversation['user2_name'];
    $other_online = isUserOnlineStatus([
        'is_online' => $conversation['user2_online'],
        'last_seen' => $conversation['user2_last_seen']
    ]);$other_user_id = $conversation['user2_id'];
} else {
    $other_name = $conversation['user1_name'];
    $other_online = isUserOnlineStatus([
        'is_online' => $conversation['user1_online'],
        'last_seen' => $conversation['user1_last_seen']
    ]);
    $other_user_id = $conversation['user1_id'];
}

$remainingSeconds = max(0, strtotime($conversation['expires_at']) - time());

$typingCheck = $conn->query("SELECT id FROM typing_status WHERE conversation_id='$conversation_id' AND user_id='$user_id' LIMIT 1");
if ($typingCheck && $typingCheck->num_rows == 0) {
    $conn->query("INSERT INTO typing_status (conversation_id, user_id, is_typing) VALUES ('$conversation_id', '$user_id', 0)");
}
?>
<!DOCTYPE html>
<html lang="ar">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ChatSec</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="chat-app-page">

<?php if (!empty($successMessage)) { ?>
    <div id="toastMessage" class="toast toast-success">
        <span class="toast-icon">✓</span>
        <span><?php echo htmlspecialchars($successMessage); ?></span>
    </div>
<?php } ?>

<div class="chat-shell">

    <div class="chat-header">
        <div class="chat-timer" id="timer">
            <?php echo gmdate("i:s", $remainingSeconds); ?>
        </div>

        <div class="chat-header-right">
            <div class="chat-user-info">
                <h3><?php echo htmlspecialchars($other_name); ?></h3>
                <span id="user-status"><?php echo $other_online ? 'Online' : 'Offline'; ?></span>
                <div id="typing-status" class="typing-status"></div>
            </div>
        </div>
    </div>

    <?php if (!empty($message_status)) { ?>
        <div class="phone-alert"><?php echo htmlspecialchars($message_status); ?></div>
    <?php } ?>

    <?php if ($show_otp_form) { ?>
        <div class="otp-box">
            <h2>فتح المحادثة</h2>
            </p>أدخل رمز otp المقدم من قبل المرسل.</p>

            <form method="POST" class="otp-form">
                <input type="text" name="chat_otp" placeholder="أدخلي رمز OTP" required>
                <button type="submit" name="verify_otp" class="primary-btn">تحقق</button>
            </form>
        </div>
    <?php } ?>

    <?php if ($can_view_chat) { ?>
        <div id="chat-box" class="chat-messages"></div>
    <?php } ?>

    <?php if ($can_view_chat) { ?>
        <form method="POST" class="chat-input-area">
            <textarea id="messageInput" name="new_message" placeholder="اكتبي رسالتك..." required></textarea>
            <button type="submit" name="send_message" class="chat-send-btn">➤</button>
        </form>
    <?php } ?>

</div>

<script>
const toast = document.getElementById('toastMessage');
if (toast) {
    setTimeout(() => toast.classList.add('show'), 100);
    setTimeout(() => {
        toast.classList.remove('show');
        toast.classList.add('hide');
    }, 4000);
    setTimeout(() => toast.remove(), 4600);
}

let time = <?php echo $remainingSeconds; ?>;
let timerFinished = false;

setInterval(() => {
    if (timerFinished) return;

    let m = Math.floor(time / 60);
    let s = time % 60;

    const timerEl = document.getElementById("timer");
    if (timerEl) {
        timerEl.innerText = m + ":" + (s < 10 ? "0" + s : s);
    }

    if (time <= 0) {
        timerFinished = true;

        const toastEnd = document.createElement("div");
        toastEnd.className = "toast toast-success";
        toastEnd.innerHTML = `
            <span class="toast-icon">⏳</span>
            <span>لقد انتهت مدة المحادثة</span>
        `;

        document.body.appendChild(toastEnd);

        setTimeout(() => toastEnd.classList.add('show'), 100);

        setTimeout(() => {
            toastEnd.classList.remove('show');
            toastEnd.classList.add('hide');
        }, 3000);

        setTimeout(() => {
            toastEnd.remove();
            window.location.href = "dashboard.php";
        }, 3500);

        return;
    }

    time--;
}, 1000);

    function loadMessages() {
    fetch('load_messages.php?id=<?php echo $conversation_id; ?>&user_id=<?php echo $user_id; 
    ?>&authorized=<?php echo $can_view_chat ? 1 : 0; ?>')
    .then(res => res.text())
    .then(data => {
        const box =
     document.getElementById("chat-box");
        if (!box) return;

        const atBottom = box.scrollHeight - box.scrollTop - box.clientHeight < 80;
        box.innerHTML = data;

        if (atBottom || box.dataset.firstLoad !== 'done') {
            box.scrollTop = box.scrollHeight;
            box.dataset.firstLoad = 'done';
        }
    })
    .catch(err => console.error("loadMessages error:", err));
}

function checkTyping() {
    fetch("get_typing.php?conversation_id=<?php echo $conversation_id; ?>&other_user_id=<?php echo $other_user_id; ?>")
    .then(res => res.text())
    .then(data => {
        const typingEl = document.getElementById("typing-status");
        const statusEl = document.getElementById("user-status");

        if (typingEl) {
            typingEl.innerText = (data === "1") ? "جاري الكتابة..." : "";
        }

        if (statusEl && data !== "1") {
            statusEl.innerText = "<?php echo $other_online ? 'Online' : 'Offline'; ?>";
        }
    })
    .catch(err => console.error("checkTyping error:", err));
}

setInterval(loadMessages, 1200);
setInterval(checkTyping, 1000);
loadMessages();
checkTyping();

let typingTimeout;
const textarea = document.getElementById("messageInput");

if (textarea) {
    textarea.addEventListener("input", () => {
        fetch("typing.php", {
            method: "POST",
            headers: { "Content-Type": "application/x-www-form-urlencoded" },
            body: "conversation_id=<?php echo $conversation_id; ?>&typing=1"
        });

        clearTimeout(typingTimeout);
        typingTimeout = setTimeout(() => {
            fetch("typing.php", {
                method: "POST",
                headers: { "Content-Type": "application/x-www-form-urlencoded" },
                body: "conversation_id=<?php echo $conversation_id; ?>&typing=0"
            });
        }, 1500);
    });

    textarea.addEventListener("blur", () => {
        fetch("typing.php", {
            method: "POST",
            headers: { "Content-Type": "application/x-www-form-urlencoded" },
            body: "conversation_id=<?php echo $conversation_id; ?>&typing=0"
        });
    });
}

function heartbeat() {
    fetch("heartbeat.php")
    .then(res => res.text())
    .then(data => {})
    .catch(err => console.error("heartbeat error:", err));
}

setInterval(heartbeat, 5000);
heartbeat();
</script>

</body>
</html>