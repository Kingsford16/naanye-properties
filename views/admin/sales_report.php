
<?php

require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/SalesReportController.php';

require_admin();

$reportController = new SalesReportController();

$transactions = $reportController->getAllSalesTransactions();
$summary = $reportController->getSalesSummary();

require_once __DIR__ . '/../layout/header.php';

?>

<div class="container">

    <h2>Sales and Bookings Report</h2>

    <p>
        Review property purchases, customer payments, instalments,
        revenue and outstanding balances.
    </p>

    <!-- Sales Summary -->
    <div class="booking-summary">

        <div class="summary-card">
            <h3>Paid Transactions</h3>

            <p>
                <?php
                echo (int)($summary['paid_transactions'] ?? 0);
                ?>
            </p>
        </div>

        <div class="summary-card">
            <h3>Total Revenue</h3>

            <p>
                GHS
                <?php
                echo number_format(
                    (float)($summary['total_revenue'] ?? 0),
                    2
                );
                ?>
            </p>
        </div>

        <div class="summary-card">
            <h3>Outstanding Booking Balances</h3>

            <p>
                GHS
                <?php
                echo number_format(
                    (float)($summary['outstanding_balances'] ?? 0),
                    2
                );
                ?>
            </p>
        </div>

    </div>


    <!-- Transactions Table -->
    <h3>Property Transactions and Payment History</h3>

    <?php if (!empty($transactions)): ?>

        <div style="overflow-x: auto;">

            <table class="table">

                <thead>
                    <tr>
                        <th>Type</th>
                        <th>Customer</th>
                        <th>Property</th>
                        <th>Quantity</th>
                        <th>Amount</th>
                        <th>Payment Status</th>
                        <th>Payment Method</th>
                        <th>Payment Date</th>
                        <th>Record Status</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($transactions as $transaction): ?>

                        <tr>

                            <td>
                                <?php
                                echo htmlspecialchars(
                                    $transaction['transaction_type']
                                );
                                ?>

                                <br>

                                <small>
                                    Reference ID:
                                    <?php
                                    echo (int)$transaction['transaction_id'];
                                    ?>
                                </small>
                            </td>

                            <td>
                                <strong>
                                    <?php
                                    echo htmlspecialchars(
                                        $transaction['customer_name']
                                    );
                                    ?>
                                </strong>

                                <br>

                                <small>
                                    <?php
                                    echo htmlspecialchars(
                                        $transaction['customer_email']
                                    );
                                    ?>
                                </small>
                            </td>

                            <td>
                                <?php
                                echo htmlspecialchars(
                                    $transaction['property_details']
                                );
                                ?>
                            </td>

                            <td>
                                <?php
                                echo (int)$transaction['quantity'];
                                ?>
                            </td>

                            <td>
                                <?php
                                echo htmlspecialchars(
                                    $transaction['currency']
                                );
                                ?>

                                <?php
                                echo number_format(
                                    (float)$transaction['amount'],
                                    2
                                );
                                ?>
                            </td>

                            <td>
                                <?php
                                echo htmlspecialchars(
                                    ucfirst(
                                        str_replace(
                                            '_',
                                            ' ',
                                            $transaction['payment_status']
                                        )
                                    )
                                );
                                ?>
                            </td>

                            <td>
                                <?php
                                echo !empty($transaction['channel'])
                                    ? htmlspecialchars($transaction['channel'])
                                    : 'Not available';
                                ?>
                            </td>

                            <td>
                                <?php
                                echo !empty($transaction['paid_at'])
                                    ? htmlspecialchars($transaction['paid_at'])
                                    : 'Not paid';
                                ?>
                            </td>

                            <td>
                                <?php
                                echo htmlspecialchars(
                                    ucfirst(
                                        str_replace(
                                            '_',
                                            ' ',
                                            $transaction['record_status']
                                        )
                                    )
                                );
                                ?>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

    <?php else: ?>

        <p>No property transactions found.</p>

    <?php endif; ?>

</div>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
