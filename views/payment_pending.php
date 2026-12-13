
<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/layout/header.php';
?>

<div class="container">
    <h2>Payment Pending</h2>

    <p>
        <?php
        echo htmlspecialchars(
            $_SESSION['payment_notice'] ??
            'Your payment is still being processed.'
        );
        ?>
    </p>

    <p>
        Please do not start another payment until the current payment
        status has been confirmed.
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

<?php
unset($_SESSION['payment_notice']);
require_once __DIR__ . '/layout/footer.php';
?>
