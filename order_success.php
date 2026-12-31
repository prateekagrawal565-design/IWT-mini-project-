<?php
/**
 * Order Confirmation Page
 * Displays order details and previews the generated .txt invoice file.
 */
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

require_login();

$orderCode = trim($_GET['order'] ?? '');
$userId = (int)current_user()['id'];

$stmt = $conn->prepare('SELECT * FROM orders WHERE order_code = ? AND user_id = ? LIMIT 1');
$stmt->bind_param('si', $orderCode, $userId);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$order) {
    set_flash('warning', 'Order not found.');
    header('Location: orders.php');
    exit;
}

$pageTitle = 'Order Confirmed';
$activePage = 'orders';

// Read invoice text file using PHP File Handling (file_get_contents)
$invoiceContent = '';
if (!empty($order['invoice_file'])) {
    $safeName = basename($order['invoice_file']);
    $invoicePath = INVOICE_DIR . '/' . $safeName;
    if (file_exists($invoicePath)) {
        $invoiceContent = file_get_contents($invoicePath);
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="card" style="max-width:780px;margin:0 auto;">
  <div style="text-align:center;margin-bottom:22px;">
    <div style="font-size:3rem;line-height:1;margin-bottom:10px;">🎉</div>
    <h1 style="margin:0 0 8px;color:var(--success);">Order Placed Successfully!</h1>
    <p class="muted" style="margin:0;">
      Thank you, <strong><?php echo e($order['full_name']); ?></strong>! Your order
      <strong><?php echo e($order['order_code']); ?></strong> is confirmed.
    </p>
  </div>

  <div class="stat-grid">
    <div class="stat-box">
      <span>Order Code</span>
      <strong><?php echo e($order['order_code']); ?></strong>
    </div>
    <div class="stat-box">
      <span>Total Paid / Payable</span>
      <strong><?php echo format_inr((float)$order['total_amount'], true); ?></strong>
    </div>
    <div class="stat-box">
      <span>Payment Method</span>
      <strong><?php echo e($order['payment_method']); ?></strong>
    </div>
  </div>

  <?php if ($invoiceContent !== ''): ?>
    <h3 style="margin-top:20px;margin-bottom:8px;">Generated Invoice Receipt (<code><?php echo e($order['invoice_file']); ?></code>)</h3>
    <pre class="code-preview"><?php echo e($invoiceContent); ?></pre>
  <?php endif; ?>

  <div style="display:flex;flex-wrap:wrap;gap:12px;justify-content:center;margin-top:22px;">
    <?php if (!empty($order['invoice_file'])): ?>
      <a href="download_invoice.php?order=<?php echo urlencode($order['order_code']); ?>" class="btn btn-dark">
        ⬇ Download .TXT Invoice
      </a>
    <?php endif; ?>
    <a href="orders.php" class="btn btn-primary">View Order History</a>
    <a href="index.php" class="btn btn-outline">Continue Shopping</a>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
