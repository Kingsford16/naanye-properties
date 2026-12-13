
<?php

require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/PropertyController.php';

require_admin();

$propertyController = new PropertyController();

$propertyId = (int) ($_GET['id'] ?? 0);

if ($propertyId <= 0) {
    $_SESSION['error'] = 'Invalid property selected.';
    redirect_to(BASE_URL . '/views/admin/property.php');
}

$property = $propertyController->getPropertyById($propertyId);

if (!$property) {
    $_SESSION['error'] = 'Property not found.';
    redirect_to(BASE_URL . '/views/admin/property.php');
}

$categories = $propertyController->getAllCategories();
$locations = $propertyController->getAllLocations();

include __DIR__ . '/../layout/header.php';
?>

<div class="container">

    <div class="admin-layout">

        <?php include __DIR__ . '/../layout/sidebar.php'; ?>

        <main class="admin-content">

            <h2>Edit Property</h2>

            <form action="<?php echo BASE_URL; ?>/actions/edit_property_action.php"
                  method="POST">

                <input type="hidden" name="property_id"
                       value="<?php echo (int) $property['property_id']; ?>">

                <label>Property Category</label>

                <select name="property_cat" required>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?php echo (int) $category['cat_id']; ?>"
                            <?php echo $property['property_cat'] == $category['cat_id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($category['cat_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <label>Property Location</label>

                <select name="property_location" required>
                    <?php foreach ($locations as $location): ?>
                        <option value="<?php echo (int) $location['location_id']; ?>"
                            <?php echo $property['property_location'] == $location['location_id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($location['location_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <label>Property Title</label>

                <input type="text" name="property_title"
                       value="<?php echo htmlspecialchars($property['property_title']); ?>"
                       required>

                <label>Property Price (GHS)</label>

                <input type="number" name="property_price"
                       min="0" step="0.01"
                       value="<?php echo htmlspecialchars($property['property_price']); ?>"
                       required>

                <label>Deposit Amount (GHS)</label>

                <input type="number" name="deposit_amount"
                       min="0" step="0.01"
                       value="<?php echo htmlspecialchars($property['deposit_amount']); ?>"
                       required>

                <label>Property Size</label>

                <input type="text" name="property_size"
                       value="<?php echo htmlspecialchars($property['property_size']); ?>"
                       required>

                <label>Description</label>

                <textarea name="property_desc" required><?php echo htmlspecialchars($property['property_desc']); ?></textarea>

                <label>Keywords</label>

                <input type="text" name="property_keywords"
                       value="<?php echo htmlspecialchars($property['property_keywords'] ?? ''); ?>">

                <h3>Current Property Image</h3>

                <?php if (!empty($property['property_image'])): ?>

                    <img
                        src="<?php echo BASE_URL; ?>/images/properties/<?php echo rawurlencode(basename($property['property_image'])); ?>"
                        alt="Property Image"
                        style="max-width: 250px; height: auto;"
                    >

                <?php else: ?>

                    <p>No property image available.</p>

                <?php endif; ?>

                <p>The existing image will be kept when you update the property.</p>

                <button type="submit">Update Property</button>

                <a href="<?php echo BASE_URL; ?>/views/admin/property.php">
                    Cancel
                </a>

            </form>

        </main>

    </div>

</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>
