<?php
/**
 * Migration: Add archived fields to user_exchanges table
 *
 * Adds:
 * - archived: TINYINT(1) NOT NULL DEFAULT 0  - Soft-delete flag
 * - archived_at: TIMESTAMP NULL              - When the exchange was archived (UTC)
 *
 * Purpose:
 * Instead of hard-deleting exchange rows (which destroys linked trade history),
 * we now "archive" them so trades remain intact while the exchange is hidden
 * from the active integrations UI.
 */

require_once __DIR__ . '/../config.php';

try {
    echo "Adding archived fields to user_exchanges table...\n";

    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME,
        DB_USER,
        DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    // --- archived column ---
    $stmt = $pdo->query("SHOW COLUMNS FROM user_exchanges LIKE 'archived'");
    if ($stmt->rowCount() > 0) {
        echo "✓ archived column already exists\n";
    } else {
        $pdo->exec("ALTER TABLE user_exchanges ADD COLUMN archived TINYINT(1) NOT NULL DEFAULT 0 AFTER connection_status");
        echo "✓ Added archived column\n";
    }

    // --- archived_at column ---
    $stmt = $pdo->query("SHOW COLUMNS FROM user_exchanges LIKE 'archived_at'");
    if ($stmt->rowCount() > 0) {
        echo "✓ archived_at column already exists\n";
    } else {
        $pdo->exec("ALTER TABLE user_exchanges ADD COLUMN archived_at TIMESTAMP NULL DEFAULT NULL AFTER archived");
        echo "✓ Added archived_at column\n";
    }

    // Add an index on archived for fast filtering
    $stmt = $pdo->query("SHOW INDEX FROM user_exchanges WHERE Key_name = 'idx_archived'");
    if ($stmt->rowCount() > 0) {
        echo "✓ idx_archived index already exists\n";
    } else {
        $pdo->exec("ALTER TABLE user_exchanges ADD INDEX idx_archived (archived)");
        echo "✓ Added idx_archived index\n";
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
