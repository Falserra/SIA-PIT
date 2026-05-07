<?php
// src/config/app.php


define('APP_NAME',    'SRAS');
define('APP_VERSION', '1.0.0');
define('APP_ENV',     getenv('APP_ENV') ?: 'development'); // 'production' in prod

// Base URL — adjust if your app is in a subdirectory
define('BASE_URL', 'http://localhost/SRAS/public');

// Session
define('SESSION_NAME',     'SRAS_SESSION');
define('SESSION_LIFETIME', 60 * 60); // 1 hour in seconds

// Password hashing
define('HASH_ALGO', PASSWORD_BCRYPT);
define('HASH_COST', 12);

// File uploads
define('UPLOAD_DIR',      __DIR__ . '/../../public/uploads/');
define('UPLOAD_MAX_MB',   5);
define('ALLOWED_TYPES',   ['pdf', 'jpg', 'jpeg', 'png']);

// Booking rules
define('MAX_FUTURE_DAYS',          30);
define('MAX_ACTIVE_APPOINTMENTS',  2);
define('BOOKING_CUTOFF_HOURS',     24);
define('CANCELLATION_CUTOFF_HOURS', 4);

// Start session once, here
if (session_status() === PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_set_cookie_params([
        'lifetime' => SESSION_LIFETIME,
        'path'     => '/',
        'secure'   => (APP_ENV === 'production'), // HTTPS only in prod
        'httponly' => true,   // blocks JS access — XSS protection
        'samesite' => 'Lax',
    ]);
    session_start();
}