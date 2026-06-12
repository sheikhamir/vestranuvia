<?php
/**
 * Migration: Add leverage field to user_exchanges table
 * 
 * Adds:
 * - leverage: DECIMAL(5,2) - Leverage multiplier (e.g., 1.00, 5.00, 10.00, 25.00, 50.00, 100.00)
 */

require_once __DIR__ . '/../config.php';

try {
    echo "Adding leverage field to user_exchanges table...\n";
    
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME,
        DB_USER,
        DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    
    // Check if column already exists
    $stmt = $pdo->query("SHOW COLUMNS FROM user_exchanges LIKE 'leverage'");
    if ($stmt->rowCount() > 0) {
        echo "✓ leverage column already exists\n";
    } else {
        $pdo->exec("ALTER TABLE user_exchanges ADD COLUMN leverage DECIMAL(5,2) DEFAULT 0.00 AFTER stake_percent");
        echo "✓ Added leverage column\n";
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
