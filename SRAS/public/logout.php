<?php
require_once __DIR__ . '/../src/config/app.php';
require_once __DIR__ . '/../src/config/database.php';
require_once __DIR__ . '/../src/middleware/auth.php';

Auth::logout();

$_SESSION['flash'] = ['type' => 'info', 'message' => 'You have been logged out.'];
header('Location: /SRAS/public/login.php');
exit;