<?php
require_once 'config/db.php';

// The requested order of Douars
$douarOrder = [
    'دوار تزنرين',        // 1
    'دوار تيرزاط',        // 2 (or ترزاط)
    'دوار تفركي',         // 3
    'دوار افسفاس',        // 4
    'دوار الديا',         // 5 (or أديا)
    'دوار تاوريرت',       // 6 part A
    'دوار اغزرا'          // 6 part B (Grouping them together at the end as requested)
];

try {
    $pdo->beginTransaction();

    // 1. Fetch all subscribers with their Douar names
    $sql = "SELECT s.id, d.name_ar as douar_name 
            FROM subscribers s 
            LEFT JOIN douars d ON s.douar_id = d.id";
    $subscribers = $pdo->query($sql)->fetchAll();

    echo "Found " . count($subscribers) . " subscribers.\n";

    // 2. Sort subscribers based on the custom Douar order
    usort($subscribers, function($a, $b) use ($douarOrder) {
        $douarA = normalizeName($a['douar_name']);
        $douarB = normalizeName($b['douar_name']);

        $indexA = getDouarIndex($douarA, $douarOrder);
        $indexB = getDouarIndex($douarB, $douarOrder);

        if ($indexA === $indexB) {
            // If same Douar, sort Alphabetically by Name
            return strcmp($a['full_name_ar'], $b['full_name_ar']);
        }
        return $indexA - $indexB;
    });

    // 3. Update subscription numbers
    // First, clear all existing numbers to avoids unique constraint collision (set to temporary values)
    // We update to "TEMP_{id}" first
    echo "clearing old numbers to avoid conflicts...\n";
    foreach ($subscribers as $sub) {
        $tempNum = "TEMP_" . $sub['id'];
        $stmt = $pdo->prepare("UPDATE subscribers SET subscription_number = ? WHERE id = ?");
        $stmt->execute([$tempNum, $sub['id']]);
    }

    // Now assign the sequential numbers 1, 2, 3...
    echo "Assigning new sequential numbers...\n";
    $counter = 1;
    foreach ($subscribers as $sub) {
        $stmt = $pdo->prepare("UPDATE subscribers SET subscription_number = ? WHERE id = ?");
        $stmt->execute([$counter, $sub['id']]);
        
        // Optional: Print progress for some records
        if ($counter <= 5 || $counter > count($subscribers) - 5) {
             echo "Assigned #$counter to ID {$sub['id']} ({$sub['douar_name']})\n";
        }
        $counter++;
    }

    $pdo->commit();
    echo "Successfully renumbered " . ($counter - 1) . " subscribers according to Douar order.\n";

} catch (Exception $e) {
    $pdo->rollBack();
    echo "Error: " . $e->getMessage();
}

// ---------------------------------------------------------
// Helper Functions
// ---------------------------------------------------------

function getDouarIndex($dbName, $orderList) {
    foreach ($orderList as $index => $orderName) {
        // Check if the order name (e.g. "دوار تيرزاط") contains the DB name (e.g. "ترزاط") 
        // or vice versa. Normalizing spaces.
        if (mb_strpos($orderName, $dbName) !== false || mb_strpos($dbName, $orderName) !== false) {
            return $index;
        }
        
        // Special manual checks for common variations if strict match fails
        if (containsRoughly($dbName, $orderName)) {
            return $index;
        }
    }
    return 999; // Put at the end if not found
}

function normalizeName($str) {
    return trim($str);
}

function containsRoughly($haystack, $needle) {
    // Remove "دوار" and spaces for comparison
    $cleanH = str_replace(['دوار', ' '], '', $haystack);
    $cleanN = str_replace(['دوار', ' '], '', $needle);
    return (mb_strpos($cleanH, $cleanN) !== false || mb_strpos($cleanN, $cleanH) !== false);
}
?>
