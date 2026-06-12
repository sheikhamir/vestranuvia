<?php
/**
 * Migration: add wallet_snapshot_id to user_exchanges
 *
 * Adds a nullable FK column that points to the initial wallet snapshot
 * captured the first time a user successfully tests their integration.
 * This column is write-once and never displayed in the UI.
 */

require_once __DIR__ . '/../config.php';

try {
    $pdo = \Database::getInstance()->getConnection();

    $pdo->exec("
        ALTER TABLE user_exchanges
        ADD COLUMN wallet_snapshot_id BIGINT(20) NULL DEFAULT NULL
            COMMENT 'FK to wallet_snapshots.id — captured on first successful connection test',
        ADD CONSTRAINT fk_ue_wallet_snapshot
            FOREIGN KEY (wallet_snapshot_id)
            REFERENCES wallet_snapshots(id)
            ON DELETE SET NULL
            ON UPDATE CASCADE
    ");

    echo "Migration applied: wallet_snapshot_id added to user_exchanges\n";
} catch (\Exception $e) {
    // Column already exists — idempotent re-run is safe
    if (strpos($e->getMessage(), 'Duplicate column') !== false ||
        strpos($e->getMessage(), 'already exists') !== false) {
        echo "Migration already applied (column exists). Skipping.\n";
    } else {
        echo "Migration failed: " . $e->getMessage() . "\n";
        exit(1);
    }
}
