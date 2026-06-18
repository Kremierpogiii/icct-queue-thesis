<?php
declare(strict_types=1);

require_once __DIR__ . '/../lib.php';

header('Content-Type: application/json; charset=utf-8');

$serviceId = (int)($_GET['service'] ?? 0);
if ($serviceId <= 0) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Missing service id']);
    exit;
}

$service = get_service_by_id($serviceId);
if (!$service) {
    http_response_code(404);
    echo json_encode(['ok' => false, 'error' => 'Invalid service']);
    exit;
}

$c = db();

echo json_encode([
    'ok' => true,
    'service_id' => $serviceId,
    'updated_at' => now_ts(),
    'active' => get_queue_active($c, $serviceId),
    'waiting' => get_queue_waiting($c, $serviceId),
], JSON_UNESCAPED_SLASHES);
