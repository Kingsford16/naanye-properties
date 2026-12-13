
<?php

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/PropertyController.php';

require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_to(BASE_URL . '/views/admin/property.php');
}

$propertyId = (int) ($_POST['property_id'] ?? 0);

if ($propertyId <= 0) {
    $_SESSION['error'] = 'Invalid property selected.';
    redirect_to(BASE_URL . '/views/admin/property.php');
}

$propertyController = new PropertyController();

$property = $propertyController->getPropertyById($propertyId);

if (!$property) {
    $_SESSION['error'] = 'Property not found.';
    redirect_to(BASE_URL . '/views/admin/property.php');
}

$result = $propertyController->deleteProperty($propertyId);

if ($result) {
    $imagePath = __DIR__ . '/../images/properties/' . basename($property['property_image']);

    if (is_file($imagePath)) {
        unlink($imagePath);
    }

    $_SESSION['success'] = 'Property deleted successfully.';
} else {
    $_SESSION['error'] = 'Unable to delete property.';
}

redirect_to(BASE_URL . '/views/admin/property.php');
