<?php
/**
 * One-Time Automatic Database Initializer (CLI)
 * Used by Docker / Railway on startup to create tables and seed sample products
 * automatically ONLY if the `products` table does not exist yet.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only.\n");
}

$dbUrl = getenv('MYSQL_URL') ?: getenv('DATABASE_URL') ?: '';
$parsed = $dbUrl !== '' ? parse_url($dbUrl) : [];

$host = getenv('MYSQLHOST') ?: getenv('DB_HOST') ?: ($parsed['host'] ?? '');
$port = (int)(getenv('MYSQLPORT') ?: getenv('DB_PORT') ?: ($parsed['port'] ?? 3306));
$user = getenv('MYSQLUSER') ?: getenv('DB_USER') ?: ($parsed['user'] ?? '');
$pass = getenv('MYSQLPASSWORD') !== false ? getenv('MYSQLPASSWORD') : (getenv('DB_PASS') !== false ? getenv('DB_PASS') : ($parsed['pass'] ?? ''));
$name = getenv('MYSQLDATABASE') ?: getenv('DB_NAME') ?: (isset($parsed['path']) ? ltrim($parsed['path'], '/') : '');

if ($host === '' || $user === '' || $name === '') {
    echo "[init_db] MySQL env vars not set yet; skipping auto-init.\n";
    exit(0);
}

mysqli_report(MYSQLI_REPORT_OFF);
$conn = null;
for ($attempt = 1; $attempt <= 10; $attempt++) {
    $conn = @new mysqli($host, $user, $pass, $name, $port);
    if (!$conn->connect_error) {
        break;
    }
    echo "[init_db] Waiting for MySQL ($attempt/10): {$conn->connect_error}\n";
    sleep(2);
}

if (!$conn || $conn->connect_error) {
    echo "[init_db] Could not connect to MySQL; starting Apache anyway.\n";
    exit(0);
}

$conn->set_charset('utf8mb4');

// Skip if schema already exists (safe across restarts & redeploys)
$res = $conn->query("SHOW TABLES LIKE 'products'");
if ($res && $res->num_rows > 0) {
    echo "[init_db] Database already initialized; skipping seed.\n";
    $conn->close();
    exit(0);
}

$sqlFile = __DIR__ . '/setup.sql';
if (!file_exists($sqlFile)) {
    echo "[init_db] setup.sql not found.\n";
    $conn->close();
    exit(0);
}

$sql = file_get_contents($sqlFile);
// Remove CREATE DATABASE / USE statements so it runs directly inside Railway's DB
$sql = preg_replace('/^\s*CREATE\s+DATABASE\b.*?;/ims', '', $sql);
$sql = preg_replace('/^\s*USE\s+`?[^;]+`?\s*;/im', '', $sql);

if ($conn->multi_query($sql)) {
    do {
        if ($result = $conn->store_result()) {
            $result->free();
        }
    } while ($conn->more_results() && $conn->next_result());

    if ($conn->errno) {
        echo "[init_db] Error running setup.sql: {$conn->error}\n";
    } else {
        echo "[init_db] Database tables and sample products initialized successfully!\n";
    }
} else {
    echo "[init_db] multi_query failed: {$conn->error}\n";
}

$conn->close();
