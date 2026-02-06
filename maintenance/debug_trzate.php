<?php
require_once 'config/db.php';
$douarId = 9; 
$stmt = $pdo->prepare("SELECT COUNT(*) FROM subscribers WHERE douar_id = ?");
$stmt->execute([$douarId]);
echo "Total in DB for Trzate (Douar $douarId): " . $stmt->fetchColumn();
?>
