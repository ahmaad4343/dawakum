<?php
require_once 'config/constants.php';
require_once 'includes/auth.php';

$token = $_GET['token'] ?? '';
$error = '';
$success = '';

if (!$token) {
    die('طلب غير صالح: الرمز مفقود.');
}

$stmt = $pdo->prepare("SELECT * FROM password_resets WHERE token = ? AND used = 0 AND expires_at > NOW() LIMIT 1");
$stmt->execute([$token]);
$resetRequest = $stmt->fetch();

if (!$resetRequest) {
    die('هذا الرابط غير صالح أو منتهي الصلاحية.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if (strlen($password) < 8) {
        $error = 'يجب أن تكون كلمة المرور 8 أحرف على الأقل.';
    } elseif ($password !== $confirm) {
        $error = 'كلمتا المرور غير متطابقتين.';
    } else {
        $hashed_password = password_hash($password, PASSWORD_BCRYPT);
        
        try {
            $pdo->beginTransaction();

            $updateUser = $pdo->prepare("UPDATE users SET password_hash = ? WHERE email = ?");
            $updateUser->execute([$hashed_password, $resetRequest['email']]);

            $updateToken = $pdo->prepare("UPDATE password_resets SET used = 1 WHERE token = ?");
            $updateToken->execute([$token]);

            $pdo->commit();
            $success = 'تم تحديث كلمة المرور بنجاح!';
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = 'حدث خطأ في الخادم. حاول لاحقاً.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>تعيين كلمة مرور جديدة | دواكم</title>
    <style>
        body { font-family: 'DM Sans', sans-serif; background: #f4f7f6; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .box { background: #fff; padding: 30px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); width: 100%; max-width: 400px; text-align: center; }
        h2 { color: #2d3436; margin-bottom: 20px; }
        input { width: 100%; padding: 12px; margin: 10px 0; border: 1px solid #dfe6e9; border-radius: 8px; box-sizing: border-box; }
        button { width: 100%; padding: 12px; background: #00b4d8; color: #fff; border: none; border-radius: 8px; cursor: pointer; font-weight: 600; }
        .msg { padding: 10px; margin-bottom: 15px; border-radius: 6px; }
        .error { background: #ffeaa7; color: #d63031; border: 1px solid #fab1a0; }
        .success { background: #55efc4; color: #00b894; }
        a { color: #00b4d8; text-decoration: none; font-size: 14px; }
    </style>
</head>
<body>
    <div class="box">
        <h2>إعادة تعيين كلمة المرور</h2>
        
        <?php if ($error): ?> <div class="msg error"><?= $error ?></div> <?php endif; ?>
        <?php if ($success): ?> 
            <div class="msg success"><?= $success ?></div>
            <p><a href="index.php">اضغط هنا لتسجيل الدخول</a></p>
        <?php else: ?>
            <p>تعيين كلمة مرور جديدة لـ: <br><strong><?= htmlspecialchars($resetRequest['email']) ?></strong></p>
            <form method="POST">
                <input type="password" name="password" placeholder="كلمة المرور الجديدة" required>
                <input type="password" name="confirm_password" placeholder="تأكيد كلمة المرور" required>
                <button type="submit">تحديث كلمة المرور</button>
            </form>
        <?php endif; ?>
    </div>
</body>
</html>
