<?php
require_once 'config/db.php';

try {
    $stmt = $pdo->query("SELECT id, name_ar FROM douars");
    $douars = $stmt->fetchAll();
    
    echo "Existing Douars in DB:\n";
    foreach ($douars as $d) {
        echo "ID: " . $d['id'] . " - " . $d['name_ar'] . "\n";
    }

    echo "\n----------------\n";
    
    // Check total subscribers
    $count = $pdo->query("SELECT COUNT(*) FROM subscribers")->fetchColumn();
    echo "Total Subscribers: $count\n";

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
