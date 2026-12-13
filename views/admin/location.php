
<?php
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/PropertyController.php';

require_admin();

$propertyController = new PropertyController();
$locations = $propertyController->getAllLocations();

include __DIR__ . '/../layout/header.php';
?>

<div class="container">

    <div class="admin-layout">

        <?php include __DIR__ . '/../layout/sidebar.php'; ?>

        <main class="admin-content">

            <h2>Manage Property Locations</h2>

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

            <h3>Add New Location</h3>

            <form action="<?php echo BASE_URL; ?>/actions/add_location_action.php"
                  method="POST">

                <label for="location_name">Location Name</label>

                <input type="text"
                       id="location_name"
                       name="location_name"
                       required>

                <button type="submit">Add Location</button>

            </form>

            <h3>Existing Locations</h3>

            <?php if (!empty($locations)): ?>

                <?php foreach ($locations as $location): ?>

                    <form action="<?php echo BASE_URL; ?>/actions/update_location_action.php"
                          method="POST">

                        <input type="hidden"
                               name="location_id"
                               value="<?php echo (int) $location['location_id']; ?>">

                        <label>Location Name</label>

                        <input type="text"
                               name="location_name"
                               value="<?php echo htmlspecialchars($location['location_name']); ?>"
                               required>

                        <button type="submit">Update</button>

                    </form>

                <?php endforeach; ?>

            <?php else: ?>

                <p>No locations have been added yet.</p>

            <?php endif; ?>

        </main>

    </div>

</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>
