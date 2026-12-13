
<?php

require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/BookingController.php';

if (!is_logged_in()) {
    redirect_to(BASE_URL . '/views/login.php');
}

$bookingController = new BookingController();

$bookings = $bookingController->getCustomerBookings(
    $_SESSION['customer_id']
);

require_once __DIR__ . '/../layout/header.php';
?>

<div class="container">
    <h2>My Bookings</h2>

    <?php if (!empty($bookings)): ?>

        <?php foreach ($bookings as $booking): ?>

            <div class="booking-card">
                <h3>
                    <?php echo htmlspecialchars($booking['property_title']); ?>
                </h3>

                <p>
                    Amount Due: GHS
                    <?php echo number_format((float)$booking['amount_due'], 2); ?>
                </p>

                <p>
                    Status:
                    <?php echo htmlspecialchars($booking['booking_status']); ?>
                </p>
            </div>

        <?php endforeach; ?>

    <?php else: ?>

        <p>You have not made any bookings yet.</p>

    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
