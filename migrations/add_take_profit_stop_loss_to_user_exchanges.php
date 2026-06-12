<?php
/**
 * Migration: Add take_profit and stop_loss fields to user_exchanges table
 * 
 * Adds:
 * - take_profit: DECIMAL(5,2) - Take profit percentage
 * - stop_loss: DECIMAL(5,2) - Stop loss percentage
 */

require_once __DIR__ . '/../config.php';

try {
    echo "Adding take_profit and stop_loss fields to user_exchanges table...\n";
    
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME,
        DB_USER,
        DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    
    // Check if take_profit column exists
    $stmt = $pdo->query("SHOW COLUMNS FROM user_exchanges LIKE 'take_profit'");
    if ($stmt->rowCount() > 0) {
        echo "✓ take_profit column already exists\n";
    } else {
        $pdo->exec("ALTER TABLE user_exchanges ADD COLUMN take_profit DECIMAL(5,2) DEFAULT 0.00 AFTER margin");
        echo "✓ Added take_profit column\n";
    }
    
    // Check if stop_loss column exists
    $stmt = $pdo->query("SHOW COLUMNS FROM user_exchanges LIKE 'stop_loss'");
    if ($stmt->rowCount() > 0) {
        echo "✓ stop_loss column already exists\n";
    } else {
        $pdo->exec("ALTER TABLE user_exchanges ADD COLUMN stop_loss DECIMAL(5,2) DEFAULT 0.00 AFTER take_profit");
        echo "✓ Added stop_loss column\n";
    }
    
    echo "\n✅ Migration completed successfully!\n";
    echo "\nTable structure:\n";
    
    $stmt = $pdo->query("DESCRIBE user_exchanges");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo "  - {$row['Field']}: {$row['Type']} " . 
             ($row['Null'] == 'YES' ? 'NULL' : 'NOT NULL') . 
             (isset($row['Default']) && $row['Default'] !== null ? " DEFAULT {$row['Default']}" : '') . 
             "\n";
    }
    
} catch (PDOException $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    exit(1);
}
