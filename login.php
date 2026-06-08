<?php
include "db.php";
include "send_otp_email.php";

$message = "";
$type = "";

if (isset($_POST['login'])) {

    $email = filter_var(trim($_POST['email']), FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result && $result->num_rows > 0) {

        $user = $result->fetch_assoc();

        if (password_verify($password, $user['password'])) {

            $loginOtp = rand(100000, 999999);

            $updateStmt = $conn->prepare("UPDATE users SET login_otp = ? WHERE id = ?");
            $updateStmt->bind_param("si", $loginOtp, $user['id']);
            $updateStmt->execute();

            $sent = sendOtpEmail(
                $user['email'],
                'ChatSec - Login OTP',
                'رمز التحقق لتسجيل الدخول',
                $loginOtp,
                'تم إنشاء رمز تحقق خاص بتسجيل الدخول إلى نظام ChatSec.'
            );

           if ($sent) {
    $_SESSION['temp_user_id'] = $user['id'];
    echo "<script>window.location.href='verify_login_otp.php';</script>";
    exit();
}
} else {
    $message = "تعذر إرسال رمز التحقق إلى البريد الإلكتروني.";
    $type = "error";
}

        } else {
            $message = "كلمة المرور غير صحيحة.";
            $type = "error";
        }

    } else {
        $message = "المستخدم غير موجود.";
        $type = "error";
    }
?>
<!DOCTYPE html>
<html lang="ar">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ChatSec - Login</title>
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

        <h2 class="auth-title">تسجيل الدخول</h2>

        <?php if (!empty($message)) { ?>
            <div class="alert <?php echo $type === 'success' ? 'alert-success' : 'alert-error'; ?>">
                <?php echo $message; ?>
            </div>
        <?php } ?>

        <form method="POST" class="auth-form">

            <label>البريد الإلكتروني</label>
            <input type="email" name="email" required>

            <label>كلمة المرور</label>
            <input type="password" name="password" required>

            <button type="submit" name="login" class="primary-btn">دخول</button>
            <a href="register.php" class="secondary-btn">إنشاء حساب جديد</a>

        </form>

    </div>
</div>

</body>
</html>