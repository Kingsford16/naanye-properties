
<?php

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CustomerController.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_to(BASE_URL . '/index.php');
}

$name = trim($_POST['customer_name'] ?? '');
$email = trim($_POST['customer_email'] ?? '');
$password = $_POST['customer_pass'] ?? '';
$confirmPassword = $_POST['confirm_password'] ?? '';
$country = trim($_POST['customer_country'] ?? '');
$city = trim($_POST['customer_city'] ?? '');
$contact = trim($_POST['customer_contact'] ?? '');

if (
    empty($name) || empty($email) || empty($password) ||
    empty($confirmPassword) || empty($country) ||
    empty($city) || empty($contact)
) {
    $_SESSION['error'] = 'Please fill in all fields.';
    redirect_to(BASE_URL . '/views/register.php');
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $_SESSION['error'] = 'Please enter a valid email address.';
    redirect_to(BASE_URL . '/views/register.php');
}

// Check password strength
if (
    strlen($password) < 8 ||
    !preg_match('/[A-Z]/', $password) ||
    !preg_match('/[a-z]/', $password) ||
    !preg_match('/[0-9]/', $password) ||
    !preg_match('/[^A-Za-z0-9]/', $password)
) {
    $_SESSION['error'] = 'Password must contain at least 8 characters, one uppercase letter, one lowercase letter, one number and one special character.';
    redirect_to(BASE_URL . '/views/register.php');
}

// Check password confirmation
if ($password !== $confirmPassword) {
    $_SESSION['error'] = 'Passwords do not match.';
    redirect_to(BASE_URL . '/views/register.php');
}

$customerController = new CustomerController();

if ($customerController->emailExists($email)) {
    $_SESSION['error'] = 'This email is already registered.';
    redirect_to(BASE_URL . '/views/register.php');
}

$result = $customerController->addCustomer(
    $name,
    $email,
    $password,
    $country,
    $city,
    $contact
);

if ($result) {
    $_SESSION['success'] = 'Registration successful. Please log in.';
    redirect_to(BASE_URL . '/views/login.php');
}

$_SESSION['error'] = 'Registration failed. Please try again.';
redirect_to(BASE_URL . '/views/register.php');
