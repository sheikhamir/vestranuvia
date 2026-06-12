<?php
/*
 * Migration: Create signal_analysis table
 */

require_once __DIR__ . '/../config.php';

try {
    $db = Database::getInstance()->getConnection();

    echo "Dropping existing signal_analysis table if exists...\n";
    $db->exec("DROP TABLE IF EXISTS signal_analysis");

    echo "Creating signal_analysis table...\n";

    $sql = "CREATE TABLE signal_analysis (
        id INT AUTO_INCREMENT PRIMARY KEY,
        signal_id INT NOT NULL,
        status VARCHAR(32) NOT NULL DEFAULT 'pending',
        logs LONGTEXT NULL,
        result LONGTEXT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX (signal_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    $db->exec($sql);

    echo "✓ signal_analysis table created successfully\n";
} catch (PDOException $e) {
    echo "✗ Error creating signal_analysis table: " . $e->getMessage() . "\n";
    exit(1);
}

echo "Migration completed!\n";
