<?php
// إعدادات قاعدة البيانات
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', ''); // كلمة مرور فارغة افتراضياً في XAMPP
define('DB_NAME', 'water_management_db');

try {
    // إنشاء الاتصال باستخدام PDO
    $pdo = new PDO("mysql:host=" . DB_HOST . ";charset=utf8mb4", DB_USER, DB_PASS);
    
    // إعدادات الأخطاء والوضع
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    // محاولة اختيار قاعدة البيانات، إذا لم تكن موجودة، لن يتصل بها هنا (سيتم إنشاؤها في ملف التثبيت)
    // لكن للاستخدام العادي، نحتاج تحديد الاسم
    $pdo->query("USE " . DB_NAME);

} catch(PDOException $e) {
    // في حالة الخطأ، نتحقق هل هو بسبب عدم وجود قاعدة البيانات
    if (strpos($e->getMessage(), "Unknown database") !== false) {
        // قاعدة البيانات غير موجودة، هذا مسموح فقط أثناء التثبيت
        // نتابع بدون تحديد قاعدة بيانات
    } else {
        die("فشل الاتصال بقاعدة البيانات: " . $e->getMessage());
    }
}
?>
