
<?php

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CartController.php';

// Check that a property ID was supplied
if (!isset($_GET['add_cart']) || !is_numeric($_GET['add_cart'])) {
    header("Location: ../index.php");
    exit();
}

$propertyId = (int) $_GET['add_cart'];

if ($propertyId <= 0) {
    header("Location: ../index.php");
    exit();
}

// Get the visitor's IP address
$ip = get_ip();

// Get the logged-in customer's ID, if available
$customerId = isset($_SESSION['customer_id'])
    ? (int) $_SESSION['customer_id']
    : null;

$cartController = new CartController();

// Check whether the property is already in the cart
if ($cartController->isInCart($propertyId, $ip)) {
    $_SESSION['cart_message'] = "This property is already in your cart.";
} else {
    // Add one plot to the cart
    $added = $cartController->addToCart(
        $propertyId,
        1,
        $ip,
        $customerId
    );

    $_SESSION['cart_message'] = $added
        ? "Property added to cart successfully."
        : "Unable to add this property to your cart.";
}

// Return to the previous page
$previousPage = $_SERVER['HTTP_REFERER'] ?? '../index.php';

header("Location: " . $previousPage);
exit();
