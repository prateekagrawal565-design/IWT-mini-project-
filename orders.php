<?php
/**
 * Order History Page
 * Lists all orders placed by the logged-in user with items & invoice downloads.
 */
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

require_login();

$pageTitle = 'Order History';
$activePage = 'orders';
$userId = (int)current_user()['id'];

$orders = [];
$stmt = $conn->prepare('SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC, id DESC');
$stmt->bind_param('i', $userId);
$stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) {
    $row['items'] = [];
    $orders[] = $row;
}
$stmt->close();

// Fetch items for each order
if (!empty($orders)) {
    $iStmt = $conn->prepare('SELECT * FROM order_items WHERE order_id = ?');
    foreach ($orders as $idx => $ord) {
        $oid = (int)$ord['id'];
        $iStmt->bind_param('i', $oid);
        $iStmt->execute();
        $iRes = $iStmt->get_result();
        while ($item = $iRes->fetch_assoc()) {
            $orders[$idx]['items'][] = $item;
        }
    }
    $iStmt->close();
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="section-heading">
  <h2>📦 My Order History</h2>
  <a href="index.php" class="btn btn-outline btn-sm">+ Shop More Accessories</a>
</div>

<?php if (empty($orders)): ?>
  <div class="empty-state">
    <div class="emoji">📭</div>
    <h3>No orders yet</h3>
    <p class="muted">Once you place an order, it will appear here with your downloadable invoice.</p>
    <a href="index.php" class="btn btn-primary">Browse Accessories</a>
  </div>
<?php else: ?>
  <?php foreach ($orders as $order): ?>
    <article class="order-card">
      <div class="order-header">
        <div>
          <strong style="font-size:1.05rem;">Order #<?php echo e($order['order_code']); ?></strong>
          <div class="muted" style="font-size:0.84rem;">
            Placed on <?php echo e(date('d M Y, h:i A', strtotime($order['created_at']))); ?>
            · Payment: <strong><?php echo e($order['payment_method']); ?></strong>
          </div>
        </div>
        <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
          <span class="badge <?php echo $order['status'] === 'Delivered' ? 'badge-green' : 'badge-blue'; ?>">
            <?php echo e($order['status']); ?>
          </span>
          <strong style="font-size:1.15rem;"><?php echo format_inr((float)$order['total_amount'], true); ?></strong>
        </div>
      </div>

      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Item</th>
              <th>Unit Price</th>
              <th>Qty</th>
              <th>Line Total</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($order['items'] as $item): ?>
              <tr>
                <td>
                  <a href="product.php?id=<?php echo (int)$item['product_id']; ?>" style="font-weight:600;color:var(--text);">
                    <?php echo e($item['product_name']); ?>
                  </a>
                </td>
                <td><?php echo format_inr((float)$item['unit_price']); ?></td>
                <td><?php echo (int)$item['quantity']; ?></td>
                <td><strong><?php echo format_inr((float)$item['line_total']); ?></strong></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px;margin-top:14px;">
        <div class="muted" style="font-size:0.84rem;">
          Ship to: <?php echo e($order['full_name']); ?>, <?php echo e($order['shipping_address']); ?>, <?php echo e($order['city']); ?> - <?php echo e($order['pincode']); ?>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
          <a href="order_success.php?order=<?php echo urlencode($order['order_code']); ?>" class="btn btn-outline btn-sm">View Receipt</a>
          <?php if (!empty($order['invoice_file'])): ?>
            <a href="download_invoice.php?order=<?php echo urlencode($order['order_code']); ?>" class="btn btn-dark btn-sm">⬇ Download .TXT</a>
          <?php endif; ?>
        </div>
      </div>
    </article>
  <?php endforeach; ?>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
