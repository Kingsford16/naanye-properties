
<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/layout/header.php';
?>

<div class="container">
    <h2>Payment Successful!</h2>

    <p>
        Thank you. Your payment has been verified successfully.
    </p>

    <p>
        Your property booking has been confirmed.
    </p>

    <a href="<?php echo BASE_URL; ?>/index.php"
       style="
           display: inline-block;
           padding: 12px 25px;
           background-color: #667eea;
           color: white;
           text-decoration: none;
           border-radius: 6px;
           font-weight: bold;
           margin-top: 10px;
       ">
        Return to Home
    </a>
</div>

<?php require_once __DIR__ . '/layout/footer.php'; ?>
