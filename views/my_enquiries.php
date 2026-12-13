
<?php

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/EnquiryController.php';

// Only logged-in customers can view their enquiries
require_login();

$enquiryController = new EnquiryController();

$customerId = (int) $_SESSION['customer_id'];

// Mark administrator replies as viewed
$enquiryController->markCustomerRepliesAsViewed($customerId);

// Retrieve the customer's enquiries
$enquiries = $enquiryController->getEnquiriesByCustomer($customerId);

include __DIR__ . '/layout/header.php';
?>

<section class="my-enquiries">

    <h2>My Enquiries</h2>

    <?php if (!empty($enquiries)): ?>

        <?php foreach ($enquiries as $enquiry): ?>

            <div class="enquiry-card">

                <p>
                    <strong>Property ID:</strong>
                    <?php echo (int) $enquiry['property_id']; ?>
                </p>

                <p>
                    <strong>My Message:</strong>
                    <?php echo nl2br(htmlspecialchars($enquiry['message'])); ?>
                </p>

                <p>
                    <strong>Status:</strong>
                    <?php echo htmlspecialchars($enquiry['enquiry_status']); ?>
                </p>

                <p>
                    <strong>Administrator's Reply:</strong>
                    <?php
                    echo !empty($enquiry['admin_reply'])
                        ? nl2br(htmlspecialchars($enquiry['admin_reply']))
                        : 'No reply yet.';
                    ?>
                </p>

                <p>
                    <strong>Date:</strong>
                    <?php echo htmlspecialchars($enquiry['created_at']); ?>
                </p>

            </div>

        <?php endforeach; ?>

    <?php else: ?>

        <p>You have not submitted any enquiries yet.</p>

    <?php endif; ?>

</section>

<?php include __DIR__ . '/layout/footer.php'; ?>
