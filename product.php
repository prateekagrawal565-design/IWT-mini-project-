<?php
/**
 * Product Details Page
 */
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

$productId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$stmt = $conn->prepare(
    'SELECT p.*, c.name AS category_name, c.slug AS category_slug
     FROM products p
     JOIN categories c ON p.category_id = c.id
     WHERE p.id = ? LIMIT 1'
);
$stmt->bind_param('i', $productId);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$product) {
    http_response_code(404);
    $pageTitle = 'Product Not Found';
    require_once __DIR__ . '/includes/header.php';
    echo '<div class="empty-state"><div class="emoji">😕</div><h2>Product Not Found</h2><p class="muted">The accessory you are looking for does not exist.</p><a href="index.php" class="btn btn-primary">Back to Storefront</a></div>';
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

$pageTitle = $product['name'];
$activePage = 'home';

// Split pipe-separated specs using PHP string manipulation (explode)
$specList = array_filter(array_map('trim', explode('|', $product['specs'])));
$off = discount_percent((float)$product['mrp'], (float)$product['price']);

// Related products from same category (or other products if few)
$related = [];
$relStmt = $conn->prepare(
    'SELECT p.*, c.name AS category_name
     FROM products p
     JOIN categories c ON p.category_id = c.id
     WHERE p.id != ?
     ORDER BY (p.category_id = ?) DESC, p.rating DESC
     LIMIT 4'
);
$relStmt->bind_param('ii', $productId, $product['category_id']);
$relStmt->execute();
$relRes = $relStmt->get_result();
while ($row = $relRes->fetch_assoc()) {
    $related[] = $row;
}
$relStmt->close();

require_once __DIR__ . '/includes/header.php';
?>

<div class="breadcrumb">
  <a href="index.php">Home</a> /
  <a href="index.php?category=<?php echo urlencode($product['category_slug']); ?>"><?php echo e($product['category_name']); ?></a> /
  <span><?php echo e($product['name']); ?></span>
</div>

<section class="product-detail-card">
  <div class="detail-image">
    <img src="<?php echo e($product['image']); ?>" alt="<?php echo e($product['name']); ?>">
  </div>

  <div>
    <div class="detail-meta">
      <span class="badge badge-blue"><?php echo e($product['category_name']); ?></span>
      <span class="badge badge-gray">SKU: <?php echo e($product['sku']); ?></span>
      <span class="badge badge-amber">★ <?php echo number_format((float)$product['rating'], 1); ?></span>
      <?php if ((int)$product['stock'] > 0): ?>
        <span class="badge badge-green">In Stock (<?php echo (int)$product['stock']; ?>)</span>
      <?php else: ?>
        <span class="badge" style="background:#fef2f2;color:#991b1b;">Out of Stock</span>
      <?php endif; ?>
    </div>

    <h1 style="margin:0 0 12px;font-size:1.75rem;line-height:1.2;"><?php echo e($product['name']); ?></h1>

    <div class="price-row" style="margin-bottom:14px;">
      <span class="detail-price"><?php echo format_inr((float)$product['price']); ?></span>
      <?php if ((float)$product['mrp'] > (float)$product['price']): ?>
        <span class="mrp" style="font-size:1.05rem;"><?php echo format_inr((float)$product['mrp']); ?></span>
        <span class="badge badge-green">Save <?php echo $off; ?>%</span>
      <?php endif; ?>
    </div>

    <p class="muted" style="margin:0 0 6px;font-size:0.84rem;">Inclusive of all taxes (18% GST). Free delivery above <?php echo format_inr(FREE_SHIPPING_THRESHOLD); ?>.</p>

    <p style="margin:14px 0;font-size:0.98rem;color:#334155;"><?php echo e($product['description']); ?></p>

    <?php if (!empty($specList)): ?>
      <div class="spec-pills">
        <?php foreach ($specList as $spec): ?>
          <span class="spec-pill">✓ <?php echo e($spec); ?></span>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <form action="cart_action.php" method="POST" style="display:flex;flex-wrap:wrap;gap:12px;align-items:center;margin-top:18px;">
      <input type="hidden" name="action" value="add">
      <input type="hidden" name="product_id" value="<?php echo (int)$product['id']; ?>">

      <div class="qty-control">
        <button type="button" class="qty-minus" aria-label="Decrease quantity">−</button>
        <input type="number" name="quantity" value="1" min="1" max="<?php echo max(1, (int)$product['stock']); ?>" aria-label="Quantity">
        <button type="button" class="qty-plus" aria-label="Increase quantity">+</button>
      </div>

      <button type="submit" class="btn btn-primary btn-lg" <?php echo (int)$product['stock'] <= 0 ? 'disabled' : ''; ?>>
        🛒 Add to Cart
      </button>

      <a href="cart.php" class="btn btn-outline btn-lg">View Cart</a>
    </form>

    <div style="margin-top:24px;padding-top:16px;border-top:1px solid var(--border);font-size:0.86rem;color:var(--text-muted);display:grid;gap:6px;">
      <span>⚡ Fast dispatch within 24 hours</span>
      <span>🔁 7-day easy replacement warranty</span>
      <span>🧾 Downloadable order receipt available after checkout</span>
    </div>
  </div>
</section>

<?php if (!empty($related)): ?>
  <section>
    <div class="section-heading">
      <h2>You May Also Like</h2>
      <a href="index.php" class="muted">Browse all →</a>
    </div>
    <div class="product-grid">
      <?php foreach ($related as $r): ?>
        <article class="product-card">
          <a href="product.php?id=<?php echo (int)$r['id']; ?>" class="product-thumb">
            <img src="<?php echo e($r['image']); ?>" alt="<?php echo e($r['name']); ?>" loading="lazy">
            <span class="rating-tag">★ <?php echo number_format((float)$r['rating'], 1); ?></span>
          </a>
          <div class="product-body">
            <div class="product-cat"><?php echo e($r['category_name']); ?></div>
            <h3 class="product-title"><a href="product.php?id=<?php echo (int)$r['id']; ?>"><?php echo e($r['name']); ?></a></h3>
            <div class="price-row">
              <span class="price"><?php echo format_inr((float)$r['price']); ?></span>
              <?php if ((float)$r['mrp'] > (float)$r['price']): ?>
                <span class="mrp"><?php echo format_inr((float)$r['mrp']); ?></span>
              <?php endif; ?>
            </div>
            <a href="product.php?id=<?php echo (int)$r['id']; ?>" class="btn btn-outline btn-sm btn-block">View Details</a>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </section>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
