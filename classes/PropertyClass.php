
<?php

require_once __DIR__ . '/../core/db_class.php';

class PropertyClass extends Database
{
    // ==========================================
    // CATEGORY MANAGEMENT
    // ==========================================

    // Add a category
    public function addCategory($categoryName)
    {
        $sql = "INSERT INTO categories (cat_name) VALUES (?)";
        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            return false;
        }

        $stmt->bind_param("s", $categoryName);
        return $stmt->execute();
    }

    // Update a category
    public function updateCategory($categoryId, $categoryName)
    {
        $sql = "UPDATE categories SET cat_name = ? WHERE cat_id = ?";
        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            return false;
        }

        $stmt->bind_param("si", $categoryName, $categoryId);
        return $stmt->execute();
    }

    // Retrieve all categories
    public function getAllCategories()
    {
        $sql = "SELECT * FROM categories ORDER BY cat_name ASC";
        $result = $this->conn->query($sql);

        return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
    }


    // ==========================================
    // LOCATION MANAGEMENT
    // ==========================================

    // Add a location
    public function addLocation($locationName)
    {
        $sql = "INSERT INTO locations (location_name) VALUES (?)";
        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            return false;
        }

        $stmt->bind_param("s", $locationName);
        return $stmt->execute();
    }

    // Update a location
    public function updateLocation($locationId, $locationName)
    {
        $sql = "UPDATE locations SET location_name = ? WHERE location_id = ?";
        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            return false;
        }

        $stmt->bind_param("si", $locationName, $locationId);
        return $stmt->execute();
    }

    // Retrieve all locations
    public function getAllLocations()
    {
        $sql = "SELECT * FROM locations ORDER BY location_name ASC";
        $result = $this->conn->query($sql);

        return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
    }


    // ==========================================
    // PROPERTY MANAGEMENT
    // ==========================================

    // Add a new property with inventory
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
        $sql = "INSERT INTO properties
                (
                    property_cat,
                    property_location,
                    property_title,
                    property_price,
                    deposit_amount,
                    property_size,
                    property_desc,
                    property_image,
                    property_lat,
                    property_lng,
                    property_keywords,
                    total_plots,
                    available_plots,
                    property_status
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'available')";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            return false;
        }

        $stmt->bind_param(
            "iisddsssddsii",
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

        return $stmt->execute();
    }

    // Retrieve all properties
    public function getAllProperties()
    {
        $sql = "SELECT * FROM properties ORDER BY property_id DESC";
        $result = $this->conn->query($sql);

        return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
    }

    // Retrieve one property by ID
    public function getPropertyById($propertyId)
    {
        $sql = "SELECT * FROM properties WHERE property_id = ?";
        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            return false;
        }

        $stmt->bind_param("i", $propertyId);
        $stmt->execute();

        return $stmt->get_result()->fetch_assoc();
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
        $sql = "UPDATE properties
                SET property_cat = ?,
                    property_location = ?,
                    property_title = ?,
                    property_price = ?,
                    deposit_amount = ?,
                    property_size = ?,
                    property_desc = ?,
                    property_keywords = ?
                WHERE property_id = ?";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            return false;
        }

        $stmt->bind_param(
            "iisddsssi",
            $category,
            $location,
            $title,
            $price,
            $deposit,
            $size,
            $description,
            $keywords,
            $propertyId
        );

        return $stmt->execute();
    }

    // Delete a property
    public function deleteProperty($propertyId)
    {
        $sql = "DELETE FROM properties WHERE property_id = ?";
        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            return false;
        }

        $stmt->bind_param("i", $propertyId);
        return $stmt->execute();
    }


    // ==========================================
    // PROPERTY RETRIEVAL
    // ==========================================

    // Retrieve featured available properties

// Retrieve all featured available properties
public function getFeaturedProperties()
{
    $sql = "SELECT * FROM properties
            WHERE property_status = 'available'
            ORDER BY property_id DESC";

    $result = $this->conn->query($sql);

    return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
}


    // Retrieve properties by category
    public function getPropertiesByCategory($categoryId)
    {
        $sql = "SELECT * FROM properties
                WHERE property_cat = ?
                AND property_status = 'available'
                ORDER BY property_id DESC";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            return [];
        }

        $stmt->bind_param("i", $categoryId);
        $stmt->execute();

        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    // Retrieve properties by location
    public function getPropertiesByLocation($locationId)
    {
        $sql = "SELECT * FROM properties
                WHERE property_location = ?
                AND property_status = 'available'
                ORDER BY property_id DESC";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            return [];
        }

        $stmt->bind_param("i", $locationId);
        $stmt->execute();

        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    // Search available properties
    public function searchProperties($keyword)
    {
        $searchTerm = "%" . $keyword . "%";

        $sql = "SELECT * FROM properties
                WHERE property_status = 'available'
                AND (
                    property_title LIKE ?
                    OR property_desc LIKE ?
                    OR property_keywords LIKE ?
                )
                ORDER BY property_id DESC";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            return [];
        }

        $stmt->bind_param(
            "sss",
            $searchTerm,
            $searchTerm,
            $searchTerm
        );

        $stmt->execute();

        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }


    // Search properties using keyword, category and location together
    public function searchPropertiesWithFilters($keyword, $categoryId, $locationId)
    {
        $searchTerm = "%" . $keyword . "%";

        $sql = "SELECT * FROM properties
                WHERE property_status = 'available'
                AND (available_plots - COALESCE(reserved_plots, 0)) > 0

                AND (
                    ? = ''
                    OR property_title LIKE ?
                    OR property_desc LIKE ?
                    OR property_keywords LIKE ?
                )

                AND (? = 0 OR property_cat = ?)

                AND (? = 0 OR property_location = ?)

                ORDER BY property_id DESC";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            return [];
        }

        $stmt->bind_param(
            "ssssiiii",
            $keyword,
            $searchTerm,
            $searchTerm,
            $searchTerm,
            $categoryId,
            $categoryId,
            $locationId,
            $locationId
        );

        if (!$stmt->execute()) {
            return [];
        }

        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }



    // Retrieve property details with category and location names
    public function getPropertyDetailsById($propertyId)
    {
        $sql = "SELECT properties.*,
                       categories.cat_name,
                       locations.location_name
                FROM properties
                INNER JOIN categories
                    ON properties.property_cat = categories.cat_id
                INNER JOIN locations
                    ON properties.property_location = locations.location_id
                WHERE properties.property_id = ?";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            return false;
        }

        $stmt->bind_param("i", $propertyId);
        $stmt->execute();

        return $stmt->get_result()->fetch_assoc();
    }
}
