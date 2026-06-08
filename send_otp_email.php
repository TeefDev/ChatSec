<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';

function sendOtpEmail($toEmail, $subject, $title, $otp, $description)
{
    $mail = new PHPMailer(true);

        try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'teefmoo@gmail.com';
        $mail->Password   = 'splupvrfokeferte';
        $mail->SMTPSecure = 'tls';
        $mail->Port       = 587;

        $mail->setFrom('teefmoo@gmail.com', 'SecureChat');
        $mail->addAddress('teef122@icloud.com');

        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = "
        <div style='font-family:Tahoma,Arial,sans-serif;direction:rtl;text-align:right;line-height:1.9'>
            <h2 style='color:#0f766e;'>$title</h2>
            <p>$description</p>
            <p><strong>رمز التحقق:</strong></p>
            <div style='font-size:32px;font-weight:bold;color:#2563eb;letter-spacing:3px;margin:16px 0;'>$otp</div>
            <p style='color:#b91c1c;font-weight:bold;'>تنبيه:</p>
            <p>يرجى عدم مشاركة هذا الرمز إلا مع الشخص المخول له فقط.</p>
            <hr style='margin:20px 0;'>
            <p style='color:#6b7280;font-size:13px;'>ChatSec</p>
        </div>";

        $mail->send();
        return true;
    } catch (Exception $e) {
        return false;
    }
}
?>