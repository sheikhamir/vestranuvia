<?php

namespace App\Core;

/**
 * Base Controller Class
 * All controllers extend this class
 */
class Controller {
    
    /**
     * Load a view file using the template engine
     */
    protected function view($view, $data = []) {
        $viewEngine = new View();
        $output = $viewEngine->render($view, $data);
        error_log("Controller view method - Output length: " . strlen($output));
        echo $output;
    }
    
    /**
     * Load a model
     */
    protected function model($model) {
        $modelFile = __DIR__ . '/../Models/' . $model . '.php';
        if (file_exists($modelFile)) {
            require_once $modelFile;
            $modelClass = "App\\Models\\" . $model;
            return new $modelClass();
        } else {
            die("Model not found: " . $model);
        }
    }
    
    /**
     * Redirect to another URL
     */
    protected function redirect($url) {
        // If URL ends with .php, convert to slug
        if (substr($url, -4) === '.php') {
            $url = substr($url, 0, -4);
        }
        
        // Ensure URL starts with /
        if (!empty($url) && $url[0] !== '/') {
            $url = '/' . $url;
        }
        
        header("Location: " . $url);
        exit();
    }
    
    /**
     * Return JSON response
     */
    protected function json($data, $statusCode = 200) {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit();
    }
    
    /**
     * Get POST data
     */
    protected function post($key = null, $default = null) {
        if ($key === null) {
            return $_POST;
        }
        return $_POST[$key] ?? $default;
    }
    
    /**
     * Get GET data
     */
    protected function get($key = null, $default = null) {
        if ($key === null) {
            return $_GET;
        }
        return $_GET[$key] ?? $default;
    }
    
    /**
     * Check if request is POST
     */
    protected function isPost() {
        return $_SERVER['REQUEST_METHOD'] === 'POST';
    }
    
    /**
     * Check if request is GET
     */
    protected function isGet() {
        return $_SERVER['REQUEST_METHOD'] === 'GET';
    }
}
