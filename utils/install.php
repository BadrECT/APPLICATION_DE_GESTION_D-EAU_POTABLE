<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تثبيت النظام - جمعية إمي أوڭوك</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f0f2f5; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .card { background: white; padding: 2rem; border-radius: 12px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); text-align: center; max-width: 500px; width: 90%; }
        h1 { color: #2c3e50; margin-bottom: 1.5rem; }
        .btn { background: #3498db; color: white; border: none; padding: 10px 20px; border-radius: 6px; cursor: pointer; font-size: 1rem; text-decoration: none; display: inline-block; margin-top: 20px; }
        .btn:hover { background: #2980b9; }
        .success { color: #27ae60; background: #eafaf1; padding: 15px; border-radius: 6px; border: 1px solid #d5f5e3; margin: 10px 0; }
        .error { color: #c0392b; background: #fadbd8; padding: 15px; border-radius: 6px; border: 1px solid #f5b7b1; margin: 10px 0; }
        .log { text-align: right; background: #f8f9fa; padding: 10px; border-radius: 6px; font-family: monospace; font-size: 0.9em; max-height: 200px; overflow-y: auto; text-align: left; }
    </style>
</head>
<body>

<div class="card">
    <h1>تثبيت قاعدة البيانات</h1>
    
    <?php
    $db_host = 'localhost';
    $db_user = 'root';
    $db_pass = '';
    $db_name = 'water_management_db';

    if (isset($_POST['install'])) {
        try {
            // 1. الاتصال بدون تحديد قاعدة بيانات
            $pdo = new PDO("mysql:host=$db_host", $db_user, $db_pass);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

            echo "<div class='log'>";
            
            // 2. إنشاء قاعدة البيانات
            $pdo->exec("CREATE DATABASE IF NOT EXISTS `$db_name` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci");
            echo "✅ تم إنشاء قاعدة البيانات ($db_name) بنجاح.<br>";
            
            // 3. اختيار قاعدة البيانات
            $pdo->exec("USE `$db_name`");
            
            // 4. قراءة ملف SQL
            $sqlFile = dirname(__DIR__) . '/database/schema.sql';
            if (file_exists($sqlFile)) {
                $sql = file_get_contents($sqlFile);
                
                // تقسيم الأوامر وتنفيذها
                $pdo->exec($sql);
                echo "✅ تم إنشاء الجداول بنجاح.<br>";
                echo "✅ تم إضافة المستخدم المدير الافتراضي.<br>";
                echo "</div>";
                
                echo "<div class='success'>
                        <h3>تم التثبيت بنجاح!</h3>
                        <p>يمكنك الآن استخدام التطبيق.</p>
                        <p><strong>اسم المستخدم:</strong> admin<br><strong>كلمة المرور:</strong> 123456</p>
                      </div>";
                echo "<a href='index.php' class='btn'>الذهاب للصفحة الرئيسية</a>";
                
            } else {
                throw new Exception("ملف قاعدة البيانات schema.sql غير موجود في المجلد database/");
            }

        } catch (PDOException $e) {
            // التحقق إذا كان الخطأ هو "تكرار المدير" مما يعني أن النظام مثبت أصلاً
            if (strpos($e->getMessage(), "Duplicate entry") !== false) {
                 echo "<div class='success'>
                        <h3>النظام مثبت بالفعل! ✅</h3>
                        <p>قاعدة البيانات وحساب المدير موجودان مسبقاً.</p>
                        <p>لا داعي للتثبيت مرة أخرى.</p>
                      </div>";
                 echo "<a href='index.php' class='btn'>تسجيل الدخول الآن</a>";
            } else {
                echo "<div class='error'>حدث خطأ في قاعدة البيانات: " . $e->getMessage() . "</div>";
            }
        } catch (Exception $e) {
            echo "<div class='error'>خطأ: " . $e->getMessage() . "</div>";
        }
    } else {
    ?>
        <p>سيقوم هذا المعالج بإنشاء قاعدة البيانات <strong><?php echo $db_name; ?></strong> والجداول الضرورية.</p>
        <p>تأكد من تشغيل XAMPP (Apache + MySQL).</p>
        
        <form method="POST">
            <button type="submit" name="install" class="btn">بدء التثبيت</button>
        </form>
    <?php } ?>
</div>

</body>
</html>
