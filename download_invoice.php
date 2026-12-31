<?php
/**
 * Invoice Download Handler (PHP File Handling: readfile)
 * Safely verifies order ownership before serving the .txt invoice.
 */
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

require_login();

$orderCode = trim($_GET['order'] ?? '');
$userId = (int)current_user()['id'];

$stmt = $conn->prepare('SELECT invoice_file, order_code FROM orders WHERE order_code = ? AND user_id = ? LIMIT 1');
$stmt->bind_param('si', $orderCode, $userId);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$order || empty($order['invoice_file'])) {
    http_response_code(404);
    die('Invoice not found.');
}

// Use basename() to prevent directory traversal
$filename = basename($order['invoice_file']);
$filepath = INVOICE_DIR . '/' . $filename;

if (!file_exists($filepath)) {
    http_response_code(404);
    die('Invoice file is missing on disk.');
}

header('Content-Type: text/plain; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Content-Length: ' . filesize($filepath));
readfile($filepath);
exit;
