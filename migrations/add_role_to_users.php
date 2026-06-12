<?php
/**
 * Migration: Add role column to users table
 * Adds a role ENUM column with values: admin, user, viewer
 * Default role is 'user'
 */

require_once __DIR__ . '/../config.php';

try {
    $db = Database::getInstance()->getConnection();

    // Check if the column already exists
    $stmt = $db->prepare(
        "SELECT COUNT(*) FROM information_schema.COLUMNS 
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'role'"
    );
    $stmt->execute();
    $exists = (bool) $stmt->fetchColumn();

    if ($exists) {
        echo "⚠ Column 'role' already exists on users table. Skipping.\n";
    } else {
        $db->exec(
            "ALTER TABLE users 
             ADD COLUMN role ENUM('admin', 'user', 'viewer') NOT NULL DEFAULT 'user' 
             AFTER is_active"
        );
        echo "✓ Added 'role' column to users table\n";
    }

    // Add an index on role for faster lookups
    $stmt = $db->prepare(
        "SELECT COUNT(*) FROM information_schema.STATISTICS 
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND INDEX_NAME = 'idx_role'"
    );
    $stmt->execute();
    $indexExists = (bool) $stmt->fetchColumn();

    if (!$indexExists) {
        $db->exec("ALTER TABLE users ADD INDEX idx_role (role)");
        echo "✓ Added index on 'role' column\n";
    }

    echo "✓ Migration complete\n";

} catch (PDOException $e) {
    echo "✗ Migration failed: " . $e->getMessage() . "\n";
    exit(1);
}
