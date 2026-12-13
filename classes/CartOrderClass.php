
<?php

require_once __DIR__ . '/../core/db_class.php';

class CartOrderClass extends Database
{
    /**
     * Create an order from the customer's cart.
     * Validate and temporarily reserve the selected inventory.
     */
    public function createOrderFromCart($customerId, $ip, $reference)
    {
        try {
            $this->conn->begin_transaction();

            // Retrieve and lock cart items
            $sql = "SELECT p_id, qty
                    FROM cart
                    WHERE ip_add = ?
                    FOR UPDATE";

            $stmt = $this->conn->prepare($sql);

            if (!$stmt) {
                throw new Exception('Unable to retrieve cart items.');
            }

            $stmt->bind_param("s", $ip);
            $stmt->execute();

            $cartItems = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

            if (empty($cartItems)) {
                throw new Exception('Your cart is empty.');
            }

            $orderItems = [];
            $totalAmount = 0;

            // Validate and lock each property
            foreach ($cartItems as $cartItem) {

                $propertyId = (int) $cartItem['p_id'];
                $quantity = (int) $cartItem['qty'];

                $propertySql = "SELECT
                                    property_id,
                                    property_title,
                                    property_cat,
                                    property_price,
                                    available_plots,
                                    reserved_plots,
                                    property_status
                                FROM properties
                                WHERE property_id = ?
                                FOR UPDATE";

                $propertyStmt = $this->conn->prepare($propertySql);

                if (!$propertyStmt) {
                    throw new Exception('Unable to retrieve property details.');
                }

                $propertyStmt->bind_param("i", $propertyId);
                $propertyStmt->execute();

                $property = $propertyStmt->get_result()->fetch_assoc();

                if (!$property) {
                    throw new Exception(
                        'A selected property could not be found.'
                    );
                }

                if ($property['property_status'] !== 'available') {
                    throw new Exception(
                        $property['property_title'] . ' is unavailable.'
                    );
                }

                $categoryId = (int) $property['property_cat'];
                $available = (int) $property['available_plots'];
                $reserved = (int) $property['reserved_plots'];

                $remaining = $available - $reserved;

                // Land can have multiple plots
                if ($categoryId === 1) {

                    if ($quantity < 1 || $quantity > $remaining) {
                        throw new Exception(
                            'Not enough available plots for ' .
                            $property['property_title'] . '.'
                        );
                    }

                } else {

                    // Each house listing represents one complete house
                    if ($quantity !== 1 || $remaining < 1) {
                        throw new Exception(
                            'The selected house is no longer available.'
                        );
                    }
                }

                $unitPrice = (float) $property['property_price'];
                $subtotal = $unitPrice * $quantity;

                $totalAmount += $subtotal;

                $orderItems[] = [
                    'property_id' => $propertyId,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'subtotal' => $subtotal
                ];
            }

            if ($totalAmount <= 0) {
                throw new Exception('Invalid order amount.');
            }

            // Create the main order
            $orderSql = "INSERT INTO property_orders
                         (
                             customer_id,
                             total_amount,
                             order_status,
                             expires_at
                         )
                         VALUES (
                             ?,
                             ?,
                             'pending',
                            DATE_ADD(NOW(), INTERVAL 30 SECOND)
                         )";

            $orderStmt = $this->conn->prepare($orderSql);

            if (!$orderStmt) {
                throw new Exception('Unable to create order.');
            }

            $orderStmt->bind_param("id", $customerId, $totalAmount);
            $orderStmt->execute();

            $orderId = $this->conn->insert_id;

            // Prepare order item insertion
            $itemSql = "INSERT INTO property_order_items
                        (
                            order_id,
                            property_id,
                            quantity,
                            unit_price,
                            subtotal
                        )
                        VALUES (?, ?, ?, ?, ?)";

            $itemStmt = $this->conn->prepare($itemSql);

            if (!$itemStmt) {
                throw new Exception('Unable to save order items.');
            }

            // Prepare inventory reservation
            $reserveSql = "UPDATE properties
                           SET reserved_plots = reserved_plots + ?
                           WHERE property_id = ?
                             AND available_plots - reserved_plots >= ?";

            $reserveStmt = $this->conn->prepare($reserveSql);

            if (!$reserveStmt) {
                throw new Exception('Unable to reserve inventory.');
            }

            foreach ($orderItems as $item) {

                $propertyId = $item['property_id'];
                $quantity = $item['quantity'];
                $unitPrice = $item['unit_price'];
                $subtotal = $item['subtotal'];

                $itemStmt->bind_param(
                    "iiidd",
                    $orderId,
                    $propertyId,
                    $quantity,
                    $unitPrice,
                    $subtotal
                );

                $itemStmt->execute();

                $reserveStmt->bind_param(
                    "iii",
                    $quantity,
                    $propertyId,
                    $quantity
                );

                $reserveStmt->execute();

                if ($reserveStmt->affected_rows !== 1) {
                    throw new Exception(
                        'Unable to reserve the selected property inventory.'
                    );
                }
            }

            // Create the pending payment record
            $currency = 'GHS';

            $paymentSql = "INSERT INTO order_payments
                           (
                               order_id,
                               reference,
                               amount,
                               currency,
                               payment_status
                           )
                           VALUES (?, ?, ?, ?, 'pending')";

            $paymentStmt = $this->conn->prepare($paymentSql);

            if (!$paymentStmt) {
                throw new Exception('Unable to create payment record.');
            }

            $paymentStmt->bind_param(
                "isds",
                $orderId,
                $reference,
                $totalAmount,
                $currency
            );

            $paymentStmt->execute();

            $this->conn->commit();

            return [
                'status' => true,
                'order_id' => $orderId,
                'total' => $totalAmount,
                'reference' => $reference,
                'message' => 'Order created successfully.'
            ];

        } catch (Throwable $e) {

            $this->conn->rollback();

            error_log('Cart order error: ' . $e->getMessage());

            return [
                'status' => false,
                'message' => $e->getMessage()
            ];
        }
    }


    /**
     * Retrieve an order payment using its reference.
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

        return $stmt->get_result()->fetch_assoc();
    }


    /**
     * Confirm successful payment and reduce inventory.
     */
    public function markPaymentPaid($reference, $channel = null)
    {
        try {
            $this->conn->begin_transaction();

            $sql = "SELECT
                        op.order_id,
                        op.payment_status,
                        po.order_status
                    FROM order_payments op
                    INNER JOIN property_orders po
                        ON op.order_id = po.order_id
                    WHERE op.reference = ?
                    FOR UPDATE";

            $stmt = $this->conn->prepare($sql);

            if (!$stmt) {
                throw new Exception('Unable to retrieve payment.');
            }

            $stmt->bind_param("s", $reference);
            $stmt->execute();

            $payment = $stmt->get_result()->fetch_assoc();

            if (!$payment) {
                throw new Exception('Payment record not found.');
            }

            // Prevent inventory from being deducted twice
            if (
                $payment['payment_status'] === 'paid' &&
                $payment['order_status'] === 'paid'
            ) {
                $this->conn->commit();
                return true;
            }

            if (
                $payment['payment_status'] !== 'pending' ||
                $payment['order_status'] !== 'pending'
            ) {
                throw new Exception('This order is no longer pending.');
            }

            $orderId = (int) $payment['order_id'];

            // Retrieve all items in the order
            $itemsSql = "SELECT property_id, quantity
                         FROM property_order_items
                         WHERE order_id = ?";

            $itemsStmt = $this->conn->prepare($itemsSql);
            $itemsStmt->bind_param("i", $orderId);
            $itemsStmt->execute();

            $items = $itemsStmt->get_result()->fetch_all(MYSQLI_ASSOC);

            if (empty($items)) {
                throw new Exception('No items were found in this order.');
            }

            foreach ($items as $item) {

                $propertyId = (int) $item['property_id'];
                $quantity = (int) $item['quantity'];

                $updateSql = "UPDATE properties
                              SET
                                  property_status = CASE
                                      WHEN available_plots = ?
                                      THEN 'sold'
                                      ELSE 'available'
                                  END,
                                  available_plots = available_plots - ?,
                                  reserved_plots = reserved_plots - ?
                              WHERE property_id = ?
                                AND available_plots >= ?
                                AND reserved_plots >= ?";

                $updateStmt = $this->conn->prepare($updateSql);

                if (!$updateStmt) {
                    throw new Exception('Unable to prepare inventory update.');
                }

                $updateStmt->bind_param(
                    "iiiiii",
                    $quantity,
                    $quantity,
                    $quantity,
                    $propertyId,
                    $quantity,
                    $quantity
                );

                $updateStmt->execute();

                if ($updateStmt->affected_rows !== 1) {
                    throw new Exception(
                        'Unable to update property inventory.'
                    );
                }
            }

            // Mark payment as successful
            $paymentSql = "UPDATE order_payments
                           SET payment_status = 'paid',
                               channel = ?,
                               paid_at = NOW()
                           WHERE reference = ?";

            $paymentStmt = $this->conn->prepare($paymentSql);
            $paymentStmt->bind_param("ss", $channel, $reference);
            $paymentStmt->execute();

            // Mark order as paid
            $orderSql = "UPDATE property_orders
                         SET order_status = 'paid'
                         WHERE order_id = ?";

            $orderStmt = $this->conn->prepare($orderSql);
            $orderStmt->bind_param("i", $orderId);
            $orderStmt->execute();

            $this->conn->commit();

            return true;

        } catch (Throwable $e) {

            $this->conn->rollback();

            error_log(
                'Cart payment confirmation error: ' . $e->getMessage()
            );

            return false;
        }
    }


    /**
     * Mark failed payment and release reserved inventory.
     */
    public function markPaymentFailed($reference)
    {
        try {
            $this->conn->begin_transaction();

            $sql = "SELECT
                        op.order_id,
                        op.payment_status,
                        po.order_status
                    FROM order_payments op
                    INNER JOIN property_orders po
                        ON op.order_id = po.order_id
                    WHERE op.reference = ?
                    FOR UPDATE";

            $stmt = $this->conn->prepare($sql);

            if (!$stmt) {
                throw new Exception('Unable to retrieve payment.');
            }

            $stmt->bind_param("s", $reference);
            $stmt->execute();

            $payment = $stmt->get_result()->fetch_assoc();

            if (!$payment) {
                throw new Exception('Payment record not found.');
            }

            if (
                $payment['payment_status'] === 'paid' ||
                $payment['order_status'] === 'paid'
            ) {
                throw new Exception(
                    'A successful payment cannot be cancelled.'
                );
            }

            // Avoid releasing inventory twice
            if ($payment['order_status'] === 'cancelled') {
                $this->conn->commit();
                return true;
            }

            $orderId = (int) $payment['order_id'];

            $itemsSql = "SELECT property_id, quantity
                         FROM property_order_items
                         WHERE order_id = ?";

            $itemsStmt = $this->conn->prepare($itemsSql);
            $itemsStmt->bind_param("i", $orderId);
            $itemsStmt->execute();

            $items = $itemsStmt->get_result()->fetch_all(MYSQLI_ASSOC);

            foreach ($items as $item) {

                $propertyId = (int) $item['property_id'];
                $quantity = (int) $item['quantity'];

                $releaseSql = "UPDATE properties
                               SET reserved_plots = reserved_plots - ?
                               WHERE property_id = ?
                                 AND reserved_plots >= ?";

                $releaseStmt = $this->conn->prepare($releaseSql);

                $releaseStmt->bind_param(
                    "iii",
                    $quantity,
                    $propertyId,
                    $quantity
                );

                $releaseStmt->execute();

                if ($releaseStmt->affected_rows !== 1) {
                    throw new Exception(
                        'Unable to release reserved inventory.'
                    );
                }
            }

            // Mark payment as failed
            $paymentSql = "UPDATE order_payments
                           SET payment_status = 'failed'
                           WHERE reference = ?";

            $paymentStmt = $this->conn->prepare($paymentSql);
            $paymentStmt->bind_param("s", $reference);
            $paymentStmt->execute();

            // Cancel the order
            $orderSql = "UPDATE property_orders
                         SET order_status = 'cancelled'
                         WHERE order_id = ?";

            $orderStmt = $this->conn->prepare($orderSql);
            $orderStmt->bind_param("i", $orderId);
            $orderStmt->execute();

            $this->conn->commit();

            return true;

        } catch (Throwable $e) {

            $this->conn->rollback();

            error_log(
                'Cart payment failure error: ' . $e->getMessage()
            );

            return false;
        }
    }


    /**
     * Remove purchased items using the customer's IP address.
     * Kept for compatibility with existing calls.
     */
    public function clearPurchasedCartItems($orderId, $ip)
    {
        $sql = "DELETE c
                FROM cart c
                INNER JOIN property_order_items oi
                    ON c.p_id = oi.property_id
                WHERE oi.order_id = ?
                  AND c.ip_add = ?";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            return false;
        }

        $stmt->bind_param("is", $orderId, $ip);

        return $stmt->execute();
    }


    /**
     * Retrieve expired orders whose payments are still pending.
     */
    public function getExpiredPendingPayments($limit = 20)
    {
        $limit = max(1, min(100, (int) $limit));

        $sql = "SELECT
                    op.reference,
                    op.amount,
                    op.currency,
                    po.order_id,
                    po.customer_id
                FROM order_payments op
                INNER JOIN property_orders po
                    ON op.order_id = po.order_id
                WHERE op.payment_status = 'pending'
                  AND po.order_status = 'pending'
                  AND po.expires_at IS NOT NULL
                  AND po.expires_at <= NOW()
                ORDER BY po.expires_at ASC
                LIMIT $limit";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            return [];
        }

        $stmt->execute();

        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }


    /**
     * Remove purchased items from the correct customer's cart.
     *
     * Uses customer_id first and IP address as a fallback
     * for older cart records where customer_id is NULL.
     */
    public function clearPurchasedCartItemsForCustomer(
        $orderId,
        $customerId,
        $ip
    ) {
        $sql = "DELETE c
                FROM cart c
                INNER JOIN property_order_items oi
                    ON c.p_id = oi.property_id
                WHERE oi.order_id = ?
                  AND (
                        c.customer_id = ?
                        OR (
                            c.customer_id IS NULL
                            AND c.ip_add = ?
                        )
                  )";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log('Unable to prepare purchased cart cleanup.');
            return false;
        }

        $stmt->bind_param("iis", $orderId, $customerId, $ip);

        return $stmt->execute();
    }
}
