<?php
require_once 'config.php';

// Redirect to dashboard if logged in, otherwise to login
if (isLoggedIn()) {
    redirect('dashboard');
} else {
    redirect('login');
}
