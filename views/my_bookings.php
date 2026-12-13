
<?php




require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/BookingController.php';
require_once __DIR__ . '/../controllers/CartOrderController.php';

require_login();

$customerId = (int) $_SESSION['customer_id'];

$bookingController = new BookingController();
$cartOrderController = new CartOrderController();

$bookings = $bookingController->getCustomerBookings($customerId);
$cartOrders = $cartOrderController->getCustomerOrders($customerId);

require_once __DIR__ . '/layout/header.php';

?>

<div class="container">

    <h2>My Bookings</h2>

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

    <?php if (!empty($_SESSION['payment_notice'])): ?>
        <p class="alert alert-warning">
            <?php
            echo htmlspecialchars($_SESSION['payment_notice']);
            unset($_SESSION['payment_notice']);
            ?>
        </p>
    <?php endif; ?>


    <!-- INDIVIDUAL PROPERTY BOOKINGS -->

    <h3>Individual Property Bookings</h3>

    <?php if (!empty($bookings)): ?>

        <?php foreach ($bookings as $booking): ?>

            <?php
            $bookingId = (int) $booking['booking_id'];
            $payments = $bookingController->getBookingPayments($bookingId);

            $totalPrice = (float) $booking['total_price'];
            $totalPaid = (float) $booking['total_paid'];
            $balance = (float) $booking['outstanding_balance'];
            ?>

            <div class="booking-card">

                <h3>
                    <?php echo htmlspecialchars($booking['property_title']); ?>
                </h3>

                <p>
                    <strong>Booking #:</strong>
                    <?php echo $bookingId; ?>
                </p>

                <p>
                    <strong>Full Property Price:</strong>
                    GHS <?php echo number_format($totalPrice, 2); ?>
                </p>

                <p>
                    <strong>Required Deposit:</strong>
                    GHS <?php echo number_format((float) $booking['deposit_amount'], 2); ?>
                </p>

                <p>
                    <strong>Total Paid:</strong>
                    GHS <?php echo number_format($totalPaid, 2); ?>
                </p>

                <p>
                    <strong>Outstanding Balance:</strong>
                    GHS <?php echo number_format($balance, 2); ?>
                </p>

                <p>
                    <strong>Payment Status:</strong>
                    <?php
                    echo htmlspecialchars(
                        ucfirst(
                            str_replace(
                                '_',
                                ' ',
                                $booking['payment_status']
                            )
                        )
                    );
                    ?>
                </p>

                <p>
                    <strong>Booking Status:</strong>
                    <?php echo htmlspecialchars(ucfirst($booking['booking_status'])); ?>
                </p>

                <p>
                    <strong>Date Booked:</strong>
                    <?php echo htmlspecialchars($booking['created_at']); ?>
                </p>

                <?php if ($booking['booking_status'] === 'confirmed' && $balance > 0): ?>

                    <hr>

                    <h4>Make Another Payment</h4>

                    <form method="POST"
                          action="<?php echo BASE_URL; ?>/actions/pay_booking_balance_action.php">

                        <input type="hidden"
                               name="booking_id"
                               value="<?php echo $bookingId; ?>">

                        <label>Enter payment amount (GHS)</label>

                        <input type="number"
                               name="amount"
                               min="0.01"
                               max="<?php echo htmlspecialchars(number_format($balance, 2, '.', '')); ?>"
                               step="0.01"
                               required>

                        <button type="submit">Pay Instalment</button>

                    </form>

                <?php elseif ($balance <= 0 && $totalPrice > 0): ?>

                    <p><strong>This booking is fully paid.</strong></p>

                <?php endif; ?>

                <hr>

                <h4>Payment History</h4>

                <?php if (!empty($payments)): ?>

                    <div style="overflow-x:auto;">
                        <table class="table">

                            <thead>
                                <tr>
                                    <th>Reference</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                    <th>Channel</th>
                                    <th>Date Paid</th>
                                </tr>
                            </thead>

                            <tbody>
                                <?php foreach ($payments as $payment): ?>
                                    <tr>
                                        <td>
                                            <?php echo htmlspecialchars($payment['reference']); ?>
                                        </td>

                                        <td>
                                            <?php echo htmlspecialchars($payment['currency']); ?>
                                            <?php echo number_format((float) $payment['amount'], 2); ?>
                                        </td>

                                        <td>
                                            <?php echo htmlspecialchars(ucfirst($payment['payment_status'])); ?>
                                        </td>

                                        <td>
                                            <?php echo htmlspecialchars($payment['channel'] ?? 'Not available'); ?>
                                        </td>

                                        <td>
                                            <?php echo htmlspecialchars($payment['paid_at'] ?? 'Not paid'); ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>

                        </table>
                    </div>

                <?php else: ?>

                    <p>No payment attempts found.</p>

                <?php endif; ?>

            </div>

        <?php endforeach; ?>

    <?php else: ?>

        <p>You have no individual property bookings.</p>

    <?php endif; ?>


    <hr>

    <!-- CART ORDERS AND INSTALMENT PAYMENTS -->

    <h3>Cart Orders and Instalment Payments</h3>

    <?php if (!empty($cartOrders)): ?>

        <?php foreach ($cartOrders as $order): ?>

            <?php
            $orderId = (int) $order['order_id'];

            $orderItems = $cartOrderController->getOrderItems($orderId);
            $orderPayments = $cartOrderController->getOrderPayments($orderId);

            $baseAmount = (float) ($order['base_amount'] ?? $order['total_amount']);
            $interestAmount = (float) ($order['interest_amount'] ?? 0);
            $totalAmount = (float) $order['total_amount'];

            $totalPaid = (float) $order['total_paid'];
            $balance = (float) $order['outstanding_balance'];

            $paymentPlan = $order['payment_plan'] ?? 'full';
            $orderStatus = $order['order_status'];
            ?>

            <div class="booking-card">

                <h3>Cart Order #<?php echo $orderId; ?></h3>

                <p>
                    <strong>Order Date:</strong>
                    <?php echo htmlspecialchars($order['created_at']); ?>
                </p>

                <p>
                    <strong>Payment Plan:</strong>
                    <?php
                    echo htmlspecialchars(
                        $paymentPlan === 'installment'
                            ? 'Instalment Payment'
                            : 'Full Payment'
                    );
                    ?>
                </p>

                <p>
                    <strong>Order Status:</strong>
                    <?php
                    echo htmlspecialchars(
                        ucfirst(str_replace('_', ' ', $orderStatus))
                    );
                    ?>
                </p>

                <h4>Properties in this Order</h4>

                <?php if (!empty($orderItems)): ?>

                    <div style="overflow-x:auto;">
                        <table class="table">

                            <thead>
                                <tr>
                                    <th>Property</th>
                                    <th>Quantity</th>
                                    <th>Unit Price</th>
                                    <th>Subtotal</th>
                                </tr>
                            </thead>

                            <tbody>
                                <?php foreach ($orderItems as $item): ?>

                                    <tr>
                                        <td>
                                            <?php echo htmlspecialchars($item['property_title']); ?>
                                        </td>

                                        <td>
                                            <?php echo (int) $item['quantity']; ?>
                                        </td>

                                        <td>
                                            GHS <?php echo number_format((float) $item['unit_price'], 2); ?>
                                        </td>

                                        <td>
                                            GHS <?php echo number_format((float) $item['subtotal'], 2); ?>
                                        </td>
                                    </tr>

                                <?php endforeach; ?>
                            </tbody>

                        </table>
                    </div>

                <?php endif; ?>

                <hr>

                <h4>Order Payment Summary</h4>

                <p>
                    <strong>Original Property Price:</strong>
                    GHS <?php echo number_format($baseAmount, 2); ?>
                </p>

                <p>
                    <strong>Instalment Interest (5%):</strong>
                    GHS <?php echo number_format($interestAmount, 2); ?>
                </p>

                <p>
                    <strong>Total Order Amount:</strong>
                    GHS <?php echo number_format($totalAmount, 2); ?>
                </p>

                <p>
                    <strong>Total Successfully Paid:</strong>
                    GHS <?php echo number_format($totalPaid, 2); ?>
                </p>

                <p>
                    <strong>Outstanding Balance:</strong>
                    GHS <?php echo number_format($balance, 2); ?>
                </p>

                <?php if ($orderStatus === 'partially_paid' && $balance > 0): ?>

                    <hr>

                    <h4>Make Another Instalment Payment</h4>

                    <form method="POST"
                          action="<?php echo BASE_URL; ?>/actions/cart_instalment_payment_action.php">

                        <input type="hidden"
                               name="order_id"
                               value="<?php echo $orderId; ?>">

                        <label>Enter payment amount (GHS)</label>

                        <input type="number"
                               name="amount"
                               min="0.01"
                               max="<?php echo htmlspecialchars(number_format($balance, 2, '.', '')); ?>"
                               step="0.01"
                               required>

                        <p>
                            Maximum payment:
                            GHS <?php echo number_format($balance, 2); ?>
                        </p>

                        <button type="submit">
                            Pay Instalment
                        </button>

                    </form>

                <?php elseif ($orderStatus === 'paid' || $balance <= 0): ?>

                    <p>
                        <strong>This order is fully paid.</strong>
                    </p>

                <?php elseif ($orderStatus === 'pending'): ?>

                    <p>
                        Your initial payment is awaiting confirmation.
                        Please check again shortly.
                    </p>

                <?php elseif ($orderStatus === 'cancelled'): ?>

                    <p>
                        This order was cancelled.
                    </p>

                <?php endif; ?>

                <hr>

                <h4>Cart Order Payment History</h4>

                <?php if (!empty($orderPayments)): ?>

                    <div style="overflow-x:auto;">

                        <table class="table">

                            <thead>
                                <tr>
                                    <th>Reference</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                    <th>Channel</th>
                                    <th>Date Paid</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php foreach ($orderPayments as $payment): ?>

                                    <tr>
                                        <td>
                                            <?php echo htmlspecialchars($payment['reference']); ?>
                                        </td>

                                        <td>
                                            <?php echo htmlspecialchars($payment['currency']); ?>
                                            <?php echo number_format((float) $payment['amount'], 2); ?>
                                        </td>

                                        <td>
                                            <?php echo htmlspecialchars(ucfirst($payment['payment_status'])); ?>
                                        </td>

                                        <td>
                                            <?php echo htmlspecialchars($payment['channel'] ?? 'Not available'); ?>
                                        </td>

                                        <td>
                                            <?php echo htmlspecialchars($payment['paid_at'] ?? 'Not paid'); ?>
                                        </td>
                                    </tr>

                                <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>

                <?php else: ?>

                    <p>No payment attempts found.</p>

                <?php endif; ?>

            </div>

        <?php endforeach; ?>

    <?php else: ?>

        <p>You have no cart orders.</p>

    <?php endif; ?>

</div>

<?php require_once __DIR__ . '/layout/footer.php'; ?>
