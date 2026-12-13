
<?php

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/PropertyController.php';

// Only administrators can add categories
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_to(BASE_URL . '/views/admin/category.php');
}

$categoryName = trim($_POST['cat_name'] ?? '');

if (empty($categoryName)) {
    $_SESSION['error'] = 'Please enter a category name.';
    redirect_to(BASE_URL . '/views/admin/category.php');
}

$propertyController = new PropertyController();

$result = $propertyController->addCategory($categoryName);

if ($result) {
    $_SESSION['success'] = 'Category added successfully.';
} else {
    $_SESSION['error'] = 'Unable to add category.';
}

redirect_to(BASE_URL . '/views/admin/category.php');
