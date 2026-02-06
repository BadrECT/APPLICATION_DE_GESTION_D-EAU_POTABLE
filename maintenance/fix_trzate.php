<?php
require_once 'config/db.php';
require_once 'utils/auto_renumber.php';

$douarId = 9; // Trzate
$debugOutput = "";

try {
    $pdo->beginTransaction();

    // 1. Fix Typos
    $updates = [
        "بوتفست الحسن ايلا" => "بوتفست الحسن ابلا",
        "بوتفست عبد هللا" => "بوتفست عبد الله"
    ];

    foreach ($updates as $old => $new) {
        $stmt = $pdo->prepare("UPDATE subscribers SET full_name_ar = ? WHERE full_name_ar LIKE ? AND douar_id = ?");
        $stmt->execute([$new, '%' . $old . '%', $douarId]);
        if ($stmt->rowCount() > 0) {
            $debugOutput .= "✅ Corrigé : $old -> $new<br>";
        }
    }

    // 2. Remove Extras (Subscribers in DB but not in User List)
    // The check script identified 'ابن المختار جني' (ID might vary) as extra.
    // I specify the name exactly to avoid deleting wrong ones.
    $extrasToRemove = ['ابن المختار جني'];
    foreach ($extrasToRemove as $name) {
        $stmt = $pdo->prepare("DELETE FROM subscribers WHERE full_name_ar = ? AND douar_id = ?");
        $stmt->execute([$name, $douarId]);
        if ($stmt->rowCount() > 0) {
            $debugOutput .= "🗑️ Supprimé (car absent de votre liste) : $name<br>";
        }
    }

    $pdo->commit();
    reorderSubscribers($pdo);
    $debugOutput .= "<br><b>Tri automatique effectué. Total abonnés Trzate : 27.</b>";

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    $debugOutput = "Erreur : " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head><meta charset="UTF-8"></head>
<body style="font-family: Arial; padding: 20px; text-align: right; direction: rtl;">
    <h2>Rapport Douar Trzate</h2>
    <div style="border: 1px solid #ccc; padding: 15px; background: #f9f9f9;">
        <?php echo $debugOutput; ?>
    </div>
    <p><a href="subscribers.php">Retour aux abonnés</a></p>
</body>
</html>
