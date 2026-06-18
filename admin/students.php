<?php
require_once __DIR__ . '/../ui.php';
$admin = require_admin();

$c = db();
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $studentId = (int)($_POST['student_id'] ?? 0);
    $rfidUid = strtoupper(trim((string)($_POST['rfid_uid'] ?? '')));

    if ($studentId <= 0) {
        $error = 'Invalid student.';
    } else {
        try {
            if ($rfidUid === '') {
                $stmt = $c->prepare('UPDATE students SET rfid_uid = NULL WHERE id = ?');
                $stmt->bind_param('i', $studentId);
            } else {
                $stmt = $c->prepare('UPDATE students SET rfid_uid = ? WHERE id = ?');
                $stmt->bind_param('si', $rfidUid, $studentId);
            }
            $stmt->execute();
            $message = $rfidUid === '' ? 'RFID cleared.' : 'RFID UID linked to student.';
        } catch (mysqli_sql_exception $e) {
            if (str_contains($e->getMessage(), 'Duplicate')) {
                $error = 'That RFID UID is already assigned to another student.';
            } else {
                $error = 'Update failed.';
            }
        }
    }
}

$students = $c->query('SELECT id, student_no, fullname, mobile, rfid_uid, created_at FROM students ORDER BY id DESC LIMIT 200')->fetch_all(MYSQLI_ASSOC);

ui_head('Students & RFID');
ui_admin_nav('students');
?>
    <main class="container py-4">
      <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <div>
          <h1 class="h5 mb-1">Students & RFID Cards</h1>
          <div class="small text-secondary">Link a card UID so kiosk taps show the real student name on queue tickets.</div>
        </div>
        <a class="btn btn-sm btn-outline-primary" href="/icct-queue-thesis/kiosk.php" target="_blank">Kiosk Page</a>
      </div>

      <?php if ($message): ?>
        <div class="alert alert-success"><?= h($message) ?></div>
      <?php elseif ($error): ?>
        <div class="alert alert-danger"><?= h($error) ?></div>
      <?php endif; ?>

      <div class="card icct-panel">
        <div class="card-body p-4">
          <div class="table-responsive">
            <table class="table table-sm align-middle">
              <thead>
                <tr>
                  <th>Student No</th>
                  <th>Name</th>
                  <th>Mobile</th>
                  <th>RFID UID</th>
                  <th></th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($students as $s): ?>
                  <tr>
                    <td class="fw-semibold"><?= h((string)$s['student_no']) ?></td>
                    <td><?= h((string)$s['fullname']) ?></td>
                    <td class="small"><?= h((string)$s['mobile']) ?></td>
                    <td>
                      <form method="post" class="d-flex gap-2">
                        <input type="hidden" name="student_id" value="<?= (int)$s['id'] ?>" />
                        <input class="form-control form-control-sm" name="rfid_uid" value="<?= h((string)($s['rfid_uid'] ?? '')) ?>" placeholder="e.g. A1B2C3D4" />
                        <button class="btn btn-sm btn-primary">Save</button>
                      </form>
                    </td>
                    <td class="small text-secondary"><?= h((string)$s['created_at']) ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <p class="small text-secondary mb-0 mt-3">
            Tip: Scan a card once at the kiosk — walk-in students get UID <code>RFID-...</code>.
            Copy the UID from the bridge log or kiosk page, then paste it here for registered students.
          </p>
        </div>
      </div>
    </main>
<?php ui_foot(); ?>
