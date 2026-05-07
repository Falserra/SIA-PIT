<?php
require_once __DIR__ . '/../src/config/app.php';
require_once __DIR__ . '/../src/middleware/auth.php';


if (!empty($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . '/dashboard.php');
} else {
    header('Location: ' . BASE_URL . '/login.php');
}
exit;