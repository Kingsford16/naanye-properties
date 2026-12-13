
<?php

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CartController.php';

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: " . BASE_URL . "/views/cart.php");
    exit();
}

// Get customer's IP address
$ip = get_ip();

// Initialize cart controller
$cartController = new CartController();

// Check whether any items were selected
if (!isset($_POST['remove']) || !is_array($_POST['remove']) || empty($_POST['remove'])) {

    $_SESSION['cart_message'] = "Please select at least one property to remove.";

    header("Location: " . BASE_URL . "/views/cart.php");
    exit();
}

// Remove selected properties
$removed = 0;

foreach ($_POST['remove'] as $productId) {

    $productId = filter_var($productId, FILTER_VALIDATE_INT);

    if ($productId === false || $productId <= 0) {
        continue;
    }

    if ($cartController->removeFromCart($productId, $ip)) {
        $removed++;
    }
}

// Set response message
if ($removed > 0) {
    $_SESSION['cart_message'] = "$removed cart item(s) removed successfully.";
} else {
    $_SESSION['cart_message'] = "No cart items were removed.";
}

// Return to cart page
header("Location: " . BASE_URL . "/views/cart.php");
exit();

