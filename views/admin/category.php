
<?php
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/PropertyController.php';

require_admin();

$propertyController = new PropertyController();
$categories = $propertyController->getAllCategories();

include __DIR__ . '/../layout/header.php';
?>

<div class="container">

    <div class="admin-layout">

        <?php include __DIR__ . '/../layout/sidebar.php'; ?>

        <main class="admin-content">

            <h2>Manage Property Categories</h2>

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

            <h3>Add New Category</h3>

            <form action="<?php echo BASE_URL; ?>/actions/add_category_action.php"
                  method="POST">

                <label for="cat_name">Category Name</label>

                <input type="text"
                       id="cat_name"
                       name="cat_name"
                       required>

                <button type="submit">Add Category</button>

            </form>

            <h3>Existing Categories</h3>

            <?php if (!empty($categories)): ?>

                <?php foreach ($categories as $category): ?>

                    <form action="<?php echo BASE_URL; ?>/actions/update_category_action.php"
                          method="POST">

                        <input type="hidden"
                               name="cat_id"
                               value="<?php echo (int) $category['cat_id']; ?>">

                        <label>Category Name</label>

                        <input type="text"
                               name="cat_name"
                               value="<?php echo htmlspecialchars($category['cat_name']); ?>"
                               required>

                        <button type="submit">Update</button>

                    </form>

                <?php endforeach; ?>

            <?php else: ?>

                <p>No categories have been added yet.</p>

            <?php endif; ?>

        </main>

    </div>

</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>
