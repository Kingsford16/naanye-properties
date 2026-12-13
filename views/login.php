
<?php include __DIR__ . '/layout/header.php'; ?>

<section class="auth-container">
    <h2>Customer Login</h2>

    <?php if (isset($_SESSION['error'])): ?>
        <p class="error-message">
            <?php
            echo htmlspecialchars($_SESSION['error']);
            unset($_SESSION['error']);
            ?>
        </p>
    <?php endif; ?>

    <?php if (isset($_SESSION['success'])): ?>
        <p class="success-message">
            <?php
            echo htmlspecialchars($_SESSION['success']);
            unset($_SESSION['success']);
            ?>
        </p>
    <?php endif; ?>

    <form action="<?php echo BASE_URL; ?>/actions/login_action.php"
          method="POST">

        <label for="customer_email">Email Address</label>
        <input type="email" id="customer_email"
               name="customer_email" required>

        <label for="customer_pass">Password</label>
        <input type="password" id="customer_pass"
               name="customer_pass" required>

        <button type="submit">Login</button>
    </form>

    <p>Don't have an account?
        <a href="<?php echo BASE_URL; ?>/views/register.php">
            Register here
        </a>
    </p>
</section>

<?php include __DIR__ . '/layout/footer.php'; ?>
