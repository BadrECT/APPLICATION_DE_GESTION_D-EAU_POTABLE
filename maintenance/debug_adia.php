<?php
require_once 'config/db.php';

$douarId = 8; 
$stmt = $pdo->prepare("SELECT COUNT(*) FROM subscribers WHERE douar_id = ?");
$stmt->execute([$douarId]);
echo "Total in DB for Douar $douarId: " . $stmt->fetchColumn();
?>
