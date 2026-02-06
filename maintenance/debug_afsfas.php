<?php
require_once 'config/db.php';

$douarId = 7; 
echo "Checking Douar ID: $douarId\n";

$stmt = $pdo->prepare("SELECT id, full_name_ar, subscription_number FROM subscribers WHERE douar_id = ? ORDER BY CAST(subscription_number AS UNSIGNED)");
$stmt->execute([$douarId]);
$subs = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "Total in DB for this Douar: " . count($subs) . "\n";
foreach ($subs as $s) {
    echo $s['subscription_number'] . ". " . $s['full_name_ar'] . " (ID: " . $s['id'] . ")\n";
}
?>
