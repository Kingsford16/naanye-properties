
<?php

require_once __DIR__ . '/../classes/SalesReportClass.php';

class SalesReportController
{
    private $salesReportModel;

    public function __construct()
    {
        $this->salesReportModel = new SalesReportClass();
    }

    public function getAllSalesTransactions()
    {
        return $this->salesReportModel->getAllSalesTransactions();
    }

    public function getSalesSummary()
    {
        return $this->salesReportModel->getSalesSummary();
    }
}
