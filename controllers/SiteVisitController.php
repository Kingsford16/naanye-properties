
<?php

require_once __DIR__ . '/../classes/SiteVisitClass.php';

class SiteVisitController
{
    private $siteVisitModel;

    public function __construct()
    {
        $this->siteVisitModel = new SiteVisitClass();
    }

    public function createSiteVisit(
        $customerId,
        $propertyId,
        $preferredDate,
        $preferredTime,
        $customerMessage
    ) {
        return $this->siteVisitModel->createSiteVisit(
            $customerId,
            $propertyId,
            $preferredDate,
            $preferredTime,
            $customerMessage
        );
    }

    public function getSiteVisitsByCustomer($customerId)
    {
        return $this->siteVisitModel->getSiteVisitsByCustomer($customerId);
    }

    public function getAllSiteVisits()
    {
        return $this->siteVisitModel->getAllSiteVisits();
    }

    public function updateSiteVisitStatus($visitId, $status, $adminNote)
    {
        return $this->siteVisitModel->updateSiteVisitStatus(
            $visitId,
            $status,
            $adminNote
        );
    }
}
