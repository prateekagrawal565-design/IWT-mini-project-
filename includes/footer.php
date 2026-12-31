    </div><!-- /.container -->
  </main>

  <footer class="site-footer">
    <div class="container">
      <div class="footer-grid">
        <div>
          <h4>📱 <?php echo e(SITE_NAME); ?></h4>
          <p style="margin:0;font-size:0.88rem;line-height:1.6;">
            A responsive Mobile Accessories Shopping Portal built as a basic college mini project using HTML, CSS, JavaScript, PHP, and MySQL.
          </p>
        </div>
        <div>
          <h4>Quick Links</h4>
          <ul>
            <li><a href="index.php">All Accessories</a></li>
            <li><a href="cart.php">Shopping Cart</a></li>
            <li><a href="orders.php">Order History</a></li>
            <li><a href="login.php">Account Login</a></li>
          </ul>
        </div>
        <div>
          <h4>Why Choose Us</h4>
          <ul>
            <li>Prices in Indian Rupees (₹ INR)</li>
            <li>Fast Delivery Across India</li>
            <li>Secure Login &amp; Order History</li>
            <li>Instant Order Receipts</li>
          </ul>
        </div>
      </div>
      <div class="footer-bottom">
        <span>&copy; <?php echo date('Y'); ?> <?php echo e(SITE_NAME); ?> — IWT Mini Project</span>
        <span>Free Delivery on orders above <?php echo format_inr(FREE_SHIPPING_THRESHOLD); ?></span>
      </div>
    </div>
  </footer>

  <script src="assets/js/main.js"></script>
</body>
</html>
