<?php
/**
 * Checkout Page
 * Places an order inside a MySQL transaction, decrements stock,
 * and saves a downloadable plain-text invoice using PHP file handling.
 */
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

require_login('login.php?next=checkout');

$summary = calculate_cart_summary($conn);
if (empty($summary['items'])) {
    set_flash('warning', 'Your cart is empty. Add products before checking out.');
    header('Location: index.php');
    exit;
}

$pageTitle = 'Checkout';
$activePage = 'cart';
$user = current_user();
$errors = [];

$form = [
    'full_name'      => $user['full_name'] ?? '',
    'phone'          => $user['phone'] ?? '',
    'address'        => $user['address'] ?? '',
    'city'           => $user['city'] ?? '',
    'pincode'        => $user['pincode'] ?? '',
    'payment_method' => 'COD',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form['full_name'] = ucwords(strtolower(trim($_POST['full_name'] ?? '')));
    $form['phone'] = preg_replace('/\D/', '', $_POST['phone'] ?? '');
    $form['address'] = trim($_POST['address'] ?? '');
    $form['city'] = ucwords(strtolower(trim($_POST['city'] ?? '')));
    $form['pincode'] = preg_replace('/\D/', '', $_POST['pincode'] ?? '');
    $allowedPayments = ['COD', 'UPI', 'Card'];
    $form['payment_method'] = in_array($_POST['payment_method'] ?? '', $allowedPayments, true)
        ? $_POST['payment_method']
        : 'COD';

    if (strlen($form['full_name']) < 2) {
        $errors[] = 'Please enter the recipient full name.';
    }
    if (!preg_match('/^[6-9]\d{9}$/', $form['phone'])) {
        $errors[] = 'Please enter a valid 10-digit Indian mobile number.';
    }
    if (strlen($form['address']) < 6) {
        $errors[] = 'Please enter your complete delivery address.';
    }
    if (strlen($form['city']) < 2) {
        $errors[] = 'Please enter your city name.';
    }
    if (!preg_match('/^\d{6}$/', $form['pincode'])) {
        $errors[] = 'Please enter a valid 6-digit Indian pincode.';
    }

    if (empty($errors)) {
        $conn->begin_transaction();
        try {
            $userId = (int)$user['id'];
            $tempCode = 'TMP-' . uniqid();
            $status = 'Confirmed';
            $couponCode = $summary['coupon_code'];
            $subtotal = $summary['subtotal'];
            $discount = $summary['discount'];
            $shippingFee = $summary['shipping_fee'];
            $gstAmount = $summary['gst_amount'];
            $grandTotal = $summary['grand_total'];

            $oStmt = $conn->prepare(
                'INSERT INTO orders
                 (order_code, user_id, full_name, phone, shipping_address, city, pincode,
                  payment_method, coupon_code, subtotal, discount, shipping_fee, gst_amount, total_amount, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $oStmt->bind_param(
                'sisssssssddddds',
                $tempCode, $userId, $form['full_name'], $form['phone'], $form['address'],
                $form['city'], $form['pincode'], $form['payment_method'], $couponCode,
                $subtotal, $discount, $shippingFee, $gstAmount, $grandTotal, $status
            );
            if (!$oStmt->execute()) {
                throw new Exception('Could not save order.');
            }
            $orderId = (int)$oStmt->insert_id;
            $oStmt->close();

            $orderCode = generate_order_code($orderId);
            $invoiceItems = [];

            $itemStmt = $conn->prepare(
                'INSERT INTO order_items (order_id, product_id, product_name, unit_price, quantity, line_total)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $stockStmt = $conn->prepare(
                'UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?'
            );

            foreach ($summary['items'] as $entry) {
                $p = $entry['product'];
                $pid = (int)$p['id'];
                $qty = (int)$entry['quantity'];
                $unitPrice = (float)$p['price'];
                $lineTotal = (float)$entry['line_total'];

                $stockStmt->bind_param('iii', $qty, $pid, $qty);
                $stockStmt->execute();
                if ($stockStmt->affected_rows !== 1) {
                    throw new Exception('Insufficient stock for ' . $p['name']);
                }

                $itemStmt->bind_param('iisdid', $orderId, $pid, $p['name'], $unitPrice, $qty, $lineTotal);
                if (!$itemStmt->execute()) {
                    throw new Exception('Could not save order item.');
                }

                $invoiceItems[] = [
                    'product_name' => $p['name'],
                    'unit_price'   => $unitPrice,
                    'quantity'     => $qty,
                    'line_total'   => $lineTotal,
                ];
            }
            $itemStmt->close();
            $stockStmt->close();

            // Write plain-text invoice file via PHP File Handling
            $invoiceFile = save_invoice_file([
                'order_code'       => $orderCode,
                'created_at'       => date('Y-m-d H:i:s'),
                'status'           => $status,
                'payment_method'   => $form['payment_method'],
                'full_name'        => $form['full_name'],
                'phone'            => $form['phone'],
                'shipping_address' => $form['address'],
                'city'             => $form['city'],
                'pincode'          => $form['pincode'],
                'subtotal'         => $subtotal,
                'discount'         => $discount,
                'coupon_code'      => $couponCode,
                'shipping_fee'     => $shippingFee,
                'gst_amount'       => $gstAmount,
                'total_amount'     => $grandTotal,
            ], $invoiceItems);

            // Save final order code & invoice filename
            $uStmt = $conn->prepare('UPDATE orders SET order_code = ?, invoice_file = ? WHERE id = ?');
            $uStmt->bind_param('ssi', $orderCode, $invoiceFile, $orderId);
            $uStmt->execute();
            $uStmt->close();

            // Update saved address on user profile for convenience next time
            $pStmt = $conn->prepare('UPDATE users SET address = ?, city = ?, pincode = ?, phone = ? WHERE id = ?');
            $pStmt->bind_param('ssssi', $form['address'], $form['city'], $form['pincode'], $form['phone'], $userId);
            $pStmt->execute();
            $pStmt->close();

            $conn->commit();

            // Refresh session user info & clear cart
            $_SESSION['user']['address'] = $form['address'];
            $_SESSION['user']['city'] = $form['city'];
            $_SESSION['user']['pincode'] = $form['pincode'];
            $_SESSION['user']['phone'] = $form['phone'];
            $_SESSION['cart'] = [];
            unset($_SESSION['coupon_code']);

            log_activity("Order placed: $orderCode by {$user['email']} for " . format_inr($grandTotal, true));
            header('Location: order_success.php?order=' . urlencode($orderCode));
            exit;
        } catch (Throwable $ex) {
            $conn->rollback();
            $errors[] = 'Order failed: ' . $ex->getMessage();
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="section-heading">
  <h2>Checkout</h2>
  <a href="cart.php" class="muted">← Back to Cart</a>
</div>

<?php if (!empty($errors)): ?>
  <div class="alert alert-danger" style="display:block;">
    <?php foreach ($errors as $err): ?>
      <div>• <?php echo e($err); ?></div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<form action="checkout.php" method="POST" id="checkoutForm" class="two-col-layout">
  <div class="card">
    <h3>1. Delivery Address &amp; Mobile Number</h3>
    <p class="muted" style="margin-top:0;margin-bottom:16px;font-size:0.86rem;">Please enter your mobile number and full delivery address where your order should be delivered.</p>

    <div class="form-row">
      <div class="form-group">
        <label for="full_name">Recipient Full Name</label>
        <input type="text" id="full_name" name="full_name" value="<?php echo e($form['full_name']); ?>" placeholder="Enter full name" required>
      </div>
      <div class="form-group">
        <label for="phone">Mobile Number (10 digits)</label>
        <input type="tel" id="phone" name="phone" value="<?php echo e($form['phone']); ?>" placeholder="Enter 10-digit mobile number" maxlength="10" required>
      </div>
    </div>

    <div class="form-group">
      <label for="address">Street Address / Flat / Landmark</label>
      <textarea id="address" name="address" rows="3" placeholder="House No., Street, Area, Landmark" required><?php echo e($form['address']); ?></textarea>
    </div>

    <div class="form-row">
      <div class="form-group">
        <label for="city">City</label>
        <input type="text" id="city" name="city" value="<?php echo e($form['city']); ?>" placeholder="Enter city" required>
      </div>
      <div class="form-group">
        <label for="pincode">Pincode (6 digits)</label>
        <input type="text" id="pincode" name="pincode" value="<?php echo e($form['pincode']); ?>" placeholder="Enter 6-digit pincode" maxlength="6" required>
      </div>
    </div>

    <h3 style="margin-top:22px;">2. Payment Method <span class="muted" style="font-size:0.8rem;font-weight:400;">(Simulated for mini project)</span></h3>
    <div class="payment-options">
      <label class="payment-option">
        <input type="radio" name="payment_method" value="COD" <?php echo $form['payment_method'] === 'COD' ? 'checked' : ''; ?>>
        <span>
          <strong>Cash on Delivery (COD)</strong><br>
          <span class="muted" style="font-size:0.84rem;">Pay in cash or UPI when your parcel arrives.</span>
        </span>
      </label>

      <label class="payment-option">
        <input type="radio" name="payment_method" value="UPI" <?php echo $form['payment_method'] === 'UPI' ? 'checked' : ''; ?>>
        <span>
          <strong>UPI (GPay / PhonePe / Paytm)</strong><br>
          <span class="muted" style="font-size:0.84rem;">Instant demo payment — no real money charged.</span>
        </span>
      </label>

      <label class="payment-option">
        <input type="radio" name="payment_method" value="Card" <?php echo $form['payment_method'] === 'Card' ? 'checked' : ''; ?>>
        <span>
          <strong>Credit / Debit Card</strong><br>
          <span class="muted" style="font-size:0.84rem;">Simulated card checkout for demonstration.</span>
        </span>
      </label>
    </div>

    <div id="upiHintBox" class="alert alert-info" style="display:none;margin-top:12px;margin-bottom:0;font-size:0.85rem;">
      Demo UPI ID: <code>mobigear@upi</code> — clicking “Place Order” confirms this simulated payment.
    </div>
  </div>

  <aside class="card">
    <h3>Order Summary</h3>
    <div style="display:grid;gap:10px;margin-bottom:14px;">
      <?php foreach ($summary['items'] as $entry): ?>
        <?php $p = $entry['product']; ?>
        <div style="display:flex;justify-content:space-between;gap:10px;font-size:0.88rem;padding-bottom:8px;border-bottom:1px solid var(--border);">
          <span>
            <strong><?php echo e($p['name']); ?></strong><br>
            <span class="muted">Qty: <?php echo (int)$entry['quantity']; ?> × <?php echo format_inr((float)$p['price']); ?></span>
          </span>
          <strong><?php echo format_inr((float)$entry['line_total']); ?></strong>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="summary-row">
      <span>Subtotal</span>
      <span><?php echo format_inr($summary['subtotal']); ?></span>
    </div>

    <?php if ($summary['discount'] > 0): ?>
      <div class="summary-row" style="color:var(--success);font-weight:600;">
        <span>Coupon (<?php echo e($summary['coupon_code']); ?>)</span>
        <span>−<?php echo format_inr($summary['discount'], true); ?></span>
      </div>
    <?php endif; ?>

    <div class="summary-row">
      <span>Shipping</span>
      <span><?php echo $summary['shipping_fee'] == 0 ? '<strong style="color:var(--success);">FREE</strong>' : format_inr($summary['shipping_fee']); ?></span>
    </div>

    <div class="summary-row muted" style="font-size:0.83rem;">
      <span>Incl. GST (18%)</span>
      <span><?php echo format_inr($summary['gst_amount'], true); ?></span>
    </div>

    <div class="summary-row total">
      <span>Total</span>
      <span><?php echo format_inr($summary['grand_total'], true); ?></span>
    </div>

    <button type="submit" class="btn btn-primary btn-lg btn-block" style="margin-top:16px;">
      ✓ Place Order (<?php echo format_inr($summary['grand_total']); ?>)
    </button>
    <p class="muted" style="text-align:center;font-size:0.8rem;margin-top:10px;margin-bottom:0;">
      Your downloadable order receipt will be ready immediately after placing your order.
    </p>
  </aside>
</form>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
