
<?php

require_once __DIR__ . '/../core/db_class.php';

class EnquiryClass extends Database
{
    // ==========================================
    // SAVE A CUSTOMER ENQUIRY
    // ==========================================

    public function addEnquiry($customerId, $propertyId, $message)
    {
        $sql = "INSERT INTO enquiries
                (customer_id, property_id, message, enquiry_status)
                VALUES (?, ?, ?, 'open')";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Enquiry INSERT prepare failed: " . $this->conn->error);
            return false;
        }

        $stmt->bind_param("iis", $customerId, $propertyId, $message);

        if (!$stmt->execute()) {
            error_log("Enquiry INSERT failed: " . $stmt->error);
            $stmt->close();
            return false;
        }

        $stmt->close();

        return true;
    }


    // ==========================================
    // RETRIEVE A CUSTOMER'S ENQUIRIES
    // ==========================================

    public function getEnquiriesByCustomer($customerId)
    {
        $sql = "SELECT * FROM enquiries
                WHERE customer_id = ?
                ORDER BY created_at DESC";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Get customer enquiries failed: " . $this->conn->error);
            return [];
        }

        $stmt->bind_param("i", $customerId);
        $stmt->execute();

        $result = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        $stmt->close();

        return $result;
    }


    // ==========================================
    // RETRIEVE ALL CUSTOMER ENQUIRIES
    // ==========================================

    public function getAllEnquiries()
    {
        $sql = "SELECT * FROM enquiries
                ORDER BY created_at DESC";

        $result = $this->conn->query($sql);

        if (!$result) {
            error_log("Get all enquiries failed: " . $this->conn->error);
            return [];
        }

        return $result->fetch_all(MYSQLI_ASSOC);
    }


    // ==========================================
    // SAVE AN ADMINISTRATOR'S REPLY
    // ==========================================

    public function replyToEnquiry($enquiryId, $reply)
    {
        $sql = "UPDATE enquiries
                SET admin_reply = ?,
                    enquiry_status = 'replied',
                    replied_at = NOW(),
                    customer_viewed = 0
                WHERE enquiry_id = ?";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Reply prepare failed: " . $this->conn->error);
            return false;
        }

        $stmt->bind_param("si", $reply, $enquiryId);

        if (!$stmt->execute()) {
            error_log("Reply execution failed: " . $stmt->error);
            $stmt->close();
            return false;
        }

        $stmt->close();

        return true;
    }


    // ==========================================
    // COUNT UNREAD ENQUIRIES FOR ADMIN
    // ==========================================

    public function getUnreadAdminEnquiriesCount()
    {
        $sql = "SELECT COUNT(*) AS total
                FROM enquiries
                WHERE admin_viewed = 0
                AND enquiry_status = 'open'";

        $result = $this->conn->query($sql);

        if (!$result) {
            error_log("Unread admin enquiries count failed: " . $this->conn->error);
            return 0;
        }

        return (int) $result->fetch_assoc()['total'];
    }


    // ==========================================
    // MARK ADMIN ENQUIRIES AS VIEWED
    // ==========================================

    public function markAdminEnquiriesAsViewed()
    {
        $sql = "UPDATE enquiries
                SET admin_viewed = 1
                WHERE admin_viewed = 0
                AND enquiry_status = 'open'";

        $result = $this->conn->query($sql);

        if (!$result) {
            error_log("Mark admin enquiries as viewed failed: " . $this->conn->error);
            return false;
        }

        return true;
    }


    // ==========================================
    // COUNT UNREAD CUSTOMER REPLIES
    // ==========================================

    public function getUnreadCustomerRepliesCount($customerId)
    {
        $sql = "SELECT COUNT(*) AS total
                FROM enquiries
                WHERE customer_id = ?
                AND enquiry_status = 'replied'
                AND customer_viewed = 0";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Unread customer replies prepare failed: " . $this->conn->error);
            return 0;
        }

        $stmt->bind_param("i", $customerId);
        $stmt->execute();

        $total = (int) $stmt->get_result()->fetch_assoc()['total'];

        $stmt->close();

        return $total;
    }


    // ==========================================
    // MARK CUSTOMER REPLIES AS VIEWED
    // ==========================================

    public function markCustomerRepliesAsViewed($customerId)
    {
        $sql = "UPDATE enquiries
                SET customer_viewed = 1
                WHERE customer_id = ?
                AND enquiry_status = 'replied'
                AND customer_viewed = 0";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Mark customer replies prepare failed: " . $this->conn->error);
            return false;
        }

        $stmt->bind_param("i", $customerId);

        if (!$stmt->execute()) {
            error_log("Mark customer replies failed: " . $stmt->error);
            $stmt->close();
            return false;
        }

        $stmt->close();

        return true;
    }
}
