
<?php

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/SiteVisitController.php';

require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_to(BASE_URL . '/index.php');
}

$customerId = (int) $_SESSION['customer_id'];

$propertyId = filter_input(
    INPUT_POST,
    'property_id',
    FILTER_VALIDATE_INT
);

$preferredDate = trim($_POST['preferred_date'] ?? '');
$preferredTime = trim($_POST['preferred_time'] ?? '');
$customerMessage = trim($_POST['customer_message'] ?? '');

// Check property ID
if (!$propertyId || $propertyId <= 0) {
    $_SESSION['site_visit_message'] = 'Please select a valid property.';
    redirect_to(BASE_URL . '/views/home.php');
}

// Validate date format
$dateObject = DateTime::createFromFormat('!Y-m-d', $preferredDate);

if (
    !$dateObject ||
    $dateObject->format('Y-m-d') !== $preferredDate
) {
    $_SESSION['site_visit_message'] = 'Please select a valid visit date.';
    redirect_to(BASE_URL . '/views/single_property.php?id=' . $propertyId);
}

// Validate time format
$timeObject = DateTime::createFromFormat('!H:i', $preferredTime);

if (
    !$timeObject ||
    $timeObject->format('H:i') !== $preferredTime
) {
    $_SESSION['site_visit_message'] = 'Please select a valid visit time.';
    redirect_to(BASE_URL . '/views/single_property.php?id=' . $propertyId);
}

// Do not accept dates in the past
$today = new DateTime('today');

if ($dateObject < $today) {
    $_SESSION['site_visit_message'] = 'The visit date cannot be in the past.';
    redirect_to(BASE_URL . '/views/single_property.php?id=' . $propertyId);
}

// Do not accept a time that has already passed today
$requestedDateTime = DateTime::createFromFormat(
    'Y-m-d H:i',
    $preferredDate . ' ' . $preferredTime
);

if ($requestedDateTime <= new DateTime()) {
    $_SESSION['site_visit_message'] = 'Please select a future visit time.';
    redirect_to(BASE_URL . '/views/single_property.php?id=' . $propertyId);
}

// Limit the optional message
if (strlen($customerMessage) > 2000) {
    $_SESSION['site_visit_message'] = 'Your message is too long.';
    redirect_to(BASE_URL . '/views/single_property.php?id=' . $propertyId);
}

$siteVisitController = new SiteVisitController();

$result = $siteVisitController->createSiteVisit(
    $customerId,
    $propertyId,
    $preferredDate,
    $preferredTime,
    $customerMessage
);

if ($result) {
    $_SESSION['site_visit_message'] =
        'Your site-visit request was submitted successfully. Await administrator confirmation.';
} else {
    $_SESSION['site_visit_message'] =
        'Unable to submit your site-visit request. Please try again.';
}

redirect_to(BASE_URL . '/views/single_property.php?id=' . $propertyId);
