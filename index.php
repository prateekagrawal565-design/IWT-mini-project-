<?php
/**
 * Storefront Homepage
 * Features: Hero banner, search, category filters, sorting, responsive product grid
 */
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Storefront';
$activePage = 'home';

// Read filter parameters safely
$selectedCategory = trim($_GET['category'] ?? '');
$searchQuery = trim($_GET['q'] ?? '');
$sortBy = trim($_GET['sort'] ?? 'featured');

// Fetch all categories for filter chips
$categories = [];
$catRes = $conn->query('SELECT * FROM categories ORDER BY name ASC');
if ($catRes) {
    while ($row = $catRes->fetch_assoc()) {
        $categories[] = $row;
    }
}

// Build product query dynamically with prepared statements
$where = [];
$params = [];
$types = '';

if ($selectedCategory !== '') {
    $where[] = 'c.slug = ?';
    $params[] = $selectedCategory;
    $types .= 's';
}

if ($searchQuery !== '') {
    $where[] = '(p.name LIKE ? OR p.description LIKE ? OR p.specs LIKE ? OR c.name LIKE ?)';
    $like = '%' . $searchQuery . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $types .= 'ssss';
}

// Safe whitelist for ORDER BY
switch ($sortBy) {
    case 'price_asc':
        $orderSql = 'p.price ASC';
        break;
    case 'price_desc':
        $orderSql = 'p.price DESC';
        break;
    case 'rating':
        $orderSql = 'p.rating DESC, p.id ASC';
        break;
    default:
        $sortBy = 'featured';
        $orderSql = 'p.is_featured DESC, p.id ASC';
        break;
}

$sql = 'SELECT p.*, c.name AS category_name, c.slug AS category_slug
        FROM products p
        JOIN categories c ON p.category_id = c.id';

if (!empty($where)) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY ' . $orderSql;

$products = [];
$stmt = $conn->prepare($sql);
if ($stmt) {
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) {
        $products[] = $row;
    }
    $stmt->close();
}

// Find active category display name
$activeCatName = 'All Mobile Accessories';
foreach ($categories as $cat) {
    if ($cat['slug'] === $selectedCategory) {
        $activeCatName = $cat['name'];
        break;
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<?php if ($searchQuery === '' && $selectedCategory === ''): ?>
  <section class="hero">
    <div>
      <span class="hero-eyebrow">⚡ Everyday Tech Essentials</span>
      <h1>Upgrade Your Phone With Reliable Accessories</h1>
      <p>
        Shop shockproof covers, GaN fast chargers, wireless earbuds, power banks, and desk stands — all priced transparently in Indian Rupees with instant invoice downloads.
      </p>
      <div class="hero-actions">
        <a href="#catalog" class="btn hero-btn-light btn-lg">Shop Collection</a>
        <a href="orders.php" class="btn hero-btn-ghost btn-lg">My Orders</a>
      </div>
    </div>
    <div class="hero-card">
      <h3>Why Shop at <?php echo e(SITE_NAME); ?></h3>
      <ul class="perk-list">
        <li>🚚 Free delivery above <?php echo format_inr(FREE_SHIPPING_THRESHOLD); ?></li>
        <li>🏷️ Use <strong>SAVE10</strong> or <strong>MOBILE200</strong> in cart</li>
        <li>📄 Instant downloadable order receipts</li>
        <li>🔒 Secure login with hashed passwords</li>
      </ul>
    </div>
  </section>
<?php endif; ?>

<section id="catalog">
  <div class="toolbar">
    <div class="category-chips" aria-label="Filter by category">
      <a href="index.php<?php echo $searchQuery !== '' ? '?q=' . urlencode($searchQuery) : ''; ?>"
         class="chip <?php echo $selectedCategory === '' ? 'active' : ''; ?>">
        ✨ All
      </a>
      <?php foreach ($categories as $cat): ?>
        <?php
          $catUrl = 'index.php?category=' . urlencode($cat['slug']);
          if ($searchQuery !== '') {
              $catUrl .= '&q=' . urlencode($searchQuery);
          }
          if ($sortBy !== 'featured') {
              $catUrl .= '&sort=' . urlencode($sortBy);
          }
        ?>
        <a href="<?php echo e($catUrl); ?>"
           class="chip <?php echo $selectedCategory === $cat['slug'] ? 'active' : ''; ?>">
          <?php echo e($cat['icon']); ?> <?php echo e($cat['name']); ?>
        </a>
      <?php endforeach; ?>
    </div>

    <form action="index.php" method="GET" class="sort-box">
      <?php if ($selectedCategory !== ''): ?>
        <input type="hidden" name="category" value="<?php echo e($selectedCategory); ?>">
      <?php endif; ?>
      <?php if ($searchQuery !== ''): ?>
        <input type="hidden" name="q" value="<?php echo e($searchQuery); ?>">
      <?php endif; ?>
      <label for="sortSelect" style="margin:0;white-space:nowrap;">Sort by:</label>
      <select name="sort" id="sortSelect">
        <option value="featured" <?php echo $sortBy === 'featured' ? 'selected' : ''; ?>>Featured</option>
        <option value="price_asc" <?php echo $sortBy === 'price_asc' ? 'selected' : ''; ?>>Price: Low to High</option>
        <option value="price_desc" <?php echo $sortBy === 'price_desc' ? 'selected' : ''; ?>>Price: High to Low</option>
        <option value="rating" <?php echo $sortBy === 'rating' ? 'selected' : ''; ?>>Top Rated</option>
      </select>
    </form>
  </div>

  <div class="section-heading">
    <h2>
      <?php if ($searchQuery !== ''): ?>
        Search results for “<?php echo e($searchQuery); ?>”
      <?php else: ?>
        <?php echo e($activeCatName); ?>
      <?php endif; ?>
    </h2>
    <span class="muted">
      Showing <?php echo count($products); ?> product<?php echo count($products) === 1 ? '' : 's'; ?>
      <?php if ($searchQuery !== '' || $selectedCategory !== ''): ?>
        · <a href="index.php">Clear filters</a>
      <?php endif; ?>
    </span>
  </div>

  <?php if (empty($products)): ?>
    <div class="empty-state">
      <div class="emoji">🔍</div>
      <h3>No accessories found</h3>
      <p class="muted">Try another keyword or clear your category filter to browse all products.</p>
      <a href="index.php" class="btn btn-primary">View All Products</a>
    </div>
  <?php else: ?>
    <div class="product-grid">
      <?php foreach ($products as $p): ?>
        <?php $off = discount_percent((float)$p['mrp'], (float)$p['price']); ?>
        <article class="product-card">
          <a href="product.php?id=<?php echo (int)$p['id']; ?>" class="product-thumb">
            <img src="<?php echo e($p['image']); ?>" alt="<?php echo e($p['name']); ?>" loading="lazy">
            <?php if ($off > 0): ?>
              <span class="discount-tag"><?php echo $off; ?>% OFF</span>
            <?php endif; ?>
            <span class="rating-tag">★ <?php echo number_format((float)$p['rating'], 1); ?></span>
          </a>

          <div class="product-body">
            <div class="product-cat"><?php echo e($p['category_name']); ?></div>
            <h3 class="product-title">
              <a href="product.php?id=<?php echo (int)$p['id']; ?>"><?php echo e($p['name']); ?></a>
            </h3>
            <p class="product-desc"><?php echo e(short_text($p['description'], 70)); ?></p>

            <div class="price-row">
              <span class="price"><?php echo format_inr((float)$p['price']); ?></span>
              <?php if ((float)$p['mrp'] > (float)$p['price']): ?>
                <span class="mrp"><?php echo format_inr((float)$p['mrp']); ?></span>
              <?php endif; ?>
            </div>

            <div class="card-actions">
              <form action="cart_action.php" method="POST" class="ajax-cart-form">
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="product_id" value="<?php echo (int)$p['id']; ?>">
                <input type="hidden" name="quantity" value="1">
                <button type="submit" class="btn btn-primary btn-sm btn-block" <?php echo (int)$p['stock'] <= 0 ? 'disabled' : ''; ?>>
                  <?php echo (int)$p['stock'] > 0 ? '+ Add to Cart' : 'Out of Stock'; ?>
                </button>
              </form>
              <a href="product.php?id=<?php echo (int)$p['id']; ?>" class="btn btn-outline btn-sm">Details</a>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
