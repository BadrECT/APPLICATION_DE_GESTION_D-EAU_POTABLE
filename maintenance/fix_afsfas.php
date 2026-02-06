<?php
require_once 'config/db.php';
require_once 'utils/auto_renumber.php';

$douarId = 7; // Afsfas
$debugOutput = "";

try {
    $pdo->beginTransaction();

    $updates = [
        "ابت عمر الزهرة" => "ايت عمر الزهرة",
        "ابنزي حسن" => "ابازي حسن",
        "اخراز حسن ايط" => "اخراز حسن ابط",
        "بوردقا عمر" => "بودرقا عمر",
        "اخراز عبد هللا بن مالك" => "اخراز عبد الله بن مالك",
        "اليووسفي محمد بن لحسن" => "اليوسفي محمد بن لحسن", // Check with % if exact fails
        "الووسفي محمد بن لحسن" => "اليوسفي محمد بن لحسن",
        "اليوسفي عبد هللا 1" => "اليوسفي عبد الله 1",
        "اليوسفي عبد هللا 2" => "اليوسفي عبد الله 2",
        "اليوسفي الحسين" => "البوسفي الحسين",
        "الووسفي سعيد" => "اليوسفي سعيد",
        "اختراز عمر بال 1" => "اخراز عمر بلا 1",
        "اختراز عمر بال 2" => "اخراز عمر بلا 2",
        "اختراز بحسين" => "اخراز بحسين",
        "اختراز سعيد بال" => "اخراز سعيد بلا",
        "اختراز مصطفى" => "اخراز مصطفى",
        "اختراز الحسين" => "اخراز الحسين",
        "اختراز حسن بن مالك" => "اخراز حسن بن مالك",
        "اختراز سعيد هوارة" => "اخراز سعيد هوارة",
        "اختراز عبد الله بن براهيم" => "اخراز عبد الله بن براهيم",
        "اباري إبراهيم" => "ابازي ابراهيم",
        "اباري الحسين" => "ابازي الحسين",
        "اباري عبد الكريم" => "ابازي عبد الكريم"
    ];

    $countFixed = 0;
    foreach ($updates as $old => $new) {
        $stmt = $pdo->prepare("UPDATE subscribers SET full_name_ar = ? WHERE full_name_ar LIKE ? AND douar_id = ?");
        $stmt->execute([$new, '%' . $old . '%', $douarId]);
        if ($stmt->rowCount() > 0) {
            $debugOutput .= "Fixed: $old -> $new<br>";
            $countFixed++;
        }
    }

    // Add missing instances
    $toAdd = ["اخراز لحسن بن علي", "ابازي الحسين"];
    foreach ($toAdd as $name) {
        // We know we need 2, so if we only have 1, add one.
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM subscribers WHERE full_name_ar = ? AND douar_id = ?");
        $stmt->execute([$name, $douarId]);
        $count = $stmt->fetchColumn();
        
        if ($count < 2) {
            $tempNum = 99500 + rand(1, 400);
            $tempMeter = 'M-AFS-' . rand(100, 999);
            $ins = $pdo->prepare("INSERT INTO subscribers (full_name_ar, douar_id, subscription_number, category, meter_number) VALUES (?, ?, ?, ?, ?)");
            $ins->execute([$name, $douarId, $tempNum, 'household', $tempMeter]);
            $debugOutput .= "Added missing instance: $name<br>";
        }
    }

    $pdo->commit();
    reorderSubscribers($pdo);
    echo "Report:<br>" . $debugOutput . "<br><b>Done. Total subscribers in Afsfas should be 56 now.</b>";

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo "Error: " . $e->getMessage();
}
?>
