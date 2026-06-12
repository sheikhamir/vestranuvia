<?php
/**
 * Database Migration Script
 * Run this file once to create the necessary database tables
 */

require_once 'config.php';

try {
    $db = Database::getInstance()->getConnection();
    
    echo "Starting migration...\n";
    
    // Create users table
    $sql = "CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) NOT NULL UNIQUE,
        email VARCHAR(100) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        full_name VARCHAR(100),
        is_active TINYINT(1) DEFAULT 1,
        role ENUM('admin', 'user', 'viewer') NOT NULL DEFAULT 'user',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        last_login TIMESTAMP NULL,
        INDEX idx_username (username),
        INDEX idx_email (email),
        INDEX idx_role (role)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    $db->exec($sql);
    echo "✓ Users table created successfully\n";
    
    // Create sessions table for better session management
    $sql = "CREATE TABLE IF NOT EXISTS user_sessions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        session_id VARCHAR(255) NOT NULL,
        ip_address VARCHAR(45),
        user_agent VARCHAR(255),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        expires_at TIMESTAMP NULL,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        INDEX idx_session (session_id),
        INDEX idx_user (user_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    $db->exec($sql);
    echo "✓ User sessions table created successfully\n";
    
    // Check if default admin user exists
    $stmt = $db->prepare("SELECT COUNT(*) FROM users WHERE username = ?");
    $stmt->execute(['admin']);
    $count = $stmt->fetchColumn();
    
    if ($count == 0) {
        // Create default admin user (password: admin123)
        $password = password_hash('admin123', PASSWORD_DEFAULT);
        $stmt = $db->prepare("INSERT INTO users (username, email, password, full_name) VALUES (?, ?, ?, ?)");
        $stmt->execute(['admin', 'admin@' . str_replace(['http://', 'https://', '/'], '', APP_URL), $password, 'Administrator']);
        echo "✓ Default admin user created (username: admin, password: admin123)\n";
        echo "  ⚠ IMPORTANT: Please change the default password after first login!\n";
    }
    
    // Create price_alerts table
    $sql = "CREATE TABLE IF NOT EXISTS price_alerts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        pair VARCHAR(20) NOT NULL,
        pair_type ENUM('spot', 'futures') NOT NULL DEFAULT 'spot',
        condition_type ENUM(
            'price_above', 'price_below',
            '24h_rise', '24h_fall',
            '4h_rise', '4h_fall',
            '1h_rise', '1h_fall',
            '5m_rise', '5m_fall'
        ) NOT NULL,
        condition_value DECIMAL(20, 8) NOT NULL,
        frequency ENUM('repeat', 'one-time', 'once-daily') NOT NULL DEFAULT 'repeat',
        is_active TINYINT(1) DEFAULT 1,
        trigger_count INT DEFAULT 0,
        last_triggered_at TIMESTAMP NULL,
        last_triggered_price DECIMAL(20, 8) NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        INDEX idx_user_id (user_id),
        INDEX idx_pair (pair),
        INDEX idx_is_active (is_active),
        INDEX idx_created_at (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    $db->exec($sql);
    echo "✓ Price alerts table created successfully\n";
    
    echo "\nMigration completed successfully!\n";
    echo "You can now access the application.\n";
    
} catch (PDOException $e) {
    echo "Migration failed: " . $e->getMessage() . "\n";
    exit(1);
}
