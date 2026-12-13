
<?php

require_once __DIR__ . '/../core/db_class.php';

class CustomerClass extends Database
{
    // Register a new customer
    public function createCustomer($name, $email, $hashedPassword, $country, $city, $contact)
    {
        $sql = "INSERT INTO customer
                (customer_name, customer_email, customer_pass, customer_country, customer_city, customer_contact, user_role)
                VALUES (?, ?, ?, ?, ?, ?, 2)";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            return false;
        }

        $stmt->bind_param(
            "ssssss",
            $name,
            $email,
            $hashedPassword,
            $country,
            $city,
            $contact
        );

        return $stmt->execute();
    }


    // Find a customer using their email
    public function getCustomerByEmail($email)
    {
        $sql = "SELECT * FROM customer WHERE customer_email = ?";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            return false;
        }

        $stmt->bind_param("s", $email);
        $stmt->execute();

        $result = $stmt->get_result();

        return $result->fetch_assoc();
    }


    // Find a customer using their ID
    public function getCustomerById($customerId)
    {
        $sql = "SELECT * FROM customer WHERE customer_id = ?";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            return false;
        }

        $stmt->bind_param("i", $customerId);
        $stmt->execute();

        $result = $stmt->get_result();

        return $result->fetch_assoc();
    }

    public function updateCustomer($customerId, $name, $email, $country, $city, $contact)
{
    $sql = "UPDATE customer
            SET customer_name = ?,
                customer_email = ?,
                customer_country = ?,
                customer_city = ?,
                customer_contact = ?
            WHERE customer_id = ?";

    $stmt = $this->conn->prepare($sql);

    if (!$stmt) {
        return false;
    }

    $stmt->bind_param(
        "sssssi",
        $name,
        $email,
        $country,
        $city,
        $contact,
        $customerId
    );

    $result = $stmt->execute();
    $stmt->close();

    return $result;
}
}
