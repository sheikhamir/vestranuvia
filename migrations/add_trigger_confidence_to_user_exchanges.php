<?php
/**
 * Migration: Add trigger_confidence to user_exchanges table
 * Adds a field to store the confidence threshold for signal triggers (0-100%)
 */

require_once __DIR__ . '/../config.php';

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME,
        DB_USER,
        DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    echo "Adding trigger_confidence column to user_exchanges table...\n";

    // Add trigger_confidence column after stop_loss
    $pdo->exec("
        ALTER TABLE user_exchanges 
        ADD COLUMN trigger_confidence DECIMAL(5,2) NULL DEFAULT 75.00 
        AFTER stop_loss
    ");
    echo "✓ Added trigger_confidence column\n";

    echo "✅ Migration completed successfully!\n";

    // Show updated table structure
    $stmt = $pdo->query("DESCRIBE user_exchanges");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "\nUpdated table structure:\n";
    foreach ($columns as $column) {
        echo "  - {$column['Field']} ({$column['Type']})\n";
    }

} catch (PDOException $e) {
    echo "❌ Migration failed: " . $e->getMessage() . "\n";
    exit(1);
}
