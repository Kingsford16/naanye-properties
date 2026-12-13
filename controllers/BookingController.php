
<?php
require_once __DIR__ . '/../classes/BookingClass.php';
class BookingController
{
    private $bookingModel;

    public function __construct()
    {
        $this->bookingModel = new BookingClass();
    }

    // Check property availability
    public function isPropertyAvailable($propertyId)
    {
        return $this->bookingModel->isPropertyAvailable($propertyId);
    }

    // Create a new booking
    public function createBooking($customerId, $propertyId, $amountDue)
    {
        return $this->bookingModel->createBooking(
            $customerId,
            $propertyId,
            $amountDue
        );
    }

    // Save a payment attempt
    public function savePayment($bookingId, $reference, $amount, $currency = 'GHS')
    {
        return $this->bookingModel->savePayment(
            $bookingId,
            $reference,
            $amount,
            $currency
        );
    }

    // Retrieve payment using its reference
    public function getPaymentByReference($reference)
    {
        return $this->bookingModel->getPaymentByReference($reference);
    }

    // Mark payment as successful
    public function markPaymentPaid($reference, $channel = null)
    {
        return $this->bookingModel->markPaymentPaid($reference, $channel);
    }

    // Mark payment as failed
    public function markPaymentFailed($reference)
    {
        return $this->bookingModel->markPaymentFailed($reference);
    }

    // Retrieve a booking by ID
    public function getBookingById($bookingId)
    {
        return $this->bookingModel->getBookingById($bookingId);
    }

    // Retrieve a customer's bookings
    public function getCustomerBookings($customerId)
    {
        return $this->bookingModel->getCustomerBookings($customerId);
    }

    // Retrieve all bookings
    public function getAllBookings()
    {
        return $this->bookingModel->getAllBookings();
    }

    // Update booking status
    public function updateBookingStatus($bookingId, $status)
    {
        return $this->bookingModel->updateBookingStatus(
            $bookingId,
            $status
        );
    }


// Check old pending payments with Paystack
public function recoverStalePayments($minutes = 15)
{
    require_once __DIR__ . '/../core/paystack.php';

    $payments = $this->bookingModel->getStalePendingPayments($minutes);

    foreach ($payments as $payment) {

        // Ask Paystack for the actual transaction status
        $response = paystack_verify_transaction(
            $payment['reference']
        );

        // If Paystack cannot respond, leave the booking untouched
        if (
            empty($response['status']) ||
            empty($response['data'])
        ) {
            continue;
        }

        $status = strtolower(
            $response['data']['status'] ?? ''
        );

        // Payment was successful
        if ($status === 'success') {

            $verifiedAmount = (int) (
                $response['data']['amount'] ?? 0
            );

            $expectedAmount = (int) round(
                (float) $payment['amount'] * 100
            );

            $verifiedCurrency =
                $response['data']['currency'] ?? '';

            // Confirm amount and currency before confirming booking
            if (
                $verifiedAmount === $expectedAmount &&
                $verifiedCurrency === $payment['currency']
            ) {
                $channel = $response['data']['channel'] ?? null;

                $this->bookingModel->markPaymentPaid(
                    $payment['reference'],
                    $channel
                );
            } else {
                // Do not release a property when payment details conflict
                error_log(
                    'Paystack amount/currency mismatch for reference: ' .
                    $payment['reference']
                );
            }
        }

        // Release only when Paystack confirms unsuccessful payment
        elseif (
            $status === 'failed' ||
            $status === 'abandoned'
        ) {
            $this->bookingModel->markPaymentFailed(
                $payment['reference']
            );
        }

        // Other statuses remain pending
    }
}

}
