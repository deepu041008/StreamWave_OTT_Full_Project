
<?php
require_once __DIR__ . '/includes/functions.php';

$user = require_login();

$pageTitle = 'My Account | StreamWave';

$sub = active_subscription((int)$user['user_id']);

// Fetch payment history
$q = $pdo->prepare(
    "SELECT p.*, i.invoice_number
     FROM payments p
     LEFT JOIN invoices i ON i.payment_id = p.payment_id
     WHERE p.user_id = ?
     ORDER BY p.payment_date DESC"
);

$q->execute([$user['user_id']]);
$payments = $q->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<div class="page-wrap dashboard">

    <div class="dashboard-title">
        <div>
            <span class="eyebrow">ACCOUNT OVERVIEW</span>
            <h1>Hello, <?= e($user['full_name']) ?>.</h1>
            <p class="muted">
                Manage your StreamWave subscription and billing details.
            </p>
        </div>

        <a class="btn" href="plans.php">Explore Plans</a>
    </div>

    <section class="dashboard-grid">

        <!-- SUBSCRIPTION DETAILS -->
        <article class="dashboard-card subscription-card">

            <div class="card-top">
                <span class="eyebrow">CURRENT SUBSCRIPTION</span>

                <span class="status-pill">
                    <i></i>
                    <?= $sub ? 'Active' : 'No active plan' ?>
                </span>
            </div>

            <?php if ($sub): ?>

                <h2><?= e($sub['plan_name']) ?> Plan</h2>

                <div class="price">
                    <?= money($sub['price']) ?>
                    <small>/month</small>
                </div>

                <div class="detail-row">
                    <span>Start date</span>
                    <strong><?= e(date('d M Y', strtotime($sub['start_date']))) ?></strong>
                </div>

                <div class="detail-row">
                    <span>Next renewal</span>
                    <strong><?= e(date('d M Y', strtotime($sub['end_date']))) ?></strong>
                </div>

                <div class="detail-row">
                    <span>Quality / devices</span>
                    <strong>
                        <?= e($sub['video_quality']) ?> /
                        <?= (int)$sub['max_devices'] ?>
                    </strong>
                </div>

                <div class="card-actions">

                    <a class="btn" href="plans.php">Change Plan</a>

                    <form method="post" action="cancel_subscription.php"
                          onsubmit="return confirm('Cancel your active subscription?')">

                        <input type="hidden" name="csrf"
                               value="<?= e(csrf_token()) ?>">

                        <button class="btn btn-danger">
                            Cancel Subscription
                        </button>

                    </form>

                </div>

            <?php else: ?>

                <h2>No active subscription</h2>

                <p class="muted">
                    Choose a plan to start enjoying StreamWave.
                </p>

                <a class="btn" href="plans.php">Browse Plans</a>

            <?php endif; ?>

        </article>

        <!-- ACCOUNT DETAILS -->
        <article class="dashboard-card">

            <span class="eyebrow">ACCOUNT DETAILS</span>

            <h3><?= e($user['full_name']) ?></h3>

            <p class="muted"><?= e($user['email']) ?></p>

            <div class="detail-row">
                <span>Account type</span>

                <strong>
                    <?= e(ucfirst($user['role'])) ?>
                </strong>
            </div>

            <div class="detail-row">
                <span>Member since</span>

                <strong>
                    <?= e(date('M Y', strtotime($user['created_at']))) ?>
                </strong>
            </div>

            <?php if ($user['role'] === 'admin'): ?>

                <a class="btn" href="admin/index.php">
                    Open Admin Dashboard
                </a>

            <?php endif; ?>

            <a class="text-link" href="logout.php">
                Sign out →
            </a>

        </article>

    </section>

    <!-- PAYMENT HISTORY -->
    <section class="dashboard-card history-card">

        <div class="section-heading">
            <div>
                <span class="eyebrow">BILLING</span>
                <h2>Payment history</h2>
            </div>

            <span class="muted">Recent transactions</span>
        </div>

        <div class="table-wrap">

            <table>

                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Transaction</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Invoice</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (!$payments): ?>

                        <tr>
                            <td colspan="5">No payments yet.</td>
                        </tr>

                    <?php endif; ?>

                    <?php foreach ($payments as $pay): ?>

                        <tr>

                            <td>
                                <?= e(date('d M Y', strtotime($pay['payment_date']))) ?>
                            </td>

                            <td>
                                <?= e($pay['transaction_ref']) ?>
                            </td>

                            <td>
                                <?= money($pay['amount']) ?>
                            </td>

                            <td>
                                <span class="table-status">
                                    <?= e($pay['payment_status']) ?>
                                </span>
                            </td>

                            <td>

                                <?php if ($pay['invoice_number']): ?>

                                    <a href="invoice.php?id=<?= (int)$pay['payment_id'] ?>">
                                        View invoice
                                    </a>

                                <?php else: ?>

                                    —

                                <?php endif; ?>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

    </section>

</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
