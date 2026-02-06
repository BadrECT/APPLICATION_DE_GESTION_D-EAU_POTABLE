<?php
require_once 'config/db.php';

$newPassword = 'admin';
$hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);

try {
    // تحديث كلمة المرور للمستخدم 'admin' أو صاحب كلمة المرور القديمة
    $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = 1 OR username = 'admin'");
    $stmt->execute([$hashedPassword]);
    
    if ($stmt->rowCount() > 0) {
        echo "✅ تم تغيير كلمة المرور بنجاح إلى: " . $newPassword;
    } else {
        echo "❌ لم يتم العثور على المستخدم المطلوب أو كلمة المرور هي نفسها بالفعل.";
    }
} catch (PDOException $e) {
    echo "❌ خطأ: " . $e->getMessage();
}
?>
