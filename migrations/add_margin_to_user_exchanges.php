<?php
/**
 * Migration: Add margin field to user_exchanges table
 * 
 * Adds:
 * - margin: ENUM('isolated', 'cross') - Margin type for trading (default: 'cross')
 */

require_once __DIR__ . '/../config.php';

try {
    echo "Adding margin field to user_exchanges table...\n";
    
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME,
        DB_USER,
        DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    
    // Check if column already exists
    $stmt = $pdo->query("SHOW COLUMNS FROM user_exchanges LIKE 'margin'");
    if ($stmt->rowCount() > 0) {
        echo "✓ margin column already exists\n";
    } else {
        $pdo->exec("ALTER TABLE user_exchanges ADD COLUMN margin ENUM('isolated', 'cross') DEFAULT 'cross' AFTER leverage");
        echo "✓ Added margin column\n";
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
