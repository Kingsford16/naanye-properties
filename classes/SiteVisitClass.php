
<?php

require_once __DIR__ . '/../core/db_class.php';

class SiteVisitClass extends Database
{
    // ==========================================
    // CREATE A CUSTOMER SITE-VISIT REQUEST
    // ==========================================

    public function createSiteVisit(
        $customerId,
        $propertyId,
        $preferredDate,
        $preferredTime,
        $customerMessage
    ) {
        $sql = "INSERT INTO site_visits
                (customer_id, property_id, preferred_date,
                 preferred_time, customer_message, visit_status)
                VALUES (?, ?, ?, ?, ?, 'pending')";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Site visit INSERT prepare failed: " . $this->conn->error);
            return false;
        }

        $stmt->bind_param(
            "iisss",
            $customerId,
            $propertyId,
            $preferredDate,
            $preferredTime,
            $customerMessage
        );

        if (!$stmt->execute()) {
            error_log("Site visit INSERT failed: " . $stmt->error);
            $stmt->close();
            return false;
        }

        $stmt->close();

        return true;
    }


    // ==========================================
    // GET SITE VISITS FOR ONE CUSTOMER
    // ==========================================

    public function getSiteVisitsByCustomer($customerId)
    {
        $sql = "SELECT
                    sv.*,
                    p.property_title,
                    p.property_location,
                    p.property_image
                FROM site_visits sv
                INNER JOIN properties p
                    ON sv.property_id = p.property_id
                WHERE sv.customer_id = ?
                ORDER BY sv.created_at DESC";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Get customer site visits failed: " . $this->conn->error);
            return [];
        }

        $stmt->bind_param("i", $customerId);
        $stmt->execute();

        $result = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        $stmt->close();

        return $result;
    }


    // ==========================================
    // GET ALL SITE VISIT REQUESTS FOR ADMIN
    // ==========================================

    public function getAllSiteVisits()
    {
        $sql = "SELECT
                    sv.*,
                    c.customer_name,
                    c.customer_email,
                    c.customer_contact,
                    p.property_title,
                    p.property_location,
                    p.property_image
                FROM site_visits sv
                INNER JOIN customer c
                    ON sv.customer_id = c.customer_id
                INNER JOIN properties p
                    ON sv.property_id = p.property_id
                ORDER BY sv.created_at DESC";

        $result = $this->conn->query($sql);

        if (!$result) {
            error_log("Get all site visits failed: " . $this->conn->error);
            return [];
        }

        return $result->fetch_all(MYSQLI_ASSOC);
    }


    // ==========================================
    // UPDATE SITE VISIT STATUS
    // ==========================================

    public function updateSiteVisitStatus($visitId, $status, $adminNote)
    {
        $sql = "UPDATE site_visits
                SET visit_status = ?,
                    admin_note = ?
                WHERE visit_id = ?";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Site visit UPDATE prepare failed: " . $this->conn->error);
            return false;
        }

        $stmt->bind_param("ssi", $status, $adminNote, $visitId);

        if (!$stmt->execute()) {
            error_log("Site visit UPDATE failed: " . $stmt->error);
            $stmt->close();
            return false;
        }

        $updated = $stmt->affected_rows >= 0;

        $stmt->close();

        return $updated;
    }
}
