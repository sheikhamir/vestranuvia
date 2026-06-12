<?php
/**
 * PHPUnit Bootstrap File
 * Loads necessary files and sets up testing environment
 */

// Set up autoloader
require_once __DIR__ . '/../vendor/autoload.php';

// Load config
require_once __DIR__ . '/../config.php';

// Start session for testing
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Define testing constants
define('TESTING', true);
