<?php
require_once 'config/db.php';
require_once 'utils/auto_renumber.php';

$douarId = 6; // Tifirki
$debugOutput = "";

try {
    $pdo->beginTransaction();

    $updates = [
        "بوستيد بكريم" => "بوسعيد بكريم",
        "عينية عمر" => "عنيية عمر",
        "مسجد تفريلي" => "مسجد تفركي",
        "مدرسة تفريلي" => "مدرسة تفركي"
    ];

    $countFixed = 0;

    foreach ($updates as $old => $new) {
        $stmt = $pdo->prepare("UPDATE subscribers SET full_name_ar = ? WHERE full_name_ar LIKE ? AND douar_id = ?");
        // Using % on both sides to catch space issues
        $stmt->execute([$new, '%' . trim($old) . '%', $douarId]);
        
        if ($stmt->rowCount() > 0) {
            $debugOutput .= "Fixed: $old<br>";
            $countFixed++;
        }
    }

    $pdo->commit();
    reorderSubscribers($pdo);
    echo "Done. Fixed $countFixed names.";

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo "Error: " . $e->getMessage();
}
?>
