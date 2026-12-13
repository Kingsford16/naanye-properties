
<?php

require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/EnquiryController.php';
require_once __DIR__ . '/../../controllers/CartController.php';

// Get the customer's IP address
$cartIp = get_ip();

// Initialize cart controller
$cartController = new CartController();

// Get cart information
$cartCount = $cartController->getCartCount($cartIp);
$cartTotal = $cartController->getCartTotal($cartIp);

// Count unread customer replies
$unreadCustomerReplies = 0;

if (
    isset($_SESSION['customer_id']) &&
    isset($_SESSION['user_role']) &&
    (int) $_SESSION['user_role'] !== 1
) {
    $enquiryController = new EnquiryController();

    $unreadCustomerReplies =
        $enquiryController->getUnreadCustomerRepliesCount(
            (int) $_SESSION['customer_id']
        );
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Naa Nye Properties</title>

    <link rel="stylesheet"
         href="<?php echo BASE_URL; ?>/css/style.css?v=3"

</head>

<body>

<header class="site-header">

    <div class="container">

        <h1>Naa Nye Properties</h1>

        <nav>

            <a href="<?php echo BASE_URL; ?>/index.php">
                Home
            </a>

            <?php if (isset($_SESSION['customer_id'])): ?>

                <?php if (
                    isset($_SESSION['user_role']) &&
                    (int) $_SESSION['user_role'] === 1
                ): ?>

                    <a href="<?php echo BASE_URL; ?>/views/admin/dashboard.php">
                        Admin Dashboard
                    </a>

                <?php else: ?>

                    <a href="<?php echo BASE_URL; ?>/views/my_enquiries.php">

                        My Enquiries

                        <?php if ($unreadCustomerReplies > 0): ?>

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
                                         font-weight: bold;">

                                <?php echo $unreadCustomerReplies; ?>

                            </span>

                        <?php endif; ?>

                    </a>

                    <a href="<?php echo BASE_URL; ?>/views/my_bookings.php">
                        My Bookings
                    </a>

                    <a href="<?php echo BASE_URL; ?>/views/my_site_visits.php">
                        My Site Visits
                    </a>

                <?php endif; ?>

                <a href="<?php echo BASE_URL; ?>/views/account/my_account.php">
                    My Account
                </a>

                <a href="<?php echo BASE_URL; ?>/actions/logout_action.php">
                    Logout
                </a>

            <?php else: ?>

                <a href="<?php echo BASE_URL; ?>/views/register.php">
                    Register
                </a>

                <a href="<?php echo BASE_URL; ?>/views/login.php">
                    Login
                </a>

            <?php endif; ?>


            <!-- Cart Summary: Available to guests and logged-in customers -->

            <a href="<?php echo BASE_URL; ?>/views/cart.php">

                Cart (<?php echo $cartCount; ?>)

            </a>

            <span class="cart-total">

                GHS <?php echo number_format($cartTotal, 2); ?>

            </span>

        </nav>

    </div>

</header>

<main class="container">
