
<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/layout/header.php';
?>

<div class="container">
    <h2>Payment Failed</h2>

    <p>
        Your payment could not be completed or verified.
    </p>

    <p>
        Please return to the property page and try again.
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
