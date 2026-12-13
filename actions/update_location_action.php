
<?php

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/PropertyController.php';

require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_to(BASE_URL . '/views/admin/location.php');
}

$locationId = (int) ($_POST['location_id'] ?? 0);
$locationName = trim($_POST['location_name'] ?? '');

if ($locationId <= 0 || empty($locationName)) {
    $_SESSION['error'] = 'Please provide valid location details.';
    redirect_to(BASE_URL . '/views/admin/location.php');
}

$propertyController = new PropertyController();

$result = $propertyController->updateLocation($locationId, $locationName);

if ($result) {
    $_SESSION['success'] = 'Location updated successfully.';
} else {
    $_SESSION['error'] = 'Unable to update location.';
}

redirect_to(BASE_URL . '/views/admin/location.php');
