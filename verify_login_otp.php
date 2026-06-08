<?php
include "db.php";

if (!isset($_SESSION['temp_user_id'])) {
    header("Location: login.php");
    exit();
}

$temp_user_id = $_SESSION['temp_user_id'];
$message = "";
$type = "";

$userResult = $conn->query("SELECT * FROM users WHERE id='$temp_user_id' LIMIT 1");

if (!$userResult || $userResult->num_rows == 0) {
    session_unset();
    session_destroy();
    header("Location: login.php");
    exit();
}

$user = $userResult->fetch_assoc();

if (isset($_POST['verify_login_otp'])) {
    $enteredOtp = trim($_POST['login_otp']);

    if ($enteredOtp === $user['login_otp']) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['full_name'] = $user['full_name'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['department'] = $user['department'];

        $conn->query("UPDATE users 
                      SET login_otp=NULL, is_online=1, last_seen=NOW()
                      WHERE id='{$user['id']}'");

        unset($_SESSION['temp_user_id']);
        setFlash("success_message", "تم تسجيل دخولك بنجاح.");
        header("Location: dashboard.php");
        exit();
    } else {
        $message = "رمز التحقق غير صحيح.";
        $type = "error";
    }
}
?>
<!DOCTYPE html>
<html lang="ar">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ChatSec - Verify OTP</title>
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

        <h2 class="auth-title">التحقق من تسجيل الدخول</h2>

        <?php if (!empty($message)) { ?>
            <div class="alert <?php echo $type === 'success' ? 'alert-success' : 'alert-error'; ?>">
                <?php echo $message; ?>
            </div>
        <?php } ?>

        <form method="POST" class="auth-form">
            <label>رمز OTP</label>
            <input type="text" name="login_otp" placeholder="أدخلي رمز التحقق" required>

            <button type="submit" name="verify_login_otp" class="primary-btn">تحقق</button>
            <a href="login.php" class="secondary-btn">رجوع</a>
        </form>
    </div>
</div>
</body>
</html>