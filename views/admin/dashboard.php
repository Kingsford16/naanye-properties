
<?php
require_once __DIR__ . '/../../core/core.php';

require_admin();

include __DIR__ . '/../layout/header.php';
?>

<div class="admin-layout">

    <?php include __DIR__ . '/../layout/sidebar.php'; ?>

    <section class="admin-content">
        <h2>Admin Dashboard</h2>

        <p>Welcome to the Naa Nye Properties Admin Dashboard.</p>

        <div class="dashboard-cards">

            <div class="dashboard-card">
                <h3>Categories</h3>
                <p>Manage property categories.</p>
                <a href="<?php echo BASE_URL; ?>/views/admin/category.php">Manage Categories</a>
            </div>

            <div class="dashboard-card">
                <h3>Locations</h3>
                <p>Manage property locations.</p>
                <a href="<?php echo BASE_URL; ?>/views/admin/location.php">Manage Locations</a>
            </div>

            <div class="dashboard-card">
                <h3>Properties</h3>
                <p>Add and manage properties.</p>
                <a href="<?php echo BASE_URL; ?>/views/admin/property.php">Manage Properties</a>
            </div>

            <div class="dashboard-card">
                <h3>Enquiries</h3>
                <p>View customer enquiries.</p>
                <a href="<?php echo BASE_URL; ?>/views/admin/enquiries.php">Manage Enquiries</a>
            </div>

            <div class="dashboard-card">
                <h3>Bookings</h3>
                <p>View customer bookings.</p>
                <a href="<?php echo BASE_URL; ?>/views/admin/bookings.php">Manage Bookings</a>
            </div>

            <div class="dashboard-card">
                <h3>Sales Report</h3>
                <p>View sales, payments and outstanding balances.</p>
                <a href="<?php echo BASE_URL; ?>/views/admin/sales_report.php">View Sales Report</a>
            </div>

        </div>
    </section>

</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>
