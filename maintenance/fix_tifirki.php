<?php
require_once 'config/db.php';
require_once 'utils/auto_renumber.php';

$douarId = 6; 
$debugOutput = "";

try {
    $pdo->beginTransaction();

    // Map of specific ID to correct name if possible, or string based
    $updates = [
        "بوستيد بكريم" => "بوسعيد بكريم",
        "عينية عمر" => "عنيية عمر",
        "مسجد تفريلي" => "مسجد تفركي",
        "مدرسة تفريلي" => "مدرسة تفركي"
    ];

    foreach ($updates as $old => $new) {
        $stmt = $pdo->prepare("UPDATE subscribers SET full_name_ar = ? WHERE full_name_ar LIKE ? AND douar_id = ?");
        $stmt->execute([$new, '%' . $old . '%', $douarId]);
        if ($stmt->rowCount() > 0) {
            $debugOutput .= "✅ Corrigé : $old -> $new<br>";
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
    <h2>Rapport Douar Tiferki</h2>
    <div style="border: 1px solid #ccc; padding: 15px; background: #f9f9f9;">
        <?php echo $debugOutput; ?>
    </div>
    <p><a href="subscribers.php">Retour aux abonnés</a></p>
</body>
</html>
