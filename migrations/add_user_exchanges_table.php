<?php

class AddUserExchangesTable {
    private $db;

    public function __construct($db) {
        $this->db = $db;
    }

    public function up() {
        $sql = "
            CREATE TABLE IF NOT EXISTS user_exchanges (
                id INT PRIMARY KEY AUTO_INCREMENT,
                user_id INT NOT NULL,
                exchange_name VARCHAR(50) NOT NULL,
                api_key LONGTEXT NOT NULL,
                api_secret LONGTEXT NOT NULL,
                testnet BOOLEAN DEFAULT 0,
                is_active BOOLEAN DEFAULT 1,
                last_tested_at DATETIME NULL,
                connection_status VARCHAR(20) DEFAULT 'untested',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                UNIQUE KEY unique_user_exchange (user_id, exchange_name, testnet),
                INDEX idx_user_id (user_id),
                INDEX idx_exchange (exchange_name)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ";

        try {
            $this->db->exec($sql);
            return true;
        } catch (Exception $e) {
            echo "Error creating user_exchanges table: " . $e->getMessage();
            return false;
        }
    }

    public function down() {
        $sql = "DROP TABLE IF EXISTS user_exchanges;";
        try {
            $this->db->exec($sql);
            return true;
        } catch (Exception $e) {
            echo "Error dropping user_exchanges table: " . $e->getMessage();
            return false;
        }
    }
}
