<?php

/**
 * Migration: Create user_exchanges table
 * 
 * This table stores user exchange integrations (API keys for Binance, ByBit, etc.)
 * API keys are encrypted before storing in the database
 */

return [
    'up' => function($db) {
        $sql = "
            CREATE TABLE IF NOT EXISTS user_exchanges (
                id INT PRIMARY KEY AUTO_INCREMENT,
                user_id INT NOT NULL,
                exchange_name VARCHAR(50) NOT NULL,
                api_key TEXT NOT NULL,
                api_secret TEXT NOT NULL,
                is_testnet BOOLEAN DEFAULT 0,
                is_active BOOLEAN DEFAULT 1,
                last_tested_at DATETIME,
                test_status VARCHAR(50),
                test_message TEXT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                UNIQUE KEY unique_user_exchange (user_id, exchange_name, is_testnet),
                INDEX idx_user_id (user_id),
                INDEX idx_exchange_name (exchange_name),
                INDEX idx_is_active (is_active)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ";
        
        $db->exec($sql);
        return true;
    },
    
    'down' => function($db) {
        $sql = "DROP TABLE IF EXISTS user_exchanges;";
        $db->exec($sql);
        return true;
    }
];
