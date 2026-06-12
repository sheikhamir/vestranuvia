<?php
/**
 * Front Controller / Entry Point
 * All requests are routed through this file
 */

// Start output buffering
ob_start();

// Define paths
define('ROOT_PATH', dirname(__DIR__));
define('APP_PATH', ROOT_PATH . '/app');
define('PUBLIC_PATH', __DIR__);

// Load router which handles all dependencies and routes
require_once __DIR__ . '/../router.php';
