
<?php

require_once __DIR__ . '/../classes/BookingClass.php';

class BookingController
{
    private $bookingModel;

    public function __construct()
    {
        $this->bookingModel = new BookingClass();
    }

    public function isPropertyAvailable($propertyId)
    {
        return $this->bookingModel->isPropertyAvailable($propertyId);
    }

    public function createBooking($customerId, $propertyId, $totalPrice, $depositAmount = null)
    {
        return $this->bookingModel->createBooking(
            $customerId, $propertyId, $totalPrice, $depositAmount
        );
    }

    public function savePayment($bookingId, $reference, $amount, $currency = 'GHS')
    {
        return $this->bookingModel->savePayment(
            $bookingId, $reference, $amount, $currency
        );
    }

    public function getPaymentByReference($reference)
    {
        return $this->bookingModel->getPaymentByReference($reference);
    }

    public function markPaymentPaid($reference, $channel = null)
    {
        return $this->bookingModel->markPaymentPaid($reference, $channel);
    }

    public function markPaymentFailed($reference)
    {
        return $this->bookingModel->markPaymentFailed($reference);
    }

    public function getBookingById($bookingId)
    {
        return $this->bookingModel->getBookingById($bookingId);
    }

    public function getBookingPaymentSummary($bookingId)
    {
        return $this->bookingModel->getBookingPaymentSummary($bookingId);
    }

    public function getBookingPayments($bookingId)
    {
        return $this->bookingModel->getBookingPayments($bookingId);
    }

    public function getCustomerBookings($customerId)
    {
        return $this->bookingModel->getCustomerBookings($customerId);
    }

    public function getAllBookings()
    {
        return $this->bookingModel->getAllBookings();
    }

    public function updateBookingStatus($bookingId, $status)
    {
        return $this->bookingModel->updateBookingStatus($bookingId, $status);
    }

    public function recoverStalePayments($minutes = 15)
    {
        require_once __DIR__ . '/../core/paystack.php';

        $payments = $this->bookingModel->getStalePendingPayments($minutes);

        foreach ($payments as $payment) {
            $response = paystack_verify_transaction($payment['reference']);

            if (empty($response['status']) || empty($response['data'])) {
                continue;
            }

            $status = strtolower($response['data']['status'] ?? '');

            if ($status === 'success') {
                $verifiedAmount = (int)($response['data']['amount'] ?? 0);
                $expectedAmount = (int)round((float)$payment['amount'] * 100);
                $verifiedCurrency = $response['data']['currency'] ?? '';

                if (
                    $verifiedAmount === $expectedAmount &&
                    $verifiedCurrency === $payment['currency']
                ) {
                    $this->bookingModel->markPaymentPaid(
                        $payment['reference'],
                        $response['data']['channel'] ?? null
                    );
                }
            } elseif ($status === 'failed' || $status === 'abandoned') {
                $this->bookingModel->markPaymentFailed($payment['reference']);
            }
        }
    }
}
