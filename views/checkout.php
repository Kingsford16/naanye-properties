
<?php

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/PropertyController.php';

if (!is_logged_in()) {
    redirect_to(BASE_URL . '/views/login.php');
}

$propertyId = filter_input(INPUT_GET, 'property_id', FILTER_VALIDATE_INT);

if (!$propertyId) {
    redirect_to(BASE_URL . '/index.php');
}

$propertyController = new PropertyController();
$property = $propertyController->getPropertyById($propertyId);

if (!$property || $property['property_status'] !== 'available') {
    $_SESSION['error'] = 'This property is not available for booking.';
    redirect_to(BASE_URL . '/index.php');
}

if ((float)$property['deposit_amount'] <= 0) {
    $_SESSION['error'] = 'A valid deposit amount is not available.';
    redirect_to(BASE_URL . '/index.php');
}

require_once __DIR__ . '/layout/header.php';
?>

<div class="container">
    <h2>Booking Checkout</h2>

    <h3>
        <?php echo htmlspecialchars($property['property_title']); ?>
    </h3>

    <p>
        Property Price:
        GHS <?php echo number_format((float)$property['property_price'], 2); ?>
    </p>

    <p>
        Deposit Amount:
        <strong>
            GHS <?php echo number_format((float)$property['deposit_amount'], 2); ?>
        </strong>
    </p>

    <form action="<?php echo BASE_URL; ?>/actions/book_action.php"
          method="POST">

        <input type="hidden"
               name="property_id"
               value="<?php echo (int)$property['property_id']; ?>">

        <button type="submit">Proceed to Payment</button>
    </form>
</div>

<?php require_once __DIR__ . '/layout/footer.php'; ?>
