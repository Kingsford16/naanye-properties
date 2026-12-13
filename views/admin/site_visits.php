
<?php

require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/SiteVisitController.php';

require_admin();

$siteVisitController = new SiteVisitController();

$visits = $siteVisitController->getAllSiteVisits();

include __DIR__ . '/../layout/header.php';

?>

<section class="admin-enquiries">

    <h2>Manage Property Site Visits</h2>

    <?php if (!empty($_SESSION['site_visit_admin_message'])): ?>

        <p>
            <?php
            echo htmlspecialchars($_SESSION['site_visit_admin_message']);
            unset($_SESSION['site_visit_admin_message']);
            ?>
        </p>

    <?php endif; ?>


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
                    <strong>Customer:</strong>
                    <?php echo htmlspecialchars($visit['customer_name']); ?>
                </p>

                <p>
                    <strong>Email:</strong>
                    <?php echo htmlspecialchars($visit['customer_email']); ?>
                </p>

                <p>
                    <strong>Contact:</strong>
                    <?php echo htmlspecialchars($visit['customer_contact'] ?? 'Not provided'); ?>
                </p>

                <p>
                    <strong>Property ID:</strong>
                    <?php echo (int) $visit['property_id']; ?>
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
                    <strong>Customer Message:</strong><br>
                    <?php
                    echo !empty($visit['customer_message'])
                        ? nl2br(htmlspecialchars($visit['customer_message']))
                        : 'No additional message.';
                    ?>
                </p>

                <p>
                    <strong>Current Status:</strong>
                    <?php echo htmlspecialchars(ucfirst($visit['visit_status'])); ?>
                </p>

                <p>
                    <strong>Submitted:</strong>
                    <?php echo htmlspecialchars($visit['created_at']); ?>
                </p>

                <form
                    action="<?php echo BASE_URL; ?>/actions/update_site_visit_action.php"
                    method="POST"
                >

                    <input
                        type="hidden"
                        name="visit_id"
                        value="<?php echo (int) $visit['visit_id']; ?>"
                    >

                    <label for="status-<?php echo (int) $visit['visit_id']; ?>">
                        Update Request Status
                    </label>

                    <select
                        id="status-<?php echo (int) $visit['visit_id']; ?>"
                        name="visit_status"
                        required
                    >
                        <option value="approved"
                            <?php echo $visit['visit_status'] === 'approved' ? 'selected' : ''; ?>>
                            Approve
                        </option>

                        <option value="rejected"
                            <?php echo $visit['visit_status'] === 'rejected' ? 'selected' : ''; ?>>
                            Reject
                        </option>

                        <option value="completed"
                            <?php echo $visit['visit_status'] === 'completed' ? 'selected' : ''; ?>>
                            Mark as Completed
                        </option>
                    </select>

                    <label for="note-<?php echo (int) $visit['visit_id']; ?>">
                        Administrator's Note
                    </label>

                    <textarea
                        id="note-<?php echo (int) $visit['visit_id']; ?>"
                        name="admin_note"
                        maxlength="2000"
                    ><?php echo htmlspecialchars($visit['admin_note'] ?? ''); ?></textarea>

                    <button type="submit">Update Request</button>

                </form>

            </div>

        <?php endforeach; ?>

    <?php else: ?>

        <p>There are no site-visit requests yet.</p>

    <?php endif; ?>

</section>

<?php include __DIR__ . '/../layout/footer.php'; ?>
