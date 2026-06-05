<?php
header('Content-Type: application/json');

// 1. استدعاء ملفات الإعداد والاتصال بقاعدة البيانات
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/auth.php'; 

// 2. استدعاء مكتبة PHPMailer (بناءً على المجلد المظهر في صورتك)
require __DIR__ . '/../PHPMailer-master/src/Exception.php';
require __DIR__ . '/../PHPMailer-master/src/PHPMailer.php';
require __DIR__ . '/../PHPMailer-master/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// استقبال البيانات (JSON)
$data = json_decode(file_get_contents('php://input'), true);
$email = $data['email'] ?? '';

if (empty($email)) {
    echo json_encode(['success' => false, 'message' => 'البريد الإلكتروني مطلوب.']);
    exit;
}

// 3. التحقق من وجود الإيميل في قاعدة البيانات
$stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND is_active = 1");
$stmt->execute([$email]);
$user = $stmt->fetch();

if ($user) {
    // 4. توليد Token ووقت انتهاء
    $token = bin2hex(random_bytes(64)); 
    $expires_at = date("Y-m-d H:i:s", strtotime('+1 hour'));

    // 5. تخزين التوكن في جدول password_resets
    $del = $pdo->prepare("DELETE FROM password_resets WHERE email = ?");
    $del->execute([$email]);

    $insertStmt = $pdo->prepare("INSERT INTO password_resets (email, token, expires_at) VALUES (?, ?, ?)");
    $insertStmt->execute([$email, $token, $expires_at]);

    // 6. رابط إعادة التعيين
    $resetLink = "http://localhost/dawakum/reset_password.php?token=" . $token;

    // 7. إرسال الإيميل الحقيقي
    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        
        // --- !!! تعديل هام هنا !!! ---
        $mail->Username   = 'your-email@gmail.com';   // ضع إيميلك هنا
        $mail->Password   = 'xxxx xxxx xxxx xxxx';    // ضع كود الـ 16 حرف (App Password) هنا
        // ----------------------------

        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;

        $mail->setFrom('your-email@gmail.com', 'Dawakum Support');
        $mail->addAddress($email); 
        $mail->CharSet = 'UTF-8';

        $mail->isHTML(true);
        $mail->Subject = 'إعادة تعيين كلمة المرور - Dawakum';
        $mail->Body    = "
            <div dir='rtl' style='font-family: Arial, sans-serif;'>
                <h3>طلب إعادة تعيين كلمة المرور</h3>
                <p>أهلاً بك، لقد تلقينا طلباً لإعادة تعيين كلمة مرور حسابك.</p>
                <p>يرجى الضغط على الزر أدناه للمتابعة:</p>
                <a href='$resetLink' style='display:inline-block; padding:10px 20px; background-color:#28a745; color:#fff; text-decoration:none; border-radius:5px;'>إعادة تعيين كلمة المرور</a>
                <p>هذا الرابط صالح لمدة ساعة واحدة فقط.</p>
            </div>
        ";

        $mail->send();
        echo json_encode(['success' => true, 'message' => 'تم إرسال رابط إعادة التعيين إلى بريدك الإلكتروني.']);

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => "خطأ في الإرسال: {$mail->ErrorInfo}"]);
    }
} else {
    // للأمان لا نخبر المخترقين بوجود الإيميل من عدمه
    echo json_encode(['success' => true, 'message' => 'إذا كان الإيميل مسجلاً، فسيصلك رابط التعيين.']);
}