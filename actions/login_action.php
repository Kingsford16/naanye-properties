
<?php

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CustomerController.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_to(BASE_URL . '/views/login.php');
}

$email = trim($_POST['customer_email'] ?? '');
$password = $_POST['customer_pass'] ?? '';

if (empty($email) || empty($password)) {
    $_SESSION['error'] = 'Please enter your email and password.';
    redirect_to(BASE_URL . '/views/login.php');
}

$customerController = new CustomerController();

$customer = $customerController->login($email, $password);

if ($customer) {
    session_regenerate_id(true);

    $_SESSION['customer_id'] = $customer['customer_id'];
    $_SESSION['customer_name'] = $customer['customer_name'];
    $_SESSION['customer_email'] = $customer['customer_email'];
    $_SESSION['user_role'] = $customer['user_role'];

    redirect_to(BASE_URL . '/index.php');
}

$_SESSION['error'] = 'Invalid email or password.';
redirect_to(BASE_URL . '/views/login.php');
