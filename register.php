<?php
/**
 * User Registration Page
 * Demonstrates input validation, string sanitization, and password_hash().
 */
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

if (is_logged_in()) {
    header('Location: index.php');
    exit;
}

$pageTitle = 'Create Account';
$activePage = 'login';
$errors = [];
$form = ['full_name' => '', 'email' => '', 'phone' => '', 'address' => '', 'city' => '', 'pincode' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form['full_name'] = ucwords(strtolower(trim($_POST['full_name'] ?? '')));
    $form['email'] = strtolower(trim($_POST['email'] ?? ''));
    $form['phone'] = preg_replace('/\D/', '', $_POST['phone'] ?? '');
    $form['address'] = trim($_POST['address'] ?? '');
    $form['city'] = ucwords(strtolower(trim($_POST['city'] ?? '')));
    $form['pincode'] = preg_replace('/\D/', '', $_POST['pincode'] ?? '');
    $password = (string)($_POST['password'] ?? '');
    $confirmPassword = (string)($_POST['confirm_password'] ?? '');

    if (strlen($form['full_name']) < 2) {
        $errors[] = 'Please enter your full name (at least 2 characters).';
    }
    if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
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
    if (strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters long.';
    }
    if ($password !== $confirmPassword) {
        $errors[] = 'Passwords do not match.';
    }

    if (empty($errors)) {
        // Check if email already registered
        $chk = $conn->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $chk->bind_param('s', $form['email']);
        $chk->execute();
        if ($chk->get_result()->num_rows > 0) {
            $errors[] = 'An account with this email already exists.';
        }
        $chk->close();
    }

    if (empty($errors)) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $ins = $conn->prepare(
            'INSERT INTO users (full_name, email, phone, password_hash, address, city, pincode) VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $ins->bind_param('sssssss', $form['full_name'], $form['email'], $form['phone'], $hash, $form['address'], $form['city'], $form['pincode']);

        if ($ins->execute()) {
            $userId = (int)$ins->insert_id;
            $ins->close();

            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id'        => $userId,
                'full_name' => $form['full_name'],
                'email'     => $form['email'],
                'phone'     => $form['phone'],
                'address'   => $form['address'],
                'city'      => $form['city'],
                'pincode'   => $form['pincode'],
            ];

            log_activity("New user registered: {$form['email']}");
            set_flash('success', 'Account created successfully! Welcome to ' . SITE_NAME . '.');
            header('Location: index.php');
            exit;
        } else {
            $ins->close();
            $errors[] = 'Could not create account. Please try again.';
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="auth-wrap">
  <div class="card">
    <h2 style="margin-bottom:6px;">Create Your Account</h2>
    <p class="muted" style="margin-top:0;margin-bottom:20px;">Register to place orders and track your invoices.</p>

    <?php if (!empty($errors)): ?>
      <div class="alert alert-danger" style="display:block;">
        <?php foreach ($errors as $err): ?>
          <div>• <?php echo e($err); ?></div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <form action="register.php" method="POST">
      <div class="form-group">
        <label for="full_name">Full Name</label>
        <input type="text" id="full_name" name="full_name" value="<?php echo e($form['full_name']); ?>" placeholder="e.g. Ananya Verma" required>
      </div>

      <div class="form-group">
        <label for="email">Email Address</label>
        <input type="email" id="email" name="email" value="<?php echo e($form['email']); ?>" placeholder="ananya@example.com" required>
      </div>

      <div class="form-group">
        <label for="phone">Mobile Number (10 digits)</label>
        <input type="tel" id="phone" name="phone" value="<?php echo e($form['phone']); ?>" placeholder="Enter 10-digit mobile number" maxlength="10" required>
      </div>

      <div class="form-group">
        <label for="address">Delivery Address</label>
        <textarea id="address" name="address" rows="2" placeholder="House No., Street, Area, Landmark" required><?php echo e($form['address']); ?></textarea>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label for="city">City</label>
          <input type="text" id="city" name="city" value="<?php echo e($form['city']); ?>" placeholder="e.g. Pune" required>
        </div>
        <div class="form-group">
          <label for="pincode">Pincode (6 digits)</label>
          <input type="text" id="pincode" name="pincode" value="<?php echo e($form['pincode']); ?>" placeholder="e.g. 411001" maxlength="6" required>
        </div>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label for="password">Password</label>
          <input type="password" id="password" name="password" placeholder="Min. 6 characters" minlength="6" required>
        </div>
        <div class="form-group">
          <label for="confirm_password">Confirm Password</label>
          <input type="password" id="confirm_password" name="confirm_password" placeholder="Re-enter password" minlength="6" required>
        </div>
      </div>

      <button type="submit" class="btn btn-primary btn-lg btn-block">Create Account</button>
    </form>

    <p class="muted" style="text-align:center;margin-top:18px;margin-bottom:0;">
      Already have an account? <a href="login.php"><strong>Sign in</strong></a>
    </p>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
