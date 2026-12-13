
<?php

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/SiteVisitController.php';

require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_to(BASE_URL . '/index.php');
}

$visitId = filter_input(
    INPUT_POST,
    'visit_id',
    FILTER_VALIDATE_INT
);

$status = trim($_POST['visit_status'] ?? '');
$adminNote = trim($_POST['admin_note'] ?? '');

$allowedStatuses = [
    'approved',
    'rejected',
    'completed'
];

if (
    !$visitId ||
    $visitId <= 0 ||
    !in_array($status, $allowedStatuses, true)
) {
    $_SESSION['site_visit_admin_message'] =
        'Invalid site-visit information.';
    redirect_to(BASE_URL . '/views/admin/site_visits.php');
}

if (strlen($adminNote) > 2000) {
    $_SESSION['site_visit_admin_message'] =
        'The administrator note is too long.';
    redirect_to(BASE_URL . '/views/admin/site_visits.php');
}

$siteVisitController = new SiteVisitController();

$result = $siteVisitController->updateSiteVisitStatus(
    $visitId,
    $status,
    $adminNote
);

if ($result) {
    $_SESSION['site_visit_admin_message'] =
        'Site-visit request updated successfully.';
} else {
    $_SESSION['site_visit_admin_message'] =
        'Unable to update the site-visit request.';
}

redirect_to(BASE_URL . '/views/admin/site_visits.php');
