
<?php
require_once __DIR__ . '/includes/functions.php';

$user = require_login();

$pageTitle = 'Subscribe | StreamWave';
$error = '';

// Get selected plan
$planId = filter_input(INPUT_GET, 'plan_id', FILTER_VALIDATE_INT);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $planId = filter_input(INPUT_POST, 'plan_id', FILTER_VALIDATE_INT);
}

if (!$planId) {
    flash('Please select a valid subscription plan.', 'error');
    redirect('plans.php');
}

// Fetch selected plan
$stmt = $pdo->prepare(
    "SELECT *
     FROM subscription_plans
     WHERE plan_id = ? AND is_active = 1"
);
$stmt->execute([$planId]);
$plan = $stmt->fetch();

if (!$plan) {
    flash('Selected subscription plan is not available.', 'error');
    redirect('plans.php');
}

// Handle payment submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verify_csrf();

    $transactionRef = trim($_POST['transaction_ref'] ?? '');

    if ($transactionRef === '') {
        $error = 'Please enter your PhonePe transaction ID.';
    } elseif (strlen($transactionRef) > 80) {
        $error = 'Transaction ID is too long.';
    } elseif (empty($_FILES['payment_proof']['name'])) {
        $error = 'Please upload your payment screenshot.';
    } elseif ($_FILES['payment_proof']['error'] !== UPLOAD_ERR_OK) {
        $error = 'Screenshot upload failed. Please try again.';
    } elseif ($_FILES['payment_proof']['size'] > 5 * 1024 * 1024) {
        $error = 'Screenshot must be smaller than 5 MB.';
    } else {

        // Validate screenshot
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->file($_FILES['payment_proof']['tmp_name']);

        $allowedTypes = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png'
        ];

        if (!isset($allowedTypes[$mimeType])) {
            $error = 'Only JPG and PNG screenshots are allowed.';
        } else {

            $uploadDirectory = __DIR__ . '/assets/uploads/payment_proofs';

            if (
                !is_dir($uploadDirectory) &&
                !mkdir($uploadDirectory, 0755, true)
            ) {
                $error = 'Could not create payment upload folder.';
            } else {

                $filename = bin2hex(random_bytes(16))
                    . '.' . $allowedTypes[$mimeType];

                $destination = $uploadDirectory . DIRECTORY_SEPARATOR . $filename;

                if (!move_uploaded_file(
                    $_FILES['payment_proof']['tmp_name'],
                    $destination
                )) {
                    $error = 'Could not save payment screenshot.';
                } else {

                    try {
                        $pdo->beginTransaction();

                        // Create pending subscription
                        $stmt = $pdo->prepare(
                            "INSERT INTO subscriptions
                             (user_id, plan_id, start_date, end_date, status)
                             VALUES (?, ?, NULL, NULL, 'Pending')"
                        );

                        $stmt->execute([
                            $user['user_id'],
                            $planId
                        ]);

                        $subscriptionId = (int)$pdo->lastInsertId();

                        // Create pending payment
                        $stmt = $pdo->prepare(
                            "INSERT INTO payments
                             (subscription_id, user_id, amount,
                              payment_method, transaction_ref,
                              payment_status, payment_date, payment_proof)
                             VALUES (?, ?, ?, 'PhonePe UPI', ?, 'Pending', NOW(), ?)"
                        );

                        $stmt->execute([
                            $subscriptionId,
                            $user['user_id'],
                            $plan['price'],
                            $transactionRef,
                            $filename
                        ]);

                        $pdo->commit();

                        unset($_SESSION['selected_plan']);

                        flash(
                            'Payment submitted successfully. Please wait for admin verification.',
                            'success'
                        );

                        redirect('dashboard.php');

                    } catch (Throwable $e) {

                        if ($pdo->inTransaction()) {
                            $pdo->rollBack();
                        }

                        if (is_file($destination)) {
                            unlink($destination);
                        }

                        error_log('Subscription error: ' . $e->getMessage());

                        $error = 'Could not submit payment. Please try again.';
                    }
                }
            }
        }
    }
}

include __DIR__ . '/includes/header.php';
?>

<div class="page-wrap">

    <div class="page-heading">
        <span class="eyebrow">STREAMWAVE MEMBERSHIP</span>
        <h1>Complete your <span>subscription.</span></h1>
        <p>Make your payment and submit the transaction details for verification.</p>
    </div>

    <?php if ($error): ?>
        <div class="notice">
            <?= e($error) ?>
        </div>
    <?php endif; ?>

    <div class="plan-grid">

        <article class="plan-card featured">

            <span class="plan-tag">SELECTED PLAN</span>

            <h3><?= e($plan['plan_name']) ?></h3>

            <div class="price">
                <?= money($plan['price']) ?>
                <small>/month</small>
            </div>

            <p class="muted">
                <?= e($plan['max_devices']) ?> device(s)
                ·
                <?= e($plan['video_quality']) ?>
            </p>

            <ul>
                <li><?= e($plan['description']) ?></li>
                <li><?= (int)$plan['duration_days'] ?> days validity</li>
            </ul>

        </article>

    </div>

    <div class="payment-section">

        <h2>Step 1: Pay using PhonePe</h2>

        <p>
            Scan the QR code below and pay
            <strong><?= money($plan['price']) ?></strong>.
        </p>

        <img
            src="assets/images/phonepe-qr.jpg"
            alt="StreamWave PhonePe QR Code"
            class="payment-qr"
        >

        <h2>Step 2: Submit payment details</h2>

        <form method="POST" enctype="multipart/form-data" class="payment-form">

            <input type="hidden" name="csrf"
                   value="<?= e(csrf_token()) ?>">

            <input type="hidden" name="plan_id"
                   value="<?= (int)$planId ?>">

            <div class="form-group">
                <label for="transaction_ref">PhonePe Transaction ID</label>

                <input
                    type="text"
                    id="transaction_ref"
                    name="transaction_ref"
                    maxlength="80"
                    placeholder="Enter your transaction ID"
                    required
                >
            </div>

            <div class="form-group">
                <label for="payment_proof">Upload Payment Screenshot</label>

                <input
                    type="file"
                    id="payment_proof"
                    name="payment_proof"
                    accept=".jpg,.jpeg,.png,image/jpeg,image/png"
                    required
                >
            </div>

            <p class="muted">
                JPG or PNG only. Maximum file size: 5 MB.
            </p>

            <button type="submit" class="btn">
                Submit Payment for Verification
            </button>

        </form>

        <div class="notice">
            Your subscription will remain pending until the admin verifies
            your payment. Access will be activated only after approval.
        </div>

    </div>

</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
