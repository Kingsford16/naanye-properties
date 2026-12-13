
<?php

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/PropertyController.php';

require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_to(BASE_URL . '/views/admin/property.php');
    exit;
}

$propertyController = new PropertyController();

// ==========================================
// 1. GET FORM DATA
// ==========================================

$category = (int) ($_POST['property_cat'] ?? 0);
$location = (int) ($_POST['property_location'] ?? 0);

$title = trim($_POST['property_title'] ?? '');
$priceInput = trim($_POST['property_price'] ?? '');
$depositInput = trim($_POST['deposit_amount'] ?? '');

$size = trim($_POST['property_size'] ?? '');
$description = trim($_POST['property_desc'] ?? '');
$keywords = trim($_POST['property_keywords'] ?? '');

// ==========================================
// 2. VALIDATE CATEGORY AND LOCATION
// ==========================================

$categories = $propertyController->getAllCategories();
$locations = $propertyController->getAllLocations();

$validCategory = false;
$validLocation = false;

foreach ($categories as $item) {
    if ((int) $item['cat_id'] === $category) {
        $validCategory = true;
        break;
    }
}

foreach ($locations as $item) {
    if ((int) $item['location_id'] === $location) {
        $validLocation = true;
        break;
    }
}

if (
    !$validCategory ||
    !$validLocation ||
    !in_array($category, [1, 2, 3], true)
) {
    $_SESSION['error'] = 'Please select a valid property category and location.';
    redirect_to(BASE_URL . '/views/admin/property.php');
    exit;
}

// ==========================================
// 3. VALIDATE PROPERTY DETAILS
// ==========================================

if (
    $title === '' ||
    $size === '' ||
    $description === '' ||
    !is_numeric($priceInput) ||
    !is_numeric($depositInput)
) {
    $_SESSION['error'] = 'Please provide all required property details.';
    redirect_to(BASE_URL . '/views/admin/property.php');
    exit;
}

$price = (float) $priceInput;
$deposit = (float) $depositInput;

if (
    !is_finite($price) ||
    !is_finite($deposit) ||
    $price <= 0 ||
    $deposit < 0 ||
    $deposit > $price
) {
    $_SESSION['error'] = 'Please enter a valid property price and deposit amount.';
    redirect_to(BASE_URL . '/views/admin/property.php');
    exit;
}

// ==========================================
// 4. VALIDATE PROPERTY INVENTORY
// ==========================================

if ($category === 1) {

    // Land requires a positive whole number of plots.
    $totalPlotsInput = trim($_POST['total_plots'] ?? '');

    if (
        $totalPlotsInput === '' ||
        !ctype_digit($totalPlotsInput) ||
        (int) $totalPlotsInput < 1
    ) {
        $_SESSION['error'] = 'Please enter a valid total number of land plots.';
        redirect_to(BASE_URL . '/views/admin/property.php');
        exit;
    }

    $totalPlots = (int) $totalPlotsInput;
    $availablePlots = $totalPlots;

} else {

    // Houses are treated as one complete property.
    $totalPlots = 1;
    $availablePlots = 1;
}

// ==========================================
// 5. VALIDATE IMAGE UPLOAD
// ==========================================

if (
    !isset($_FILES['property_image']) ||
    $_FILES['property_image']['error'] !== UPLOAD_ERR_OK
) {
    $_SESSION['error'] = 'Please select a valid property image.';
    redirect_to(BASE_URL . '/views/admin/property.php');
    exit;
}

if ($_FILES['property_image']['size'] > 5 * 1024 * 1024) {
    $_SESSION['error'] = 'Image size must not exceed 5MB.';
    redirect_to(BASE_URL . '/views/admin/property.php');
    exit;
}

if (!is_uploaded_file($_FILES['property_image']['tmp_name'])) {
    $_SESSION['error'] = 'Invalid image upload.';
    redirect_to(BASE_URL . '/views/admin/property.php');
    exit;
}

$imageInfo = finfo_open(FILEINFO_MIME_TYPE);

if (!$imageInfo) {
    $_SESSION['error'] = 'Unable to validate the uploaded image.';
    redirect_to(BASE_URL . '/views/admin/property.php');
    exit;
}

$imageType = finfo_file(
    $imageInfo,
    $_FILES['property_image']['tmp_name']
);

finfo_close($imageInfo);

$allowedTypes = [
    'image/jpeg' => 'jpg',
    'image/png' => 'png',
    'image/webp' => 'webp'
];

if (!isset($allowedTypes[$imageType])) {
    $_SESSION['error'] = 'Only JPG, PNG and WEBP images are allowed.';
    redirect_to(BASE_URL . '/views/admin/property.php');
    exit;
}

// ==========================================
// 6. SAVE IMAGE
// ==========================================

$imageName = uniqid('property_', true) . '.' . $allowedTypes[$imageType];

$imageDirectory = __DIR__ . '/../images/properties/';
$imagePath = $imageDirectory . $imageName;

if (
    !is_dir($imageDirectory) ||
    !is_writable($imageDirectory)
) {
    $_SESSION['error'] = 'The property image folder is unavailable or not writable.';
    redirect_to(BASE_URL . '/views/admin/property.php');
    exit;
}

if (!move_uploaded_file($_FILES['property_image']['tmp_name'], $imagePath)) {
    $_SESSION['error'] = 'Unable to upload property image.';
    redirect_to(BASE_URL . '/views/admin/property.php');
    exit;
}

// ==========================================
// 7. ADD PROPERTY
// ==========================================

// Coordinates are set to zero because manual
// coordinate entry has been removed from the form.

$latitude = 0;
$longitude = 0;

$result = $propertyController->addProperty(
    $category,
    $location,
    $title,
    $price,
    $deposit,
    $size,
    $description,
    $imageName,
    $latitude,
    $longitude,
    $keywords,
    $totalPlots,
    $availablePlots
);

// ==========================================
// 8. HANDLE RESULT
// ==========================================

if ($result) {

    $_SESSION['success'] = 'Property added successfully.';

} else {

    if (file_exists($imagePath)) {
        unlink($imagePath);
    }

    $_SESSION['error'] = 'Unable to add property.';
}

redirect_to(BASE_URL . '/views/admin/property.php');
exit;
