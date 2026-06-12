<?php
/**
 * Migration: Replace the unique constraint on user_exchanges from
 *   (user_id, exchange_name, testnet)  →  (user_id, exchange_name, environment)
 *
 * The `environment` column and its data are already present (ENUM populated by a prior migration).
 * The old `testnet` column is NOT dropped — only the unique index is swapped.
 */

require_once __DIR__ . '/../config.php';

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME,
        DB_USER,
        DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    // 1. Drop the old unique constraint if it exists
    $indexes = $pdo->query("SHOW INDEX FROM user_exchanges WHERE Key_name = 'unique_user_exchange'")->fetchAll(PDO::FETCH_ASSOC);
    if (!empty($indexes)) {
        $pdo->exec("ALTER TABLE user_exchanges DROP INDEX unique_user_exchange");
        echo "Dropped old unique_user_exchange index (user_id, exchange_name, testnet)\n";
    } else {
        echo "Old unique_user_exchange index not found — skipping drop.\n";
    }

    // 2. Create the new unique constraint on (user_id, exchange_name, environment)
    $pdo->exec("ALTER TABLE user_exchanges ADD UNIQUE KEY unique_user_exchange_env (user_id, exchange_name, environment)");
    echo "Created new unique_user_exchange_env index (user_id, exchange_name, environment)\n";

    echo "Migration complete.\n";
} catch (PDOException $e) {
    echo "Migration failed: " . $e->getMessage() . "\n";
    exit(1);
}
