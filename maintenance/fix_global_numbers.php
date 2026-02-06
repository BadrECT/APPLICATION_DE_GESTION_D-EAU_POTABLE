<?php
require_once 'config/db.php';

$message = "";

if (isset($_POST['do_renumber'])) {
    
    // Order of Douars map
    $douarMap = [
        'تزنيرين' => 1,  // Updated
        'ترزاط' => 2,
        'تفركي' => 3,
        'افسفاس' => 4,
        'أديا' => 5,     // Updated
        'توريرت' => 6,   // Updated
        'اغزرا' => 6
    ];

    try {
        $pdo->beginTransaction();

        // Get all subs
        $sql = "SELECT s.id, s.full_name_ar, d.name_ar as douar_name 
                FROM subscribers s 
                LEFT JOIN douars d ON s.douar_id = d.id";
        $subscribers = $pdo->query($sql)->fetchAll();

        // Helper to find order
        function getDouarRank($name, $map) {
            foreach ($map as $key => $rank) {
                if (mb_strpos($name, $key) !== false) {
                    return $rank;
                }
            }
            return 99; // Unknown go last
        }

        // Sort: 1. Douar Rank, 2. Name Alphabetical
        usort($subscribers, function($a, $b) use ($douarMap) {
            $rankA = getDouarRank($a['douar_name'], $douarMap);
            $rankB = getDouarRank($b['douar_name'], $douarMap);

            if ($rankA === $rankB) {
                return strcmp($a['full_name_ar'], $b['full_name_ar']);
            }
            return $rankA - $rankB;
        });

        // Step 1: Set to temporary negative IDs to free up the positive range 1..N
        // This prevents "Duplicate entry '1' for key 'subscription_number'" if 1 already exists
        foreach ($subscribers as $sub) {
            $pdo->prepare("UPDATE subscribers SET subscription_number = ? WHERE id = ?")
                ->execute(["TEMP_" . $sub['id'], $sub['id']]);
        }

        // Step 2: Assign sequential numbers 1..N
        $counter = 1;
        foreach ($subscribers as $sub) {
            $pdo->prepare("UPDATE subscribers SET subscription_number = ? WHERE id = ?")
                ->execute([$counter, $sub['id']]);
            $counter++;
        }

        $pdo->commit();
        $message = "<div class='success-box'>✅ تمت عملية إعادة الترتيب بنجاح!<br>تم تحديث " . ($counter - 1) . " مشترك.<br> الترتيب: تزنرين (1..) -> تيرزاط -> تفركي -> افسفاس -> الديا -> تاوريرت/اغزرا</div>";

    } catch (Exception $e) {
        $pdo->rollBack();
        $message = "<div class='error-box'>❌ حدث خطأ: " . $e->getMessage() . "</div>";
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>تحديث أرقام العقود التسلسلي</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f4f6f9; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .container { background: white; padding: 40px; border-radius: 15px; box-shadow: 0 10px 25px rgba(0,0,0,0.1); text-align: center; max-width: 500px; width: 100%; border-top: 5px solid #3498db; }
        h1 { color: #2c3e50; margin-bottom: 20px; font-size: 24px; }
        p { color: #7f8c8d; line-height: 1.6; margin-bottom: 30px; }
        .btn { background: #3498db; color: white; border: none; padding: 15px 30px; font-size: 18px; border-radius: 8px; cursor: pointer; transition: background 0.3s; width: 100%; font-weight: bold; }
        .btn:hover { background: #2980b9; }
        .success-box { background: #d4edda; color: #155724; padding: 15px; border-radius: 8px; margin-bottom: 20px; border: 1px solid #c3e6cb; }
        .error-box { background: #f8d7da; color: #721c24; padding: 15px; border-radius: 8px; margin-bottom: 20px; border: 1px solid #f5c6cb; }
        .list-box { text-align: right; background: #f8f9fa; padding: 15px; border-radius: 8px; margin-bottom: 20px; font-size: 14px; color: #555; }
        .list-box ul { padding-right: 20px; margin: 0; }
        .list-box li { margin-bottom: 5px; }
    </style>
</head>
<body>
    <div class="container">
        <h1>أداة الترقيم التسلسلي الشامل</h1>
        
        <?php if ($message): ?>
            <?php echo $message; ?>
            <a href="subscribers.php" style="display: block; margin-top: 15px; text-decoration: none; color: #3498db; font-weight: bold;">العودة لصفحة المشتركين &larr;</a>
        <?php else: ?>
            <p>سيتم إعادة تعيين رقم العقد (Subscription Number) لجميع المشتركين بشكل متسلسل (1, 2, 3...) بناءً على ترتيب الدواوير التالي:</p>
            
            <div class="list-box">
                <ul>
                    <li>1. دوار تزنرين</li>
                    <li>2. دوار تيرزاط</li>
                    <li>3. دوار تفركي</li>
                    <li>4. دوار افسفاس</li>
                    <li>5. دوار الديا</li>
                    <li>6. دوار تاوريرت اغزرا</li>
                </ul>
            </div>

            <form method="POST">
                <button type="submit" name="do_renumber" class="btn">تنفيذ الترتيب الآن</button>
            </form>
        <?php endif; ?>
    </div>
</body>
</html>
