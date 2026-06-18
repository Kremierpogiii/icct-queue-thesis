<?php
require_once __DIR__ . '/../ui.php';
$admin = require_admin();

$stats = ui_public_stats();
$services = ui_active_services();
$waitingMap = ui_waiting_per_service();

ui_head('Admin Dashboard');
ui_admin_nav('dashboard');
?>
    <main class="container py-4">
      <?php ui_stat_cards($stats); ?>

      <div class="card icct-panel">
        <div class="card-body p-4">
          <div class="icct-panel-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
              <h1 class="h6 mb-1">Live Queue per Window</h1>
              <div class="small text-secondary">Logged in as <?= h($admin['username']) ?></div>
            </div>
            <a class="btn btn-sm btn-primary" href="/icct-queue-thesis/display.php">Open Display</a>
          </div>
          <div class="row g-3">
            <?php foreach ($services as $svc): ?>
              <div class="col-md-4">
                <div class="icct-window-card <?= h(ui_window_class((int)$svc['window_no'])) ?> h-100">
                  <div class="d-flex justify-content-between align-items-start gap-2">
                    <div class="d-flex gap-3 align-items-start">
                      <span class="icct-window-badge <?= h(ui_window_class((int)$svc['window_no'])) ?>">W<?= (int)$svc['window_no'] ?></span>
                      <div>
                        <div class="fw-bold">Window <?= (int)$svc['window_no'] ?></div>
                        <div class="text-secondary small"><?= h((string)$svc['name']) ?></div>
                      </div>
                    </div>
                    <span class="badge text-bg-primary icct-code-badge"><?= h((string)$svc['code']) ?></span>
                  </div>
                  <div class="mt-3">
                    <span class="icct-waiting-pill">
                      <span class="text-secondary">Waiting</span>
                      <strong><?= $waitingMap[(int)$svc['id']] ?? 0 ?></strong>
                    </span>
                  </div>
                  <div class="mt-3 d-flex gap-2 flex-wrap">
                    <a class="btn btn-sm btn-primary" href="/icct-queue-thesis/admin/queue.php?service=<?= (int)$svc['id'] ?>">Manage queue</a>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </main>
<?php ui_foot(); ?>
