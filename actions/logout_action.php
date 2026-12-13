
<?php

require_once __DIR__ . '/../core/core.php';

// Clear all session data
$_SESSION = array();

// Destroy the session
session_destroy();

// Return customer to homepage
redirect_to(BASE_URL . '/index.php');

?>
