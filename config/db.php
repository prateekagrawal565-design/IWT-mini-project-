<?php
/**
 * Database Connection & Global Configuration
 * Works out-of-the-box on both local XAMPP and Railway (via environment variables).
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Application constants
define('SITE_NAME', 'MobiGear');
define('SITE_TAGLINE', 'Mobile Accessories Store');
define('CURRENCY_SYMBOL', '₹');
define('FREE_SHIPPING_THRESHOLD', 999);
define('SHIPPING_FEE', 79);
define('GST_RATE', 0.18); // 18% GST

// Storage directories
define('STORAGE_DIR', __DIR__ . '/../storage');
define('INVOICE_DIR', STORAGE_DIR . '/invoices');
define('ACTIVITY_LOG_FILE', STORAGE_DIR . '/activity_log.txt');

// Read database credentials from Railway / environment variables,
// falling back to default local XAMPP settings.
$dbUrl = getenv('MYSQL_URL') ?: getenv('DATABASE_URL') ?: '';
$parsed = $dbUrl !== '' ? parse_url($dbUrl) : [];

define('DB_HOST', getenv('MYSQLHOST') ?: getenv('DB_HOST') ?: ($parsed['host'] ?? 'localhost'));
define('DB_PORT', (int)(getenv('MYSQLPORT') ?: getenv('DB_PORT') ?: ($parsed['port'] ?? 3306)));
define('DB_USER', getenv('MYSQLUSER') ?: getenv('DB_USER') ?: ($parsed['user'] ?? 'root'));
define('DB_PASS', getenv('MYSQLPASSWORD') !== false ? getenv('MYSQLPASSWORD') : (getenv('DB_PASS') !== false ? getenv('DB_PASS') : ($parsed['pass'] ?? '')));
define('DB_NAME', getenv('MYSQLDATABASE') ?: getenv('DB_NAME') ?: (isset($parsed['path']) ? ltrim($parsed['path'], '/') : 'mobigear_db'));

// Connect using MySQLi (object-oriented, easy to read)
mysqli_report(MYSQLI_REPORT_OFF);
$conn = @new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);

if ($conn->connect_error) {
    $dbError = htmlspecialchars($conn->connect_error, ENT_QUOTES, 'UTF-8');
    die(
        '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8">'
        . '<meta name="viewport" content="width=device-width,initial-scale=1.0">'
        . '<title>Database Setup Required - MobiGear</title>'
        . '<style>body{font-family:Segoe UI,Arial,sans-serif;background:#f4f6f9;color:#1e293b;padding:40px 20px;}'
        . '.box{max-width:620px;margin:40px auto;background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:30px;box-shadow:0 8px 24px rgba(15,23,42,.06);}'
        . 'h1{margin-top:0;color:#dc2626;font-size:22px;}code{background:#f1f5f9;padding:2px 6px;border-radius:5px;}</style>'
        . '</head><body><div class="box">'
        . '<h1>Database Connection Failed</h1>'
        . '<p>Could not connect to MySQL database <code>' . htmlspecialchars(DB_NAME, ENT_QUOTES, 'UTF-8') . '</code>.</p>'
        . '<p><strong>Error:</strong> ' . $dbError . '</p>'
        . '<ol>'
        . '<li><strong>On Railway:</strong> Add a MySQL service and set <code>MYSQLHOST</code>, <code>MYSQLPORT</code>, <code>MYSQLUSER</code>, <code>MYSQLPASSWORD</code>, and <code>MYSQLDATABASE</code> variables on this web service.</li>'
        . '<li><strong>On XAMPP:</strong> Start Apache &amp; MySQL, then import <code>database/setup.sql</code> in <code>http://localhost/phpmyadmin</code>.</li>'
        . '</ol>'
        . '</div></body></html>'
    );
}

$conn->set_charset('utf8mb4');
