<?php

namespace App\Controllers;

use App\Core\Controller;

/**
 * Auth Controller
 * Handles authentication (login, logout, register)
 */
class AuthController extends Controller {
    
    private $userModel;
    
    public function __construct() {
        $this->userModel = $this->model('User');
    }
    
    /**
     * Show login page
     */
    public function login() {
        // Redirect if already logged in
        if ($this->isLoggedIn()) {
            $this->redirect('/dashboard');
        }
        
        $data = [
            'error' => '',
            'success' => ''
        ];
        
        if ($this->isPost()) {
            $data = $this->handleLogin();
        }
        
        $this->view('auth/login', $data);
    }
    
    /**
     * Handle login form submission
     */
    private function handleLogin() {
        $username = $this->sanitize($this->post('username'));
        $password = $this->post('password');
        
        if (empty($username) || empty($password)) {
            return ['error' => 'Please enter both username and password', 'success' => ''];
        }
        
        try {
            $user = $this->userModel->findByUsernameOrEmail($username);
            
            if ($user && $this->userModel->verifyPassword($password, $user['password'])) {
                if ($user['is_active'] == 1) {
                    // Set session variables
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['email'] = $user['email'];
                    $_SESSION['full_name'] = $user['full_name'];
                    $_SESSION['user_role'] = $user['role'] ?? 'user';
                    
                    // Update last login
                    $this->userModel->updateLastLogin($user['id']);
                    
                    // Create session record
                    $this->userModel->createSession(
                        $user['id'],
                        session_id(),
                        $_SERVER['REMOTE_ADDR'] ?? '',
                        $_SERVER['HTTP_USER_AGENT'] ?? ''
                    );
                    
                    $this->redirect('/dashboard');
                } else {
                    return ['error' => 'Your account has been deactivated', 'success' => ''];
                }
            } else {
                return ['error' => 'Invalid username or password', 'success' => ''];
            }
        } catch (\PDOException $e) {
            error_log("Login error: " . $e->getMessage());
            return ['error' => 'An error occurred. Please try again later.', 'success' => ''];
        }
    }
    
    /**
     * Handle logout
     */
    public function logout() {
        if ($this->isLoggedIn()) {
            try {
                // Delete session record
                $this->userModel->deleteSession(session_id());
            } catch (\PDOException $e) {
                error_log("Logout error: " . $e->getMessage());
            }
            
            // Clear session
            $_SESSION = array();
            
            // Destroy session cookie
            if (isset($_COOKIE[session_name()])) {
                setcookie(session_name(), '', time() - 3600, '/');
            }
            
            session_destroy();
        }
        
        $this->redirect('/login');
    }
    
    /**
     * Check if user is logged in
     */
    private function isLoggedIn() {
        return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
    }
    
    /**
     * Sanitize input
     */
    private function sanitize($data) {
        return htmlspecialchars(strip_tags(trim($data)));
    }
}
