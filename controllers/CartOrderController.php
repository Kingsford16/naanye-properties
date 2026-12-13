
<?php

require_once __DIR__ . '/../classes/CartOrderClass.php';

class CartOrderController
{
    private $orderModel;

    public function __construct()
    {
        $this->orderModel = new CartOrderClass();
    }

    public function createOrderFromCart($customerId, $ip, $reference)
    {
        return $this->orderModel->createOrderFromCart(
            $customerId,
            $ip,
            $reference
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

    public function clearPurchasedCartItems($orderId, $ip)
    {
        return $this->orderModel->clearPurchasedCartItems(
            $orderId,
            $ip
        );
    }

    public function getExpiredPendingPayments($limit = 20)
    {
        return $this->orderModel->getExpiredPendingPayments($limit);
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
