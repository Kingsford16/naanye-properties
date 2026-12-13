
<?php

require_once __DIR__ . '/../core/db_class.php';

class BookingClass extends Database
{
    // Check whether a property is available
    public function isPropertyAvailable($propertyId)
    {
        $sql = "SELECT property_status FROM properties
                WHERE property_id = ?";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            return false;
        }

        $stmt->bind_param("i", $propertyId);
        $stmt->execute();

        $property = $stmt->get_result()->fetch_assoc();

        return $property && $property['property_status'] === 'available';
    }


    // Create a pending booking and temporarily hold the property
    public function createBooking($customerId, $propertyId, $amountDue)
    {
        $this->conn->begin_transaction();

        try {
            // Lock the property to prevent two customers booking it together
            $sql = "SELECT property_status FROM properties
                    WHERE property_id = ? FOR UPDATE";

            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("i", $propertyId);
            $stmt->execute();

            $property = $stmt->get_result()->fetch_assoc();

            if (!$property || $property['property_status'] !== 'available') {
                $this->conn->rollback();
                return false;
            }

            // Create the pending booking
            $sql = "INSERT INTO bookings
                    (customer_id, property_id, amount_due, booking_status)
                    VALUES (?, ?, ?, 'pending')";

            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("iid", $customerId, $propertyId, $amountDue);
            $stmt->execute();

            $bookingId = $this->conn->insert_id;

            // Temporarily hold the property during payment
            $sql = "UPDATE properties
                    SET property_status = 'on_hold'
                    WHERE property_id = ?";

            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("i", $propertyId);
            $stmt->execute();

            $this->conn->commit();

            return $bookingId;

        } catch (Exception $e) {
            $this->conn->rollback();
            error_log('Booking creation failed: ' . $e->getMessage());
            return false;
        }
    }


    // Save a Paystack payment attempt
    public function savePayment($bookingId, $reference, $amount, $currency = 'GHS')
    {
        $sql = "INSERT INTO payments
                (booking_id, reference, amount, currency, payment_status)
                VALUES (?, ?, ?, ?, 'pending')";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            return false;
        }

        $stmt->bind_param("isds", $bookingId, $reference, $amount, $currency);

        return $stmt->execute();
    }


    // Retrieve payment and related booking details using reference
    public function getPaymentByReference($reference)
    {
        $sql = "SELECT payments.*,
                       bookings.customer_id,
                       bookings.property_id,
                       bookings.amount_due,
                       bookings.booking_status
                FROM payments
                INNER JOIN bookings
                    ON payments.booking_id = bookings.booking_id
                WHERE payments.reference = ?";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            return false;
        }

        $stmt->bind_param("s", $reference);
        $stmt->execute();

        return $stmt->get_result()->fetch_assoc();
    }


    // Mark a verified payment as successful
    public function markPaymentPaid($reference, $channel = null)
    {
        $this->conn->begin_transaction();

        try {
            $sql = "SELECT payments.payment_status,
                           bookings.booking_id,
                           bookings.property_id
                    FROM payments
                    INNER JOIN bookings
                        ON payments.booking_id = bookings.booking_id
                    WHERE payments.reference = ?
                    FOR UPDATE";

            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("s", $reference);
            $stmt->execute();

            $payment = $stmt->get_result()->fetch_assoc();

            if (!$payment) {
                $this->conn->rollback();
                return false;
            }

            // Avoid processing the same successful payment twice
            if ($payment['payment_status'] === 'paid') {
                $this->conn->commit();
                return true;
            }

            if ($payment['payment_status'] !== 'pending') {
                $this->conn->rollback();
                return false;
            }

            $bookingId = $payment['booking_id'];
            $propertyId = $payment['property_id'];

            $sql = "UPDATE payments
                    SET payment_status = 'paid',
                        channel = ?,
                        paid_at = NOW()
                    WHERE reference = ?";

            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("ss", $channel, $reference);
            $stmt->execute();

            $sql = "UPDATE bookings
                    SET booking_status = 'confirmed'
                    WHERE booking_id = ?";

            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("i", $bookingId);
            $stmt->execute();

            $sql = "UPDATE properties
                    SET property_status = 'reserved'
                    WHERE property_id = ?";

            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("i", $propertyId);
            $stmt->execute();

            $this->conn->commit();

            return true;

        } catch (Exception $e) {
            $this->conn->rollback();
            error_log('Payment confirmation failed: ' . $e->getMessage());
            return false;
        }
    }


    // Mark a payment attempt as failed and release the property
    public function markPaymentFailed($reference)
    {
        $this->conn->begin_transaction();

        try {
            // Retrieve and lock the payment and its booking
            $sql = "SELECT payments.payment_status,
                           payments.booking_id,
                           bookings.booking_status,
                           bookings.property_id
                    FROM payments
                    INNER JOIN bookings
                        ON payments.booking_id = bookings.booking_id
                    WHERE payments.reference = ?
                    FOR UPDATE";

            $stmt = $this->conn->prepare($sql);

            if (!$stmt) {
                throw new Exception("Could not prepare payment query.");
            }

            $stmt->bind_param("s", $reference);

            if (!$stmt->execute()) {
                throw new Exception("Could not retrieve payment.");
            }

            $payment = $stmt->get_result()->fetch_assoc();

            if (!$payment) {
                $this->conn->rollback();
                return false;
            }

            // A successful payment must never be changed to failed
            if ($payment['payment_status'] === 'paid') {
                $this->conn->rollback();
                return false;
            }

            $bookingId = (int) $payment['booking_id'];
            $propertyId = (int) $payment['property_id'];

            // Mark this payment attempt as failed
            if ($payment['payment_status'] === 'pending') {

                $sql = "UPDATE payments
                        SET payment_status = 'failed'
                        WHERE reference = ?
                        AND payment_status = 'pending'";

                $stmt = $this->conn->prepare($sql);

                if (!$stmt) {
                    throw new Exception("Could not prepare payment update.");
                }

                $stmt->bind_param("s", $reference);

                if (!$stmt->execute()) {
                    throw new Exception("Could not mark payment as failed.");
                }
            }

            // Check whether another payment attempt is pending or paid
            $sql = "SELECT COUNT(*) AS active_attempts
                    FROM payments
                    WHERE booking_id = ?
                    AND payment_status IN ('pending', 'paid')";

            $stmt = $this->conn->prepare($sql);

            if (!$stmt) {
                throw new Exception("Could not prepare payment check.");
            }

            $stmt->bind_param("i", $bookingId);

            if (!$stmt->execute()) {
                throw new Exception("Could not check other payment attempts.");
            }

            $result = $stmt->get_result()->fetch_assoc();

            // Do not cancel or release a booking if another payment
            // attempt is still pending or has already been paid
            if ((int) $result['active_attempts'] > 0) {
                $this->conn->commit();
                return true;
            }

            // Cancel the booking if it is still pending
            // This also allows an already-cancelled booking to be processed again
            if ($payment['booking_status'] === 'pending') {

                $sql = "UPDATE bookings
                        SET booking_status = 'cancelled'
                        WHERE booking_id = ?
                        AND booking_status = 'pending'";

                $stmt = $this->conn->prepare($sql);

                if (!$stmt) {
                    throw new Exception("Could not prepare booking cancellation.");
                }

                $stmt->bind_param("i", $bookingId);

                if (!$stmt->execute()) {
                    throw new Exception("Could not cancel booking.");
                }
            }

            // Release the property if it is still on hold.
            // This is deliberately outside the pending-booking condition
            // so an already-cancelled booking can release its property.
            if ($payment['booking_status'] === 'pending' ||
                $payment['booking_status'] === 'cancelled') {

                $sql = "UPDATE properties
                        SET property_status = 'available'
                        WHERE property_id = ?
                        AND property_status = 'on_hold'";

                $stmt = $this->conn->prepare($sql);

                if (!$stmt) {
                    throw new Exception("Could not prepare property release.");
                }

                $stmt->bind_param("i", $propertyId);

                if (!$stmt->execute()) {
                    throw new Exception("Could not release property.");
                }
            }

            $this->conn->commit();

            return true;

        } catch (Exception $e) {
            $this->conn->rollback();
            error_log('Failed payment update error: ' . $e->getMessage());
            return false;
        }
    }


    // Retrieve a booking by its ID
    public function getBookingById($bookingId)
    {
        $sql = "SELECT * FROM bookings WHERE booking_id = ?";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            return false;
        }

        $stmt->bind_param("i", $bookingId);
        $stmt->execute();

        return $stmt->get_result()->fetch_assoc();
    }


    // Retrieve all bookings belonging to a customer
    public function getCustomerBookings($customerId)
    {
        $sql = "SELECT * FROM bookings
                WHERE customer_id = ?
                ORDER BY created_at DESC";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            return [];
        }

        $stmt->bind_param("i", $customerId);

        if (!$stmt->execute()) {
            return [];
        }

        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }


    // Retrieve all bookings
    public function getAllBookings()
    {
        $sql = "SELECT * FROM bookings ORDER BY created_at DESC";

        $result = $this->conn->query($sql);

        return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
    }


    // Update booking status
    public function updateBookingStatus($bookingId, $status)
    {
        $sql = "UPDATE bookings
                SET booking_status = ?
                WHERE booking_id = ?";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            return false;
        }

        $stmt->bind_param("si", $status, $bookingId);

        return $stmt->execute();
    }


// Retrieve old pending payments for Paystack verification
public function getStalePendingPayments($minutes = 15)
{
    // Keep the waiting period within safe limits
    $seconds = max(1, min(86400, (int) round($minutes * 60)));

    $sql = "SELECT
                p.reference,
                p.amount,
                p.currency
            FROM payments p
            INNER JOIN bookings b
                ON p.booking_id = b.booking_id
            WHERE p.payment_status = 'pending'
              AND b.booking_status = 'pending'
              AND b.created_at <= DATE_SUB(
                  NOW(),
                  INTERVAL $seconds SECOND
                )
            ORDER BY b.created_at ASC
            LIMIT 20";

    $result = $this->conn->query($sql);

    return $result
        ? $result->fetch_all(MYSQLI_ASSOC)
        : [];
    }

}
