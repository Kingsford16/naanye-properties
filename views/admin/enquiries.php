
<?php

require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/EnquiryController.php';

// Only administrators can access this page
require_admin();

$enquiryController = new EnquiryController();

// Mark new customer enquiries as viewed
$enquiryController->markAdminEnquiriesAsViewed();

// Retrieve all enquiries
$enquiries = $enquiryController->getAllEnquiries();

include __DIR__ . '/../layout/header.php';
?>

<section class="admin-enquiries">

    <h2>Manage Customer Enquiries</h2>

    <?php if (!empty($_SESSION['enquiry_message'])): ?>
        <p>
            <?php
            echo htmlspecialchars($_SESSION['enquiry_message']);
            unset($_SESSION['enquiry_message']);
            ?>
        </p>
    <?php endif; ?>

    <?php if (!empty($enquiries)): ?>

        <?php foreach ($enquiries as $enquiry): ?>

            <div class="enquiry-card">

                <p>
                    <strong>Enquiry ID:</strong>
                    <?php echo (int) $enquiry['enquiry_id']; ?>
                </p>

                <p>
                    <strong>Customer ID:</strong>
                    <?php echo (int) $enquiry['customer_id']; ?>
                </p>

                <p>
                    <strong>Property ID:</strong>
                    <?php echo (int) $enquiry['property_id']; ?>
                </p>

                <p>
                    <strong>Customer Message:</strong>
                    <?php echo nl2br(htmlspecialchars($enquiry['message'])); ?>
                </p>

                <p>
                    <strong>Status:</strong>
                    <?php echo htmlspecialchars($enquiry['enquiry_status']); ?>
                </p>

                <p>
                    <strong>Previous Reply:</strong>
                    <?php
                    echo !empty($enquiry['admin_reply'])
                        ? nl2br(htmlspecialchars($enquiry['admin_reply']))
                        : 'No reply yet.';
                    ?>
                </p>

                <form action="<?php echo BASE_URL; ?>/actions/reply_enquiry_action.php"
                      method="POST">

                    <input type="hidden" name="enquiry_id"
                           value="<?php echo (int) $enquiry['enquiry_id']; ?>">

                    <label for="reply-<?php echo (int) $enquiry['enquiry_id']; ?>">
                        Administrator's Reply
                    </label>

                    <textarea
                        id="reply-<?php echo (int) $enquiry['enquiry_id']; ?>"
                        name="admin_reply"
                        required
                    ><?php echo htmlspecialchars($enquiry['admin_reply'] ?? ''); ?></textarea>

                    <button type="submit">Submit Reply</button>

                </form>

            </div>

        <?php endforeach; ?>

    <?php else: ?>

        <p>There are no customer enquiries yet.</p>

    <?php endif; ?>

</section>

<?php include __DIR__ . '/../layout/footer.php'; ?>
