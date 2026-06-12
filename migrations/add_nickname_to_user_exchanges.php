<?php
/**
 * Migration: Add nickname field to user_exchanges table
 * 
 * Adds:
 * - nickname: VARCHAR(100) - User-friendly name to identify exchanges
 */

require_once __DIR__ . '/../config.php';

try {
    echo "Adding nickname field to user_exchanges table...\n";
    
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME,
        DB_USER,
        DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    
    // Check if column already exists
    $stmt = $pdo->query("SHOW COLUMNS FROM user_exchanges LIKE 'nickname'");
    if ($stmt->rowCount() > 0) {
        echo "✓ nickname column already exists\n";
    } else {
        $pdo->exec("ALTER TABLE user_exchanges ADD COLUMN nickname VARCHAR(100) NULL AFTER exchange_name");
        echo "✓ Added nickname column\n";
    }
    
    echo "\n✅ Migration completed successfully!\n";
    
} catch (PDOException $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    exit(1);
}
