<?php
declare(strict_types=1);

require_once __DIR__ . '/../lib.php';

header('Content-Type: application/json; charset=utf-8');

$c = db();
$services = $c->query('SELECT id, code, name, window_no FROM services WHERE is_active=1 ORDER BY window_no, name')->fetch_all(MYSQLI_ASSOC);
$minutes = display_serving_minutes();
$windows = [];

foreach ($services as $svc) {
    $serviceId = (int)$svc['id'];
    process_display_auto_advance($c, $serviceId);

    $now = get_display_serving($c, $serviceId);
    $next = get_display_next_waiting($c, $serviceId);

    $secondsRemaining = null;
    if ($now && !empty($now['display_until'])) {
        $until = new DateTimeImmutable((string)$now['display_until'], new DateTimeZone('Asia/Manila'));
        $diff = $until->getTimestamp() - (new DateTimeImmutable('now', new DateTimeZone('Asia/Manila')))->getTimestamp();
        $secondsRemaining = max(0, $diff);
    }

    $windows[] = [
        'service_id' => $serviceId,
        'window_no' => (int)$svc['window_no'],
        'code' => (string)$svc['code'],
        'name' => (string)$svc['name'],
        'now_serving' => $now ? (string)$now['ticket_no'] : null,
        'display_until' => $now ? (string)$now['display_until'] : null,
        'seconds_remaining' => $secondsRemaining,
        'next' => $next,
    ];
}

echo json_encode([
    'ok' => true,
    'updated_at' => now_ts(),
    'display_minutes' => $minutes,
    'windows' => $windows,
], JSON_UNESCAPED_SLASHES);
