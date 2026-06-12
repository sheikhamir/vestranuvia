<?php
/**
 * API Token Authentication Middleware
 */

namespace App\Middleware;

class ApiAuthMiddleware {
    
    /**
     * Verify API token from request
     * 
     * @return bool True if authenticated, false otherwise
     */
    public static function authenticate() {
        $headers = getallheaders();
        
        // Check Authorization header
        $authHeader = $headers['Authorization'] ?? $headers['authorization'] ?? null;
        
        if (!$authHeader) {
            self::sendError('Missing Authorization header', 401);
            return false;
        }
        
        // Expected format: "Bearer YOUR_TOKEN"
        if (!preg_match('/Bearer\s+(.*)$/i', $authHeader, $matches)) {
            self::sendError('Invalid Authorization format. Use: Bearer YOUR_TOKEN', 401);
            return false;
        }
        
        $token = $matches[1];
        
        // Verify token against environment variable
        $validToken = $_ENV['API_TOKEN'] ?? getenv('API_TOKEN');
        
        if (empty($validToken)) {
            error_log('API_TOKEN not configured in environment');
            self::sendError('Server configuration error', 500);
            return false;
        }
        
        if (!hash_equals($validToken, $token)) {
            self::sendError('Invalid API token', 401);
            return false;
        }
        
        return true;
    }
    
    /**
     * Send JSON error response and exit
     */
    private static function sendError($message, $code) {
        http_response_code($code);
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'error' => $message,
            'code' => $code
        ]);
        exit;
    }
}
