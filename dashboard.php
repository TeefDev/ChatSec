<?php
include "db.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

autoDeleteExpiredConversations($conn);
updateOnlineStatus($conn, $_SESSION['user_id']);

$user_id = $_SESSION['user_id'];
$full_name = $_SESSION['full_name'];
$department = $_SESSION['department'];
$successMessage = getFlash("success_message");

$sql = "SELECT c.*,
        u1.full_name AS user1_name,
        u1.department AS user1_department,
        u2.full_name AS user2_name,
        u2.department AS user2_department
        FROM conversations c
        JOIN users u1 ON c.user1_id = u1.id
        JOIN users u2 ON c.user2_id = u2.id
        WHERE c.user1_id = '$user_id' OR c.user2_id = '$user_id'
        ORDER BY c.id DESC";

$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="ar">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ChatSec - Dashboard</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="dashboard-page">

    <?php if (!empty($successMessage)) { ?>
        <div id="toastMessage" class="toast toast-success">
            <span class="toast-icon">✓</span>
            <span><?php echo htmlspecialchars($successMessage); ?></span>
        </div>
    <?php } ?>

    <div class="dashboard-hero simple-hero">
        <div class="hero-brand">
            <img src="logo.jpg" alt="ChatSec Logo" class="hero-logo">
            <div>
                <h1>ChatSec</h1>
            </div>
        </div>
    </div>

    <div class="profile-card clean-profile">
        <div class="profile-info-only">
            <h2>مرحبًا، <?php echo htmlspecialchars($full_name); ?></h2>
            <p>القسم: <?php echo htmlspecialchars($department); ?></p>

            <div class="profile-actions single-action">
                <a href="logout.php" class="dark-btn inline-btn">تسجيل الخروج</a>
            </div>
        </div>
    </div>

    <div class="dashboard-section">
        <div class="section-head">
            <div>
                <h2>المحادثات</h2>
                <p>كل المحادثات الخاصة بك تظهر هنا</p>
            </div>
        </div>

        <?php if ($result && $result->num_rows > 0) { ?>
            <div class="chat-list">
                <?php while ($row = $result->fetch_assoc()) { ?>
                    <?php
                    if ($row['user1_id'] == $user_id) {
                        $other_name = $row['user2_name'];
                        $other_department = $row['user2_department'];
                    } else {
                        $other_name = $row['user1_name'];
                        $other_department = $row['user1_department'];
                    }

                    $statusText = ((int)$row['is_verified'] === 1) ? 'تم فتح المحادثة' : 'بانتظار OTP';
                    ?>

                    <div class="chat-item">
                        <div class="chat-item-right">
                            <div class="chat-avatar">
                                <?php echo mb_substr($other_name, 0, 1, "UTF-8"); ?>
                            </div>

                            <div class="chat-meta">
                                <h3><?php echo htmlspecialchars($other_name); ?></h3>
                                <p><?php echo htmlspecialchars($other_department); ?></p>
                                <div class="chat-status-line">
                                    <span><?php echo htmlspecialchars($statusText); ?></span>
                                </div>
                            </div>
                        </div>

                        <div class="chat-item-left">
                            <a href="chat_room.php?id=<?php echo $row['id']; ?>" class="open-chat-btn">فتح المحادثة</a>
                        </div>
                    </div>
                <?php } ?>
            </div>
        <?php } else { ?>
            <div class="empty-state">
                <div class="empty-icon">💬</div><h3>لا توجد محادثات بعد</h3>
                <p>ابدأ محادثة جديدة لتظهر هنا</p>
                <a href="start_chat.php" class="primary-btn">ابدأ الآن</a>
            </div>
        <?php } ?>
    </div>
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

function heartbeat() {
    fetch("heartbeat.php")
    .then(res => res.text())
    .then(data => {});
}

setInterval(heartbeat, 5000);
heartbeat();
</script>
</body>
</html>