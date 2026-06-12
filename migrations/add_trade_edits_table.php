<?php
/**
 * Migration: Add trade_edits table for audit trail
 * 
 * Tracks manual edits to trade fields (realized_pnl, current_roi, closed_at)
 * with full history of who changed what and when.
 * 
 * Created: 2026-03-06
 */

require_once __DIR__ . '/../config.php';

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    echo "Creating trade_edits table...\n";

    $sql = "CREATE TABLE IF NOT EXISTS trade_edits (
        id INT PRIMARY KEY AUTO_INCREMENT,
        trade_id INT NOT NULL,
        field_name VARCHAR(50) NOT NULL,
        old_value VARCHAR(255),
        new_value VARCHAR(255),
        edited_by INT NOT NULL,
        edited_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_trade_id (trade_id),
        INDEX idx_edited_at (edited_at),
        FOREIGN KEY (trade_id) REFERENCES trades(id) ON DELETE CASCADE,
        FOREIGN KEY (edited_by) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    $pdo->exec($sql);

    echo "✓ trade_edits table created successfully\n";
    echo "✓ Added indexes on trade_id and edited_at\n";
    echo "✓ Added foreign key constraints\n";

} catch (PDOException $e) {
    echo "✗ Migration failed: " . $e->getMessage() . "\n";
    exit(1);
}
