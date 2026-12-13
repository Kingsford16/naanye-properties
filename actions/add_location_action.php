
<?php

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/PropertyController.php';

require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_to(BASE_URL . '/views/admin/location.php');
}

$locationName = trim($_POST['location_name'] ?? '');

if (empty($locationName)) {
    $_SESSION['error'] = 'Please enter a location name.';
    redirect_to(BASE_URL . '/views/admin/location.php');
}

$propertyController = new PropertyController();

$result = $propertyController->addLocation($locationName);

if ($result) {
    $_SESSION['success'] = 'Location added successfully.';
} else {
    $_SESSION['error'] = 'Unable to add location.';
}

redirect_to(BASE_URL . '/views/admin/location.php');
