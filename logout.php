<?php
/**
 * Logout Handler
 */
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

if (is_logged_in()) {
    $email = $_SESSION['user']['email'];
    log_activity("User logged out: $email");
}

unset($_SESSION['user']);
set_flash('info', 'You have been logged out safely.');
header('Location: index.php');
exit;
