<?php

/**
 * View Helper Functions
 * Global helper functions for views
 */

/**
 * Render a view using the template engine
 */
if (!function_exists('view')) {
    function view($view, $data = []) {
        $viewEngine = new \App\Core\View();
        return $viewEngine->render($view, $data);
    }
}

/**
 * Clear view cache
 */
if (!function_exists('clearViewCache')) {
    function clearViewCache() {
        $viewEngine = new \App\Core\View();
        $viewEngine->clearCache();
    }
}

/**
 * Get the old input value (for form repopulation)
 */
if (!function_exists('old')) {
    function old($key, $default = '') {
        return $_SESSION['old'][$key] ?? $default;
    }
}

/**
 * Generate a CSRF token
 */
if (!function_exists('csrf_token')) {
    function csrf_token() {
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
}

/**
 * Generate a CSRF token field
 */
if (!function_exists('csrf_field')) {
    function csrf_field() {
        return '<input type="hidden" name="csrf_token" value="' . csrf_token() . '">';
    }
}

/**
 * Check if user is authenticated
 */
if (!function_exists('auth')) {
    function auth() {
        return isset($_SESSION['user_id']);
    }
}

/**
 * Get current authenticated user ID
 */
if (!function_exists('userId')) {
    function userId() {
        return $_SESSION['user_id'] ?? null;
    }
}

/**
 * Get current authenticated username
 */
if (!function_exists('username')) {
    function username() {
        return $_SESSION['username'] ?? null;
    }
}

/**
 * Get the role of the current authenticated user
 */
if (!function_exists('userRole')) {
    function userRole() {
        return $_SESSION['user_role'] ?? 'user';
    }
}

/**
 * Check if the current authenticated user has a specific role
 */
if (!function_exists('hasRole')) {
    function hasRole($role) {
        return userRole() === $role;
    }
}

/**
 * Check if the current authenticated user is an admin
 */
if (!function_exists('isAdmin')) {
    function isAdmin() {
        return hasRole('admin');
    }
}

/**
 * Generate an asset URL
 */
if (!function_exists('asset')) {
    function asset($path) {
        return url('public/' . ltrim($path, '/'));
    }
}

/**
 * Flash a message to the session
 */
if (!function_exists('flash')) {
    function flash($key, $message) {
        $_SESSION['flash'][$key] = $message;
    }
}

/**
 * Get and clear a flash message
 */
if (!function_exists('getFlash')) {
    function getFlash($key, $default = null) {
        $message = $_SESSION['flash'][$key] ?? $default;
        unset($_SESSION['flash'][$key]);
        return $message;
    }
}

/**
 * Check if a flash message exists
 */
if (!function_exists('hasFlash')) {
    function hasFlash($key) {
        return isset($_SESSION['flash'][$key]);
    }
}

/**
 * Dump and die (for debugging)
 */
if (!function_exists('dd')) {
    function dd(...$vars) {
        echo '<pre>';
        foreach ($vars as $var) {
            var_dump($var);
        }
        echo '</pre>';
        die();
    }
}

/**
 * Dump variable (for debugging)
 */
if (!function_exists('dump')) {
    function dump(...$vars) {
        echo '<pre>';
        foreach ($vars as $var) {
            var_dump($var);
        }
        echo '</pre>';
    }
}
