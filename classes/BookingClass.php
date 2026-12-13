
<?php

require_once __DIR__ . '/../core/db_class.php';

class BookingClass extends Database
{
    public function isPropertyAvailable($propertyId)
    {
        $stmt = $this->conn->prepare(
            "SELECT property_status FROM properties WHERE property_id = ?"
        );

        if (!$stmt) return false;

        $stmt->bind_param("i", $propertyId);
        $stmt->execute();
        $property = $stmt->get_result()->fetch_assoc();

        return $property && $property['property_status'] === 'available';
    }

    // Create a booking using the full property price and required deposit
    public function createBooking($customerId, $propertyId, $totalPrice, $depositAmount = null)
    {
        $depositAmount = $depositAmount ?? $totalPrice;

        $this->conn->begin_transaction();

        try {
            $stmt = $this->conn->prepare(
                "SELECT property_status FROM properties
                 WHERE property_id = ? FOR UPDATE"
            );
            $stmt->bind_param("i", $propertyId);
            $stmt->execute();
            $property = $stmt->get_result()->fetch_assoc();

            if (!$property || $property['property_status'] !== 'available') {
                $this->conn->rollback();
                return false;
            }

            $stmt = $this->conn->prepare(
                "INSERT INTO bookings
                 (customer_id, property_id, amount_due, total_price,
                  deposit_amount, payment_status, booking_status)
                 VALUES (?, ?, ?, ?, ?, 'unpaid', 'pending')"
            );

            $stmt->bind_param(
                "iiddd",
                $customerId,
                $propertyId,
                $totalPrice,
                $totalPrice,
                $depositAmount
            );
            $stmt->execute();

            $bookingId = $this->conn->insert_id;

            $stmt = $this->conn->prepare(
                "UPDATE properties SET property_status = 'on_hold'
                 WHERE property_id = ?"
            );
            $stmt->bind_param("i", $propertyId);
            $stmt->execute();

            $this->conn->commit();
            return $bookingId;

        } catch (Throwable $e) {
            $this->conn->rollback();
            error_log('Booking creation failed: ' . $e->getMessage());
            return false;
        }
    }

    public function savePayment($bookingId, $reference, $amount, $currency = 'GHS')
    {
        $stmt = $this->conn->prepare(
            "INSERT INTO payments
             (booking_id, reference, amount, currency, payment_status)
             VALUES (?, ?, ?, ?, 'pending')"
        );

        if (!$stmt) return false;

        $stmt->bind_param("isds", $bookingId, $reference, $amount, $currency);
        return $stmt->execute();
    }

    public function getPaymentByReference($reference)
    {
        $stmt = $this->conn->prepare(
            "SELECT p.*, b.customer_id, b.property_id, b.amount_due,
                    b.total_price, b.deposit_amount, b.payment_status AS booking_payment_status,
                    b.booking_status
             FROM payments p
             INNER JOIN bookings b ON p.booking_id = b.booking_id
             WHERE p.reference = ?"
        );

        if (!$stmt) return false;

        $stmt->bind_param("s", $reference);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    // Confirm a verified payment and recalculate the outstanding balance
    public function markPaymentPaid($reference, $channel = null)
    {
        $this->conn->begin_transaction();

        try {
            $stmt = $this->conn->prepare(
                "SELECT p.payment_status, p.booking_id,
                        b.property_id, b.total_price, b.booking_status
                 FROM payments p
                 INNER JOIN bookings b ON p.booking_id = b.booking_id
                 WHERE p.reference = ?
                 FOR UPDATE"
            );

            $stmt->bind_param("s", $reference);
            $stmt->execute();
            $payment = $stmt->get_result()->fetch_assoc();

            if (!$payment) {
                $this->conn->rollback();
                return false;
            }

            if ($payment['payment_status'] === 'paid') {
                $this->conn->commit();
                return true;
            }

            if ($payment['payment_status'] !== 'pending') {
                $this->conn->rollback();
                return false;
            }

            $bookingId = (int)$payment['booking_id'];
            $propertyId = (int)$payment['property_id'];

            $stmt = $this->conn->prepare(
                "UPDATE payments
                 SET payment_status = 'paid', channel = ?, paid_at = NOW()
                 WHERE reference = ? AND payment_status = 'pending'"
            );
            $stmt->bind_param("ss", $channel, $reference);
            $stmt->execute();

            $stmt = $this->conn->prepare(
                "SELECT COALESCE(SUM(amount), 0) AS total_paid
                 FROM payments
                 WHERE booking_id = ? AND payment_status = 'paid'"
            );
            $stmt->bind_param("i", $bookingId);
            $stmt->execute();
            $paidRow = $stmt->get_result()->fetch_assoc();

            $totalPaid = (float)$paidRow['total_paid'];
            $totalPrice = (float)$payment['total_price'];

            $newPaymentStatus = ($totalPaid >= $totalPrice)
                ? 'paid'
                : 'partially_paid';

            $stmt = $this->conn->prepare(
                "UPDATE bookings
                 SET booking_status = 'confirmed', payment_status = ?
                 WHERE booking_id = ?"
            );
            $stmt->bind_param("si", $newPaymentStatus, $bookingId);
            $stmt->execute();

            // Reserve the property after the first successful payment.
            $stmt = $this->conn->prepare(
                "UPDATE properties
                 SET property_status = 'reserved'
                 WHERE property_id = ? AND property_status IN ('on_hold', 'available')"
            );
            $stmt->bind_param("i", $propertyId);
            $stmt->execute();

            $this->conn->commit();
            return true;

        } catch (Throwable $e) {
            $this->conn->rollback();
            error_log('Payment confirmation failed: ' . $e->getMessage());
            return false;
        }
    }

    // A failed later instalment must never cancel a confirmed booking
    public function markPaymentFailed($reference)
    {
        $this->conn->begin_transaction();

        try {
            $stmt = $this->conn->prepare(
                "SELECT p.payment_status, p.booking_id,
                        b.booking_status, b.property_id
                 FROM payments p
                 INNER JOIN bookings b ON p.booking_id = b.booking_id
                 WHERE p.reference = ?
                 FOR UPDATE"
            );

            if (!$stmt) throw new Exception('Could not prepare payment query.');

            $stmt->bind_param("s", $reference);
            $stmt->execute();
            $payment = $stmt->get_result()->fetch_assoc();

            if (!$payment) {
                $this->conn->rollback();
                return false;
            }

            if ($payment['payment_status'] === 'paid') {
                $this->conn->rollback();
                return false;
            }

            if ($payment['payment_status'] === 'pending') {
                $stmt = $this->conn->prepare(
                    "UPDATE payments SET payment_status = 'failed'
                     WHERE reference = ? AND payment_status = 'pending'"
                );
                $stmt->bind_param("s", $reference);
                $stmt->execute();
            }

            $bookingId = (int)$payment['booking_id'];

            $stmt = $this->conn->prepare(
                "SELECT
                    SUM(payment_status = 'paid') AS paid_count,
                    SUM(payment_status = 'pending') AS pending_count
                 FROM payments WHERE booking_id = ?"
            );
            $stmt->bind_param("i", $bookingId);
            $stmt->execute();
            $counts = $stmt->get_result()->fetch_assoc();

            // Only cancel a booking that has never received a successful
            // payment and has no other pending payment attempt.
            if (
                $payment['booking_status'] === 'pending' &&
                (int)$counts['paid_count'] === 0 &&
                (int)$counts['pending_count'] === 0
            ) {
                $stmt = $this->conn->prepare(
                    "UPDATE bookings SET booking_status = 'cancelled'
                     WHERE booking_id = ? AND booking_status = 'pending'"
                );
                $stmt->bind_param("i", $bookingId);
                $stmt->execute();

                $propertyId = (int)$payment['property_id'];

                $stmt = $this->conn->prepare(
                    "UPDATE properties SET property_status = 'available'
                     WHERE property_id = ? AND property_status = 'on_hold'"
                );
                $stmt->bind_param("i", $propertyId);
                $stmt->execute();
            }

            $this->conn->commit();
            return true;

        } catch (Throwable $e) {
            $this->conn->rollback();
            error_log('Failed payment update error: ' . $e->getMessage());
            return false;
        }
    }

    public function getBookingById($bookingId)
    {
        $stmt = $this->conn->prepare(
            "SELECT * FROM bookings WHERE booking_id = ?"
        );
        if (!$stmt) return false;

        $stmt->bind_param("i", $bookingId);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    public function getBookingPaymentSummary($bookingId)
    {
        $stmt = $this->conn->prepare(
            "SELECT b.booking_id, b.customer_id, b.property_id,
                    b.total_price, b.deposit_amount, b.booking_status,
                    b.payment_status,
                    COALESCE(SUM(
                        CASE WHEN p.payment_status = 'paid'
                        THEN p.amount ELSE 0 END
                    ), 0) AS total_paid
             FROM bookings b
             LEFT JOIN payments p ON b.booking_id = p.booking_id
             WHERE b.booking_id = ?
             GROUP BY b.booking_id"
        );

        if (!$stmt) return false;

        $stmt->bind_param("i", $bookingId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();

        if ($row) {
            $row['outstanding_balance'] = max(
                0,
                (float)$row['total_price'] - (float)$row['total_paid']
            );
        }

        return $row;
    }

    public function getBookingPayments($bookingId)
    {
        $stmt = $this->conn->prepare(
            "SELECT payment_id, reference, amount, currency,
                    channel, payment_status, paid_at
             FROM payments
             WHERE booking_id = ?
             ORDER BY payment_id DESC"
        );

        if (!$stmt) return [];

        $stmt->bind_param("i", $bookingId);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function getCustomerBookings($customerId)
    {
        $stmt = $this->conn->prepare(
            "SELECT b.*,
                    pr.property_title,
                    pr.property_price,
                    COALESCE((
                        SELECT SUM(p.amount) FROM payments p
                        WHERE p.booking_id = b.booking_id
                        AND p.payment_status = 'paid'
                    ), 0) AS total_paid
             FROM bookings b
             INNER JOIN properties pr ON b.property_id = pr.property_id
             WHERE b.customer_id = ?
             ORDER BY b.created_at DESC"
        );

        if (!$stmt) return [];

        $stmt->bind_param("i", $customerId);
        $stmt->execute();

        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        foreach ($rows as &$row) {
            $row['outstanding_balance'] = max(
                0,
                (float)$row['total_price'] - (float)$row['total_paid']
            );
        }

        return $rows;
    }

    public function getAllBookings()
    {
        $result = $this->conn->query(
            "SELECT * FROM bookings ORDER BY created_at DESC"
        );
        return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
    }

    public function updateBookingStatus($bookingId, $status)
    {
        $stmt = $this->conn->prepare(
            "UPDATE bookings SET booking_status = ? WHERE booking_id = ?"
        );
        if (!$stmt) return false;

        $stmt->bind_param("si", $status, $bookingId);
        return $stmt->execute();
    }

    
public function getStalePendingPayments($minutes = 15)
{
    $seconds = max(1, min(86400, (int)round($minutes * 60)));

    $sql = "SELECT
                p.reference,
                p.amount,
                p.currency
            FROM payments p
            INNER JOIN bookings b
                ON p.booking_id = b.booking_id
            WHERE p.payment_status = 'pending'
              AND b.booking_status IN ('pending', 'confirmed')
              AND p.created_at <= DATE_SUB(
                  NOW(),
                  INTERVAL $seconds SECOND
              )
            ORDER BY p.created_at ASC
            LIMIT 20";

    $result = $this->conn->query($sql);

    return $result
        ? $result->fetch_all(MYSQLI_ASSOC)
        : [];
}

}
?>
