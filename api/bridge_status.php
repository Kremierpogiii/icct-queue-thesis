<?php
declare(strict_types=1);

require_once __DIR__ . '/../lib.php';

header('Content-Type: application/json; charset=utf-8');

$statusFile = __DIR__ . '/../hardware/bridge_status.json';

if (!is_file($statusFile)) {
    echo json_encode([
        'ok' => true,
        'connected' => false,
        'message' => 'Bridge not running. Start START_BRIDGE.bat on the kiosk PC.',
        'updated_at' => null,
    ]);
    exit;
}

$raw = file_get_contents($statusFile);
$data = json_decode($raw, true);
if (!is_array($data)) {
    echo json_encode(['ok' => false, 'error' => 'Invalid status file']);
    exit;
}

echo json_encode(['ok' => true, ...$data], JSON_UNESCAPED_SLASHES);
