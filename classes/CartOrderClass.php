
<?php

require_once __DIR__ . '/../core/db_class.php';

class CartOrderClass extends Database
{
    /*
     * Calculate the initial deposit for the customer's cart.
     */
    public function getCartDepositSummary($ip)
    {
        $sql = "SELECT c.qty, p.deposit_amount, p.property_price
                FROM cart c
                INNER JOIN properties p
                    ON c.p_id = p.property_id
                WHERE c.ip_add = ?";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            return [
                'eligible' => false,
                'deposit' => 0,
                'message' => 'Could not calculate the deposit.'
            ];
        }

        $stmt->bind_param("s", $ip);
        $stmt->execute();

        $result = $stmt->get_result();

        $depositTotal = 0;
        $hasItems = false;
        $eligible = true;

        while ($row = $result->fetch_assoc()) {
            $hasItems = true;

            $quantity = (int) $row['qty'];
            $deposit = (float) $row['deposit_amount'];

            if ($quantity <= 0 || $deposit <= 0) {
                $eligible = false;
                break;
            }

            $depositTotal += $deposit * $quantity;
        }

        $stmt->close();

        if (!$hasItems || !$eligible || $depositTotal <= 0) {
            return [
                'eligible' => false,
                'deposit' => 0,
                'message' => 'Instalment payment is not available for every property in your cart. Please choose full payment.'
            ];
        }

        return [
            'eligible' => true,
            'deposit' => round($depositTotal, 2),
            'message' => ''
        ];
    }


    /*
     * Create a cart order and reserve the selected properties.
     * Full payment has no interest.
     * Instalment payment attracts a one-time 5% interest charge.
     */
    public function createOrderFromCart(
        $customerId,
        $ip,
        $reference,
        $paymentPlan = 'full'
    ) {
        $paymentPlan = strtolower(trim($paymentPlan));

        if (!in_array($paymentPlan, ['full', 'installment'], true)) {
            return [
                'status' => false,
                'message' => 'Invalid payment option.'
            ];
        }

        $this->conn->begin_transaction();

        try {
            $sql = "SELECT
                        c.p_id,
                        c.qty,
                        p.property_title,
                        p.property_cat,
                        p.property_price,
                        p.deposit_amount,
                        p.available_plots,
                        p.reserved_plots,
                        p.property_status
                    FROM cart c
                    INNER JOIN properties p
                        ON c.p_id = p.property_id
                    WHERE c.ip_add = ?
                    FOR UPDATE";

            $stmt = $this->conn->prepare($sql);

            if (!$stmt) {
                throw new Exception('Could not read cart items.');
            }

            $stmt->bind_param("s", $ip);
            $stmt->execute();

            $result = $stmt->get_result();

            $items = [];
            $baseAmount = 0;
            $depositTotal = 0;

            while ($item = $result->fetch_assoc()) {
                $quantity = (int) $item['qty'];
                $price = (float) $item['property_price'];
                $deposit = (float) $item['deposit_amount'];

                if ($quantity <= 0) {
                    throw new Exception('Invalid property quantity.');
                }

                if ($item['property_status'] !== 'available') {
                    throw new Exception(
                        $item['property_title'] . ' is no longer available.'
                    );
                }

                $available = (int) $item['available_plots'];
                $reserved = (int) $item['reserved_plots'];

                if (($available - $reserved) < $quantity) {
                    throw new Exception(
                        'There are not enough available plots for ' .
                        $item['property_title'] . '.'
                    );
                }

                // Category 1 represents land.
                if ((int) $item['property_cat'] !== 1 && $quantity !== 1) {
                    throw new Exception(
                        'Only one unit can be selected for houses.'
                    );
                }

                $subtotal = round($price * $quantity, 2);

                $baseAmount += $subtotal;
                $depositTotal += $deposit * $quantity;

                if ($paymentPlan === 'installment' && $deposit <= 0) {
                    throw new Exception(
                        'Instalment payment is unavailable because ' .
                        $item['property_title'] .
                        ' does not have a required deposit amount.'
                    );
                }

                $items[] = [
                    'property_id' => (int) $item['p_id'],
                    'quantity' => $quantity,
                    'unit_price' => $price,
                    'subtotal' => $subtotal
                ];
            }

            $stmt->close();

            if (empty($items) || $baseAmount <= 0) {
                throw new Exception('Your cart is empty.');
            }

            $baseAmount = round($baseAmount, 2);

            // Apply 5% interest once, only for instalment orders.
            $interestAmount = ($paymentPlan === 'installment')
                ? round($baseAmount * 0.05, 2)
                : 0.00;

            $totalAmount = round(
                $baseAmount + $interestAmount,
                2
            );

            // Full payment pays the entire order.
            // Instalment payment starts with the required deposits.
            $paymentAmount = ($paymentPlan === 'full')
                ? $totalAmount
                : round($depositTotal, 2);

            if (
                $paymentAmount <= 0 ||
                $paymentAmount > $totalAmount
            ) {
                throw new Exception('Invalid payment amount.');
            }

            // Create the order with a 10-second payment window.
            $sql = "INSERT INTO property_orders
                    (
                        customer_id,
                        base_amount,
                        interest_amount,
                        total_amount,
                        payment_plan,
                        order_status,
                        expires_at,
                        inventory_committed
                    )
                    VALUES
                    (
                        ?,
                        ?,
                        ?,
                        ?,
                        ?,
                        'processing',
                        DATE_ADD(NOW(), INTERVAL 10 SECOND),
                        0
                    )";

            $stmt = $this->conn->prepare($sql);

            if (!$stmt) {
                throw new Exception('Could not create the order.');
            }

            $stmt->bind_param(
                "iddds",
                $customerId,
                $baseAmount,
                $interestAmount,
                $totalAmount,
                $paymentPlan
            );

            $stmt->execute();

            $orderId = $this->conn->insert_id;
            $stmt->close();

            // Save each selected property.
            $sql = "INSERT INTO property_order_items
                    (
                        order_id,
                        property_id,
                        quantity,
                        unit_price,
                        subtotal
                    )
                    VALUES (?, ?, ?, ?, ?)";

            $itemStmt = $this->conn->prepare($sql);

            if (!$itemStmt) {
                throw new Exception('Could not save order items.');
            }

            foreach ($items as $item) {
                $itemStmt->bind_param(
                    "iiidd",
                    $orderId,
                    $item['property_id'],
                    $item['quantity'],
                    $item['unit_price'],
                    $item['subtotal']
                );

                $itemStmt->execute();
            }

            $itemStmt->close();

            // Temporarily reserve the selected inventory.
            $sql = "UPDATE properties
                    SET reserved_plots = reserved_plots + ?
                    WHERE property_id = ?
                    AND available_plots - reserved_plots >= ?";

            $reserveStmt = $this->conn->prepare($sql);

            if (!$reserveStmt) {
                throw new Exception('Could not reserve properties.');
            }

            foreach ($items as $item) {
                $reserveStmt->bind_param(
                    "iii",
                    $item['quantity'],
                    $item['property_id'],
                    $item['quantity']
                );

                $reserveStmt->execute();

                if ($reserveStmt->affected_rows !== 1) {
                    throw new Exception(
                        'A property is no longer available. Please try again.'
                    );
                }
            }

            $reserveStmt->close();

            // Save the initial Paystack payment record.
            $currency = 'GHS';

            $sql = "INSERT INTO order_payments
                    (
                        order_id,
                        reference,
                        amount,
                        currency,
                        payment_status
                    )
                    VALUES (?, ?, ?, ?, 'processing')";

            $stmt = $this->conn->prepare($sql);

            if (!$stmt) {
                throw new Exception('Could not create payment record.');
            }

            $stmt->bind_param(
                "isds",
                $orderId,
                $reference,
                $paymentAmount,
                $currency
            );

            $stmt->execute();
            $stmt->close();

            $this->conn->commit();

            return [
                'status' => true,
                'order_id' => $orderId,
                'base_amount' => $baseAmount,
                'interest_amount' => $interestAmount,
                'total' => $totalAmount,
                'payment_amount' => $paymentAmount,
                'payment_plan' => $paymentPlan,
                'reference' => $reference,
                'message' => 'Order created successfully.'
            ];

        } catch (Throwable $e) {
            $this->conn->rollback();

            error_log('Cart order creation error: ' . $e->getMessage());

            return [
                'status' => false,
                'message' => $e->getMessage()
            ];
        }
    }


    /*
     * Retrieve a payment using its unique Paystack reference.
     */
    public function getPaymentByReference($reference)
    {
        $sql = "SELECT
                    op.order_payment_id,
                    op.order_id,
                    op.reference,
                    op.amount,
                    op.currency,
                    op.payment_status,
                    po.customer_id,
                    po.order_status
                FROM order_payments op
                INNER JOIN property_orders po
                    ON op.order_id = po.order_id
                WHERE op.reference = ?
                LIMIT 1";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            return false;
        }

        $stmt->bind_param("s", $reference);
        $stmt->execute();

        $payment = $stmt->get_result()->fetch_assoc();

        $stmt->close();

        return $payment ?: false;
    }


    /*
     * Record a successful payment.
     * Inventory is committed only once, on the first successful payment.
     * Paystack must verify the transaction before this method is called.
     */
    public function markPaymentPaid($reference, $channel = null)
    {
        $this->conn->begin_transaction();

        try {
            $sql = "SELECT
                        op.order_id,
                        op.payment_status,
                        po.total_amount,
                        po.order_status,
                        po.inventory_committed
                    FROM order_payments op
                    INNER JOIN property_orders po
                        ON op.order_id = po.order_id
                    WHERE op.reference = ?
                    FOR UPDATE";

            $stmt = $this->conn->prepare($sql);

            if (!$stmt) {
                throw new Exception('Could not retrieve payment.');
            }

            $stmt->bind_param("s", $reference);
            $stmt->execute();

            $payment = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$payment) {
                throw new Exception('Payment record not found.');
            }

            // Never allow a late callback to revive a failed or cancelled payment.
            if (in_array(
                $payment['payment_status'],
                ['failed', 'cancelled'],
                true
            )) {
                throw new Exception(
                    'This payment can no longer be confirmed.'
                );
            }

            if ($payment['order_status'] === 'cancelled') {
                throw new Exception('This order has already been cancelled.');
            }

            if (!in_array(
                $payment['payment_status'],
                ['processing', 'paid'],
                true
            )) {
                throw new Exception('Invalid payment status.');
            }

            $orderId = (int) $payment['order_id'];

            // Only change processing payments to paid.
            // Already-paid payments remain safely idempotent.
            if ($payment['payment_status'] === 'processing') {
                $sql = "UPDATE order_payments
                        SET
                            payment_status = 'paid',
                            channel = ?,
                            paid_at = NOW()
                        WHERE reference = ?
                        AND payment_status = 'processing'";

                $stmt = $this->conn->prepare($sql);

                if (!$stmt) {
                    throw new Exception('Could not update payment.');
                }

                $stmt->bind_param("ss", $channel, $reference);
                $stmt->execute();

                if ($stmt->affected_rows !== 1) {
                    $stmt->close();
                    throw new Exception(
                        'Payment status could not be updated.'
                    );
                }

                $stmt->close();
            }

            // Calculate all successful payments for this order.
            $sql = "SELECT COALESCE(SUM(amount), 0) AS total_paid
                    FROM order_payments
                    WHERE order_id = ?
                    AND payment_status = 'paid'";

            $stmt = $this->conn->prepare($sql);

            if (!$stmt) {
                throw new Exception('Could not calculate successful payments.');
            }

            $stmt->bind_param("i", $orderId);
            $stmt->execute();

            $totalPaid = (float) $stmt->get_result()
                ->fetch_assoc()['total_paid'];

            $stmt->close();

            $totalAmount = (float) $payment['total_amount'];

            $newStatus = ($totalPaid >= $totalAmount - 0.01)
                ? 'paid'
                : 'partially_paid';

            // Update the order's payment status.
            $sql = "UPDATE property_orders
                    SET order_status = ?, expires_at = NULL
                    WHERE order_id = ?
                    AND order_status != 'cancelled'";

            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("si", $newStatus, $orderId);
            $stmt->execute();

            if ($stmt->affected_rows < 0) {
                $stmt->close();
                throw new Exception('Could not update order status.');
            }

            $stmt->close();

            // Save payment and order status permanently first.
            $this->conn->commit();

        } catch (Throwable $e) {
            $this->conn->rollback();

            error_log(
                'Cart payment confirmation error: ' . $e->getMessage()
            );

            return false;
        }


        /*
         * Commit inventory separately.
         * A failure here must not undo the successful payment.
         */
        try {
            $this->conn->begin_transaction();

            $sql = "SELECT inventory_committed
                    FROM property_orders
                    WHERE order_id = ?
                    FOR UPDATE";

            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("i", $orderId);
            $stmt->execute();

            $order = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$order) {
                throw new Exception(
                    'Order not found during inventory update.'
                );
            }

            // Prevent inventory from being deducted more than once.
            if ((int) $order['inventory_committed'] === 0) {
                $sql = "SELECT property_id, quantity
                        FROM property_order_items
                        WHERE order_id = ?
                        FOR UPDATE";

                $stmt = $this->conn->prepare($sql);
                $stmt->bind_param("i", $orderId);
                $stmt->execute();

                $items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
                $stmt->close();

                if (empty($items)) {
                    throw new Exception('No order items found.');
                }

                foreach ($items as $item) {
                    $propertyId = (int) $item['property_id'];
                    $quantity = (int) $item['quantity'];

                    $sql = "UPDATE properties
                            SET
                                available_plots = available_plots - ?,
                                reserved_plots = reserved_plots - ?,
                                property_status = CASE
                                    WHEN available_plots - ?
                                         - (reserved_plots - ?) <= 0
                                    THEN 'sold'
                                    ELSE 'available'
                                END
                            WHERE property_id = ?
                            AND available_plots >= ?
                            AND reserved_plots >= ?";

                    $stmt = $this->conn->prepare($sql);

                    if (!$stmt) {
                        throw new Exception(
                            'Could not prepare inventory update.'
                        );
                    }

                    $stmt->bind_param(
                        "iiiiiii",
                        $quantity,
                        $quantity,
                        $quantity,
                        $quantity,
                        $propertyId,
                        $quantity,
                        $quantity
                    );

                    $stmt->execute();

                    if ($stmt->affected_rows !== 1) {
                        $stmt->close();

                        throw new Exception(
                            'Inventory could not be committed for property ID ' .
                            $propertyId
                        );
                    }

                    $stmt->close();
                }

                $sql = "UPDATE property_orders
                        SET inventory_committed = 1
                        WHERE order_id = ?
                        AND inventory_committed = 0";

                $stmt = $this->conn->prepare($sql);
                $stmt->bind_param("i", $orderId);
                $stmt->execute();
                $stmt->close();
            }

            $this->conn->commit();

        } catch (Throwable $e) {
            $this->conn->rollback();

            error_log(
                'IMPORTANT: Payment is recorded but inventory needs attention. ' .
                'Order ID: ' . $orderId .
                '. Error: ' . $e->getMessage()
            );

            // The payment is already safely recorded.
            return true;
        }

        return true;
    }


    /*
     * A failed initial payment releases the reservation.
     * A failed later instalment does not cancel a partially paid order.
     */
    public function markPaymentFailed($reference)
    {
        $this->conn->begin_transaction();

        try {
            $sql = "SELECT
                        op.order_payment_id,
                        op.order_id,
                        op.payment_status,
                        po.order_status,
                        po.inventory_committed
                    FROM order_payments op
                    INNER JOIN property_orders po
                        ON op.order_id = po.order_id
                    WHERE op.reference = ?
                    FOR UPDATE";

            $stmt = $this->conn->prepare($sql);

            if (!$stmt) {
                throw new Exception('Could not retrieve payment.');
            }

            $stmt->bind_param("s", $reference);
            $stmt->execute();

            $payment = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$payment) {
                throw new Exception('Payment record not found.');
            }

            // Do not downgrade paid or cancelled payments.
            if (in_array(
                $payment['payment_status'],
                ['paid', 'failed', 'cancelled'],
                true
            )) {
                $this->conn->commit();
                return true;
            }

            if ($payment['payment_status'] !== 'processing') {
                throw new Exception('Invalid payment status.');
            }

            $orderId = (int) $payment['order_id'];

            $sql = "UPDATE order_payments
                    SET payment_status = 'failed'
                    WHERE reference = ?
                    AND payment_status = 'processing'";

            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("s", $reference);
            $stmt->execute();
            $stmt->close();

            // Check whether the order has any successful payments.
            $sql = "SELECT COUNT(*) AS paid_count
                    FROM order_payments
                    WHERE order_id = ?
                    AND payment_status = 'paid'";

            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("i", $orderId);
            $stmt->execute();

            $paidCount = (int) $stmt->get_result()
                ->fetch_assoc()['paid_count'];

            $stmt->close();

            // Release inventory only when no payment has succeeded.
            if (
                $paidCount === 0 &&
                $payment['order_status'] === 'processing' &&
                (int) $payment['inventory_committed'] === 0
            ) {
                $sql = "SELECT property_id, quantity
                        FROM property_order_items
                        WHERE order_id = ?";

                $stmt = $this->conn->prepare($sql);
                $stmt->bind_param("i", $orderId);
                $stmt->execute();

                $items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
                $stmt->close();

                foreach ($items as $item) {
                    $sql = "UPDATE properties
                            SET reserved_plots =
                                GREATEST(reserved_plots - ?, 0)
                            WHERE property_id = ?";

                    $stmt = $this->conn->prepare($sql);

                    $quantity = (int) $item['quantity'];
                    $propertyId = (int) $item['property_id'];

                    $stmt->bind_param("ii", $quantity, $propertyId);
                    $stmt->execute();
                    $stmt->close();
                }

                $sql = "UPDATE property_orders
                        SET
                            order_status = 'cancelled',
                            expires_at = NULL
                        WHERE order_id = ?
                        AND order_status = 'processing'";

                $stmt = $this->conn->prepare($sql);
                $stmt->bind_param("i", $orderId);
                $stmt->execute();
                $stmt->close();
            }

            $this->conn->commit();

            return true;

        } catch (Throwable $e) {
            $this->conn->rollback();

            error_log('Cart payment failure error: ' . $e->getMessage());

            return false;
        }
    }


    /*
     * Cancel an abandoned initial payment.
     * A later cancelled instalment does not cancel a partially paid order.
     */
    public function markPaymentCancelled($reference)
    {
        $this->conn->begin_transaction();

        try {
            $sql = "SELECT
                        op.order_id,
                        op.payment_status,
                        po.order_status,
                        po.inventory_committed
                    FROM order_payments op
                    INNER JOIN property_orders po
                        ON op.order_id = po.order_id
                    WHERE op.reference = ?
                    FOR UPDATE";

            $stmt = $this->conn->prepare($sql);

            if (!$stmt) {
                throw new Exception('Could not retrieve payment.');
            }

            $stmt->bind_param("s", $reference);
            $stmt->execute();

            $payment = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$payment) {
                throw new Exception('Payment record not found.');
            }

            // Do not change an already completed or terminal payment.
            if (in_array(
                $payment['payment_status'],
                ['paid', 'failed', 'cancelled'],
                true
            )) {
                $this->conn->commit();
                return true;
            }

            if ($payment['payment_status'] !== 'processing') {
                throw new Exception('Invalid payment status.');
            }

            $orderId = (int) $payment['order_id'];

            $sql = "UPDATE order_payments
                    SET payment_status = 'cancelled'
                    WHERE reference = ?
                    AND payment_status = 'processing'";

            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("s", $reference);
            $stmt->execute();
            $stmt->close();

            // Check whether the order has any successful payments.
            $sql = "SELECT COUNT(*) AS paid_count
                    FROM order_payments
                    WHERE order_id = ?
                    AND payment_status = 'paid'";

            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("i", $orderId);
            $stmt->execute();

            $paidCount = (int) $stmt->get_result()
                ->fetch_assoc()['paid_count'];

            $stmt->close();

            // Release inventory only if no payment has succeeded.
            if (
                $paidCount === 0 &&
                $payment['order_status'] === 'processing' &&
                (int) $payment['inventory_committed'] === 0
            ) {
                $sql = "SELECT property_id, quantity
                        FROM property_order_items
                        WHERE order_id = ?";

                $stmt = $this->conn->prepare($sql);
                $stmt->bind_param("i", $orderId);
                $stmt->execute();

                $items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
                $stmt->close();

                foreach ($items as $item) {
                    $sql = "UPDATE properties
                            SET reserved_plots =
                                GREATEST(reserved_plots - ?, 0)
                            WHERE property_id = ?";

                    $stmt = $this->conn->prepare($sql);

                    $quantity = (int) $item['quantity'];
                    $propertyId = (int) $item['property_id'];

                    $stmt->bind_param(
                        "ii",
                        $quantity,
                        $propertyId
                    );

                    $stmt->execute();
                    $stmt->close();
                }

                $sql = "UPDATE property_orders
                        SET
                            order_status = 'cancelled',
                            expires_at = NULL
                        WHERE order_id = ?
                        AND order_status = 'processing'";

                $stmt = $this->conn->prepare($sql);
                $stmt->bind_param("i", $orderId);
                $stmt->execute();
                $stmt->close();
            }

            $this->conn->commit();

            return true;

        } catch (Throwable $e) {
            $this->conn->rollback();

            error_log(
                'Cart payment cancellation error: ' . $e->getMessage()
            );

            return false;
        }
    }


    /*
     * Create a further instalment payment for an existing cart order.
     * The order total already includes the 5% interest.
     */
    public function createInstalmentPayment(
        $orderId,
        $customerId,
        $amount,
        $reference
    ) {
        $amount = round((float) $amount, 2);

        if ($amount <= 0) {
            return [
                'status' => false,
                'message' => 'Enter a valid payment amount.'
            ];
        }

        $this->conn->begin_transaction();

        try {
            $sql = "SELECT
                        total_amount,
                        order_status,
                        inventory_committed
                    FROM property_orders
                    WHERE order_id = ?
                    AND customer_id = ?
                    FOR UPDATE";

            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("ii", $orderId, $customerId);
            $stmt->execute();

            $order = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$order) {
                throw new Exception('Order not found.');
            }

            if (
                $order['order_status'] !== 'partially_paid' ||
                (int) $order['inventory_committed'] !== 1
            ) {
                throw new Exception(
                    'This order is not available for further instalments.'
                );
            }

            // Prevent concurrent payment attempts for the same order.
            $sql = "SELECT COUNT(*) AS processing_count
                    FROM order_payments
                    WHERE order_id = ?
                    AND payment_status = 'processing'";

            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("i", $orderId);
            $stmt->execute();

            $processingCount = (int) $stmt->get_result()
                ->fetch_assoc()['processing_count'];

            $stmt->close();

            if ($processingCount > 0) {
                throw new Exception(
                    'You already have a payment awaiting confirmation. Please wait before trying again.'
                );
            }

            $sql = "SELECT COALESCE(SUM(amount), 0) AS total_paid
                    FROM order_payments
                    WHERE order_id = ?
                    AND payment_status = 'paid'";

            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("i", $orderId);
            $stmt->execute();

            $totalPaid = (float) $stmt->get_result()
                ->fetch_assoc()['total_paid'];

            $stmt->close();

            $balance = round(
                (float) $order['total_amount'] - $totalPaid,
                2
            );

            if ($balance <= 0) {
                throw new Exception('This order is already fully paid.');
            }

            if ($amount > $balance) {
                throw new Exception(
                    'Your payment cannot exceed the outstanding balance of GHS ' .
                    number_format($balance, 2)
                );
            }

            $currency = 'GHS';

            $sql = "INSERT INTO order_payments
                    (
                        order_id,
                        reference,
                        amount,
                        currency,
                        payment_status
                    )
                    VALUES (?, ?, ?, ?, 'processing')";

            $stmt = $this->conn->prepare($sql);

            if (!$stmt) {
                throw new Exception('Could not create instalment payment.');
            }

            $stmt->bind_param(
                "isds",
                $orderId,
                $reference,
                $amount,
                $currency
            );

            $stmt->execute();
            $stmt->close();

            $this->conn->commit();

            return [
                'status' => true,
                'order_id' => $orderId,
                'amount' => $amount,
                'reference' => $reference,
                'message' => 'Instalment payment created.'
            ];

        } catch (Throwable $e) {
            $this->conn->rollback();

            error_log(
                'Create instalment payment error: ' . $e->getMessage()
            );

            return [
                'status' => false,
                'message' => $e->getMessage()
            ];
        }
    }


    /*
     * Get all cart orders belonging to one customer.
     */
    public function getCustomerOrders($customerId)
    {
        $sql = "SELECT
                    po.order_id,
                    po.base_amount,
                    po.interest_amount,
                    po.total_amount,
                    po.payment_plan,
                    po.order_status,
                    po.created_at,
                    COALESCE(
                        (
                            SELECT SUM(op.amount)
                            FROM order_payments op
                            WHERE op.order_id = po.order_id
                            AND op.payment_status = 'paid'
                        ),
                        0
                    ) AS total_paid
                FROM property_orders po
                WHERE po.customer_id = ?
                ORDER BY po.created_at DESC";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log(
                'Get customer orders error: ' . $this->conn->error
            );
            return [];
        }

        $stmt->bind_param("i", $customerId);
        $stmt->execute();

        $orders = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        $stmt->close();

        foreach ($orders as &$order) {
            $order['outstanding_balance'] = max(
                0,
                round(
                    (float) $order['total_amount'] -
                    (float) $order['total_paid'],
                    2
                )
            );
        }

        unset($order);

        return $orders;
    }


    /*
     * Get the properties included in one order.
     */
    public function getOrderItems($orderId)
    {
        $sql = "SELECT
                    p.property_title AS property_title,
                    poi.quantity AS quantity,
                    poi.unit_price AS unit_price,
                    poi.subtotal AS subtotal
                FROM property_order_items poi
                INNER JOIN properties p
                    ON poi.property_id = p.property_id
                WHERE poi.order_id = ?
                ORDER BY poi.order_item_id ASC";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log(
                'Get order items prepare error: ' . $this->conn->error
            );
            return [];
        }

        $stmt->bind_param("i", $orderId);

        if (!$stmt->execute()) {
            error_log(
                'Get order items execute error: ' . $stmt->error
            );

            $stmt->close();
            return [];
        }

        $items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        $stmt->close();

        return $items;
    }


    /*
     * Get payment history for one cart order.
     */
    public function getOrderPayments($orderId)
    {
        $sql = "SELECT
                    reference,
                    amount,
                    currency,
                    payment_status,
                    channel,
                    paid_at,
                    created_at
                FROM order_payments
                WHERE order_id = ?
                ORDER BY created_at DESC";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            return [];
        }

        $stmt->bind_param("i", $orderId);
        $stmt->execute();

        $payments = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        $stmt->close();

        return $payments;
    }


    /*
     * Find payment attempts that have been processing for at least 10 seconds.
     *
     * The existing method name is retained for controller compatibility.
     */
    public function getExpiredPendingPayments($limit = 20)
    {
        $limit = max(1, min(100, (int) $limit));

        $sql = "SELECT
                    op.reference,
                    op.amount,
                    op.currency,
                    op.order_id,
                    po.customer_id,
                    po.order_status
                FROM order_payments op
                INNER JOIN property_orders po
                    ON op.order_id = po.order_id
                WHERE op.payment_status = 'processing'
                AND op.created_at <= DATE_SUB(NOW(), INTERVAL 10 SECOND)
                AND po.order_status IN ('processing', 'partially_paid')
                ORDER BY op.created_at ASC
                LIMIT " . $limit;

        $result = $this->conn->query($sql);

        if (!$result) {
            error_log(
                'Expired payments query error: ' . $this->conn->error
            );
            return [];
        }

        return $result->fetch_all(MYSQLI_ASSOC);
    }


    /*
     * Remove cart items after the first successful order payment.
     */
    public function clearPurchasedCartItems($orderId, $ip)
    {
        $sql = "DELETE c
                FROM cart c
                INNER JOIN property_order_items poi
                    ON c.p_id = poi.property_id
                WHERE poi.order_id = ?
                AND c.ip_add = ?";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            return false;
        }

        $stmt->bind_param("is", $orderId, $ip);
        $success = $stmt->execute();

        $stmt->close();

        return $success;
    }


    /*
     * Remove cart items belonging to the customer who placed the order.
     */
    public function clearPurchasedCartItemsForCustomer(
        $orderId,
        $customerId,
        $ip
    ) {
        $sql = "DELETE c
                FROM cart c
                INNER JOIN property_order_items poi
                    ON c.p_id = poi.property_id
                WHERE poi.order_id = ?
                AND (
                    c.customer_id = ?
                    OR (
                        c.customer_id IS NULL
                        AND c.ip_add = ?
                    )
                )";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            return false;
        }

        $stmt->bind_param("iis", $orderId, $customerId, $ip);
        $success = $stmt->execute();

        $stmt->close();

        return $success;
    }
}
