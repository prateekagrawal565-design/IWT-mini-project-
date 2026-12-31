<?php
/**
 * Cart Action Controller
 * Handles add, update, remove, clear, and coupon apply/remove actions.
 * Supports both normal form POST redirects and AJAX JSON responses.
 */
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

$isAjax = (isset($_POST['ajax']) && $_POST['ajax'] === '1')
    || (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest');

$action = trim($_POST['action'] ?? '');
$redirectBack = $_POST['redirect'] ?? 'cart.php';

// Ensure redirect stays local (basic safety check)
if (preg_match('/^https?:\/\//i', $redirectBack) || strpos($redirectBack, '//') === 0) {
    $redirectBack = 'cart.php';
}

function respond_cart(bool $isAjax, bool $success, string $message, string $redirect): void
{
    if ($isAjax) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success'    => $success,
            'message'    => $message,
            'cart_count' => get_cart_count(),
        ]);
        exit;
    }
    set_flash($success ? 'success' : 'danger', $message);
    header('Location: ' . $redirect);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

switch ($action) {
    case 'add':
        $productId = (int)($_POST['product_id'] ?? 0);
        $qty = max(1, (int)($_POST['quantity'] ?? 1));

        $stmt = $conn->prepare('SELECT id, name, stock FROM products WHERE id = ? LIMIT 1');
        $stmt->bind_param('i', $productId);
        $stmt->execute();
        $product = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$product) {
            respond_cart($isAjax, false, 'Product not found.', 'index.php');
        }
        if ((int)$product['stock'] <= 0) {
            respond_cart($isAjax, false, $product['name'] . ' is currently out of stock.', 'index.php');
        }

        $currentQty = (int)($_SESSION['cart'][$productId] ?? 0);
        $newQty = min((int)$product['stock'], $currentQty + $qty);
        $_SESSION['cart'][$productId] = $newQty;

        log_activity("Added to cart: {$product['name']} (qty $qty)");
        respond_cart($isAjax, true, $product['name'] . ' added to your cart!', 'cart.php');
        break;

    case 'update':
        $productId = (int)($_POST['product_id'] ?? 0);
        $qty = (int)($_POST['quantity'] ?? 1);

        if ($qty <= 0) {
            unset($_SESSION['cart'][$productId]);
            respond_cart($isAjax, true, 'Item removed from cart.', $redirectBack);
        }

        $stmt = $conn->prepare('SELECT stock, name FROM products WHERE id = ? LIMIT 1');
        $stmt->bind_param('i', $productId);
        $stmt->execute();
        $product = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($product) {
            $_SESSION['cart'][$productId] = min($qty, max(1, (int)$product['stock']));
            respond_cart($isAjax, true, 'Cart quantity updated.', $redirectBack);
        }
        respond_cart($isAjax, false, 'Product not found.', $redirectBack);
        break;

    case 'remove':
        $productId = (int)($_POST['product_id'] ?? 0);
        unset($_SESSION['cart'][$productId]);
        respond_cart($isAjax, true, 'Item removed from your cart.', $redirectBack);
        break;

    case 'clear':
        $_SESSION['cart'] = [];
        unset($_SESSION['coupon_code']);
        log_activity('Cart cleared by user');
        respond_cart($isAjax, true, 'Shopping cart cleared.', 'cart.php');
        break;

    case 'apply_coupon':
        $rawCode = (string)($_POST['coupon_code'] ?? '');
        $summary = calculate_cart_summary($conn);
        $eval = evaluate_coupon($rawCode, $summary['subtotal']);

        if ($eval['valid']) {
            $_SESSION['coupon_code'] = $eval['code'];
            log_activity("Applied coupon code: {$eval['code']}");
            respond_cart($isAjax, true, $eval['message'], 'cart.php');
        } else {
            unset($_SESSION['coupon_code']);
            respond_cart($isAjax, false, $eval['message'], 'cart.php');
        }
        break;

    case 'remove_coupon':
        unset($_SESSION['coupon_code']);
        respond_cart($isAjax, true, 'Coupon removed.', 'cart.php');
        break;

    default:
        respond_cart($isAjax, false, 'Unknown cart action.', 'index.php');
}
