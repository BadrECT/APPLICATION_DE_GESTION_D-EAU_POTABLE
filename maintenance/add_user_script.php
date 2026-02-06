<?php
require_once 'config/db.php';

try {
    echo "Starting insertion process...\n";

    // 1. Get Douar ID for 'ترزاط' (Terzat)
    $stmt = $pdo->prepare("SELECT id FROM douars WHERE name_ar LIKE ? LIMIT 1");
    $stmt->execute(['%ترزاط%']);
    $douarId = $stmt->fetchColumn();

    if (!$douarId) {
        die("Error: Douar 'ترزاط' not found!\n");
    }

    // 2. Calculate next Subscription Number
    // Try to find the max numeric part of subscription numbers to increment safely
    // This is a naive max + 1. 
    $stmtMax = $pdo->query("SELECT MAX(CAST(subscription_number AS UNSIGNED)) FROM subscribers");
    $maxNum = $stmtMax->fetchColumn();
    $nextSubNum = $maxNum ? ($maxNum + 1) : 1000; // Start at 1000 if none valid found

    // Generate a unique meter number (using timestamp to ensure uniqueness for now)
    $nextMeterNum = 'M-' . time(); 

    // 3. Insert the new subscriber
    $name = 'ابن المختار جني'; // The Son of Mokhtar
    
    $sql = "INSERT INTO subscribers (full_name_ar, douar_id, subscription_number, meter_number, category, status) 
            VALUES (?, ?, ?, ?, 'household', 'active')";
    
    $stmtInsert = $pdo->prepare($sql);
    $stmtInsert->execute([$name, $douarId, $nextSubNum, $nextMeterNum]);

    echo "Success! Added subscriber:\n";
    echo "Name: $name\n";
    echo "Douar ID: $douarId\n";
    echo "Subscription Number: $nextSubNum\n";
    echo "Meter Number: $nextMeterNum\n";

} catch (PDOException $e) {
    if ($e->getCode() == 23000) {
        echo "Error: Duplicate entry. Please try running again (it might generate a new random meter number).\n";
    } else {
        echo "Database Error: " . $e->getMessage() . "\n";
    }
}
?>
