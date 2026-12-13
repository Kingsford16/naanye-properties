
<?php

require_once __DIR__ . '/layout/header.php';

?>

<div class="container">

    <h2>My Bookings</h2>

    <?php if (!empty($bookings)): ?>

        <?php foreach ($bookings as $booking): ?>

            <div class="booking-card">

                <h3>
                    Booking #<?php echo htmlspecialchars($booking['booking_id']); ?>
                </h3>

                <p>
                    <strong>Amount Due:</strong>
                    GHS <?php echo number_format((float)$booking['amount_due'], 2); ?>
                </p>

                <p>
                    <strong>Status:</strong>
                    <?php echo htmlspecialchars(ucfirst($booking['booking_status'])); ?>
                </p>

                <p>
                    <strong>Date Booked:</strong>
                    <?php echo htmlspecialchars($booking['created_at']); ?>
                </p>

            </div>

        <?php endforeach; ?>

    <?php else: ?>

        <p>You have not made any bookings yet.</p>

    <?php endif; ?>

</div>

<?php

require_once __DIR__ . '/layout/footer.php';

?>
