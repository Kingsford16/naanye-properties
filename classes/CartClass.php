
<?php

require_once __DIR__ . '/../core/db_class.php';

class CartClass extends Database
{
    // Check whether a property is already in the cart
    public function isInCart($product_id, $ip)
    {
        $sql = "SELECT cart_id FROM cart
                WHERE p_id = ? AND ip_add = ?";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            return false;
        }

        $stmt->bind_param("is", $product_id, $ip);
        $stmt->execute();

        return $stmt->get_result()->num_rows > 0;
    }

    // Add a property to the cart
    public function addToCart($product_id, $qty, $ip, $customer_id = null)
    {
        $sql = "INSERT INTO cart (p_id, ip_add, qty, customer_id)
                VALUES (?, ?, ?, ?)";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            return false;
        }

        $stmt->bind_param("isii", $product_id, $ip, $qty, $customer_id);

        return $stmt->execute();
    }

    // Retrieve cart items and inventory details
    public function getCartItems($ip)
    {
        $sql = "SELECT
                    cart.cart_id,
                    cart.p_id,
                    cart.qty,
                    properties.property_title,
                    properties.property_price,
                    properties.property_image,
                    properties.property_cat,
                    properties.total_plots,
                    properties.available_plots,
                    properties.reserved_plots,
                    properties.property_status,
                    categories.cat_name
                FROM cart
                INNER JOIN properties
                    ON cart.p_id = properties.property_id
                INNER JOIN categories
                    ON properties.property_cat = categories.cat_id
                WHERE cart.ip_add = ?";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            return [];
        }

        $stmt->bind_param("s", $ip);
        $stmt->execute();

        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    // Count different properties in the cart
    public function getCartCount($ip)
    {
        $sql = "SELECT COUNT(*) AS total_items
                FROM cart
                WHERE ip_add = ?";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            return 0;
        }

        $stmt->bind_param("s", $ip);
        $stmt->execute();

        $result = $stmt->get_result()->fetch_assoc();

        return (int) $result['total_items'];
    }

    // Calculate total cart price
    public function getCartTotal($ip)
    {
        $sql = "SELECT SUM(cart.qty * properties.property_price) AS total
                FROM cart
                INNER JOIN properties
                    ON cart.p_id = properties.property_id
                WHERE cart.ip_add = ?";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            return 0;
        }

        $stmt->bind_param("s", $ip);
        $stmt->execute();

        $result = $stmt->get_result()->fetch_assoc();

        return (float) ($result['total'] ?? 0);
    }

    // Validate all cart items before checkout
    public function validateCartForCheckout($ip)
    {
        $items = $this->getCartItems($ip);

        if (empty($items)) {
            return [
                'status' => false,
                'message' => 'Your shopping cart is empty.',
                'items' => [],
                'total' => 0
            ];
        }

        $total = 0;

        foreach ($items as $index => $item) {

            $quantity = (int) $item['qty'];
            $categoryId = (int) $item['property_cat'];
            $availablePlots = (int) $item['available_plots'];
            $reservedPlots = (int) $item['reserved_plots'];

            // Calculate inventory not already reserved
            $remainingPlots = $availablePlots - $reservedPlots;

            if ($item['property_status'] !== 'available') {
                return [
                    'status' => false,
                    'message' => $item['property_title'] .
                        ' is currently unavailable.',
                    'items' => [],
                    'total' => 0
                ];
            }

            // Land: customers can purchase multiple plots
            if ($categoryId === 1) {

                if ($quantity < 1 || $quantity > $remainingPlots) {
                    return [
                        'status' => false,
                        'message' => 'The requested quantity for ' .
                            $item['property_title'] .
                            ' exceeds the available plots.',
                        'items' => [],
                        'total' => 0
                    ];
                }

            } else {

                // Houses: one complete house per listing
                if ($quantity !== 1 || $remainingPlots < 1) {
                    return [
                        'status' => false,
                        'message' => 'The selected house is no longer available.',
                        'items' => [],
                        'total' => 0
                    ];
                }
            }

            $unitPrice = (float) $item['property_price'];
            $subtotal = $unitPrice * $quantity;

            // Save subtotal into the actual items array
            $items[$index]['subtotal'] = $subtotal;

            $total += $subtotal;
        }

        return [
            'status' => true,
            'message' => 'Cart validated successfully.',
            'items' => $items,
            'total' => $total
        ];
    }

    // Remove a property from the cart
    public function removeFromCart($product_id, $ip)
    {
        $sql = "DELETE FROM cart
                WHERE p_id = ? AND ip_add = ?";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            return false;
        }

        $stmt->bind_param("is", $product_id, $ip);

        return $stmt->execute();
    }

    // Update the quantity of plots in the cart
    public function updateQty($product_id, $new_qty, $ip)
    {
        if (!is_numeric($new_qty) || (int) $new_qty < 1) {
            return false;
        }

        $new_qty = (int) $new_qty;

        $sql = "SELECT
                    property_cat,
                    available_plots,
                    reserved_plots,
                    property_status
                FROM properties
                WHERE property_id = ?";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            return false;
        }

        $stmt->bind_param("i", $product_id);
        $stmt->execute();

        $property = $stmt->get_result()->fetch_assoc();

        if (!$property || $property['property_status'] !== 'available') {
            return false;
        }

        $remainingPlots =
            (int) $property['available_plots'] -
            (int) $property['reserved_plots'];

        // Houses must have quantity exactly one
        if ((int) $property['property_cat'] !== 1 && $new_qty !== 1) {
            return false;
        }

        // Land quantity cannot exceed unreserved inventory
        if (
            (int) $property['property_cat'] === 1 &&
            $new_qty > $remainingPlots
        ) {
            return false;
        }

        $updateSql = "UPDATE cart
                      SET qty = ?
                      WHERE p_id = ? AND ip_add = ?";

        $updateStmt = $this->conn->prepare($updateSql);

        if (!$updateStmt) {
            return false;
        }

        $updateStmt->bind_param("iis", $new_qty, $product_id, $ip);

        return $updateStmt->execute();
    }
}
