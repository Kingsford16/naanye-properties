
<?php

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../actions/recover_expired_cart_orders.php';
require_once __DIR__ . '/../controllers/CartController.php';
require_once __DIR__ . '/../controllers/CartOrderController.php';

if (!is_logged_in()) {
    $_SESSION['error'] = 'Please log in to proceed with checkout.';
    redirect_to(BASE_URL . '/views/login.php');
}

$ip = get_ip();

$cartController = new CartController();
$validation = $cartController->validateCartForCheckout($ip);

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

$orderController = new CartOrderController();
$depositSummary = $orderController->getCartDepositSummary($ip);

$depositAmount = (float) ($depositSummary['deposit'] ?? 0);

$installmentAvailable =
    !empty($depositSummary['eligible']) &&
    $depositAmount > 0 &&
    $depositAmount <= $totalAmount;

/*
 * Calculate instalment interest.
 * Interest is charged once at 5% of the original cart total.
 */
$interestRate = 0.05;
$interestAmount = round($totalAmount * $interestRate, 2);
$installmentTotal = $totalAmount + $interestAmount;

$installmentBalance = $installmentTotal - $depositAmount;

require_once __DIR__ . '/layout/header.php';
?>

<style>
    .cart-checkout-container {
        max-width: 1100px;
        margin: 30px auto;
        padding: 20px;
    }

    .checkout-summary {
        background: #f8f9fa;
        padding: 20px;
        border-radius: 8px;
        margin-top: 20px;
    }

    .checkout-summary p {
        margin: 10px 0;
    }

    .interest-notice {
        color: #9a6500;
        background: #fff4d6;
        padding: 12px;
        border-radius: 6px;
        margin-top: 10px;
    }

    .checkout-actions {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
        margin-top: 25px;
    }

    .checkout-button,
    .continue-shopping-button {
        display: inline-block;
        padding: 12px 22px;
        border-radius: 6px;
        text-decoration: none;
        border: none;
        cursor: pointer;
        font-weight: bold;
    }

    .checkout-button {
        background: #173f35;
        color: white;
    }

    .continue-shopping-button {
        background: #d5a84b;
        color: #173f35;
    }

    @media (max-width: 600px) {
        .checkout-actions {
            flex-direction: column;
            align-items: stretch;
        }

        .checkout-button,
        .continue-shopping-button {
            text-align: center;
            width: 100%;
            box-sizing: border-box;
        }
    }
</style>

<div class="container cart-checkout-container">

    <h2>Cart Checkout</h2>

    <p>Please review your selected properties before payment.</p>

    <?php if (!empty($_SESSION['error'])): ?>
        <p class="alert alert-danger">
            <?php
            echo htmlspecialchars($_SESSION['error']);
            unset($_SESSION['error']);
            ?>
        </p>
    <?php endif; ?>

    <?php if (!empty($_SESSION['success'])): ?>
        <p class="alert alert-success">
            <?php
            echo htmlspecialchars($_SESSION['success']);
            unset($_SESSION['success']);
            ?>
        </p>
    <?php endif; ?>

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
                    $subtotal = (float) (
                        $item['subtotal'] ?? ($unitPrice * $quantity)
                    );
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

                        <td><?php echo $quantity; ?></td>

                        <td>
                            GHS <?php echo number_format($subtotal, 2); ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="checkout-summary">

        <h3>Payment Summary</h3>

        <p>
            Original Cart Total:
            <strong>
                GHS <?php echo number_format($totalAmount, 2); ?>
            </strong>
        </p>

    </div>

    <hr>

    <h3>Choose Your Payment Option</h3>

    <form method="POST"
          action="<?php echo BASE_URL; ?>/actions/cart_payment_action.php">

        <div style="margin-bottom:20px;">

            <label>
                <input type="radio"
                       name="payment_plan"
                       value="full"
                       checked>

                <strong>Full Payment</strong>
            </label>

            <p>
                Pay the complete amount:
                <strong>
                    GHS <?php echo number_format($totalAmount, 2); ?>
                </strong>
            </p>

            <p>No additional interest is charged.</p>

        </div>

        <?php if ($installmentAvailable): ?>

            <hr>

            <div style="margin-bottom:20px;">

                <label>
                    <input type="radio"
                           name="payment_plan"
                           value="installment">

                    <strong>Instalment Payment</strong>
                </label>

                <p>
                    Original Cart Total:
                    GHS <?php echo number_format($totalAmount, 2); ?>
                </p>

                <p>
                    Instalment Interest (5%):
                    <strong>
                        GHS <?php echo number_format($interestAmount, 2); ?>
                    </strong>
                </p>

                <p>
                    Total Including Interest:
                    <strong>
                        GHS <?php echo number_format($installmentTotal, 2); ?>
                    </strong>
                </p>

                <p>
                    Initial Deposit:
                    GHS <?php echo number_format($depositAmount, 2); ?>
                </p>

                <p>
                    Remaining Balance:
                    <strong>
                        GHS <?php echo number_format($installmentBalance, 2); ?>
                    </strong>
                </p>

                <div class="interest-notice">
                    Instalment payments attract a one-time 5% interest
                    charge. This interest is included in your total order
                    amount and is not charged again on subsequent payments.
                </div>

            </div>

        <?php else: ?>

            <p>
                Instalment payment is unavailable for this cart.
                Please choose full payment.
            </p>

        <?php endif; ?>

        <div class="checkout-actions">

            <a href="<?php echo BASE_URL; ?>/views/cart.php"
               class="continue-shopping-button">
                Back to Cart
            </a>

            <button type="submit" class="checkout-button">
                Continue to Payment
            </button>

        </div>

    </form>

</div>

<?php require_once __DIR__ . '/layout/footer.php'; ?>
