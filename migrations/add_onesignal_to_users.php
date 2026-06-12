<?php
/**
 * Migration: Add OneSignal support to users table
 * Adds column for storing OneSignal player IDs (subscription IDs)
 */

require_once __DIR__ . '/../config.php';

try {
    $db = Database::getInstance()->getConnection();
    
    echo "Adding OneSignal column to users table...\n";
    
    // Add onesignal_player_id column
    $sql = "ALTER TABLE users 
            ADD COLUMN onesignal_player_id VARCHAR(255) NULL AFTER email,
            ADD COLUMN notifications_enabled TINYINT(1) DEFAULT 1 AFTER onesignal_player_id";
    
    $db->exec($sql);
    
    echo "✓ OneSignal columns added successfully\n";
    echo "  - onesignal_player_id: Stores user's OneSignal subscription ID\n";
    echo "  - notifications_enabled: Toggle for enabling/disabling notifications\n";
    
} catch (PDOException $e) {
    // Check if columns already exist
    if (strpos($e->getMessage(), 'Duplicate column') !== false) {
        echo "⚠ OneSignal columns already exist\n";
    } else {
        echo "✗ Error: " . $e->getMessage() . "\n";
        exit(1);
    }
}

echo "\nMigration completed!\n";
