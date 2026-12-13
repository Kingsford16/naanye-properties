
<?php

require_once __DIR__ . '/../classes/CustomerClass.php';

class CustomerController
{
    private $customerModel;

    public function __construct()
    {
        $this->customerModel = new CustomerClass();
    }

    // Check whether an email already exists
    public function emailExists($email)
    {
        $customer = $this->customerModel->getCustomerByEmail($email);

        return $customer !== false && $customer !== null;
    }

    // Register a new customer
    public function addCustomer($name, $email, $password, $country, $city, $contact)
    {
        $hashedPassword = password_hash($password, PASSWORD_BCRYPT);

        return $this->customerModel->createCustomer(
            $name,
            $email,
            $hashedPassword,
            $country,
            $city,
            $contact
        );
    }

    // Retrieve customer details using email
    public function getCustomerByEmail($email)
    {
        return $this->customerModel->getCustomerByEmail($email);
    }

    // Verify customer login details
    public function login($email, $password)
    {
        $customer = $this->getCustomerByEmail($email);

        if (!$customer) {
            return false;
        }

        if (password_verify($password, $customer['customer_pass'])) {
            return $customer;
        }

        return false;
    }

      public function updateCustomer($customerId, $name, $email, $country, $city, $contact)
  {
      return $this->customerModel->updateCustomer(
          $customerId,
          $name,
          $email,
          $country,
          $city,
          $contact
      );
  }

  public function getCustomerById($customerId)
  {
      return $this->customerModel->getCustomerById($customerId);
  }
}
