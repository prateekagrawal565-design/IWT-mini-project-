<?php
/**
 * Shared Helper Functions
 */

/* ----------------------------------------------------------
 * 1. FORMATTING & INPUT HELPERS
 * ---------------------------------------------------------- */

/**
 * Sanitize user input using PHP string functions
 */
function clean_input(string $value): string
{
    $value = trim($value);
    $value = stripslashes($value);
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

/**
 * Escape text safely for HTML output
 */
function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

/**
 * Format a number in Indian Rupee style (e.g., 129999 -> ₹1,29,999)
 */
function format_inr(float $amount, bool $showDecimals = false): string
{
    $isNegative = $amount < 0;
    $amount = abs($amount);

    $formatted = number_format($amount, $showDecimals ? 2 : 0, '.', '');
    $parts = explode('.', $formatted);
    $intPart = $parts[0];
    $decPart = isset($parts[1]) ? '.' . $parts[1] : '';

    if (strlen($intPart) > 3) {
        $lastThree = substr($intPart, -3);
        $restUnits = substr($intPart, 0, -3);
        $restUnits = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $restUnits);
        $intPart = $restUnits . ',' . $lastThree;
    }

    return ($isNegative ? '-' : '') . CURRENCY_SYMBOL . $intPart . $decPart;
}

/**
 * Generate a product SKU using string manipulation
 * Example: ("Chargers & Cables", "65W GaN Charger", 3) -> "CHA-65WG-003"
 */
function generate_sku(string $category, string $productName, int $id): string
{
    $catClean = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $category));
    $nameClean = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $productName));
    $catCode = str_pad(substr($catClean, 0, 3), 3, 'X');
    $nameCode = str_pad(substr($nameClean, 0, 4), 4, 'X');
    $numCode = str_pad((string)$id, 3, '0', STR_PAD_LEFT);
    return $catCode . '-' . $nameCode . '-' . $numCode;
}

/**
 * Generate a friendly Order Code (e.g., MG-2026-0001)
 */
function generate_order_code(int $orderId): string
{
    return 'MG-' . date('Y') . '-' . str_pad((string)$orderId, 4, '0', STR_PAD_LEFT);
}

/**
 * Calculate discount percentage between MRP and selling price
 */
function discount_percent(float $mrp, float $price): int
{
    if ($mrp <= 0 || $price >= $mrp) {
        return 0;
    }
    return (int)round((($mrp - $price) / $mrp) * 100);
}

/**
 * Truncate text cleanly for product cards
 */
function short_text(string $text, int $limit = 75): string
{
    $text = trim($text);
    if (strlen($text) <= $limit) {
        return $text;
    }
    return rtrim(substr($text, 0, $limit)) . '...';
}

/**
 * Normalize and evaluate coupon code using string functions
 * Returns array: [valid, code, discount, message]
 */
function evaluate_coupon(string $rawCode, float $subtotal): array
{
    $code = strtoupper(trim($rawCode));
    if ($code === '') {
        return ['valid' => false, 'code' => '', 'discount' => 0.0, 'message' => 'Please enter a coupon code.'];
    }

    switch ($code) {
        case 'SAVE10':
            if ($subtotal < 500) {
                return ['valid' => false, 'code' => $code, 'discount' => 0.0, 'message' => 'SAVE10 requires a minimum cart total of ₹500.'];
            }
            $discount = round($subtotal * 0.10, 2);
            return ['valid' => true, 'code' => $code, 'discount' => $discount, 'message' => 'Coupon SAVE10 applied! You saved 10%.'];

        case 'MOBILE200':
            if ($subtotal < 1000) {
                return ['valid' => false, 'code' => $code, 'discount' => 0.0, 'message' => 'MOBILE200 requires a minimum cart total of ₹1,000.'];
            }
            return ['valid' => true, 'code' => $code, 'discount' => 200.0, 'message' => 'Coupon MOBILE200 applied! Flat ₹200 off.'];

        case 'FIRST50':
            $discount = min(50.0, $subtotal);
            return ['valid' => true, 'code' => $code, 'discount' => $discount, 'message' => 'Coupon FIRST50 applied! Flat ₹50 off.'];

        default:
            return ['valid' => false, 'code' => $code, 'discount' => 0.0, 'message' => 'Invalid coupon code "' . e($code) . '". Try SAVE10, MOBILE200, or FIRST50.'];
    }
}

/* ----------------------------------------------------------
 * 2. ACTIVITY LOG & RECEIPT HELPERS
 * ---------------------------------------------------------- */

/**
 * Ensure storage folders exist before writing files
 */
function ensure_storage_dirs(): void
{
    if (!is_dir(STORAGE_DIR)) {
        mkdir(STORAGE_DIR, 0775, true);
    }
    if (!is_dir(INVOICE_DIR)) {
        mkdir(INVOICE_DIR, 0775, true);
    }
}

/**
 * Append a timestamped line to storage/activity_log.txt
 */
function log_activity(string $message): void
{
    ensure_storage_dirs();
    $timestamp = date('Y-m-d H:i:s');
    $safeMessage = str_replace(["\r", "\n"], ' ', trim($message));
    $entry = "[$timestamp] $safeMessage" . PHP_EOL;

    $handle = @fopen(ACTIVITY_LOG_FILE, 'a');
    if ($handle !== false) {
        fwrite($handle, $entry);
        fclose($handle);
    }
}

/**
 * Generate and save a plain-text order invoice using fopen/fwrite/fclose
 */
function save_invoice_file(array $order, array $items): string
{
    ensure_storage_dirs();
    $safeCode = preg_replace('/[^A-Za-z0-9\-]/', '', $order['order_code']);
    $filename = 'invoice_' . $safeCode . '.txt';
    $filepath = INVOICE_DIR . '/' . $filename;

    $line = str_repeat('=', 56) . PHP_EOL;
    $dash = str_repeat('-', 56) . PHP_EOL;

    $content  = $line;
    $content .= "            MOBIGEAR - TAX INVOICE (RECEIPT)" . PHP_EOL;
    $content .= $line;
    $content .= "Order ID     : " . $order['order_code'] . PHP_EOL;
    $content .= "Order Date   : " . ($order['created_at'] ?? date('Y-m-d H:i:s')) . PHP_EOL;
    $content .= "Status       : " . $order['status'] . PHP_EOL;
    $content .= "Payment Mode : " . $order['payment_method'] . PHP_EOL;
    $content .= $dash;
    $content .= "CUSTOMER & SHIPPING DETAILS" . PHP_EOL;
    $content .= "Name         : " . $order['full_name'] . PHP_EOL;
    $content .= "Phone        : " . $order['phone'] . PHP_EOL;
    $content .= "Address      : " . $order['shipping_address'] . PHP_EOL;
    $content .= "City/Pincode : " . $order['city'] . " - " . $order['pincode'] . PHP_EOL;
    $content .= $dash;
    $content .= sprintf("%-30s %4s %9s %10s", "Item", "Qty", "Price", "Total") . PHP_EOL;
    $content .= $dash;

    foreach ($items as $item) {
        $shortName = substr($item['product_name'], 0, 29);
        $content .= sprintf(
            "%-30s %4d %9s %10s",
            $shortName,
            (int)$item['quantity'],
            'Rs.' . number_format((float)$item['unit_price'], 0),
            'Rs.' . number_format((float)$item['line_total'], 0)
        ) . PHP_EOL;
    }

    $content .= $dash;
    $content .= sprintf("%-44s %11s", "Subtotal:", 'Rs.' . number_format((float)$order['subtotal'], 2)) . PHP_EOL;
    if ((float)$order['discount'] > 0) {
        $label = 'Discount (' . ($order['coupon_code'] ?: 'PROMO') . '):';
        $content .= sprintf("%-44s %11s", $label, '-Rs.' . number_format((float)$order['discount'], 2)) . PHP_EOL;
    }
    $content .= sprintf("%-44s %11s", "Shipping Fee:", (float)$order['shipping_fee'] == 0 ? 'FREE' : 'Rs.' . number_format((float)$order['shipping_fee'], 2)) . PHP_EOL;
    $content .= sprintf("%-44s %11s", "GST (18% incl./approx.):", 'Rs.' . number_format((float)$order['gst_amount'], 2)) . PHP_EOL;
    $content .= $line;
    $content .= sprintf("%-44s %11s", "GRAND TOTAL (INR):", 'Rs.' . number_format((float)$order['total_amount'], 2)) . PHP_EOL;
    $content .= $line;
    $content .= "Thank you for shopping with MobiGear!" . PHP_EOL;

    $fp = @fopen($filepath, 'w');
    if ($fp !== false) {
        fwrite($fp, $content);
        fclose($fp);
    }

    return $filename;
}

/* ----------------------------------------------------------
 * 3. AUTHENTICATION, FLASH MESSAGES & CART HELPERS
 * ---------------------------------------------------------- */

function is_logged_in(): bool
{
    return isset($_SESSION['user']) && !empty($_SESSION['user']['id']);
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function require_login(string $redirectTo = 'login.php'): void
{
    if (!is_logged_in()) {
        set_flash('warning', 'Please log in to continue.');
        header('Location: ' . $redirectTo);
        exit;
    }
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function get_cart(): array
{
    if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
    return $_SESSION['cart'];
}

function get_cart_count(): int
{
    $total = 0;
    foreach (get_cart() as $qty) {
        $total += (int)$qty;
    }
    return $total;
}

/**
 * Fetch detailed cart items & calculate totals (subtotal, discount, shipping, GST, grand total)
 */
function calculate_cart_summary(mysqli $conn): array
{
    $cart = get_cart();
    $items = [];
    $subtotal = 0.0;

    if (!empty($cart)) {
        $ids = array_map('intval', array_keys($cart));
        $idList = implode(',', $ids);
        $sql = "SELECT p.*, c.name AS category_name
                FROM products p
                JOIN categories c ON p.category_id = c.id
                WHERE p.id IN ($idList)";
        $result = $conn->query($sql);

        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $pid = (int)$row['id'];
                $qty = max(1, min((int)$cart[$pid], (int)$row['stock']));
                $_SESSION['cart'][$pid] = $qty;
                $lineTotal = (float)$row['price'] * $qty;
                $subtotal += $lineTotal;
                $items[] = [
                    'product'    => $row,
                    'quantity'   => $qty,
                    'line_total' => $lineTotal,
                ];
            }
        }
    }

    // Coupon evaluation from session
    $couponCode = $_SESSION['coupon_code'] ?? '';
    $discount = 0.0;
    $appliedCoupon = null;
    if ($couponCode !== '' && $subtotal > 0) {
        $eval = evaluate_coupon($couponCode, $subtotal);
        if ($eval['valid']) {
            $discount = $eval['discount'];
            $appliedCoupon = $eval['code'];
        } else {
            unset($_SESSION['coupon_code']);
        }
    }

    $taxable = max(0.0, $subtotal - $discount);
    $shipping = ($taxable == 0 || $taxable >= FREE_SHIPPING_THRESHOLD) ? 0.0 : (float)SHIPPING_FEE;
    // Prices are displayed inclusive of GST; extract GST portion for invoice breakdown
    $gstAmount = round($taxable - ($taxable / (1 + GST_RATE)), 2);
    $grandTotal = round($taxable + $shipping, 2);

    return [
        'items'          => $items,
        'item_count'     => array_sum(array_column($items, 'quantity')),
        'subtotal'       => $subtotal,
        'coupon_code'    => $appliedCoupon,
        'discount'       => $discount,
        'shipping_fee'   => $shipping,
        'gst_amount'     => $gstAmount,
        'grand_total'    => $grandTotal,
        'free_ship_left' => max(0.0, FREE_SHIPPING_THRESHOLD - $taxable),
    ];
}

/**
 * Automatically seed a demo customer & sample order if not present.
 * Uses PHP's password_hash() so credentials always work cleanly.
 */
function ensure_demo_user(mysqli $conn): void
{
    $demoEmail = 'prateek@example.com';
    $stmt = $conn->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
    if (!$stmt) {
        return;
    }
    $stmt->bind_param('s', $demoEmail);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res && $res->num_rows > 0) {
        $stmt->close();
        return;
    }
    $stmt->close();

    $name = 'Prateek Sharma';
    $hash = password_hash('Demo@123', PASSWORD_DEFAULT);
    // Keep saved contact details empty so checkout asks the user for their own mobile no. & address
    $blankPhone = '';
    $blankAddress = '';
    $blankCity = '';
    $blankPincode = '';

    $ins = $conn->prepare(
        'INSERT INTO users (full_name, email, phone, password_hash, address, city, pincode)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    if (!$ins) {
        return;
    }
    $ins->bind_param('sssssss', $name, $demoEmail, $blankPhone, $hash, $blankAddress, $blankCity, $blankPincode);
    if ($ins->execute()) {
        $userId = (int)$ins->insert_id;
        $ins->close();

        // Sample order shipping info (kept only on the historical order record)
        $phone = '9876543210';
        $address = '42, MG Road, Near Central Mall';
        $city = 'Pune';
        $pincode = '411001';

        // Seed one sample completed order so Order History is populated right away
        $orderCode = 'MG-2026-0001';
        $check = $conn->prepare('SELECT id FROM orders WHERE order_code = ? LIMIT 1');
        $check->bind_param('s', $orderCode);
        $check->execute();
        $exists = $check->get_result()->num_rows > 0;
        $check->close();

        if (!$exists) {
            $sampleSubtotal = 1198.00;
            $sampleDiscount = 0.00;
            $sampleShip = 0.00;
            $sampleGst = round($sampleSubtotal - ($sampleSubtotal / 1.18), 2);
            $sampleTotal = 1198.00;
            $payment = 'UPI';
            $status = 'Delivered';
            $invoiceFile = 'invoice_MG-2026-0001.txt';

            $oStmt = $conn->prepare(
                'INSERT INTO orders
                 (order_code, user_id, full_name, phone, shipping_address, city, pincode,
                  payment_method, subtotal, discount, shipping_fee, gst_amount, total_amount, status, invoice_file)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $oStmt->bind_param(
                'sissssssdddddss',
                $orderCode, $userId, $name, $phone, $address, $city, $pincode,
                $payment, $sampleSubtotal, $sampleDiscount, $sampleShip, $sampleGst, $sampleTotal, $status, $invoiceFile
            );
            if ($oStmt->execute()) {
                $orderId = (int)$oStmt->insert_id;
                $oStmt->close();

                $sampleItems = [
                    ['product_id' => 1, 'product_name' => 'MagSafe Clear Protective Case', 'unit_price' => 799.00, 'quantity' => 1, 'line_total' => 799.00],
                    ['product_id' => 4, 'product_name' => 'Braided USB-C Fast Charge Cable', 'unit_price' => 399.00, 'quantity' => 1, 'line_total' => 399.00],
                ];
                $iStmt = $conn->prepare(
                    'INSERT INTO order_items (order_id, product_id, product_name, unit_price, quantity, line_total)
                     VALUES (?, ?, ?, ?, ?, ?)'
                );
                foreach ($sampleItems as $si) {
                    $iStmt->bind_param('iisdid', $orderId, $si['product_id'], $si['product_name'], $si['unit_price'], $si['quantity'], $si['line_total']);
                    $iStmt->execute();
                }
                $iStmt->close();

                save_invoice_file([
                    'order_code'       => $orderCode,
                    'created_at'       => date('Y-m-d H:i:s'),
                    'status'           => $status,
                    'payment_method'   => $payment,
                    'full_name'        => $name,
                    'phone'            => $phone,
                    'shipping_address' => $address,
                    'city'             => $city,
                    'pincode'          => $pincode,
                    'subtotal'         => $sampleSubtotal,
                    'discount'         => $sampleDiscount,
                    'coupon_code'      => '',
                    'shipping_fee'     => $sampleShip,
                    'gst_amount'       => $sampleGst,
                    'total_amount'     => $sampleTotal,
                ], $sampleItems);

                log_activity("Seeded demo user ($demoEmail) and sample order $orderCode");
            }
        }
    } else {
        $ins->close();
    }
}
