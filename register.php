<?php
include "db.php";

$message = "";
$type = "";

if (isset($_POST['register'])) {

    $full_name = htmlspecialchars(trim($_POST['full_name']));
    $department = htmlspecialchars(trim($_POST['department']));
    $email = filter_var(trim($_POST['email']), FILTER_SANITIZE_EMAIL);
    $password_input = $_POST['password'];

    $password = password_hash($password_input, PASSWORD_DEFAULT);

    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result && $result->num_rows > 0) {
        $message = "هذا البريد الإلكتروني مستخدم من قبل.";
        $type = "error";
    } else {

        $stmt = $conn->prepare("INSERT INTO users (full_name, department, email, password) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $full_name, $department, $email, $password);

        if ($stmt->execute()) {
            $message = "تم إنشاء الحساب بنجاح.";
            $type = "success";
        } else {
            $message = "حدث خطأ أثناء إنشاء الحساب.";
            $type = "error";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ar">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ChatSec - Register</title>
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

        <h2 class="auth-title">تسجيل حساب جديد</h2>

        <?php if (!empty($message)) { ?>
            <div class="alert <?php echo $type === 'success' ? 'alert-success' : 'alert-error'; ?>">
                <?php echo $message; ?>
            </div>
        <?php } ?>

        <form method="POST" class="auth-form">

            <label>الاسم كامل</label>
            <input type="text" name="full_name" placeholder="اكتب الاسم كامل" required>

            <label>القسم</label>
            <input type="text" name="department" placeholder="مثال: IT" required>

            <label>البريد الإلكتروني</label>
            <input type="email" name="email" placeholder="example@email.com" required>

            <label>كلمة المرور</label>
            <input type="password" name="password" placeholder="********" required>

            <button type="submit" name="register" class="primary-btn">تسجيل</button>
            <a href="login.php" class="secondary-btn">الانتقال لتسجيل الدخول</a>

        </form>

    </div>
</div>

</body>
</html>