<?php
/**
 * Shopping Cart Page
 * Shows items, quantity controls, coupon code (PHP string demo), and price breakdown in INR.
 */
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Shopping Cart';
$activePage = 'cart';
$summary = calculate_cart_summary($conn);

require_once __DIR__ . '/includes/header.php';
?>

<div class="section-heading">
  <h2>🛒 Your Shopping Cart</h2>
  <?php if (!empty($summary['items'])): ?>
    <form action="cart_action.php" method="POST" onsubmit="return confirm('Clear all items from your cart?');">
      <input type="hidden" name="action" value="clear">
      <button type="submit" class="btn btn-danger btn-sm">Clear Cart</button>
    </form>
  <?php endif; ?>
</div>

<?php if (empty($summary['items'])): ?>
  <div class="empty-state">
    <div class="emoji">🛍️</div>
    <h3>Your cart is empty</h3>
    <p class="muted">Explore cases, chargers, earbuds, and power banks to add your first accessory.</p>
    <a href="index.php" class="btn btn-primary btn-lg">Start Shopping</a>
  </div>
<?php else: ?>
  <div class="two-col-layout">
    <div class="card">
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Product</th>
              <th>Price</th>
              <th>Quantity</th>
              <th>Total</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($summary['items'] as $item): ?>
              <?php $p = $item['product']; ?>
              <tr>
                <td>
                  <div class="cart-item-cell">
                    <img src="<?php echo e($p['image']); ?>" alt="<?php echo e($p['name']); ?>">
                    <div>
                      <a href="product.php?id=<?php echo (int)$p['id']; ?>" style="font-weight:700;color:var(--text);">
                        <?php echo e($p['name']); ?>
                      </a>
                      <div class="muted" style="font-size:0.8rem;"><?php echo e($p['category_name']); ?> · <?php echo e($p['sku']); ?></div>
                    </div>
                  </div>
                </td>
                <td><?php echo format_inr((float)$p['price']); ?></td>
                <td>
                  <form action="cart_action.php" method="POST" style="display:flex;align-items:center;gap:6px;">
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="product_id" value="<?php echo (int)$p['id']; ?>">
                    <div class="qty-control">
                      <button type="button" class="qty-minus" aria-label="Decrease">−</button>
                      <input type="number" name="quantity" value="<?php echo (int)$item['quantity']; ?>" min="1" max="<?php echo (int)$p['stock']; ?>" aria-label="Quantity">
                      <button type="button" class="qty-plus" aria-label="Increase">+</button>
                    </div>
                    <button type="submit" class="btn btn-outline btn-sm">Update</button>
                  </form>
                </td>
                <td><strong><?php echo format_inr((float)$item['line_total']); ?></strong></td>
                <td>
                  <form action="cart_action.php" method="POST">
                    <input type="hidden" name="action" value="remove">
                    <input type="hidden" name="product_id" value="<?php echo (int)$p['id']; ?>">
                    <button type="submit" class="btn btn-danger btn-sm" title="Remove item">Remove</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <div style="margin-top:16px;">
        <a href="index.php" class="btn btn-outline">← Continue Shopping</a>
      </div>
    </div>

    <aside class="card">
      <h3>Order Summary</h3>

      <?php if ($summary['free_ship_left'] > 0): ?>
        <div class="alert alert-info" style="font-size:0.84rem;padding:10px 12px;margin-bottom:14px;">
          Add <?php echo format_inr($summary['free_ship_left']); ?> more to unlock <strong>FREE shipping</strong>!
        </div>
      <?php else: ?>
        <div class="alert alert-success" style="font-size:0.84rem;padding:10px 12px;margin-bottom:14px;">
          🎉 You unlocked <strong>FREE delivery</strong>!
        </div>
      <?php endif; ?>

      <div class="summary-row">
        <span>Items (<?php echo (int)$summary['item_count']; ?>)</span>
        <span><?php echo format_inr($summary['subtotal']); ?></span>
      </div>

      <?php if ($summary['discount'] > 0): ?>
        <div class="summary-row" style="color:var(--success);font-weight:600;">
          <span>Discount (<?php echo e($summary['coupon_code']); ?>)</span>
          <span>−<?php echo format_inr($summary['discount'], true); ?></span>
        </div>
      <?php endif; ?>

      <div class="summary-row">
        <span>Delivery Charges</span>
        <span><?php echo $summary['shipping_fee'] == 0 ? '<strong style="color:var(--success);">FREE</strong>' : format_inr($summary['shipping_fee']); ?></span>
      </div>

      <div class="summary-row muted" style="font-size:0.84rem;">
        <span>Incl. GST (18%)</span>
        <span><?php echo format_inr($summary['gst_amount'], true); ?></span>
      </div>

      <div class="summary-row total">
        <span>Total Payable</span>
        <span><?php echo format_inr($summary['grand_total'], true); ?></span>
      </div>

      <hr style="border:none;border-top:1px solid var(--border);margin:16px 0;">

      <label for="coupon_code" style="margin-bottom:4px;">Promo Code <span class="muted" style="font-weight:400;">(try SAVE10, MOBILE200, FIRST50)</span></label>
      <?php if ($summary['coupon_code']): ?>
        <div style="display:flex;justify-content:space-between;align-items:center;background:var(--success-soft);border:1px solid #bbf7d0;padding:8px 12px;border-radius:8px;margin-bottom:14px;">
          <span style="font-weight:700;color:#166534;">Applied: <?php echo e($summary['coupon_code']); ?></span>
          <form action="cart_action.php" method="POST">
            <input type="hidden" name="action" value="remove_coupon">
            <button type="submit" class="btn btn-sm btn-outline">Remove</button>
          </form>
        </div>
      <?php else: ?>
        <form action="cart_action.php" method="POST" class="coupon-form">
          <input type="hidden" name="action" value="apply_coupon">
          <input type="text" id="coupon_code" name="coupon_code" placeholder="Enter coupon code" required>
          <button type="submit" class="btn btn-dark">Apply</button>
        </form>
      <?php endif; ?>

      <a href="checkout.php" class="btn btn-primary btn-lg btn-block" style="margin-top:12px;">
        Proceed to Checkout →
      </a>
    </aside>
  </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
