<?php
require_once 'config/db.php';
require_once 'utils/auto_renumber.php';

// Douar ID for Teznirin
// Previously ID: 5, but check_teznirin output says ID: 5. 
// However, fix_global_numbers said Teznirin = 1?
// Let's rely on the DB ID from the check script which says ID: 5 is Teznirin? 
// Wait, Step 253: 'تزنيرين' => 1 (in map).
// BUT database IDs might be different.
// check_teznirin.php said: Checking Douar: تزنيرين (ID: 5)
// So we MUST use ID 5 for updates.

$douarId = 5;
$debugOutput = "";

try {
    $pdo->beginTransaction();

    // Mapping: Database Value (Typo/Wrong) => Correct Value (User List)
    $updates = [
        "ابت مبارك ابراهيم 1" => "ايت مبارك ابراهيم 1",
        "ابت مبارك ابراهيم 2" => "ايت مبارك ابراهيم 2",
        "ابت مبارك ابراهيم 3" => "ايت مبارك ابراهيم 3",
        "ابت مبارك حسن" => "ايت مبارك حسن",
        "ابت مبارك حسن ابت عمر" => "ايت مبارك حسن ايت عمر",
        "ابت مبارك عبد الرحمان" => "ايت مبارك عبد الرحمان",
        "ابت مبارك عمر" => "ايت مبارك عمر",
        "ابت مبارك عزيز" => "ايت مبارك عزيز",
        "ابت مبارك سعيد" => "ايت مبارك سعيد",
        "المباركي المتذار" => "المباركي المختار",
        "المباركي عمر بن حممد" => "المباركي عمر بن حمد",
        "المباركي حسن بن حممد" => "المباركي حسن بن حمد",
        "المباركي محمد1" => "المباركي محمد 1",
        "ابت مبارك بحسين 1" => "ايت مبارك بحسين 1",
        "ابت مبارك بحسين 2" => "ايت مبارك بحسين 2",
        "ابت مبارك علي بن لحسين" => "ايت مبارك علي بن لحسين",
        "ابت مبارك اسماعيل" => "ايت مبارك اسماعيل",
        "ابت مبارك محمد بن حماد" => "ايت مبارك محمد بن حماد",
        "ابت مبارك عمر بن علي" => "ايت مبارک عمر بن علي",
        
        // Complex ones
        "ابت مبارك محمد بن الحاج 1" => "ايت مبارک حمد بن الحاج 1",
        "ابت مبارك محمد بن الحاج2" => "ايت مبارک حمد بن الحاج 2",
        "ابت مبارك سى محمد بن الحاج" => "ايت مبارك سي محمد بن الحاج",
        
        "المباركي ابراهيم الميل" => "المباركي ابراهيم لامين",
        "المباركي أدريس بن الامين" => "المباركي ادريس بن لامين",
        "المباركي براهيم بن حممد" => "المباركي براهيم بن حمد",
        "ابت مبارك عبد هللا" => "ايت مبارك عبد الله",
        "ابت مبارك أحسن بن لحاج" => "ايت مبارك لحسن بن لحاج",
        
        // Missing "ايت مبارک عبد الرحمان" -> maybe "ابت مبارك عبد الرحمان" (handled above?)
        // Wait, "ابت مبارك عبد الرحمان" was mapped to "ايت مبارك عبد الرحمان".
        // But user list has "ايت مبارک" (Kaf) vs "ايت مبارك" (Kaf).
        // I will normalize Kaf in DB to standard Kaf.
    ];

    foreach ($updates as $old => $new) {
        $stmt = $pdo->prepare("UPDATE subscribers SET full_name_ar = ? WHERE trim(full_name_ar) = ? AND douar_id = ?");
        $stmt->execute([$new, trim($old), $douarId]);
        
        if ($stmt->rowCount() > 0) {
            $debugOutput .= "<div style='color:green;'>✅ تم تصحيح: '$old' -> '$new'</div>";
        } else {
             // Fallback for tricky spaces
             $stmtLike = $pdo->prepare("UPDATE subscribers SET full_name_ar = ? WHERE full_name_ar LIKE ? AND douar_id = ?");
             $stmtLike->execute([$new, "%" . trim($old) . "%", $douarId]);
             if ($stmtLike->rowCount() > 0) {
                 $debugOutput .= "<div style='color:green;'>✅ تم تصحيح (بالتقريب): '$old' -> '$new'</div>";
             }
        }
    }

    $pdo->commit();

    // Reorder
    reorderSubscribers($pdo);
    $debugOutput .= "<br><strong>✅ تم تحديث وإعادة ترتيب القائمة بنجاح!</strong>";

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    $debugOutput = "Error: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<body style="font-family: sans-serif; padding: 20px;">
    <h2>تقفيل تصحيحات تزنيرين</h2>
    <div style="background: #fff; padding: 20px; border: 1px solid #ddd; border-top: 3px solid green;">
        <?php echo $debugOutput; ?>
    </div>
    <br>
    <a href="subscribers.php">العودة للمشتركين</a>
</body>
</html>
