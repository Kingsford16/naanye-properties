
<?php

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/PropertyController.php';

require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_to(BASE_URL . '/views/admin/category.php');
}

$categoryId = (int) ($_POST['cat_id'] ?? 0);
$categoryName = trim($_POST['cat_name'] ?? '');

if ($categoryId <= 0 || empty($categoryName)) {
    $_SESSION['error'] = 'Please provide valid category details.';
    redirect_to(BASE_URL . '/views/admin/category.php');
}

$propertyController = new PropertyController();

$result = $propertyController->updateCategory($categoryId, $categoryName);

if ($result) {
    $_SESSION['success'] = 'Category updated successfully.';
} else {
    $_SESSION['error'] = 'Unable to update category.';
}

redirect_to(BASE_URL . '/views/admin/category.php');
