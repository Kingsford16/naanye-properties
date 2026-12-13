
<?php

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/SiteVisitController.php';

require_login();

$siteVisitController = new SiteVisitController();

$visits = $siteVisitController->getSiteVisitsByCustomer(
    (int) $_SESSION['customer_id']
);

include __DIR__ . '/layout/header.php';

?>

<section class="my-site-visits">

    <h2>My Site-Visit Requests</h2>

    <?php if (!empty($visits)): ?>

        <?php foreach ($visits as $visit): ?>

            <div class="enquiry-card">

                <h3>
                    <?php echo htmlspecialchars($visit['property_title']); ?>
                </h3>

                <p>
                    <strong>Request ID:</strong>
                    <?php echo (int) $visit['visit_id']; ?>
                </p>

                <p>
                    <strong>Preferred Date:</strong>
                    <?php echo htmlspecialchars($visit['preferred_date']); ?>
                </p>

                <p>
                    <strong>Preferred Time:</strong>
                    <?php echo htmlspecialchars(date(
                        'g:i A',
                        strtotime($visit['preferred_time'])
                    )); ?>
                </p>

                <p>
                    <strong>Your Message:</strong><br>
                    <?php
                    echo !empty($visit['customer_message'])
                        ? nl2br(htmlspecialchars($visit['customer_message']))
                        : 'No additional message.';
                    ?>
                </p>

                <p>
                    <strong>Status:</strong>
                    <?php echo htmlspecialchars(ucfirst($visit['visit_status'])); ?>
                </p>

                <p>
                    <strong>Administrator's Note:</strong><br>
                    <?php
                    echo !empty($visit['admin_note'])
                        ? nl2br(htmlspecialchars($visit['admin_note']))
                        : 'No administrator note yet.';
                    ?>
                </p>

            </div>

        <?php endforeach; ?>

    <?php else: ?>

        <p>You have not submitted any site-visit requests yet.</p>

    <?php endif; ?>

</section>

<?php include __DIR__ . '/layout/footer.php'; ?>
