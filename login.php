<?php
/**
 * User Login Page
 * Uses password_verify() and PHP sessions.
 */
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

// Ensure the demo customer & sample order exist in MySQL
ensure_demo_user($conn);

if (is_logged_in()) {
    header('Location: index.php');
    exit;
}

$pageTitle = 'Login';
$activePage = 'login';
$error = '';
$emailValue = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $emailValue = strtolower(trim($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if ($emailValue === '' || $password === '') {
        $error = 'Please enter both your email address and password.';
    } else {
        $stmt = $conn->prepare('SELECT id, full_name, email, phone, password_hash, address, city, pincode FROM users WHERE email = ? LIMIT 1');
        $stmt->bind_param('s', $emailValue);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($user && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);
            unset($user['password_hash']);
            $_SESSION['user'] = $user;

            log_activity("User logged in: {$user['email']}");
            set_flash('success', 'Welcome back, ' . explode(' ', $user['full_name'])[0] . '!');

            // Send to checkout if user already has items in cart
            if (get_cart_count() > 0 && isset($_GET['next']) && $_GET['next'] === 'checkout') {
                header('Location: checkout.php');
            } else {
                header('Location: index.php');
            }
            exit;
        } else {
            $error = 'Invalid email or password. Please try again.';
            log_activity("Failed login attempt for email: $emailValue");
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="auth-wrap">
  <div class="card">
    <h2 style="margin-bottom:6px;">Welcome Back</h2>
    <p class="muted" style="margin-top:0;margin-bottom:20px;">Sign in to checkout faster and view your order history.</p>

    <?php if ($error !== ''): ?>
      <div class="alert alert-danger"><?php echo e($error); ?></div>
    <?php endif; ?>

    <form action="login.php<?php echo isset($_GET['next']) ? '?next=' . urlencode($_GET['next']) : ''; ?>" method="POST">
      <div class="form-group">
        <label for="email">Email Address</label>
        <input type="email" id="email" name="email" value="<?php echo e($emailValue); ?>" placeholder="you@example.com" required autofocus>
      </div>

      <div class="form-group">
        <label for="password">Password</label>
        <input type="password" id="password" name="password" placeholder="Enter your password" required>
      </div>

      <button type="submit" class="btn btn-primary btn-lg btn-block">Sign In</button>
    </form>

    <div class="demo-credentials">
      <strong>Demo Customer Account (for quick testing):</strong><br>
      Email: <code>prateek@example.com</code><br>
      Password: <code>Demo@123</code><br>
      <button type="button" id="fillDemoBtn" class="btn btn-outline btn-sm" style="margin-top:8px;">Auto-Fill Demo Credentials</button>
    </div>

    <p class="muted" style="text-align:center;margin-top:18px;margin-bottom:0;">
      New to <?php echo e(SITE_NAME); ?>? <a href="register.php"><strong>Create an account</strong></a>
    </p>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
