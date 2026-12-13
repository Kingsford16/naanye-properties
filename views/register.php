
<?php include __DIR__ . '/layout/header.php'; ?>

<section class="auth-container">
    <h2>Create an Account</h2>

    <?php if (isset($_SESSION['error'])): ?>
        <p class="error-message">
            <?php
            echo htmlspecialchars($_SESSION['error']);
            unset($_SESSION['error']);
            ?>
        </p>
    <?php endif; ?>

    <form action="<?php echo BASE_URL; ?>/actions/register_action.php"
          method="POST" id="registerForm">

        <label for="customer_name">Full Name</label>
        <input type="text" id="customer_name"
               name="customer_name" required>

        <label for="customer_email">Email Address</label>
        <input type="email" id="customer_email"
               name="customer_email" required>

        <label for="customer_pass">Password</label>
        <input type="password" id="customer_pass"
               name="customer_pass"
               minlength="8"
               pattern="(?=.*[a-z])(?=.*[A-Z])(?=.*[0-9])(?=.*[^A-Za-z0-9]).{8,}"
               title="Password must contain at least 8 characters, one uppercase letter, one lowercase letter, one number and one special character."
               autocomplete="new-password"
               required>

        <label for="confirm_password">Confirm Password</label>
        <input type="password" id="confirm_password"
               name="confirm_password"
               autocomplete="new-password"
               required>

        <label for="customer_country">Country</label>
        <input type="text" id="customer_country"
               name="customer_country" required>

        <label for="customer_city">City</label>
        <input type="text" id="customer_city"
               name="customer_city" required>

        <label for="customer_contact">Contact Number</label>
        <input type="text" id="customer_contact"
               name="customer_contact" required>

        <button type="submit">Register</button>
    </form>

    <p>Already have an account?
        <a href="<?php echo BASE_URL; ?>/views/login.php">Login here</a>
    </p>
</section>

<?php include __DIR__ . '/layout/footer.php'; ?>
