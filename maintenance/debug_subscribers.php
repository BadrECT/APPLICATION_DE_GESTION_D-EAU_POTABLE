<?php
require_once 'config/db.php';

try {
    echo "Connected to database: " . DB_NAME . "\n";
    echo "Fetching last 5 subscribers ordered by ID DESC...\n\n";

    $stmt = $pdo->query("SELECT id, full_name_ar, subscription_number, created_at FROM subscribers ORDER BY id DESC LIMIT 5");
    $rows = $stmt->fetchAll();

    if (count($rows) > 0) {
        printf("%-5s | %-20s | %-20s | %s\n", "ID", "Name", "Sub Number", "Created At");
        echo str_repeat("-", 70) . "\n";
        foreach ($rows as $row) {
            printf("%-5d | %-20s | %-20s | %s\n", 
                $row['id'], 
                $row['full_name_ar'], 
                $row['subscription_number'], 
                $row['created_at']
            );
        }
    } else {
        echo "No subscribers found.\n";
    }

    // Check count
    $count = $pdo->query("SELECT COUNT(*) FROM subscribers")->fetchColumn();
    echo "\nTotal subscribers: $count\n";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
