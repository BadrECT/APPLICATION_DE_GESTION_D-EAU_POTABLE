<?php
require_once 'config/db.php';
require_once 'utils/auto_renumber.php';

// Douar ID for Tourirt/Aghzra is 4
$douarId = 4;
$debugOutput = "";

try {
    $pdo->beginTransaction();

    // Mapping: Database Value (Typo/Wrong) => Correct Value (User List)
    $updates = [
        "ابث مبارك علي" => "ايت مبارك علي",
        "العلالي محمد" => "العالي محمد",
        "مسجد ابث لشكر" => "مسجد ايت لشگر",
        "بورون الحسين" => "بويردن الحسين",
        "العلالي عبد هللا" => "العلالي عبد الله",
        "اكيرار بغي" => "اكيرار بهي",
        "العلالي العربي" => "العالي العربي",
        "اكيرارالحسن بن براهيم" => "اكيرار الحسن بن براهيم",
        "ابث توريرت علي" => "ايت توريوت علي",
        "بوالنيت عبد هللا" => "بوالنيت عبد الله",
        "علي هنين" => "هنين علي",
        "عمر ايت بهي ايت مبارك بهي" => "عمر ايت بهي ايت مبارك"
    ];

    $countFixed = 0;

    foreach ($updates as $old => $new) {
        // Try exact match first
        $stmt = $pdo->prepare("UPDATE subscribers SET full_name_ar = ? WHERE trim(full_name_ar) = ? AND douar_id = ?");
        $stmt->execute([$new, trim($old), $douarId]);
        
        if ($stmt->rowCount() > 0) {
            $debugOutput .= "<div style='color:green;'>✅ تم تصحيح: '$old' -> '$new'</div>";
            $countFixed++;
        } else {
            // Debug: check if exists
            $check = $pdo->prepare("SELECT id, full_name_ar FROM subscribers WHERE trim(full_name_ar) = ? AND douar_id = ?");
            $check->execute([trim($old), $douarId]);
            if ($row = $check->fetch()) {
                 $debugOutput .= "<div style='color:orange;'>⚠️ وجدنا '$old' لكن لم نستطع التحديث؟ (معرف: {$row['id']})</div>";
            } else {
                 $debugOutput .= "<div style='color:red;'>❌ لم يتم العثور على: '$old' في قاعدة البيانات</div>";
            }
        }
    }

    // 2. Add Missing "بلبوري الحسين 2"
    $missingName = "بلبوري الحسين 2";
    $checkMissing = $pdo->prepare("SELECT id FROM subscribers WHERE full_name_ar = ? AND douar_id = ?");
    $checkMissing->execute([$missingName, $douarId]);
    
    if (!$checkMissing->fetch()) {
        $tempNum = 99001; 
        $tempMeter = 'M-NEW-' . rand(100,999);
        $stmt = $pdo->prepare("INSERT INTO subscribers (full_name_ar, douar_id, subscription_number, category, meter_number) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$missingName, $douarId, $tempNum, 'household', $tempMeter]);
        $debugOutput .= "<div style='color:blue;'>✅ تم إضافة المشترك الجديد: $missingName</div>";
    } else {
        $debugOutput .= "<div style='color:gray;'>ℹ️ المشترك '$missingName' موجود بالفعل.</div>";
    }

    $pdo->commit();

    // 3. Reorder
    if ($countFixed > 0 || strpos($debugOutput, "تم إضافة") !== false) {
        reorderSubscribers($pdo);
        $debugOutput .= "<br><strong>✅ تم إعادة ترتيب الأرقام تلقائياً!</strong>";
    }

} catch (Exception $e) {
    $pdo->rollBack();
    $debugOutput = "Error: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<body style="font-family: sans-serif; padding: 20px;">
    <h2>تقرير إصلاح الأسماء (توريرت اغزرا)</h2>
    <div style="background: #fff; padding: 20px; border: 1px solid #ddd; border-top: 3px solid green;">
        <?php echo $debugOutput; ?>
    </div>
    <br>
    <a href="check_tourirt.php" class="btn">التحقق من القائمة مرة أخرى</a> | 
    <a href="subscribers.php">العودة للمشتركين</a>
</body>
</html>
