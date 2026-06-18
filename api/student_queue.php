<?php
declare(strict_types=1);

require_once __DIR__ . '/../lib.php';

header('Content-Type: application/json; charset=utf-8');

start_session();
if (empty($_SESSION['student_id'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Unauthorized']);
    exit;
}

$studentId = (int)$_SESSION['student_id'];
$c = db();

$stmt = $c->prepare("SELECT qt.ticket_no, qt.status, qt.created_at, qt.booked_for, s.name AS service_name, s.window_no
  FROM queue_tickets qt
  JOIN services s ON s.id = qt.service_id
  WHERE qt.student_id = ? AND qt.status IN ('waiting','called','serving')
  ORDER BY qt.id DESC");
$stmt->bind_param('i', $studentId);
$stmt->execute();
$active = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

echo json_encode([
    'ok' => true,
    'updated_at' => now_ts(),
    'active' => $active,
], JSON_UNESCAPED_SLASHES);
