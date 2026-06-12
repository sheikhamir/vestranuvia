<?php

namespace App\Controllers;

use App\Core\Controller;

/**
 * Subscription Controller
 * Handles subscription/pricing page
 */
class SubscriptionController extends Controller {
    
    /**
     * Show subscription plans
     */
    public function index() {
        
        // For now, just show the subscription page
        // In the future, we can add logic to check if user is logged in
        // and show their current plan
        
        $this->view('subscription/index', [
            'title' => 'Subscription Plans'
        ]);
    }
}
