
<?php
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Subscription Plans | StreamWave';

// Fetch all active subscription plans
$stmt = $pdo->query(
    "SELECT *
     FROM subscription_plans
     WHERE is_active = 1
     ORDER BY price ASC"
);

$plans = $stmt->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<div class="page-wrap">

    <div class="page-heading">
        <span class="eyebrow">SUBSCRIPTION PLANS</span>

        <h1>Choose how you <span>watch.</span></h1>

        <p>Choose a plan that fits your entertainment needs.</p>
    </div>

    <?php if (empty($plans)): ?>

        <div class="notice">
            No subscription plans are currently available.
            Please check again later.
        </div>

    <?php else: ?>

        <div class="plan-grid plans-page">

            <?php foreach ($plans as $p): ?>

                <article class="plan-card <?= $p['plan_name'] === 'Standard' ? 'featured' : '' ?>">

                    <?php if ($p['plan_name'] === 'Standard'): ?>
                        <span class="plan-tag">MOST POPULAR</span>
                    <?php elseif ($p['plan_name'] === 'Premium'): ?>
                        <span class="plan-tag">BEST VALUE</span>
                    <?php endif; ?>

                    <h3><?= e($p['plan_name']) ?></h3>

                    <div class="price">
                        <?= money($p['price']) ?>
                        <small>/month</small>
                    </div>

                    <p class="muted">
                        <?= e($p['max_devices']) ?> device(s)
                        ·
                        <?= e($p['video_quality']) ?>
                    </p>

                    <ul>
                        <li><?= e($p['description']) ?></li>
                        <li><?= (int)$p['duration_days'] ?> days validity</li>
                        <li>Manage from dashboard</li>
                    </ul>

                    <a
                        class="btn <?= $p['plan_name'] === 'Standard' ? '' : 'btn-outline' ?>"
                        href="<?= current_user()
                            ? 'subscribe.php?plan_id=' . (int)$p['plan_id']
                            : 'register.php?plan=' . urlencode($p['plan_name']) ?>"
                    >
                        Select Plan
                    </a>

                </article>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>

    <div class="notice">
        Payments are submitted through PhonePe and verified manually by the StreamWave admin.
        Your subscription becomes active only after payment approval.
    </div>

</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
