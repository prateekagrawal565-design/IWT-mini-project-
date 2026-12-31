<?php
/**
 * Common Header & Responsive Navbar
 */
$pageTitle = isset($pageTitle) ? $pageTitle . ' | ' . SITE_NAME : SITE_NAME . ' - ' . SITE_TAGLINE;
$activePage = $activePage ?? '';
$searchQuery = isset($_GET['q']) ? trim($_GET['q']) : '';
$cartCount = get_cart_count();
$user = current_user();
$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo e($pageTitle); ?></title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
  <header class="site-header">
    <div class="container nav-wrap">
      <a href="index.php" class="brand" aria-label="<?php echo e(SITE_NAME); ?> Home">
        <span class="brand-mark">📱</span>
        <span>
          <?php echo e(SITE_NAME); ?>
          <small><?php echo e(SITE_TAGLINE); ?></small>
        </span>
      </a>

      <form action="index.php" method="GET" class="nav-search" role="search">
        <?php if (!empty($_GET['category'])): ?>
          <input type="hidden" name="category" value="<?php echo e($_GET['category']); ?>">
        <?php endif; ?>
        <input
          type="search"
          name="q"
          value="<?php echo e($searchQuery); ?>"
          placeholder="Search cases, chargers, earbuds..."
          aria-label="Search accessories"
        >
        <button type="submit" title="Search" aria-label="Search">🔍</button>
      </form>

      <button type="button" id="mobileMenuToggle" class="mobile-toggle" aria-label="Toggle navigation" aria-expanded="false">☰</button>

      <nav class="nav-links" id="navLinks" aria-label="Main navigation">
        <a href="index.php" class="nav-link <?php echo $activePage === 'home' ? 'active' : ''; ?>">Shop</a>
        <a href="orders.php" class="nav-link <?php echo $activePage === 'orders' ? 'active' : ''; ?>">Orders</a>
        <?php if ($user): ?>
          <span class="nav-link muted" title="Signed in as <?php echo e($user['email']); ?>">
            Hi, <?php echo e(explode(' ', $user['full_name'])[0]); ?>
          </span>
          <a href="logout.php" class="nav-link">Logout</a>
        <?php else: ?>
          <a href="login.php" class="nav-link <?php echo $activePage === 'login' ? 'active' : ''; ?>">Login</a>
        <?php endif; ?>
        <a href="cart.php" class="cart-btn" aria-label="Shopping Cart">
          🛒 Cart
          <span class="cart-badge" id="cartBadge"><?php echo $cartCount; ?></span>
        </a>
      </nav>
    </div>
  </header>

  <main>
    <div class="container">
      <?php if ($flash): ?>
        <div class="alert alert-<?php echo e($flash['type']); ?>" role="alert">
          <span><?php echo e($flash['message']); ?></span>
          <button type="button" class="btn btn-sm btn-outline" data-dismiss-alert aria-label="Close message">✕</button>
        </div>
      <?php endif; ?>
