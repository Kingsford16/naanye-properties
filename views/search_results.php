
<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/PropertyController.php';

$propertyController = new PropertyController();

$categories = $propertyController->getAllCategories();
$locations = $propertyController->getAllLocations();

$keyword = trim($_GET['keyword'] ?? '');
$categoryId = (int) ($_GET['category'] ?? 0);
$locationId = (int) ($_GET['location'] ?? 0);

// Check whether the user selected any search filters
$hasFilters = (
    $keyword !== '' ||
    $categoryId > 0 ||
    $locationId > 0
);

// Apply all selected filters together
if ($hasFilters) {
    $properties = $propertyController->searchPropertiesWithFilters(
        $keyword,
        $categoryId,
        $locationId
    );
} else {
    $properties = $propertyController->getFeaturedProperties();
}

// Show only available properties with remaining plots or units
$properties = array_filter($properties, function ($property) {

    $availablePlots = (int) $property['available_plots'];
    $reservedPlots = (int) ($property['reserved_plots'] ?? 0);

    $remainingPlots = $availablePlots - $reservedPlots;

    return $property['property_status'] === 'available'
        && $remainingPlots > 0;
});

include __DIR__ . '/layout/header.php';
?>

<section class="search-section">

    <h2>Find Properties</h2>

    <form method="GET" action="search_results.php">

        <label>Search by Keyword</label>

        <input
            type="text"
            name="keyword"
            value="<?php echo htmlspecialchars($keyword); ?>"
            placeholder="Enter property name or keyword"
        >

        <label>Category</label>

        <select name="category">

            <option value="">All Categories</option>

            <?php foreach ($categories as $category): ?>

                <option
                    value="<?php echo (int) $category['cat_id']; ?>"
                    <?php echo $categoryId === (int) $category['cat_id'] ? 'selected' : ''; ?>
                >
                    <?php echo htmlspecialchars($category['cat_name']); ?>
                </option>

            <?php endforeach; ?>

        </select>

        <label>Location</label>

        <select name="location">

            <option value="">All Locations</option>

            <?php foreach ($locations as $location): ?>

                <option
                    value="<?php echo (int) $location['location_id']; ?>"
                    <?php echo $locationId === (int) $location['location_id'] ? 'selected' : ''; ?>
                >
                    <?php echo htmlspecialchars($location['location_name']); ?>
                </option>

            <?php endforeach; ?>

        </select>

        <button type="submit">Search</button>

    </form>

    <h3>Search Results</h3>

    <?php if (!empty($properties)): ?>

        <div class="property-grid">

            <?php foreach ($properties as $property): ?>

                <div class="property-card">

                    <img
                        src="<?php echo BASE_URL; ?>/images/properties/<?php echo rawurlencode(basename($property['property_image'])); ?>"
                        alt="<?php echo htmlspecialchars($property['property_title']); ?>"
                    >

                    <h4>
                        <?php echo htmlspecialchars($property['property_title']); ?>
                    </h4>

                    <p>
                        GHS <?php echo number_format((float) $property['property_price'], 2); ?>
                    </p>

                    <p>
                        Available plots/units:
                        <?php
                        echo (int) $property['available_plots']
                           - (int) ($property['reserved_plots'] ?? 0);
                        ?>
                    </p>

                    <a href="<?php echo BASE_URL; ?>/views/single_property.php?id=<?php echo (int) $property['property_id']; ?>">
                        View Details
                    </a>

                </div>

            <?php endforeach; ?>

        </div>

    <?php else: ?>

        <p>No matching available properties found.</p>

    <?php endif; ?>

</section>

<?php include __DIR__ . '/layout/footer.php'; ?>
