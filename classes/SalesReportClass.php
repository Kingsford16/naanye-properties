
<?php

require_once __DIR__ . '/../core/db_class.php';

class SalesReportClass extends Database
{
    public function getAllSalesTransactions()
    {
        $sql = "
            SELECT
                'Single Booking' AS transaction_type,
                b.booking_id AS transaction_id,
                c.customer_name,
                c.customer_email,

                CONCAT(
                    pr.property_title,
                    ' - ',
                    COALESCE(l.location_name, 'Location unavailable')
                ) AS property_details,

                1 AS quantity,
                COALESCE(p.amount, b.amount_due) AS amount,
                COALESCE(p.currency, 'GHS') AS currency,
                COALESCE(p.payment_status, 'not_started') AS payment_status,
                p.channel,
                p.paid_at,
                b.created_at,
                b.booking_status AS record_status

            FROM bookings b

            INNER JOIN customer c
                ON b.customer_id = c.customer_id

            INNER JOIN properties pr
                ON b.property_id = pr.property_id

            LEFT JOIN locations l
                ON pr.property_location = l.location_id

            LEFT JOIN payments p
                ON b.booking_id = p.booking_id

            UNION ALL

            SELECT
                'Cart Order' AS transaction_type,
                po.order_id AS transaction_id,
                c.customer_name,
                c.customer_email,

                COALESCE(
                    (
                        SELECT GROUP_CONCAT(
                            CONCAT(
                                pr.property_title,
                                ' - ',
                                COALESCE(l.location_name, 'Location unavailable'),
                                ' (Qty: ',
                                oi.quantity,
                                ')'
                            )
                            SEPARATOR '; '
                        )
                        FROM property_order_items oi
                        INNER JOIN properties pr
                            ON oi.property_id = pr.property_id
                        LEFT JOIN locations l
                            ON pr.property_location = l.location_id
                        WHERE oi.order_id = po.order_id
                    ),
                    'No property details'
                ) AS property_details,

                COALESCE(
                    (
                        SELECT SUM(oi.quantity)
                        FROM property_order_items oi
                        WHERE oi.order_id = po.order_id
                    ),
                    0
                ) AS quantity,

                COALESCE(op.amount, po.total_amount) AS amount,
                COALESCE(op.currency, 'GHS') AS currency,
                COALESCE(op.payment_status, 'not_started') AS payment_status,
                op.channel,
                op.paid_at,
                po.created_at,
                po.order_status AS record_status

            FROM property_orders po

            INNER JOIN customer c
                ON po.customer_id = c.customer_id

            LEFT JOIN order_payments op
                ON po.order_id = op.order_id

            ORDER BY created_at DESC
        ";

        $result = $this->conn->query($sql);

        if (!$result) {
            error_log(
                'Sales report retrieval error: ' . $this->conn->error
            );

            return [];
        }

        return $result->fetch_all(MYSQLI_ASSOC);
    }


    public function getSalesSummary()
    {
        $sql = "
            SELECT

                (
                    SELECT COUNT(*)
                    FROM (
                        SELECT amount
                        FROM payments
                        WHERE payment_status = 'paid'

                        UNION ALL

                        SELECT amount
                        FROM order_payments
                        WHERE payment_status = 'paid'
                    ) AS successful_transactions
                ) AS paid_transactions,

                (
                    SELECT COALESCE(SUM(amount), 0)
                    FROM (
                        SELECT amount
                        FROM payments
                        WHERE payment_status = 'paid'

                        UNION ALL

                        SELECT amount
                        FROM order_payments
                        WHERE payment_status = 'paid'
                    ) AS successful_payments
                ) AS total_revenue,

                (
                    SELECT COALESCE(
                        SUM(
                            GREATEST(
                                b.total_price - COALESCE(p.total_paid, 0),
                                0
                            )
                        ),
                        0
                    )
                    FROM bookings b

                    LEFT JOIN (
                        SELECT
                            booking_id,
                            SUM(amount) AS total_paid
                        FROM payments
                        WHERE payment_status = 'paid'
                        GROUP BY booking_id
                    ) p
                        ON b.booking_id = p.booking_id

                    WHERE b.booking_status = 'confirmed'
                ) AS outstanding_balances
        ";

        $result = $this->conn->query($sql);

        if (!$result) {
            error_log(
                'Sales summary retrieval error: ' . $this->conn->error
            );

            return [
                'paid_transactions' => 0,
                'total_revenue' => 0,
                'outstanding_balances' => 0
            ];
        }

        return $result->fetch_assoc();
    }
}
