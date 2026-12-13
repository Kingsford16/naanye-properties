
<?php

require_once __DIR__ . '/../classes/CartClass.php';

class CartController
{
    private $cartModel;

    public function __construct()
    {
        $this->cartModel = new CartClass();
    }


    // ==========================================
    // CART MANAGEMENT
    // ==========================================

    // Check whether a property is already in the cart
    public function isInCart($product_id, $ip)
    {
        return $this->cartModel->isInCart($product_id, $ip);
    }


    // Add a property to the cart
    public function addToCart($product_id, $qty, $ip, $customer_id = null)
    {
        return $this->cartModel->addToCart(
            $product_id,
            $qty,
            $ip,
            $customer_id
        );
    }


    // Get all cart items
    public function getCartItems($ip)
    {
        return $this->cartModel->getCartItems($ip);
    }


    // Get cart item count
    public function getCartCount($ip)
    {
        return $this->cartModel->getCartCount($ip);
    }


    // Get cart total
    public function getCartTotal($ip)
    {
        return $this->cartModel->getCartTotal($ip);
    }


    // Remove an item from the cart
    public function removeFromCart($product_id, $ip)
    {
        return $this->cartModel->removeFromCart($product_id, $ip);
    }


    // Update cart quantity
    public function updateQty($product_id, $new_qty, $ip)
    {
        return $this->cartModel->updateQty(
            $product_id,
            $new_qty,
            $ip
        );
    }


    // ==========================================
    // CHECKOUT
    // ==========================================

    // Validate cart items before checkout
    public function validateCartForCheckout($ip)
    {
        return $this->cartModel->validateCartForCheckout($ip);
    }
}
