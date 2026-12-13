
<?php

// Load shared database and website configuration
require_once __DIR__ . '/db_cred.php';
require_once __DIR__ . '/db_class.php';

// Start the session if it has not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Set up error logging
$errorDir = __DIR__ . '/../error';

if (!is_dir($errorDir)) {
    mkdir($errorDir, 0755, true);
}

ini_set('log_errors', '1');
ini_set('display_errors', '0');
ini_set('error_log', $errorDir . '/error.log');

error_reporting(E_ALL);


// Check whether a customer is logged in
function is_logged_in() {
    return isset($_SESSION['customer_id']);
}


// Protect pages that require login
function require_login() {
    if (!is_logged_in()) {
        header('Location: ' . BASE_URL . '/index.php');
        exit;
    }
}


// Protect pages that require administrator access
function require_admin() {
    if (!is_logged_in() || $_SESSION['user_role'] != 1) {
        header('Location: ' . BASE_URL . '/index.php');
        exit;
    }
}


// Redirect to another page
function redirect_to($url) {
    header('Location: ' . $url);
    exit;
}

// Get the customer's IP address
function get_ip() {
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        return $_SERVER['HTTP_CLIENT_IP'];
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        return trim(explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0]);
    } else {
        return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    }
}