
<?php

require_once __DIR__ . '/../includes/functions.php';

// Only admin can view payment screenshots
require_admin();

// Get payment ID
$paymentId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$paymentId) {
    http_response_code(400);
    exit('Invalid payment ID.');
}

// Find payment screenshot
$stmt = $pdo->prepare(
    "SELECT payment_proof
     FROM payments
     WHERE payment_id = ?"
);

$stmt->execute([$paymentId]);
$payment = $stmt->fetch();

if (!$payment || empty($payment['payment_proof'])) {
    http_response_code(404);
    exit('Payment screenshot not found.');
}

// Only allow a filename, not a path
$filename = basename($payment['payment_proof']);

$uploadDirectory = realpath(
    __DIR__ . '/../assets/uploads/payment_proofs'
);

if ($uploadDirectory === false) {
    http_response_code(404);
    exit('Payment upload folder not found.');
}

$filePath = realpath($uploadDirectory . DIRECTORY_SEPARATOR . $filename);

// Verify that the file exists inside the correct folder
if (
    $filePath === false ||
    !is_file($filePath) ||
    dirname($filePath) !== $uploadDirectory
) {
    http_response_code(404);
    exit('Payment screenshot file not found.');
}

// Check actual image MIME type
$finfo = new finfo(FILEINFO_MIME_TYPE);
$mimeType = $finfo->file($filePath);

$allowedTypes = [
    'image/jpeg',
    'image/png'
];

if (!in_array($mimeType, $allowedTypes, true)) {
    http_response_code(415);
    exit('Unsupported image type.');
}

// Display image safely
header('Content-Type: ' . $mimeType);
header('Content-Length: ' . filesize($filePath));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, private');

readfile($filePath);
exit;
