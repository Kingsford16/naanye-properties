
<?php

require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/EnquiryController.php';

require_admin();

$enquiryController = new EnquiryController();

$unreadAdminEnquiries =
    $enquiryController->getUnreadAdminEnquiriesCount();

?>

<aside class="admin-sidebar">

    <h3>Admin Menu</h3>

    <ul>

        <li>
            <a href="<?php echo BASE_URL; ?>/views/admin/dashboard.php">
                Dashboard
            </a>
        </li>

        <li>
            <a href="<?php echo BASE_URL; ?>/views/admin/category.php">
                Manage Categories
            </a>
        </li>

        <li>
            <a href="<?php echo BASE_URL; ?>/views/admin/location.php">
                Manage Locations
            </a>
        </li>

        <li>
            <a href="<?php echo BASE_URL; ?>/views/admin/property.php">
                Manage Properties
            </a>
        </li>

        <li>
            <a href="<?php echo BASE_URL; ?>/views/admin/enquiries.php">
                Manage Enquiries

                <?php if ($unreadAdminEnquiries > 0): ?>

                    <span class="notification-badge"
                          style="background-color: #dc3545 !important;
                                 color: #ffffff !important;
                                 display: inline-flex !important;
                                 align-items: center;
                                 justify-content: center;
                                 width: 22px;
                                 height: 22px;
                                 border-radius: 50%;
                                 font-size: 12px;
                                 font-weight: bold;
                                 margin-left: 6px;">

                        <?php echo $unreadAdminEnquiries; ?>

                    </span>

                <?php endif; ?>

            </a>
        </li>

        <li>
            <a href="<?php echo BASE_URL; ?>/views/admin/site_visits.php">
                Manage Site Visits
            </a>
        </li>

        <li>
            <a href="<?php echo BASE_URL; ?>/views/admin/bookings.php">
                Manage Bookings
            </a>
        </li>

        <li>
            <a href="<?php echo BASE_URL; ?>/actions/logout_action.php">
                Logout
            </a>
        </li>

    </ul>

</aside>
