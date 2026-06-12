<?php

namespace App\Controllers;

use App\Core\Controller;

/**
 * Home Controller
 * Handles the home page
 */
class HomeController extends Controller {
    
    /**
     * Show home page
     */
    public function index() {
        // Show landing page for non-authenticated users
        // Redirect to dashboard if logged in
        if (isset($_SESSION['user_id']) && !empty($_SESSION['user_id'])) {
            $this->redirect('/dashboard');
        } else {
            $this->view('home/index');
        }
    }
}
