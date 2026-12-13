
<?php

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../actions/recover_expired_cart_orders.php';
require_once __DIR__ . '/../controllers/CartController.php';

// Get customer's IP address
$ip = get_ip();

// Initialize cart controller
$cartController = new CartController();

// Retrieve cart items
$cartItems = $cartController->getCartItems($ip);

// Calculate cart total
$cartTotal = $cartController->getCartTotal($ip);

// Retrieve cart message, if available
$cartMessage = $_SESSION['cart_message'] ?? '';
$errorMessage = $_SESSION['error'] ?? '';

unset($_SESSION['cart_message']);
unset($_SESSION['error']);

// Include website header
include __DIR__ . '/layout/header.php';

?>

<style>
    .checkout-section {
        margin-top: 25px;
        display: flex;
        justify-content: flex-end;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
    }

    .checkout-button,
    .continue-shopping-button {
        display: inline-block;
        color: white;
        padding: 14px 25px;
        border-radius: 6px;
        text-decoration: none;
        font-weight: bold;
        text-align: center;
        transition: background 0.3s ease, transform 0.2s ease;
    }

    .checkout-button {
        background: #28a745;
    }

    .checkout-button:hover {
        background: #218838;
        color: white;
        transform: translateY(-2px);
    }

    .continue-shopping-button {
        background: #667eea;
    }

    .continue-shopping-button:hover {
        background: #4c5fd5;
        color: white;
        transform: translateY(-2px);
    }

    .cart-actions {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
        margin-top: 20px;
    }

    @media (max-width: 600px) {
        .checkout-section {
            flex-direction: column;
            align-items: stretch;
        }

        .checkout-button,
        .continue-shopping-button {
            width: 100%;
            box-sizing: border-box;
        }
    }
</style>

<section class="cart-section">

    <h2>My Shopping Cart</h2>

<?php if (!empty($errorMessage)): ?>

    <p class="cart-message" style="color: red;">
        <?php echo htmlspecialchars($errorMessage); ?>
    </p>

<?php endif; ?>

<?php if (!empty($cartMessage)): ?>

    <p class="cart-message">
        <?php echo htmlspecialchars($cartMessage); ?>
    </p>

<?php endif; ?>


    <?php if (!empty($cartItems)): ?>

        <form
            action="<?php echo BASE_URL; ?>/actions/remove_from_cart_action.php"
            method="POST"
        >

            <table class="cart-table">

                <thead>
                    <tr>
                        <th>Remove</th>
                        <th>Property</th>
                        <th>Price per Plot / Unit</th>
                        <th>Quantity</th>
                        <th>Subtotal</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($cartItems as $item): ?>

                        <?php

                        $unitPrice = (float) $item['property_price'];
                        $quantity = (int) $item['qty'];
                        $subtotal = $unitPrice * $quantity;

                        ?>

                        <tr>

                            <td>
                                <input
                                    type="checkbox"
                                    name="remove[]"
                                    value="<?php echo (int) $item['p_id']; ?>"
                                >
                            </td>

                            <td>

                                <img
                                    src="<?php echo BASE_URL; ?>/images/properties/<?php echo rawurlencode(basename($item['property_image'] ?? '')); ?>"
                                    alt="<?php echo htmlspecialchars($item['property_title']); ?>"
                                    width="80"
                                >

                                <br>

                                <?php echo htmlspecialchars($item['property_title']); ?>

                            </td>

                            <td>
                                GHS <?php echo number_format($unitPrice, 2); ?>
                            </td>

                            <td>

                                <input
                                    type="number"
                                    name="qty[<?php echo (int) $item['p_id']; ?>]"
                                    value="<?php echo $quantity; ?>"
                                    min="1"
                                    required
                                >

                                <input
                                    type="hidden"
                                    name="update[]"
                                    value="<?php echo (int) $item['p_id']; ?>"
                                >

                            </td>

                            <td>
                                GHS <?php echo number_format($subtotal, 2); ?>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>


            <h3>
                Cart Total:
                GHS <?php echo number_format($cartTotal, 2); ?>
            </h3>


            <div class="cart-actions">

                <button
                    type="submit"
                    formaction="<?php echo BASE_URL; ?>/actions/update_cart_action.php"
                    formmethod="POST"
                >
                    Update Cart
                </button>

                <button type="submit">
                    Remove Selected Items
                </button>

            </div>

        </form>


        <div class="checkout-section">

            <a
                href="<?php echo BASE_URL; ?>/index.php"
                class="continue-shopping-button"
            >
                Continue Shopping
            </a>

            <!-- Corrected cart checkout link -->
            <a
                href="<?php echo BASE_URL; ?>/views/cart_checkout.php"
                class="checkout-button"
            >
                Proceed to Checkout
            </a>

        </div>


    <?php else: ?>

        <p>Your cart is currently empty.</p>

        <a
            href="<?php echo BASE_URL; ?>/index.php"
            class="continue-shopping-button"
        >
            Browse Properties
        </a>

    <?php endif; ?>

</section>

<?php include __DIR__ . '/layout/footer.php'; ?>
