<?php
require_once __DIR__ . '/../lib.php';
$admin = require_admin();

$serviceId = (int)($_GET['service'] ?? $_POST['service_id'] ?? 0);
$service = $serviceId ? get_service_by_id($serviceId) : null;
if (!$service) {
    redirect('/icct-queue-thesis/admin/dashboard.php');
}

$c = db();

start_session();
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = rand_token(16);
}
$csrf = (string)$_SESSION['csrf'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postCsrf = (string)($_POST['csrf'] ?? '');
    if (!hash_equals($csrf, $postCsrf)) {
        redirect('/icct-queue-thesis/admin/queue.php?service=' . $serviceId);
    }

    $action = (string)($_POST['action'] ?? '');
    $ticketId = (int)($_POST['ticket_id'] ?? 0);
    $now = now_ts();

    if ($action === 'call_next') {
        $stmt = $c->prepare("SELECT id FROM queue_tickets
          WHERE service_id=? AND status='waiting'
          ORDER BY COALESCE(booked_for, created_at) ASC, id ASC
          LIMIT 1");
        $stmt->bind_param('i', $serviceId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        if ($row) {
            update_ticket_status($c, (int)$row['id'], 'called', ['called_at' => $now]);
        }
    } elseif ($ticketId > 0) {
        if ($action === 'set_serving') {
            update_ticket_status($c, $ticketId, 'serving', ['served_at' => $now]);
        } elseif ($action === 'complete') {
            update_ticket_status($c, $ticketId, 'completed', ['completed_at' => $now]);
        } elseif ($action === 'cancel') {
            update_ticket_status($c, $ticketId, 'cancelled', ['cancelled_at' => $now]);
        }
    }

    redirect('/icct-queue-thesis/admin/queue.php?service=' . $serviceId);
}

$active = get_queue_active($c, $serviceId);
$waiting = get_queue_waiting($c, $serviceId);
?>
<!doctype html>
<html lang="en">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Manage Queue - <?= h((string)$service['code']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="/icct-queue-thesis/assets/app.css" rel="stylesheet">
  </head>
  <body class="bg-light icct-app">
    <nav class="navbar navbar-expand-lg navbar-dark icct-navbar">
      <div class="container">
        <a class="navbar-brand" href="/icct-queue-thesis/admin/dashboard.php">Admin</a>
        <div class="d-flex gap-2">
          <a class="btn btn-outline-light btn-sm" href="/icct-queue-thesis/display.php">Display</a>
          <a class="btn btn-outline-light btn-sm" href="/icct-queue-thesis/admin/dashboard.php">Back</a>
          <a class="btn btn-light btn-sm" href="/icct-queue-thesis/admin/logout.php">Logout</a>
        </div>
      </div>
    </nav>

    <main class="container py-4">
      <div class="d-flex justify-content-between align-items-start mb-3">
        <div>
          <h1 class="h5 mb-1">Window <?= (int)$service['window_no'] ?> — <?= h((string)$service['name']) ?></h1>
          <div class="text-secondary small">
            Service code: <?= h((string)$service['code']) ?> ·
            <span id="queue-updated-at">Live updates every 3 seconds</span>
          </div>
        </div>
        <form method="post" class="d-flex gap-2">
          <input type="hidden" name="csrf" value="<?= h($csrf) ?>" />
          <input type="hidden" name="service_id" value="<?= (int)$serviceId ?>" />
          <input type="hidden" name="action" value="call_next" />
          <button class="btn btn-primary">Call Next</button>
        </form>
      </div>

      <div class="row g-3">
        <div class="col-lg-5">
          <div class="card shadow-sm">
            <div class="card-body p-4">
              <h2 class="h6 mb-3">Called / Serving</h2>
              <div id="queue-active-panel">
                <?php if (!$active): ?>
                  <div class="text-secondary">No active ticket.</div>
                <?php else: ?>
                  <div class="vstack gap-2">
                    <?php foreach ($active as $t): ?>
                      <div class="border rounded p-3 bg-white" data-ticket-id="<?= (int)$t['id'] ?>">
                        <div class="d-flex justify-content-between align-items-start">
                          <div>
                            <div class="fw-semibold"><?= h((string)$t['ticket_no']) ?></div>
                            <div class="small text-secondary">
                              <?= h((string)($t['fullname'] ?? '')) ?> <?= $t['student_no'] ? '(' . h((string)$t['student_no']) . ')' : '' ?>
                            </div>
                          </div>
                          <span class="badge text-bg-secondary"><?= h((string)$t['status']) ?></span>
                        </div>
                        <div class="mt-2 d-flex gap-2 flex-wrap">
                          <?php if ($t['status'] === 'called'): ?>
                            <form method="post">
                              <input type="hidden" name="csrf" value="<?= h($csrf) ?>" />
                              <input type="hidden" name="service_id" value="<?= (int)$serviceId ?>" />
                              <input type="hidden" name="ticket_id" value="<?= (int)$t['id'] ?>" />
                              <input type="hidden" name="action" value="set_serving" />
                              <button class="btn btn-sm btn-outline-primary">Set Serving</button>
                            </form>
                          <?php endif; ?>
                          <form method="post">
                            <input type="hidden" name="csrf" value="<?= h($csrf) ?>" />
                            <input type="hidden" name="service_id" value="<?= (int)$serviceId ?>" />
                            <input type="hidden" name="ticket_id" value="<?= (int)$t['id'] ?>" />
                            <input type="hidden" name="action" value="complete" />
                            <button class="btn btn-sm btn-success">Complete</button>
                          </form>
                          <form method="post">
                            <input type="hidden" name="csrf" value="<?= h($csrf) ?>" />
                            <input type="hidden" name="service_id" value="<?= (int)$serviceId ?>" />
                            <input type="hidden" name="ticket_id" value="<?= (int)$t['id'] ?>" />
                            <input type="hidden" name="action" value="cancel" />
                            <button class="btn btn-sm btn-outline-danger">Cancel</button>
                          </form>
                          <a class="btn btn-sm btn-outline-secondary" href="/icct-queue-thesis/ticket.php?t=<?= h((string)$t['ticket_no']) ?>">View</a>
                        </div>
                        <div class="small text-secondary mt-2">
                          Called: <?= h((string)($t['called_at'] ?: '—')) ?> · Serving: <?= h((string)($t['served_at'] ?: '—')) ?>
                        </div>
                      </div>
                    <?php endforeach; ?>
                  </div>
                <?php endif; ?>
              </div>
            </div>
          </div>
        </div>

        <div class="col-lg-7">
          <div class="card shadow-sm">
            <div class="card-body p-4">
              <h2 class="h6 mb-3">Waiting List (Top 50)</h2>
              <div id="queue-waiting-panel">
                <?php if (!$waiting): ?>
                  <div class="text-secondary">No waiting tickets.</div>
                <?php else: ?>
                  <div class="table-responsive">
                    <table class="table table-sm align-middle">
                      <thead>
                        <tr>
                          <th>Ticket</th>
                          <th>Student</th>
                          <th>Source</th>
                          <th>Queued</th>
                          <th>Appointment</th>
                          <th></th>
                        </tr>
                      </thead>
                      <tbody id="queue-waiting-body">
                        <?php foreach ($waiting as $w): ?>
                          <tr data-ticket-id="<?= (int)$w['id'] ?>">
                            <td class="fw-semibold"><?= h((string)$w['ticket_no']) ?></td>
                            <td class="small"><?= h((string)($w['fullname'] ?? '')) ?> <?= $w['student_no'] ? '(' . h((string)$w['student_no']) . ')' : '' ?></td>
                            <td><span class="badge text-bg-light"><?= h((string)$w['source']) ?></span></td>
                            <td class="small text-secondary"><?= h((string)$w['created_at']) ?></td>
                            <td class="small text-secondary"><?= h((string)($w['booked_for'] ?: '—')) ?></td>
                            <td class="text-end">
                              <a class="btn btn-sm btn-outline-secondary" href="/icct-queue-thesis/ticket.php?t=<?= h((string)$w['ticket_no']) ?>">View</a>
                            </td>
                          </tr>
                        <?php endforeach; ?>
                      </tbody>
                    </table>
                  </div>
                <?php endif; ?>
              </div>
            </div>
          </div>
        </div>
      </div>
    </main>

    <script>
      const serviceId = <?= (int)$serviceId ?>;
      const csrf = <?= json_encode($csrf) ?>;

      function esc(s) {
        const d = document.createElement('div');
        d.textContent = s ?? '';
        return d.innerHTML;
      }

      function renderActive(active) {
        const panel = document.getElementById('queue-active-panel');
        if (!active.length) {
          panel.innerHTML = '<div class="text-secondary">No active ticket.</div>';
          return;
        }

        panel.innerHTML = '<div class="vstack gap-2">' + active.map((t) => {
          const student = [t.fullname || '', t.student_no ? `(${t.student_no})` : ''].join(' ').trim();
          const servingBtn = t.status === 'called' ? `
            <form method="post">
              <input type="hidden" name="csrf" value="${esc(csrf)}" />
              <input type="hidden" name="service_id" value="${serviceId}" />
              <input type="hidden" name="ticket_id" value="${t.id}" />
              <input type="hidden" name="action" value="set_serving" />
              <button class="btn btn-sm btn-outline-primary">Set Serving</button>
            </form>` : '';

          return `<div class="border rounded p-3 bg-white" data-ticket-id="${t.id}">
            <div class="d-flex justify-content-between align-items-start">
              <div>
                <div class="fw-semibold">${esc(t.ticket_no)}</div>
                <div class="small text-secondary">${esc(student)}</div>
              </div>
              <span class="badge text-bg-secondary">${esc(t.status)}</span>
            </div>
            <div class="mt-2 d-flex gap-2 flex-wrap">
              ${servingBtn}
              <form method="post">
                <input type="hidden" name="csrf" value="${esc(csrf)}" />
                <input type="hidden" name="service_id" value="${serviceId}" />
                <input type="hidden" name="ticket_id" value="${t.id}" />
                <input type="hidden" name="action" value="complete" />
                <button class="btn btn-sm btn-success">Complete</button>
              </form>
              <form method="post">
                <input type="hidden" name="csrf" value="${esc(csrf)}" />
                <input type="hidden" name="service_id" value="${serviceId}" />
                <input type="hidden" name="ticket_id" value="${t.id}" />
                <input type="hidden" name="action" value="cancel" />
                <button class="btn btn-sm btn-outline-danger">Cancel</button>
              </form>
              <a class="btn btn-sm btn-outline-secondary" href="/icct-queue-thesis/ticket.php?t=${encodeURIComponent(t.ticket_no)}">View</a>
            </div>
            <div class="small text-secondary mt-2">
              Called: ${esc(t.called_at || '—')} · Serving: ${esc(t.served_at || '—')}
            </div>
          </div>`;
        }).join('') + '</div>';
      }

      function renderWaiting(waiting) {
        const panel = document.getElementById('queue-waiting-panel');
        if (!waiting.length) {
          panel.innerHTML = '<div class="text-secondary">No waiting tickets.</div>';
          return;
        }

        const rows = waiting.map((w) => {
          const student = [w.fullname || '', w.student_no ? `(${w.student_no})` : ''].join(' ').trim();
          return `<tr data-ticket-id="${w.id}">
            <td class="fw-semibold">${esc(w.ticket_no)}</td>
            <td class="small">${esc(student)}</td>
            <td><span class="badge text-bg-light">${esc(w.source)}</span></td>
            <td class="small text-secondary">${esc(w.created_at)}</td>
            <td class="small text-secondary">${esc(w.booked_for || '—')}</td>
            <td class="text-end">
              <a class="btn btn-sm btn-outline-secondary" href="/icct-queue-thesis/ticket.php?t=${encodeURIComponent(w.ticket_no)}">View</a>
            </td>
          </tr>`;
        }).join('');

        panel.innerHTML = `<div class="table-responsive">
          <table class="table table-sm align-middle">
            <thead>
              <tr>
                <th>Ticket</th>
                <th>Student</th>
                <th>Source</th>
                <th>Queued</th>
                <th>Appointment</th>
                <th></th>
              </tr>
            </thead>
            <tbody id="queue-waiting-body">${rows}</tbody>
          </table>
        </div>`;
      }

      async function refreshQueue() {
        try {
          const r = await fetch('/icct-queue-thesis/api/queue_snapshot.php?service=' + serviceId);
          const data = await r.json();
          if (!data.ok) return;

          renderActive(data.active);
          renderWaiting(data.waiting);

          const stamp = document.getElementById('queue-updated-at');
          if (stamp) stamp.textContent = 'Updated ' + data.updated_at;
        } catch (e) {}
      }

      refreshQueue();
      setInterval(refreshQueue, 3000);
    </script>
  </body>
</html>
