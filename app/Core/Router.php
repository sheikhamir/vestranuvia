<?php

namespace App\Core;

/**
 * Router Class
 * Handles routing and dispatching to controllers
 */
class Router {
    private $routes = [];
    
    /**
     * Add a GET route
     */
    public function get($route, $controller, $method = 'index') {
        $this->addRoute('GET', $route, $controller, $method);
    }
    
    /**
     * Add a POST route
     */
    public function post($route, $controller, $method = 'index') {
        $this->addRoute('POST', $route, $controller, $method);
    }
    
    /**
     * Add any method route
     */
    public function any($route, $controller, $method = 'index') {
        $this->addRoute('ANY', $route, $controller, $method);
    }
    
    /**
     * Add a route to the collection
     */
    private function addRoute($httpMethod, $route, $controller, $method) {
        $route = trim($route, '/');
        $this->routes[] = [
            'method' => $httpMethod,
            'route' => $route,
            'controller' => $controller,
            'action' => $method
        ];
    }
    
    /**
     * Dispatch the request to the appropriate controller
     */
    public function dispatch($url) {
        $url = trim($url, '/');
        $requestMethod = $_SERVER['REQUEST_METHOD'];
        
        foreach ($this->routes as $route) {
            // Check if HTTP method matches
            if ($route['method'] !== 'ANY' && $route['method'] !== $requestMethod) {
                continue;
            }
            
            // Simple route matching (exact match)
            if ($route['route'] === $url) {
                return $this->callController($route['controller'], $route['action']);
            }
            
            // Pattern matching for dynamic routes (e.g., user/{id})
            $pattern = preg_replace('/\{[a-zA-Z0-9_]+\}/', '([a-zA-Z0-9_-]+)', $route['route']);
            $pattern = '#^' . $pattern . '$#';
            
            if (preg_match($pattern, $url, $matches)) {
                array_shift($matches); // Remove full match
                return $this->callController($route['controller'], $route['action'], $matches);
            }
        }
        
        // No route found
        $this->notFound();
    }
    
    /**
     * Call the controller method
     */
    private function callController($controller, $method, $params = []) {
        $controllerFile = __DIR__ . '/../Controllers/' . $controller . '.php';
        
        // Controller should already be loaded, but check if file exists
        if (!file_exists($controllerFile)) {
            die("Controller not found: {$controller}");
        }
        
        // Controller is already loaded via router.php, just instantiate
        $controllerClass = "App\\Controllers\\" . $controller;
        
        if (!class_exists($controllerClass)) {
            die("Controller class not found: {$controllerClass}");
        }
        
        $controllerInstance = new $controllerClass();
        
        if (method_exists($controllerInstance, $method)) {
            call_user_func_array([$controllerInstance, $method], $params);
        } else {
            die("Method {$method} not found in controller {$controller}");
        }
    }
    
    /**
     * Show 404 page
     */
    private function notFound() {
        http_response_code(404);
        
        // Use View to render 404 page
        $view = new View();
        echo $view->render('errors/404');
        exit();
    }
}
