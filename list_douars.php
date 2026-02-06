<?php
require_once 'config/db.php';
$stmt = $pdo->query("SELECT id, name_ar FROM douars");
$douars = $stmt->fetchAll();
foreach ($douars as $d) {
    echo "ID: " . $d['id'] . " | Name: " . $d['name_ar'] . "\n";
}
?>
