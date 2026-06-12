<?php
/**
 * Migration: Add PushBullet support to users table
 * Adds columns for storing PushBullet access tokens and device preferences
 */

require_once __DIR__ . '/../config.php';

try {
    $db = Database::getInstance()->getConnection();
    
    echo "Adding PushBullet columns to users table...\n";
    
    // Add pushbullet_token column
    $sql = "ALTER TABLE users 
            ADD COLUMN pushbullet_token VARCHAR(255) NULL AFTER email,
            ADD COLUMN pushbullet_device_iden VARCHAR(255) NULL AFTER pushbullet_token,
            ADD COLUMN pushbullet_enabled TINYINT(1) DEFAULT 0 AFTER pushbullet_device_iden";
    
    $db->exec($sql);
    
    echo "✓ PushBullet columns added successfully\n";
    echo "  - pushbullet_token: Stores user's PushBullet access token\n";
    echo "  - pushbullet_device_iden: Optional specific device to target\n";
    echo "  - pushbullet_enabled: Toggle for enabling/disabling notifications\n";
    
} catch (PDOException $e) {
    // Check if columns already exist
    if (strpos($e->getMessage(), 'Duplicate column') !== false) {
        echo "⚠ PushBullet columns already exist\n";
    } else {
        echo "✗ Error: " . $e->getMessage() . "\n";
        exit(1);
    }
}

echo "\nMigration completed!\n";
