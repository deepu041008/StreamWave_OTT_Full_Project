
<?php
require_once __DIR__ . '/../includes/functions.php';

$admin = require_admin();

// Dashboard statistics
$totalUsers = (int)$pdo->query(
    "SELECT COUNT(*) FROM users WHERE role = 'customer'"
)->fetchColumn();

$pendingPayments = (int)$pdo->query(
    "SELECT COUNT(*) FROM payments WHERE payment_status = 'Pending'"
)->fetchColumn();

$successfulPayments = (int)$pdo->query(
    "SELECT COUNT(*) FROM payments WHERE payment_status = 'Successful'"
)->fetchColumn();

$rejectedPayments = (int)$pdo->query(
    "SELECT COUNT(*) FROM payments WHERE payment_status = 'Failed'"
)->fetchColumn();

$totalRevenue = (float)$pdo->query(
    "SELECT COALESCE(SUM(amount), 0)
     FROM payments
     WHERE payment_status = 'Successful'"
)->fetchColumn();

// Fetch all pending payment requests
$stmt = $pdo->query(
    "SELECT
        p.payment_id,
        p.amount,
        p.payment_method,
        p.transaction_ref,
        p.payment_date,
        p.payment_proof,
        u.full_name,
        u.email,
        s.subscription_id,
        sp.plan_name,
        sp.duration_days
     FROM payments p
     JOIN users u ON u.user_id = p.user_id
     JOIN subscriptions s ON s.subscription_id = p.subscription_id
     JOIN subscription_plans sp ON sp.plan_id = s.plan_id
     WHERE p.payment_status = 'Pending'
       AND s.status = 'Pending'
     ORDER BY p.payment_date DESC"
);

$payments = $stmt->fetchAll();

// Fetch complete payment history
$historyStmt = $pdo->query(
    "SELECT
        p.payment_id,
        p.amount,
        p.transaction_ref,
        p.payment_method,
        p.payment_status,
        p.payment_date,
        p.payment_proof,
        u.full_name,
        u.email,
        s.subscription_id,
        s.status AS subscription_status,
        sp.plan_name
     FROM payments p
     JOIN users u ON u.user_id = p.user_id
     JOIN subscriptions s ON s.subscription_id = p.subscription_id
     JOIN subscription_plans sp ON sp.plan_id = s.plan_id
     ORDER BY p.payment_date DESC"
);

$paymentHistory = $historyStmt->fetchAll();

function admin_e($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>STREAMWAVE Admin Dashboard</title>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: #10131f;
    color: white;
}

.header {
    background: #191e30;
    padding: 22px 5%;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
}

.logo {
    color: #e50914;
    font-size: 25px;
    font-weight: bold;
}

.header a {
    color: white;
    text-decoration: none;
    margin-left: 18px;
}

.container {
    width: 92%;
    max-width: 1400px;
    margin: 35px auto;
}

h1 {
    margin-bottom: 10px;
}

.subtitle {
    color: #aab0c0;
    margin-bottom: 28px;
}

.stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
    gap: 18px;
    margin-bottom: 35px;
}

.card {
    background: #1b2235;
    padding: 23px;
    border-radius: 12px;
    border: 1px solid #303951;
}

.card h3 {
    color: #aab0c0;
    font-size: 14px;
    margin-bottom: 14px;
}

.card p {
    font-size: 28px;
    font-weight: bold;
}

.revenue {
    color: #21d07a;
}

.section {
    background: #1b2235;
    padding: 25px;
    border-radius: 12px;
    margin-bottom: 25px;
}

.section h2 {
    margin-bottom: 8px;
}

.section-description {
    color: #aab0c0;
    margin-bottom: 22px;
    font-size: 14px;
}

.request-list {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 18px;
}

.request-card {
    background: #252e45;
    border: 1px solid #3a4662;
    border-radius: 12px;
    padding: 20px;
}

.request-card h3 {
    color: white;
    margin-bottom: 12px;
}

.detail {
    color: #c5cad6;
    font-size: 14px;
    line-height: 1.9;
    overflow-wrap: anywhere;
}

.detail strong {
    color: white;
}

.status {
    display: inline-block;
    background: #665019;
    color: #ffe08a;
    padding: 6px 11px;
    border-radius: 20px;
    font-size: 12px;
    margin-bottom: 14px;
}

.proof {
    display: inline-block;
    color: #60a5fa;
    margin: 10px 0;
    text-decoration: none;
}

.no-proof {
    color: #aab0c0;
    margin: 12px 0;
}

/* Payment screenshot preview */
.proof-preview {
    margin-top: 16px;
    background: #192238;
    border: 1px solid #3a4662;
    border-radius: 10px;
    padding: 12px;
}

.proof-preview h4 {
    margin-bottom: 10px;
    color: #aab0c0;
    font-size: 13px;
}

.proof-preview img {
    display: block;
    width: 100%;
    max-width: 300px;
    max-height: 320px;
    object-fit: contain;
    background: #ffffff;
    border-radius: 7px;
    margin: auto;
}

.proof-preview a {
    display: block;
    text-align: center;
    color: #60a5fa;
    margin-top: 12px;
    text-decoration: none;
    font-size: 13px;
    font-weight: bold;
}

.actions {
    display: flex;
    gap: 10px;
    margin-top: 18px;
}

.actions form {
    flex: 1;
}

.btn {
    width: 100%;
    border: none;
    padding: 12px;
    border-radius: 7px;
    color: white;
    cursor: pointer;
    font-weight: bold;
}

.approve {
    background: #16a34a;
}

.reject {
    background: #dc2626;
}

.btn:hover {
    opacity: .85;
}

.empty {
    color: #aab0c0;
    padding: 20px 0;
}

.notice {
    background: #263c32;
    padding: 13px;
    margin-bottom: 20px;
    border-radius: 7px;
}

/* Payment history table */
.history-table-wrapper {
    width: 100%;
    overflow-x: auto;
}

.history-table {
    width: 100%;
    border-collapse: collapse;
    min-width: 1000px;
}

.history-table th,
.history-table td {
    padding: 14px 12px;
    text-align: left;
    border-bottom: 1px solid #3a4662;
    font-size: 13px;
}

.history-table th {
    background: #252e45;
    color: #aab0c0;
}

.history-table td {
    color: #e2e8f0;
}

.history-table tr:hover {
    background: #252e45;
}

.history-proof {
    color: #60a5fa;
    text-decoration: none;
    font-weight: bold;
}

.history-status {
    display: inline-block;
    padding: 6px 10px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: bold;
}

.pending {
    background: #665019;
    color: #ffe08a;
}

.successful {
    background: #164b32;
    color: #6ee7a0;
}

.failed {
    background: #5b2028;
    color: #fca5a5;
}

.subscription-active {
    color: #6ee7a0;
}

.subscription-cancelled {
    color: #fca5a5;
}

.subscription-pending {
    color: #ffe08a;
}

@media(max-width: 600px) {
    .container {
        width: 94%;
    }

    .section {
        padding: 17px;
    }

    .actions {
        flex-direction: column;
    }

    .header nav {
        display: flex;
        flex-wrap: wrap;
        gap: 12px;
    }

    .header a {
        margin-left: 0;
    }
}
</style>
</head>

<body>

<header class="header">
    <div class="logo">STREAMWAVE ADMIN</div>

    <nav>
        <span>Welcome, <?= admin_e($admin['full_name']) ?></span>
        <a href="../index.php">Website</a>
        <a href="../logout.php">Logout</a>
    </nav>
</header>

<main class="container">

    <h1>Admin Dashboard</h1>

    <p class="subtitle">
        Manage all customers, subscription requests and payments.
    </p>

    <?php show_flash(); ?>

    <!-- Dashboard Statistics -->
    <section class="stats">

        <div class="card">
            <h3>Total Customers</h3>
            <p><?= $totalUsers ?></p>
        </div>

        <div class="card">
            <h3>Pending Payments</h3>
            <p><?= $pendingPayments ?></p>
        </div>

        <div class="card">
            <h3>Successful Payments</h3>
            <p><?= $successfulPayments ?></p>
        </div>

        <div class="card">
            <h3>Rejected Payments</h3>
            <p><?= $rejectedPayments ?></p>
        </div>

        <div class="card">
            <h3>Total Revenue</h3>
            <p class="revenue">
                ₹<?= number_format($totalRevenue, 2) ?>
            </p>
        </div>

    </section>

    <!-- Pending Subscription Requests -->
    <section class="section">

        <h2>All Pending Subscription Requests</h2>

        <p class="section-description">
            Review customer payments and approve or reject each request.
            Check the uploaded screenshot before approving.
        </p>

        <?php if (empty($payments)): ?>

            <p class="empty">
                No pending subscription requests found.
            </p>

        <?php else: ?>

            <div class="request-list">

                <?php foreach ($payments as $payment): ?>

                    <article class="request-card">

                        <span class="status">PENDING APPROVAL</span>

                        <h3>
                            <?= admin_e($payment['full_name']) ?>
                        </h3>

                        <div class="detail">

                            <strong>Payment ID:</strong>
                            <?= (int)$payment['payment_id'] ?><br>

                            <strong>Subscription ID:</strong>
                            <?= (int)$payment['subscription_id'] ?><br>

                            <strong>Email:</strong>
                            <?= admin_e($payment['email']) ?><br>

                            <strong>Plan:</strong>
                            <?= admin_e($payment['plan_name']) ?><br>

                            <strong>Duration:</strong>
                            <?= (int)$payment['duration_days'] ?> days<br>

                            <strong>Amount to Verify:</strong>
                            ₹<?= number_format((float)$payment['amount'], 2) ?><br>

                            <strong>Transaction ID:</strong>
                            <?= admin_e($payment['transaction_ref']) ?><br>

                            <strong>Payment Method:</strong>
                            <?= admin_e($payment['payment_method']) ?><br>

                            <strong>Submitted:</strong>
                            <?= admin_e($payment['payment_date']) ?>

                        </div>

                        <?php if (!empty($payment['payment_proof'])): ?>

                            <div class="proof-preview">

                                <h4>Customer Payment Screenshot</h4>

                                <img
                                    src="view_proof.php?id=<?= (int)$payment['payment_id'] ?>"
                                    alt="Customer payment screenshot"
                                    loading="lazy"
                                >

                                <a
                                    href="view_proof.php?id=<?= (int)$payment['payment_id'] ?>"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                >
                                    OPEN FULL SCREENSHOT
                                </a>

                            </div>

                        <?php else: ?>

                            <p class="no-proof">
                                Payment proof not uploaded.
                            </p>

                        <?php endif; ?>

                        <div class="actions">

                            <form action="payment_action.php" method="POST">

                                <input type="hidden"
                                       name="csrf"
                                       value="<?= admin_e(csrf_token()) ?>">

                                <input type="hidden"
                                       name="payment_id"
                                       value="<?= (int)$payment['payment_id'] ?>">

                                <button type="submit"
                                        name="action"
                                        value="approve"
                                        class="btn approve"
                                        onclick="return confirm('Verify this payment and activate this subscription?');">
                                    APPROVE
                                </button>

                            </form>

                            <form action="payment_action.php" method="POST">

                                <input type="hidden"
                                       name="csrf"
                                       value="<?= admin_e(csrf_token()) ?>">

                                <input type="hidden"
                                       name="payment_id"
                                       value="<?= (int)$payment['payment_id'] ?>">

                                <button type="submit"
                                        name="action"
                                        value="reject"
                                        class="btn reject"
                                        onclick="return confirm('Are you sure you want to reject this payment?');">
                                    REJECT
                                </button>

                            </form>

                        </div>

                    </article>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

    </section>

    <!-- Complete Payment History -->
    <section class="section">

        <h2>Payment History</h2>

        <p class="section-description">
            View all customer payments, including pending, approved and rejected requests.
        </p>

        <?php if (empty($paymentHistory)): ?>

            <p class="empty">No payment history available.</p>

        <?php else: ?>

            <div class="history-table-wrapper">

                <table class="history-table">

                    <thead>
                        <tr>
                            <th>Payment ID</th>
                            <th>Customer</th>
                            <th>Plan</th>
                            <th>Amount</th>
                            <th>Transaction ID</th>
                            <th>Screenshot</th>
                            <th>Payment Status</th>
                            <th>Subscription Status</th>
                            <th>Date</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($paymentHistory as $history): ?>

                            <tr>

                                <td>
                                    #<?= (int)$history['payment_id'] ?>
                                </td>

                                <td>
                                    <strong><?= admin_e($history['full_name']) ?></strong><br>
                                    <?= admin_e($history['email']) ?>
                                </td>

                                <td>
                                    <?= admin_e($history['plan_name']) ?>
                                </td>

                                <td>
                                    ₹<?= number_format((float)$history['amount'], 2) ?>
                                </td>

                                <td>
                                    <?= admin_e($history['transaction_ref']) ?>
                                </td>

                                <td>
                                    <?php if (!empty($history['payment_proof'])): ?>
                                        <a
                                            class="history-proof"
                                            href="view_proof.php?id=<?= (int)$history['payment_id'] ?>"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                        >
                                            View Screenshot
                                        </a>
                                    <?php else: ?>
                                        No Screenshot
                                    <?php endif; ?>
                                </td>

                                <td>

                                    <?php if ($history['payment_status'] === 'Successful'): ?>

                                        <span class="history-status successful">
                                            APPROVED
                                        </span>

                                    <?php elseif ($history['payment_status'] === 'Failed'): ?>

                                        <span class="history-status failed">
                                            REJECTED
                                        </span>

                                    <?php else: ?>

                                        <span class="history-status pending">
                                            PENDING
                                        </span>

                                    <?php endif; ?>

                                </td>

                                <td>

                                    <?php
                                    $subscriptionClass = 'subscription-pending';

                                    if ($history['subscription_status'] === 'Active') {
                                        $subscriptionClass = 'subscription-active';
                                    } elseif ($history['subscription_status'] === 'Cancelled') {
                                        $subscriptionClass = 'subscription-cancelled';
                                    }
                                    ?>

                                    <span class="<?= $subscriptionClass ?>">
                                        <?= admin_e($history['subscription_status']) ?>
                                    </span>

                                </td>

                                <td>
                                    <?= admin_e($history['payment_date']) ?>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php endif; ?>

    </section>

</main>

</body>
</html>
