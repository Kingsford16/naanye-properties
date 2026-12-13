
<?php

require_once __DIR__ . '/../classes/CartOrderClass.php';

class CartOrderController
{
    private $orderModel;

    public function __construct()
    {
        $this->orderModel = new CartOrderClass();
    }

    public function getCartDepositSummary($ip)
    {
        return $this->orderModel->getCartDepositSummary($ip);
    }

    public function createOrderFromCart(
        $customerId,
        $ip,
        $reference,
        $paymentPlan = 'full'
    ) {
        return $this->orderModel->createOrderFromCart(
            $customerId,
            $ip,
            $reference,
            $paymentPlan
        );
    }

    public function getPaymentByReference($reference)
    {
        return $this->orderModel->getPaymentByReference($reference);
    }

    public function markPaymentPaid($reference, $channel = null)
    {
        return $this->orderModel->markPaymentPaid(
            $reference,
            $channel
        );
    }

    public function markPaymentFailed($reference)
    {
        return $this->orderModel->markPaymentFailed($reference);
    }

    public function markPaymentCancelled($reference)
    {
        return $this->orderModel->markPaymentCancelled($reference);
    }

    public function createInstalmentPayment(
        $orderId,
        $customerId,
        $amount,
        $reference
    ) {
        return $this->orderModel->createInstalmentPayment(
            $orderId,
            $customerId,
            $amount,
            $reference
        );
    }

    public function getCustomerOrders($customerId)
    {
        return $this->orderModel->getCustomerOrders($customerId);
    }

    public function getOrderItems($orderId)
    {
        return $this->orderModel->getOrderItems($orderId);
    }

    public function getOrderPayments($orderId)
    {
        return $this->orderModel->getOrderPayments($orderId);
    }

    public function getExpiredPendingPayments($limit = 20)
    {
        return $this->orderModel->getExpiredPendingPayments($limit);
    }

    public function clearPurchasedCartItems($orderId, $ip)
    {
        return $this->orderModel->clearPurchasedCartItems(
            $orderId,
            $ip
        );
    }

    public function clearPurchasedCartItemsForCustomer(
        $orderId,
        $customerId,
        $ip
    ) {
        return $this->orderModel->clearPurchasedCartItemsForCustomer(
            $orderId,
            $customerId,
            $ip
        );
    }
}
