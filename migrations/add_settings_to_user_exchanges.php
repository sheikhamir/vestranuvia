<?php
/**
 * Migration: Add settings field to user_exchanges table
 * This field stores exchange-specific configuration as JSON
 */

require_once __DIR__ . '/../config.php';

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME,
        DB_USER,
        DB_PASS
    );
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    echo "Adding settings field to user_exchanges table...\n";

    $sql = "ALTER TABLE user_exchanges 
            ADD COLUMN settings TEXT NULL AFTER connection_status";

    $pdo->exec($sql);

    echo "✓ Settings field added successfully!\n";
    echo "Migration completed.\n";

} catch (PDOException $e) {
    echo "✗ Migration failed: " . $e->getMessage() . "\n";
    exit(1);
}
