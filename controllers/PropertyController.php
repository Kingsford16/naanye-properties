
<?php

require_once __DIR__ . '/../classes/PropertyClass.php';

class PropertyController
{
    private $propertyModel;

    public function __construct()
    {
        $this->propertyModel = new PropertyClass();
    }

    // ==========================================
    // CATEGORY MANAGEMENT
    // ==========================================

    // Add a category
    public function addCategory($categoryName)
    {
        return $this->propertyModel->addCategory($categoryName);
    }

    // Update a category
    public function updateCategory($categoryId, $categoryName)
    {
        return $this->propertyModel->updateCategory(
            $categoryId,
            $categoryName
        );
    }

    // Retrieve all categories
    public function getAllCategories()
    {
        return $this->propertyModel->getAllCategories();
    }


    // ==========================================
    // LOCATION MANAGEMENT
    // ==========================================

    // Add a location
    public function addLocation($locationName)
    {
        return $this->propertyModel->addLocation($locationName);
    }

    // Update a location
    public function updateLocation($locationId, $locationName)
    {
        return $this->propertyModel->updateLocation(
            $locationId,
            $locationName
        );
    }

    // Retrieve all locations
    public function getAllLocations()
    {
        return $this->propertyModel->getAllLocations();
    }


    // ==========================================
    // PROPERTY MANAGEMENT
    // ==========================================

    // Add a new property
    public function addProperty(
        $category,
        $location,
        $title,
        $price,
        $deposit,
        $size,
        $description,
        $image,
        $latitude,
        $longitude,
        $keywords,
        $totalPlots,
        $availablePlots
    ) {
        return $this->propertyModel->addProperty(
            $category,
            $location,
            $title,
            $price,
            $deposit,
            $size,
            $description,
            $image,
            $latitude,
            $longitude,
            $keywords,
            $totalPlots,
            $availablePlots
        );
    }

    // Retrieve all properties
    public function getAllProperties()
    {
        return $this->propertyModel->getAllProperties();
    }

    // Retrieve one property by ID
    public function getPropertyById($propertyId)
    {
        return $this->propertyModel->getPropertyById($propertyId);
    }

    // Update a property
    public function updateProperty(
        $propertyId,
        $category,
        $location,
        $title,
        $price,
        $deposit,
        $size,
        $description,
        $keywords
    ) {
        return $this->propertyModel->updateProperty(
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
    }

    // Delete a property
    public function deleteProperty($propertyId)
    {
        return $this->propertyModel->deleteProperty($propertyId);
    }


    // ==========================================
    // PROPERTY RETRIEVAL
    // ==========================================

    // Retrieve featured available properties
    public function getFeaturedProperties()
    {
        return $this->propertyModel->getFeaturedProperties();
    }

    // Retrieve properties by category
    public function getPropertiesByCategory($categoryId)
    {
        return $this->propertyModel->getPropertiesByCategory($categoryId);
    }

    // Retrieve properties by location
    public function getPropertiesByLocation($locationId)
    {
        return $this->propertyModel->getPropertiesByLocation($locationId);
    }

    // Search available properties
    public function searchProperties($keyword)
    {
        return $this->propertyModel->searchProperties($keyword);
    }

    // Search properties using all selected filters
public function searchPropertiesWithFilters($keyword, $categoryId, $locationId)
{
    return $this->propertyModel->searchPropertiesWithFilters(
        $keyword,
        $categoryId,
        $locationId
    );
}

    // Retrieve property details with category and location names
    public function getPropertyDetailsById($propertyId)
    {
        return $this->propertyModel->getPropertyDetailsById($propertyId);
    }
}
