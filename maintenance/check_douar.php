<?php
require_once 'config/db.php';

try {
    // 1. Find Douar ID
    $stmt = $pdo->prepare("SELECT id, name_ar FROM douars WHERE name_ar LIKE ?");
    $stmt->execute(['%ترزاط%']);
    $douar = $stmt->fetch();

    if (!$douar) {
        die("Douar 'ترزاط' not found.");
    }
    
    echo "Found Douar: " . $douar['name_ar'] . " (ID: " . $douar['id'] . ")\n";
    $douarId = $douar['id'];

    // 2. See existing 'المختار جني' to copy pattern (meter/sub number style)
    $stmt = $pdo->prepare("SELECT * FROM subscribers WHERE full_name_ar LIKE ?");
    $stmt->execute(['%المختار جني%']);
    $existing = $stmt->fetchAll();

    echo "Existing 'المختار جني' records:\n";
    foreach ($existing as $sub) {
        echo "- ID: {$sub['id']}, SubNum: {$sub['subscription_number']}, Meter: {$sub['meter_number']}\n";
    }

    // 3. Get next available number for pattern gen (basic auto-increment logic for sub number if needed)
    $stmt = $pdo->query("SELECT MAX(id) as max_id FROM subscribers");
    $maxId = $stmt->fetchColumn();
    $nextId = $maxId + 1;
    
    // We need unique sub number and meter number. 
    // I will propose an insertion in the next step, but first I need this info.

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
