<?php
include "db.php";
include "send_otp_email.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

autoDeleteExpiredConversations($conn);
updateOnlineStatus($conn, $_SESSION['user_id']);

$user_id = (int)$_SESSION['user_id'];
$user_email = $_SESSION['email'];

$message = "";
$type = "";

$users = $conn->query("SELECT id, full_name, department, is_online, last_seen FROM users WHERE id != '$user_id' ORDER BY full_name ASC");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $receiver_id = isset($_POST['receiver_id']) ? (int)$_POST['receiver_id'] : 0;
    $first_message = isset($_POST['first_message']) ? trim($_POST['first_message']) : "";

    if ($receiver_id <= 0) {
        $message = "اختار الموظف أولًا.";
        $type = "error";
    } elseif ($first_message === "") {
        $message = "اكتب الرسالة أولًا.";
        $type = "error";
    } else {
        $conversation_id = 0;

        $check_sql = "SELECT * FROM conversations
                      WHERE (
                            (user1_id = '$user_id' AND user2_id = '$receiver_id')
                            OR
                            (user1_id = '$receiver_id' AND user2_id = '$user_id')
                      )
                      LIMIT 1";

        $check_result = $conn->query($check_sql);

        if (!$check_result) {
            die("خطأ في البحث عن المحادثة: " . $conn->error);
        }

        if ($check_result->num_rows > 0) {
            $conversation = $check_result->fetch_assoc();
            $conversation_id = (int)$conversation['id'];

            if (strtotime($conversation['expires_at']) <= time()) {
                $conn->query("DELETE FROM messages WHERE conversation_id = '$conversation_id'");
                $conn->query("DELETE FROM typing_status WHERE conversation_id = '$conversation_id'");
                $conn->query("DELETE FROM conversations WHERE id = '$conversation_id'");
                $conversation_id = 0;
            }
        }

        if ($conversation_id === 0) {
            $chatOtp = rand(100000, 999999);
            $expiresAt = date("Y-m-d H:i:s", strtotime("+10 minutes"));

            $create_sql = "INSERT INTO conversations (user1_id, user2_id, chat_otp, is_verified, expires_at)
                           VALUES ('$user_id', '$receiver_id', '$chatOtp', 0, '$expiresAt')";

            if (!$conn->query($create_sql)) {
                die("خطأ في إنشاء المحادثة: " . $conn->error);
            }

            $conversation_id = (int)$conn->insert_id;

            $receiverResult = $conn->query("SELECT full_name FROM users WHERE id='$receiver_id' LIMIT 1");
            if ($receiverResult && $receiverResult->num_rows > 0) {
                $receiverData = $receiverResult->fetch_assoc();
                $receiverName = $receiverData['full_name'];

                @sendOtpEmail(
                    $user_email,
                    'ChatSec - Chat OTP',
                    'رمز فتح المحادثة',
                    $chatOtp,
                    "تم إنشاء رمز تحقق لفتح محادثة آمنة بينك وبين $receiverName.    أدخل رمز otp المقدم من قبل المرسل."
                );
            }
        }

        $enc = encryptChatMessage($first_message);
        $encrypted_message = $enc['encrypted'];
        $iv_key = $enc['iv'];

        $insert_msg = "INSERT INTO messages (conversation_id, sender_id, message, iv_key, delivered, seen)
                       VALUES ('$conversation_id', '$user_id', '$encrypted_message', '$iv_key', 0, 0)";

        if (!$conn->query($insert_msg)) {
            die("خطأ في حفظ الرسالة: " . $conn->error);
        }

        header("Location: chat_room.php?id=" . $conversation_id);
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="ar">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0"><title>ChatSec - Start Chat</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="auth-page">
    <div class="auth-card">
        <div class="brand-box">
            <img src="logo.jpg" alt="ChatSec Logo" class="brand-logo">
            <div>
                <h1>ChatSec</h1>
            </div>
        </div>

        <h2 class="auth-title">بدء محادثة جديدة</h2>

        <?php if (!empty($message)) { ?>
            <div class="alert <?php echo $type === 'success' ? 'alert-success' : 'alert-error'; ?>">
                <?php echo $message; ?>
            </div>
        <?php } ?>

        <form method="POST" class="auth-form">
            <label>اختيار الموظف</label>
            <select name="receiver_id" required>
                <option value="">-- اختار الموظف --</option>
                <?php while ($row = $users->fetch_assoc()) { ?>
                    <?php $department = $row['department']; ?>
                    <option value="<?php echo $row['id']; ?>">
                        <?php echo htmlspecialchars($row['full_name']) . " - " . htmlspecialchars($department); ?>
                    </option>
                <?php } ?>
            </select>

            <label>الرسالة</label>
            <textarea name="first_message" placeholder="اكتب رسالتك..." required></textarea>

            <button type="submit" class="primary-btn">إرسال وفتح المحادثة</button>
            <a href="dashboard.php" class="secondary-btn">رجوع</a>
        </form>
    </div>
</div>
</body>
</html>