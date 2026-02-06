<?php
require_once 'config/db.php';
require_once 'utils/auto_renumber.php';

$douarId = 8; // Adia
$debugOutput = "";

try {
    $pdo->beginTransaction();

    // 1. Fix Typos
    $updates = [
        "هنيين محمد" => "هنين محمد",
        "هنيين عبد الله" => "هنين عبد الله",
        "سكناء ابث كاعنون" => "سكناء ايت كاعنون"
    ];

    foreach ($updates as $old => $new) {
        $stmt = $pdo->prepare("UPDATE subscribers SET full_name_ar = ? WHERE full_name_ar LIKE ? AND douar_id = ?");
        $stmt->execute([$new, '%' . $old . '%', $douarId]);
        if ($stmt->rowCount() > 0) {
            $debugOutput .= "✅ Corrigé : $old -> $new<br>";
        }
    }

    // 2. Add Missing
    $toAdd = ["بوسكيف عبد الله 2", "كاعنون الحاج محمد 2"];
    foreach ($toAdd as $name) {
        $stmt = $pdo->prepare("SELECT id FROM subscribers WHERE full_name_ar = ? AND douar_id = ?");
        $stmt->execute([$name, $douarId]);
        if (!$stmt->fetch()) {
            $tempNum = 99800 + rand(1, 100);
            $tempMeter = 'M-ADI-' . rand(100, 999);
            $ins = $pdo->prepare("INSERT INTO subscribers (full_name_ar, douar_id, subscription_number, category, meter_number) VALUES (?, ?, ?, ?, ?)");
            $ins->execute([$name, $douarId, $tempNum, 'household', $tempMeter]);
            $debugOutput .= "✅ Ajouté : $name<br>";
        }
    }

    $pdo->commit();
    reorderSubscribers($pdo);
    $debugOutput .= "<br><b>Tri automatique effectué.</b>";

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    $debugOutput = "Erreur : " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head><meta charset="UTF-8"></head>
<body style="font-family: Arial; padding: 20px; text-align: right; direction: rtl;">
    <h2>Rapport Douar Adia</h2>
    <div style="border: 1px solid #ccc; padding: 15px; background: #f9f9f9;">
        <?php echo $debugOutput; ?>
    </div>
    <p><a href="subscribers.php">Retour aux abonnés</a></p>
</body>
</html>
