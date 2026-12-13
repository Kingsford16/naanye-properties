
<?php
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/CustomerController.php';

if (!is_logged_in()) {
    redirect_to(BASE_URL . '/views/login.php');
}

$customerController = new CustomerController();
$customer = $customerController->getCustomerById($_SESSION['customer_id']);

if (!$customer) {
    $_SESSION['error'] = 'Unable to load your account details.';
    redirect_to(BASE_URL . '/views/account/my_account.php');
}

require_once __DIR__ . '/../layout/header.php';
?>

<div class="container">
    <h2>Edit My Account</h2>

    <form action="<?php echo BASE_URL; ?>/actions/update_account_action.php" method="POST">

        <label>Full Name</label>
        <input type="text" name="customer_name"
               value="<?php echo htmlspecialchars($customer['customer_name']); ?>"
               required>

        <label>Email Address</label>
        <input type="email" name="customer_email"
               value="<?php echo htmlspecialchars($customer['customer_email']); ?>"
               required>

        <label>Country</label>
        <input type="text" name="customer_country"
               value="<?php echo htmlspecialchars($customer['customer_country'] ?? ''); ?>">

        <label>City</label>
        <input type="text" name="customer_city"
               value="<?php echo htmlspecialchars($customer['customer_city'] ?? ''); ?>">

        <label>Contact</label>
        <input type="text" name="customer_contact"
               value="<?php echo htmlspecialchars($customer['customer_contact'] ?? ''); ?>">

        <button type="submit">Update Account</button>
    </form>
</div>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
