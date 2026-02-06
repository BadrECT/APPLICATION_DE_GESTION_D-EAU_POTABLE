<?php
require_once 'config/db.php';

try {
    // Create expenses table for Electricity and Agent payments
    $sql = "CREATE TABLE IF NOT EXISTS expenses (
        id INT AUTO_INCREMENT PRIMARY KEY,
        category ENUM('electricity', 'agent') NOT NULL,
        amount DECIMAL(10,2) NOT NULL,
        month INT NOT NULL,
        year INT NOT NULL,
        description TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    $pdo->exec($sql);
    echo "Table 'expenses' created successfully.";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
