
<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CustomerController.php';

if (!is_logged_in()) {
    redirect_to(BASE_URL . '/views/login.php');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_to(BASE_URL . '/views/account/edit_account.php');
}

$customerController = new CustomerController();

$customerId = $_SESSION['customer_id'];

$name = trim($_POST['customer_name'] ?? '');
$email = trim($_POST['customer_email'] ?? '');
$country = trim($_POST['customer_country'] ?? '');
$city = trim($_POST['customer_city'] ?? '');
$contact = trim($_POST['customer_contact'] ?? '');

if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $_SESSION['error'] = 'Enter a valid name and email address.';
    redirect_to(BASE_URL . '/views/account/edit_account.php');
}

// Check whether another customer already uses this email.
$existingCustomer = $customerController->getCustomerByEmail($email);

if (
    $existingCustomer &&
    (int)$existingCustomer['customer_id'] !== (int)$customerId
) {
    $_SESSION['error'] = 'This email address is already in use.';
    redirect_to(BASE_URL . '/views/account/edit_account.php');
}

$updated = $customerController->updateCustomer(
    $customerId,
    $name,
    $email,
    $country,
    $city,
    $contact
);

if ($updated) {
    $_SESSION['customer_name'] = $name;
    $_SESSION['customer_email'] = $email;
    $_SESSION['success'] = 'Your account has been updated.';
} else {
    $_SESSION['error'] = 'Unable to update your account.';
}

if ($updated) {
    redirect_to(BASE_URL . '/views/account/my_account.php?updated=1');
} else {
    redirect_to(BASE_URL . '/views/account/my_account.php');
}
