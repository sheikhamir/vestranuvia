<?php

namespace App\Models;

use App\Core\Model;

/**
 * User Model
 * Handles all user-related database operations
 */
class User extends Model {
    
    protected $table = 'users';
    
    /**
     * Find user by username or email
     */
    public function findByUsernameOrEmail($identifier) {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$identifier, $identifier]);
        return $stmt->fetch();
    }
    
    /**
     * Find user by username
     */
    public function findByUsername($username) {
        return $this->findWhere("username = ?", [$username]);
    }
    
    /**
     * Find user by email
     */
    public function findByEmail($email) {
        return $this->findWhere("email = ?", [$email]);
    }
    
    /**
     * Verify user password
     */
    public function verifyPassword($password, $hashedPassword) {
        return password_verify($password, $hashedPassword);
    }
    
    /**
     * Update last login time
     */
    public function updateLastLogin($userId) {
        $stmt = $this->db->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
        return $stmt->execute([$userId]);
    }
    
    /**
     * Check if user is active
     */
    public function isActive($userId) {
        $user = $this->find($userId);
        return $user && $user['is_active'] == 1;
    }
    
    /**
     * Create user session record
     */
    public function createSession($userId, $sessionId, $ipAddress, $userAgent) {
        $stmt = $this->db->prepare(
            "INSERT INTO user_sessions (user_id, session_id, ip_address, user_agent) VALUES (?, ?, ?, ?)"
        );
        return $stmt->execute([$userId, $sessionId, $ipAddress, $userAgent]);
    }
    
    /**
     * Delete user session
     */
    public function deleteSession($sessionId) {
        $stmt = $this->db->prepare("DELETE FROM user_sessions WHERE session_id = ?");
        return $stmt->execute([$sessionId]);
    }
    
    /**
     * Get active sessions count for a user
     */
    public function getActiveSessionsCount($userId) {
        $stmt = $this->db->prepare("SELECT COUNT(*) as count FROM user_sessions WHERE user_id = ?");
        $stmt->execute([$userId]);
        $result = $stmt->fetch();
        return $result['count'] ?? 0;
    }
    
    /**
     * Create a new user
     */
    public function createUser($data) {
        // Hash password if provided
        if (isset($data['password'])) {
            $data['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
        }
        
        // Set default values
        $data['created_at'] = date('Y-m-d H:i:s');
        $data['is_active'] = $data['is_active'] ?? 1;
        
        return $this->create($data);
    }
    
    /**
     * Update user password
     */
    public function updatePassword($userId, $newPassword) {
        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
        return $this->update($userId, ['password' => $hashedPassword]);
    }
    
    /**
     * Update PushBullet token for a user
     */
    public function updatePushBulletToken($userId, $token, $deviceIden = null) {
        $data = [
            'pushbullet_token' => $token,
            'pushbullet_enabled' => 1
        ];
        
        if ($deviceIden !== null) {
            $data['pushbullet_device_iden'] = $deviceIden;
        }
        
        return $this->update($userId, $data);
    }
    
    /**
     * Get PushBullet settings for a user
     */
    public function getPushBulletSettings($userId) {
        $user = $this->find($userId);
        
        if (!$user) {
            return null;
        }
        
        return [
            'token' => $user['pushbullet_token'] ?? null,
            'device_iden' => $user['pushbullet_device_iden'] ?? null,
            'enabled' => $user['pushbullet_enabled'] ?? 0
        ];
    }
    
    /**
     * Toggle PushBullet notifications
     */
    public function togglePushBullet($userId, $enabled) {
        return $this->update($userId, ['pushbullet_enabled' => $enabled ? 1 : 0]);
    }
    
    /**
     * Remove PushBullet token
     */
    public function removePushBulletToken($userId) {
        return $this->update($userId, [
            'pushbullet_token' => null,
            'pushbullet_device_iden' => null,
            'pushbullet_enabled' => 0
        ]);
    }
    
    /**
     * Check if user has PushBullet enabled
     */
    public function hasPushBulletEnabled($userId) {
        $user = $this->find($userId);
        return $user && 
               !empty($user['pushbullet_token']) && 
               $user['pushbullet_enabled'] == 1;
    }
    
    /**
     * Update OneSignal player ID for a user
     */
    public function updateOneSignalPlayerId($userId, $playerId) {
        return $this->update($userId, [
            'onesignal_player_id' => $playerId,
            'notifications_enabled' => 1
        ]);
    }
    
    /**
     * Get OneSignal player ID for a user
     */
    public function getOneSignalPlayerId($userId) {
        $user = $this->find($userId);
        return $user['onesignal_player_id'] ?? null;
    }
    
    /**
     * Toggle notifications
     */
    public function toggleNotifications($userId, $enabled) {
        return $this->update($userId, ['notifications_enabled' => $enabled ? 1 : 0]);
    }
    
    /**
     * Remove OneSignal player ID
     */
    public function removeOneSignalPlayerId($userId) {
        return $this->update($userId, [
            'onesignal_player_id' => null,
            'notifications_enabled' => 0
        ]);
    }
    
    /**
     * Check if user has notifications enabled
     */
    public function hasNotificationsEnabled($userId) {
        $user = $this->find($userId);
        return $user && 
               !empty($user['onesignal_player_id']) && 
               $user['notifications_enabled'] == 1;
    }
    
    /**
     * Get all users with notifications enabled
     */
    public function getUsersWithNotifications() {
        $stmt = $this->db->prepare(
            "SELECT id, username, email, onesignal_player_id 
             FROM users 
             WHERE onesignal_player_id IS NOT NULL 
             AND notifications_enabled = 1"
        );
        $stmt->execute();
        return $stmt->fetchAll();
    }

    // ============= ROLE METHODS =============

    /**
     * Valid roles for the platform
     */
    public static function validRoles() {
        return ['admin', 'user', 'viewer'];
    }

    /**
     * Get the role for a user
     */
    public function getRole($userId) {
        $user = $this->find($userId);
        return $user['role'] ?? 'user';
    }

    /**
     * Update the role for a user
     */
    public function updateRole($userId, $role) {
        if (!in_array($role, self::validRoles())) {
            return false;
        }
        return $this->update($userId, ['role' => $role]);
    }

    /**
     * Check if a user has a specific role
     */
    public function hasRole($userId, $role) {
        return $this->getRole($userId) === $role;
    }

    /**
     * Check if a user is an admin
     */
    public function isAdmin($userId) {
        return $this->hasRole($userId, 'admin');
    }

    /**
     * Get all users with a given role
     */
    public function getUsersByRole($role) {
        $stmt = $this->db->prepare(
            "SELECT id, username, email, full_name, is_active, role, created_at 
             FROM users WHERE role = ? ORDER BY username ASC"
        );
        $stmt->execute([$role]);
        return $stmt->fetchAll();
    }
}
