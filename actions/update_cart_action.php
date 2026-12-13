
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

// Check submitted quantity and update arrays
if (
    !isset($_POST['qty'], $_POST['update']) ||
    !is_array($_POST['qty']) ||
    !is_array($_POST['update'])
) {
    $_SESSION['cart_message'] = "Invalid cart update request.";

    header("Location: " . BASE_URL . "/views/cart.php");
    exit();
}

$updated = 0;
$invalid = 0;

// Update each selected cart item's quantity
foreach ($_POST['update'] as $productId) {

    $productId = filter_var($productId, FILTER_VALIDATE_INT);

    if (
        $productId === false ||
        $productId <= 0 ||
        !isset($_POST['qty'][$productId]) ||
        !is_scalar($_POST['qty'][$productId])
    ) {
        $invalid++;
        continue;
    }

    $newQty = filter_var(
        $_POST['qty'][$productId],
        FILTER_VALIDATE_INT
    );

    if ($newQty === false || $newQty < 1) {
        $invalid++;
        continue;
    }

    if ($cartController->updateQty($productId, $newQty, $ip)) {
        $updated++;
    } else {
        $invalid++;
    }
}

// Set response message
if ($updated > 0 && $invalid === 0) {
    $_SESSION['cart_message'] = "Cart quantities updated successfully.";
} elseif ($updated > 0) {
    $_SESSION['cart_message'] = "Some quantities were updated, but others could not be updated.";
} else {
    $_SESSION['cart_message'] = "No quantities were updated. Please check your entries.";
}

// Return to cart page
header("Location: " . BASE_URL . "/views/cart.php");
exit();

