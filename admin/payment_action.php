
<?php

require_once __DIR__ . '/../includes/functions.php';

$admin = require_admin();

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}

// Verify security token
verify_csrf();

// Get submitted values
$paymentId = filter_input(INPUT_POST, 'payment_id', FILTER_VALIDATE_INT);
$action = $_POST['action'] ?? '';

if (!$paymentId || !in_array($action, ['approve', 'reject'], true)) {
    flash('Invalid payment request.', 'error');
    redirect('index.php');
}

try {
    $pdo->beginTransaction();

    // Lock the payment while processing
    $stmt = $pdo->prepare(
        "SELECT payment_id, subscription_id, payment_status
         FROM payments
         WHERE payment_id = ?
         FOR UPDATE"
    );

    $stmt->execute([$paymentId]);
    $payment = $stmt->fetch();

    if (!$payment || $payment['payment_status'] !== 'Pending') {
        throw new Exception('Payment not found or already processed.');
    }

    // Lock the related subscription
    $stmt = $pdo->prepare(
        "SELECT subscription_id, user_id, plan_id, status
         FROM subscriptions
         WHERE subscription_id = ?
         FOR UPDATE"
    );

    $stmt->execute([$payment['subscription_id']]);
    $subscription = $stmt->fetch();

    if (!$subscription || $subscription['status'] !== 'Pending') {
        throw new Exception('Pending subscription not found.');
    }

    if ($action === 'approve') {

        // Mark payment as successful
        $stmt = $pdo->prepare(
            "UPDATE payments
             SET payment_status = 'Successful'
             WHERE payment_id = ? AND payment_status = 'Pending'"
        );

        $stmt->execute([$paymentId]);

        // Activate the approved subscription
        $stmt = $pdo->prepare(
            "UPDATE subscriptions
             SET status = 'Active',
                 start_date = CURDATE()
             WHERE subscription_id = ? AND status = 'Pending'"
        );

        $stmt->execute([$subscription['subscription_id']]);

        // Get plan duration
        $stmt = $pdo->prepare(
            "SELECT duration_days
             FROM subscription_plans
             WHERE plan_id = ?"
        );

        $stmt->execute([$subscription['plan_id']]);
        $duration = $stmt->fetchColumn();

        if (!$duration) {
            throw new Exception('Subscription plan not found.');
        }

        // Set subscription end date
        $stmt = $pdo->prepare(
            "UPDATE subscriptions
             SET end_date = DATE_ADD(CURDATE(), INTERVAL ? DAY)
             WHERE subscription_id = ?"
        );

        $stmt->execute([
            (int)$duration,
            $subscription['subscription_id']
        ]);

        // Generate invoice number
        $invoiceNumber = 'SW-' . date('Ymd') . '-' . $paymentId;

        // Create invoice
        $stmt = $pdo->prepare(
            "INSERT INTO invoices (payment_id, invoice_number)
             VALUES (?, ?)"
        );

        $stmt->execute([$paymentId, $invoiceNumber]);

        $message = 'Payment approved! Subscription activated and invoice generated.';

    } else {

        // Reject payment
        $stmt = $pdo->prepare(
            "UPDATE payments
             SET payment_status = 'Failed'
             WHERE payment_id = ?"
        );

        $stmt->execute([$paymentId]);

        // Cancel pending subscription
        $stmt = $pdo->prepare(
            "UPDATE subscriptions
             SET status = 'Cancelled'
             WHERE subscription_id = ?"
        );

        $stmt->execute([$subscription['subscription_id']]);

        $message = 'Payment rejected. Subscription cancelled.';
    }

    $pdo->commit();

    flash($message, 'success');

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('Admin payment action error: ' . $e->getMessage());

    flash('Could not process payment: ' . $e->getMessage(), 'error');
}

redirect('index.php');
