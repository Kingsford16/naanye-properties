
<?php

require_once __DIR__ . '/../classes/EnquiryClass.php';

class EnquiryController
{
    private $enquiryModel;

    public function __construct()
    {
        $this->enquiryModel = new EnquiryClass();
    }

    // Add a customer enquiry
    public function addEnquiry($customerId, $propertyId, $message)
    {
        return $this->enquiryModel->addEnquiry(
            $customerId,
            $propertyId,
            $message
        );
    }

    // Retrieve a customer's enquiries
    public function getEnquiriesByCustomer($customerId)
    {
        return $this->enquiryModel->getEnquiriesByCustomer($customerId);
    }

    // Retrieve all enquiries
    public function getAllEnquiries()
    {
        return $this->enquiryModel->getAllEnquiries();
    }

    // Reply to an enquiry
    public function replyToEnquiry($enquiryId, $reply)
    {
        return $this->enquiryModel->replyToEnquiry(
            $enquiryId,
            $reply
        );
    }

    // Get unread enquiries for the administrator
    public function getUnreadAdminEnquiriesCount()
    {
        return $this->enquiryModel->getUnreadAdminEnquiriesCount();
    }

    // Mark administrator enquiries as viewed
    public function markAdminEnquiriesAsViewed()
    {
        return $this->enquiryModel->markAdminEnquiriesAsViewed();
    }

    // Get unread replies for a customer
    public function getUnreadCustomerRepliesCount($customerId)
    {
        return $this->enquiryModel->getUnreadCustomerRepliesCount($customerId);
    }

    // Mark customer replies as viewed
    public function markCustomerRepliesAsViewed($customerId)
    {
        return $this->enquiryModel->markCustomerRepliesAsViewed($customerId);
    }
}
