<?php
/**
 * Migration: Add stake fields to user_exchanges table
 * 
 * Adds:
 * - stake: ENUM('amount', 'percentage') - Which type of stake to use
 * - stake_amount: DECIMAL(20,8) - USDT amount to stake
 * - stake_percent: DECIMAL(5,2) - Percentage of balance to stake
 */

require_once __DIR__ . '/../config.php';

try {
    echo "Adding stake fields to user_exchanges table...\n";
    
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME,
        DB_USER,
        DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    
    // Check if columns already exist
    $stmt = $pdo->query("SHOW COLUMNS FROM user_exchanges LIKE 'stake'");
    if ($stmt->rowCount() > 0) {
        echo "✓ stake column already exists\n";
    } else {
        $pdo->exec("ALTER TABLE user_exchanges ADD COLUMN stake ENUM('amount', 'percentage') DEFAULT 'amount' AFTER settings");
        echo "✓ Added stake column\n";
    }
    
    $stmt = $pdo->query("SHOW COLUMNS FROM user_exchanges LIKE 'stake_amount'");
    if ($stmt->rowCount() > 0) {
        echo "✓ stake_amount column already exists\n";
    } else {
        $pdo->exec("ALTER TABLE user_exchanges ADD COLUMN stake_amount DECIMAL(20,8) DEFAULT 10.00 AFTER stake");
        echo "✓ Added stake_amount column\n";
    }
    
    $stmt = $pdo->query("SHOW COLUMNS FROM user_exchanges LIKE 'stake_percent'");
    if ($stmt->rowCount() > 0) {
        echo "✓ stake_percent column already exists\n";
    } else {
        $pdo->exec("ALTER TABLE user_exchanges ADD COLUMN stake_percent DECIMAL(5,2) DEFAULT 5.00 AFTER stake_amount");
        echo "✓ Added stake_percent column\n";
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
