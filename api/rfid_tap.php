<?php
declare(strict_types=1);

require_once __DIR__ . '/../lib.php';

header('Content-Type: application/json; charset=utf-8');

function json_out(int $code, array $data): never {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_SLASHES);
    exit;
}

function get_body_json(): array {
    $raw = file_get_contents('php://input');
    if (!$raw) return [];
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(405, ['ok' => false, 'error' => 'POST only']);
}

$payload = array_merge($_POST, get_body_json());
$uid = trim((string)($payload['uid'] ?? ''));
$serviceCode = strtoupper(trim((string)($payload['service_code'] ?? 'REG')));

if ($uid === '') {
    json_out(400, ['ok' => false, 'error' => 'Missing uid']);
}

$c = db();

// Resolve service
$stmt = $c->prepare('SELECT id, code, name, window_no FROM services WHERE code = ? AND is_active=1 LIMIT 1');
$stmt->bind_param('s', $serviceCode);
$stmt->execute();
$svc = $stmt->get_result()->fetch_assoc();
if (!$svc) {
    json_out(400, ['ok' => false, 'error' => 'Invalid service_code']);
}

// Find or create student by RFID UID
$stmt = $c->prepare('SELECT id, student_no, fullname, mobile FROM students WHERE rfid_uid = ? LIMIT 1');
$stmt->bind_param('s', $uid);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();

if (!$student) {
    $studentNo = 'RFID-' . preg_replace('/[^A-Za-z0-9]/', '', $uid);
    $fullname = 'Walk-in Student';
    $mobile = '';
    $password = rand_token(8);
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $createdAt = now_ts();

    // ensure student_no unique (append random if needed)
    try {
        $ins = $c->prepare('INSERT INTO students (student_no, fullname, mobile, rfid_uid, password_hash, created_at) VALUES (?,?,?,?,?,?)');
        $ins->bind_param('ssssss', $studentNo, $fullname, $mobile, $uid, $hash, $createdAt);
        $ins->execute();
        $studentId = (int)$ins->insert_id;
    } catch (mysqli_sql_exception) {
        $studentNo .= '-' . substr(rand_token(3), 0, 6);
        $ins = $c->prepare('INSERT INTO students (student_no, fullname, mobile, rfid_uid, password_hash, created_at) VALUES (?,?,?,?,?,?)');
        $ins->bind_param('ssssss', $studentNo, $fullname, $mobile, $uid, $hash, $createdAt);
        $ins->execute();
        $studentId = (int)$ins->insert_id;
    }

    $student = [
        'id' => $studentId,
        'student_no' => $studentNo,
        'fullname' => $fullname,
        'mobile' => $mobile,
    ];
}

$created = create_ticket((int)$svc['id'], (int)$student['id'], 'rfid', null);

$mobile = trim((string)($student['mobile'] ?? ''));
if ($mobile !== '') {
    $msg = 'ICCT Queue Ticket: ' . $created['ticket_no'] . ' | ' . (string)$created['service']['code'] . ' | Window ' . (string)$created['service']['window_no'];
    sms_send_simulated((int)$student['id'], $mobile, $msg);
}

global $BASE_URL;
$ticketUrl = $BASE_URL . '/ticket.php?token=' . urlencode($created['token']);

json_out(200, [
    'ok' => true,
    'uid' => $uid,
    'student' => [
        'id' => (int)$student['id'],
        'student_no' => (string)$student['student_no'],
        'fullname' => (string)$student['fullname'],
    ],
    'service' => [
        'id' => (int)$svc['id'],
        'code' => (string)$svc['code'],
        'window_no' => (int)$svc['window_no'],
    ],
    'ticket' => [
        'ticket_no' => (string)$created['ticket_no'],
        'token' => (string)$created['token'],
        'url' => $ticketUrl,
    ],
]);

