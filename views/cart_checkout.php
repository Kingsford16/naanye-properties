
<?php

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../actions/recover_expired_cart_orders.php';
require_once __DIR__ . '/../controllers/CartController.php';

// Customers must log in before checking out
if (!is_logged_in()) {
    $_SESSION['error'] = 'Please log in to proceed with checkout.';
    redirect_to(BASE_URL . '/views/login.php');
}

$ip = get_ip();

$cartController = new CartController();
$validation = $cartController->validateCartForCheckout($ip);

// Check whether the cart is valid
if (!$validation || empty($validation['status'])) {
    $_SESSION['error'] = $validation['message']
        ?? 'Your cart could not be validated.';

    redirect_to(BASE_URL . '/views/cart.php');
}

$cartItems = $validation['items'];
$totalAmount = (float) $validation['total'];

if (empty($cartItems) || $totalAmount <= 0) {
    $_SESSION['error'] = 'Your cart is empty.';
    redirect_to(BASE_URL . '/views/cart.php');
}

require_once __DIR__ . '/layout/header.php';
?>

<div class="container cart-checkout-container">

    <h2>Cart Checkout</h2>

    <p>Please review your selected properties before proceeding to payment.</p>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Property</th>
                    <th>Category</th>
                    <th>Unit Price</th>
                    <th>Quantity</th>
                    <th>Subtotal</th>
                </tr>
            </thead>

            <tbody>
                <?php foreach ($cartItems as $item): ?>

                    <?php
                    $propertyTitle = $item['property_title'] ?? 'Property';
                    $categoryName = $item['cat_name'] ?? 'Property';
                    $unitPrice = (float) $item['property_price'];
                    $quantity = (int) $item['qty'];
                    $subtotal = (float) ($item['subtotal'] ?? ($unitPrice * $quantity));
                    ?>

                    <tr>
                        <td>
                            <?php echo htmlspecialchars($propertyTitle); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($categoryName); ?>
                        </td>

                        <td>
                            GHS <?php echo number_format($unitPrice, 2); ?>
                        </td>

                        <td>
                            <?php echo $quantity; ?>
                        </td>

                        <td>
                            GHS <?php echo number_format($subtotal, 2); ?>
                        </td>
                    </tr>

                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="checkout-total">
        <h3>
            Total Amount: GHS <?php echo number_format($totalAmount, 2); ?>
        </h3>
    </div>

    <div class="checkout-actions">

        <a href="<?php echo BASE_URL; ?>/views/cart.php"
           class="continue-shopping-button">
            Back to Cart
        </a>

        <form method="POST"
              action="<?php echo BASE_URL; ?>/actions/cart_payment_action.php">

            <button type="submit" class="checkout-button">
                Proceed to Payment
            </button>

        </form>

    </div>

</div>

<?php require_once __DIR__ . '/layout/footer.php'; ?>
