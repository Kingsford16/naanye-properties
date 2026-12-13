
<?php
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/PropertyController.php';

require_admin();

$propertyController = new PropertyController();

$categories = $propertyController->getAllCategories();
$locations = $propertyController->getAllLocations();
$properties = $propertyController->getAllProperties();

include __DIR__ . '/../layout/header.php';
?>

<div class="container">

    <div class="admin-layout">

        <?php include __DIR__ . '/../layout/sidebar.php'; ?>

        <main class="admin-content">

            <h2>Manage Properties</h2>

            <?php if (isset($_SESSION['success'])): ?>
                <p class="success-message">
                    <?php
                    echo htmlspecialchars($_SESSION['success']);
                    unset($_SESSION['success']);
                    ?>
                </p>
            <?php endif; ?>

            <?php if (isset($_SESSION['error'])): ?>
                <p class="error-message">
                    <?php
                    echo htmlspecialchars($_SESSION['error']);
                    unset($_SESSION['error']);
                    ?>
                </p>
            <?php endif; ?>

            <h3>Add New Property</h3>

            <form action="<?php echo BASE_URL; ?>/actions/add_property_action.php"
                  method="POST"
                  enctype="multipart/form-data">

                <label>Property Category</label>

                <select name="property_cat" id="property_cat" required>
                    <option value="">Select Category</option>

                    <?php foreach ($categories as $category): ?>
                        <option value="<?php echo (int) $category['cat_id']; ?>">
                            <?php echo htmlspecialchars($category['cat_name']); ?>
                        </option>
                    <?php endforeach; ?>

                </select>

                <!-- Display only when Land is selected -->
                <div id="total-plots-container" style="display: none;">

                    <label for="total_plots">Total Number of Plots</label>

                    <input type="number"
                           name="total_plots"
                           id="total_plots"
                           min="1"
                           step="1"
                           placeholder="Enter total number of plots">

                </div>

                <label>Property Location</label>

                <select name="property_location" required>
                    <option value="">Select Location</option>

                    <?php foreach ($locations as $location): ?>
                        <option value="<?php echo (int) $location['location_id']; ?>">
                            <?php echo htmlspecialchars($location['location_name']); ?>
                        </option>
                    <?php endforeach; ?>

                </select>

                <label>Property Title</label>
                <input type="text" name="property_title" required>

                <label>Property Price (GHS)</label>
                <input type="number"
                       name="property_price"
                       min="0.01"
                       step="0.01"
                       required>

                <label>Deposit Amount (GHS)</label>
                <input type="number"
                       name="deposit_amount"
                       min="0"
                       step="0.01"
                       required>

                <label>Property Size</label>
                <input type="text" name="property_size" required>

                <label>Description</label>
                <textarea name="property_desc" required></textarea>

                <label>Property Image</label>
                <input type="file"
                       name="property_image"
                       accept="image/jpeg,image/png,image/webp"
                       required>

                <label>Keywords</label>
                <input type="text" name="property_keywords">

                <button type="submit">Add Property</button>

            </form>

            <h3>Existing Properties</h3>

            <?php if (!empty($properties)): ?>

                <?php foreach ($properties as $property): ?>

                    <div class="property-item">

                        <h4>
                            <?php echo htmlspecialchars($property['property_title']); ?>
                        </h4>

                        <p>
                            Price: GHS
                            <?php echo number_format((float) $property['property_price'], 2); ?>
                        </p>

                        <p>
                            Status:
                            <?php echo htmlspecialchars($property['property_status']); ?>
                        </p>

                        <a href="<?php echo BASE_URL; ?>/views/admin/edit_property.php?id=<?php echo (int) $property['property_id']; ?>">
                            Edit Property
                        </a>

                        <form action="<?php echo BASE_URL; ?>/actions/delete_property_action.php"
                              method="POST"
                              onsubmit="return confirm('Are you sure you want to delete this property?');">

                            <input type="hidden"
                                   name="property_id"
                                   value="<?php echo (int) $property['property_id']; ?>">

                            <button type="submit">Delete Property</button>

                        </form>

                    </div>

                <?php endforeach; ?>

            <?php else: ?>

                <p>No properties have been added yet.</p>

            <?php endif; ?>

        </main>

    </div>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const categorySelect = document.getElementById('property_cat');
    const plotsContainer = document.getElementById('total-plots-container');
    const plotsInput = document.getElementById('total_plots');

    function updatePlotsField() {

        if (categorySelect.value === '1') {

            plotsContainer.style.display = 'block';
            plotsInput.required = true;

        } else {

            plotsContainer.style.display = 'none';
            plotsInput.required = false;
            plotsInput.value = '';

        }
    }

    categorySelect.addEventListener('change', updatePlotsField);

    updatePlotsField();
});
</script>

<?php include __DIR__ . '/../layout/footer.php'; ?>
