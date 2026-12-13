
<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/PropertyController.php';

$propertyId = (int) ($_GET['id'] ?? 0);

if ($propertyId <= 0) {
    redirect_to(BASE_URL . '/views/search_results.php');
    exit;
}

$propertyController = new PropertyController();
$property = $propertyController->getPropertyDetailsById($propertyId);

include __DIR__ . '/layout/header.php';
?>

<section class="single-property">

    <?php if ($property): ?>

        <?php
        // Category ID 1 represents Land
        $isLand = ((int) $property['property_cat'] === 1);

        $totalPlots = (int) ($property['total_plots'] ?? 1);
        $availablePlots = (int) ($property['available_plots'] ?? 1);

        $availablePlots = max(0, $availablePlots);
        $soldPlots = max(0, $totalPlots - $availablePlots);
        ?>

        <h2><?php echo htmlspecialchars($property['property_title']); ?></h2>

        <img
            src="<?php echo BASE_URL; ?>/images/properties/<?php echo rawurlencode(basename($property['property_image'])); ?>"
            alt="<?php echo htmlspecialchars($property['property_title']); ?>"
            class="property-detail-image"
        >

        <div class="property-information">

            <p>
                <strong>Category:</strong>
                <?php echo htmlspecialchars($property['cat_name']); ?>
            </p>

            <p>
                <strong>Location:</strong>
                <?php echo htmlspecialchars($property['location_name']); ?>
            </p>

            <p>
                <strong>Price:</strong>
                GHS <?php echo number_format((float) $property['property_price'], 2); ?>
            </p>

            <p>
                <strong>Deposit:</strong>
                GHS <?php echo number_format((float) $property['deposit_amount'], 2); ?>
            </p>

            <p>
                <strong>Size:</strong>
                <?php echo htmlspecialchars($property['property_size']); ?>
            </p>

            <?php if ($isLand): ?>

                <div class="plot-availability">
                    <h3>Plot Availability</h3>

                    <p>
                        <strong>Total Plots:</strong>
                        <?php echo $totalPlots; ?>
                    </p>

                    <p>
                        <strong>Available Plots:</strong>
                        <span style="color: green; font-weight: bold;">
                            <?php echo $availablePlots; ?>
                        </span>
                    </p>

                    <p>
                        <strong>Sold Plots:</strong>
                        <?php echo $soldPlots; ?>
                    </p>
                </div>

            <?php endif; ?>

            <p>
                <strong>Description:</strong>
                <?php echo nl2br(htmlspecialchars($property['property_desc'])); ?>
            </p>

            <p>
                <strong>Status:</strong>
                <?php echo htmlspecialchars($property['property_status']); ?>
            </p>

        </div>

        <?php if (is_logged_in()): ?>

            <?php if (isset($_SESSION['enquiry_message'])): ?>

                <p>
                    <?php echo htmlspecialchars($_SESSION['enquiry_message']); ?>
                </p>

                <?php unset($_SESSION['enquiry_message']); ?>

            <?php endif; ?>

            <h3>Send an Enquiry</h3>

            <form action="<?php echo BASE_URL; ?>/actions/enquiry_action.php"
                  method="POST">

                <input type="hidden"
                       name="property_id"
                       value="<?php echo (int) $property['property_id']; ?>">

                <label for="message">Your Message</label>

                <textarea id="message" name="message" required></textarea>

                <button type="submit">Send Enquiry</button>

            </form>

        <?php else: ?>

            <p>
                <a href="<?php echo BASE_URL; ?>/views/login.php">
                    Login
                </a>
                to send an enquiry about this property.
            </p>

        <?php endif; ?>

    <?php else: ?>

        <h2>Property Not Found</h2>
        <p>The property you are looking for does not exist.</p>

    <?php endif; ?>

</section>

<?php include __DIR__ . '/layout/footer.php'; ?>
