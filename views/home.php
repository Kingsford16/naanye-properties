
<?php

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/PropertyController.php';
require_once __DIR__ . '/../controllers/BookingController.php';
require_once __DIR__ . '/../controllers/CartOrderController.php';

// Recover old pending payments before loading properties
// Recover old single-property bookings
$bookingController = new BookingController();
$bookingController->recoverStalePayments(15);

// Recover expired cart payments
require_once __DIR__ . '/../actions/recover_expired_cart_orders.php';

// Load featured properties
$propertyController = new PropertyController();
$properties = $propertyController->getFeaturedProperties();

// Hide properties that are sold out or not available
$properties = array_filter($properties, function ($property) {
    $remainingPlots = (int) $property['available_plots']
                    - (int) $property['reserved_plots'];

    return $property['property_status'] === 'available'
        && $remainingPlots > 0;
});

include __DIR__ . '/layout/header.php';

?>

<section class="hero-section">

    <h2>Find Your Dream Property</h2>

    <p>Explore affordable land and houses with Naa Nye Properties.</p>

    <a href="<?php echo BASE_URL; ?>/views/search_results.php">
        Browse Properties
    </a>

</section>

<section class="featured-properties">

    <h2>Featured Properties</h2>

    <?php if (!empty($properties)): ?>

        <div class="property-grid">

            <?php foreach ($properties as $property): ?>

                <?php
                $isLand = ((int) $property['property_cat'] === 1);

                $totalPlots = (int) ($property['total_plots'] ?? 1);

                $availablePlots = (int) ($property['available_plots'] ?? 1);

                $reservedPlots = (int) ($property['reserved_plots'] ?? 0);

                $remainingPlots = max(0, $availablePlots - $reservedPlots);
                ?>

                <div class="property-card">

                    <img
                        src="<?php echo BASE_URL; ?>/images/properties/<?php echo rawurlencode(basename($property['property_image'])); ?>"
                        alt="<?php echo htmlspecialchars($property['property_title']); ?>"
                    >

                    <h3>
                        <?php echo htmlspecialchars($property['property_title']); ?>
                    </h3>

                    <p>
                        Price: GHS
                        <?php echo number_format((float) $property['property_price'], 2); ?>
                    </p>

                    <?php if ($isLand): ?>

                        <div class="plot-availability">

                            <p>
                                <strong>Available Plots:</strong>
                                <span style="color: green; font-weight: bold;">
                                    <?php echo $remainingPlots; ?>
                                </span>
                            </p>

                            <p>
                                <strong>Total Plots:</strong>
                                <?php echo $totalPlots; ?>
                            </p>

                        </div>

                    <?php endif; ?>

                    <p>
                        Status:
                        <?php echo htmlspecialchars($property['property_status']); ?>
                    </p>

                    <div class="property-actions">

                        <a
                            class="view-property-btn"
                            href="<?php echo BASE_URL; ?>/views/single_property.php?id=<?php echo (int) $property['property_id']; ?>"
                        >
                            View Details
                        </a>

                        <?php if ($property['property_status'] === 'available'): ?>

                            <a
                                class="book-property-btn"
                                href="<?php echo BASE_URL; ?>/actions/add_to_cart_action.php?add_cart=<?php echo (int) $property['property_id']; ?>"
                            >
                                Add to Cart
                            </a>

                        <?php else: ?>

                            <button type="button" disabled>
                                Unavailable
                            </button>

                        <?php endif; ?>

                    </div>

                </div>

            <?php endforeach; ?>

        </div>

    <?php else: ?>

        <p>No properties are currently available.</p>

    <?php endif; ?>

</section>

<?php include __DIR__ . '/layout/footer.php'; ?>
