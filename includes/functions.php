
<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

// Escape output safely
function e($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// Redirect to another page
function redirect(string $url): never {
    header("Location: $url");
    exit;
}

// Generate CSRF token
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf'];
}

// Verify CSRF token
function verify_csrf(): void {
    if (
        $_SERVER['REQUEST_METHOD'] === 'POST' &&
        !hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')
    ) {
        http_response_code(419);
        exit('Invalid request token. Refresh the page and try again.');
    }
}

// Flash message
function flash(string $message, string $type = 'success'): void {
    $_SESSION['flash'] = [
        'message' => $message,
        'type' => $type
    ];
}

// Display flash message
function show_flash(): void {
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];

        echo '<div class="notice">' . e($f['message']) . '</div>';

        unset($_SESSION['flash']);
    }
}

// Get currently logged-in user
function current_user(): ?array {
    global $pdo;

    if (empty($_SESSION['user_id'])) {
        return null;
    }

    $q = $pdo->prepare(
        'SELECT user_id, full_name, email, created_at, role
         FROM users
         WHERE user_id = ?'
    );

    $q->execute([$_SESSION['user_id']]);

    $u = $q->fetch();

    if (!$u) {
        unset($_SESSION['user_id']);
        return null;
    }

    return $u;
}

// Require customer login
function require_login(): array {
    $u = current_user();

    if (!$u) {
        flash('Please sign in to continue.', 'error');
        redirect('login.php');
    }

    return $u;
}

// Require admin access
function require_admin(): array {
    $u = require_login();

    if ($u['role'] !== 'admin') {
        flash('Access denied. Admin permission required.', 'error');
        redirect('../index.php');
    }

    return $u;
}

// Format money
function money($amount): string {
    return '₹' . number_format((float)$amount, 2);
}

// Get active subscription
function active_subscription(int $userId): ?array {
    global $pdo;

    $q = $pdo->prepare(
        "SELECT s.*, p.plan_name, p.price, p.duration_days,
                p.max_devices, p.video_quality
         FROM subscriptions s
         JOIN subscription_plans p ON p.plan_id = s.plan_id
         WHERE s.user_id = ?
         AND s.status = 'Active'
         ORDER BY s.subscription_id DESC
         LIMIT 1"
    );

    $q->execute([$userId]);

    return $q->fetch() ?: null;
}
