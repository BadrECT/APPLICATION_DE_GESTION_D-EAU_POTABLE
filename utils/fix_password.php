<?php
require_once 'config/db.php';

try {
    // 1. توليد تشفير جديد لكلمة المرور "123456"
    $new_hash = password_hash("123456", PASSWORD_DEFAULT);
    
    // 2. تحديث المستخدم admin
    $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE username = 'admin'");
    $stmt->execute([$new_hash]);
    
    echo "
    <div style='font-family: sans-serif; text-align: center; padding: 50px;'>
        <h1 style='color: green;'>✅ تم إصلاح كلمة المرور بنجاح</h1>
        <p>كلمة المرور الجديدة هي: <strong>123456</strong></p>
        <br>
        <a href='index.php' style='background: #0077b6; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>العودة لتسجيل الدخول</a>
    </div>
    ";

} catch (PDOException $e) {
    die("خطأ في قاعدة البيانات: " . $e->getMessage());
}
?>
