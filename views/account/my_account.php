
<?php

require_once __DIR__ . '/../../core/core.php';

if (!is_logged_in()) {
    redirect_to(BASE_URL . '/views/login.php');
}

require_once __DIR__ . '/../layout/header.php';
?>

<div class="container">
    <h2>My Account</h2>
    
    <?php if (isset($_GET['updated']) && $_GET['updated'] === '1'): ?>
    <p style="color: green;">Your account has been updated successfully.</p>
<?php endif; ?>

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

    <p>
        <strong>Name:</strong>
        <?php echo htmlspecialchars($_SESSION['customer_name']); ?>
    </p>

    <p>
        <strong>Email:</strong>
        <?php echo htmlspecialchars($_SESSION['customer_email']); ?>
    </p>

    <a href="<?php echo BASE_URL; ?>/views/account/edit_account.php">
        Edit Account
    </a>

    <br><br>

    <a href="<?php echo BASE_URL; ?>/views/account/my_bookings.php">
        My Bookings
    </a>
</div>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
