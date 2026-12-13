
<?php

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/PropertyController.php';

require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_to(BASE_URL . '/views/admin/property.php');
}

$propertyId = (int) ($_POST['property_id'] ?? 0);
$category = (int) ($_POST['property_cat'] ?? 0);
$location = (int) ($_POST['property_location'] ?? 0);
$title = trim($_POST['property_title'] ?? '');
$price = (float) ($_POST['property_price'] ?? 0);
$deposit = (float) ($_POST['deposit_amount'] ?? 0);
$size = trim($_POST['property_size'] ?? '');
$description = trim($_POST['property_desc'] ?? '');
$keywords = trim($_POST['property_keywords'] ?? '');

if (
    $propertyId <= 0 ||
    $category <= 0 ||
    $location <= 0 ||
    empty($title) ||
    $price <= 0 ||
    $deposit < 0 ||
    $deposit > $price ||
    empty($size) ||
    empty($description)
) {
    $_SESSION['error'] = 'Please provide valid property details.';
    redirect_to(BASE_URL . '/views/admin/property.php');
}

$propertyController = new PropertyController();

$existingProperty = $propertyController->getPropertyById($propertyId);

if (!$existingProperty) {
    $_SESSION['error'] = 'Property not found.';
    redirect_to(BASE_URL . '/views/admin/property.php');
}

$result = $propertyController->updateProperty(
    $propertyId,
    $category,
    $location,
    $title,
    $price,
    $deposit,
    $size,
    $description,
    $keywords
);

if ($result) {
    $_SESSION['success'] = 'Property updated successfully.';
} else {
    $_SESSION['error'] = 'Unable to update property.';
}

redirect_to(BASE_URL . '/views/admin/property.php');
