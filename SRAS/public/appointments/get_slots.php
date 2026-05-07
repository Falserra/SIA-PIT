<?php
// public/appointments/get_slots.php
// Returns booked time slots for a given date + department as JSON

require_once __DIR__ . '/../../src/config/app.php';
require_once __DIR__ . '/../../src/config/database.php';
require_once __DIR__ . '/../../src/middleware/auth.php';

// Must be logged in
if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode([]);
    exit;
}

header('Content-Type: application/json');

$date    = $_GET['date']    ?? '';
$dept_id = (int)($_GET['dept_id'] ?? 0);

if (!$date || !$dept_id) {
    echo json_encode([]);
    exit;
}

// Validate date format
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    echo json_encode([]);
    exit;
}

$db   = Database::getInstance();
$stmt = $db->prepare("
    SELECT TIME_FORMAT(start_time, '%H:%i') AS slot
    FROM   appointments
    WHERE  department_id = ?
      AND  appointment_date = ?
      AND  status NOT IN ('cancelled', 'no_show')
      AND  deleted_at IS NULL
");
$stmt->execute([$dept_id, $date]);
$booked = $stmt->fetchAll(PDO::FETCH_COLUMN);

echo json_encode($booked);
