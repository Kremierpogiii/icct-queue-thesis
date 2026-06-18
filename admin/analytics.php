<?php
require_once __DIR__ . '/../ui.php';
$admin = require_admin();

$c = db();

$days = isset($_GET['days']) ? max(1, min(90, (int)$_GET['days'])) : 30;

// Popular services
$stmt = $c->prepare("SELECT s.name, s.code, s.window_no, COUNT(*) AS cnt
  FROM queue_tickets qt
  JOIN services s ON s.id = qt.service_id
  WHERE qt.created_at >= (NOW() - INTERVAL ? DAY)
  GROUP BY s.id
  ORDER BY cnt DESC");
$stmt->bind_param('i', $days);
$stmt->execute();
$popular = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Avg waiting time (called_at - created_at) in minutes per service
$stmt = $c->prepare("SELECT s.code, s.name,
  AVG(TIMESTAMPDIFF(SECOND, qt.created_at, qt.called_at))/60 AS avg_wait_min
  FROM queue_tickets qt
  JOIN services s ON s.id = qt.service_id
  WHERE qt.called_at IS NOT NULL
    AND qt.created_at >= (NOW() - INTERVAL ? DAY)
  GROUP BY s.id
  ORDER BY s.window_no, s.code");
$stmt->bind_param('i', $days);
$stmt->execute();
$avgWait = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Avg service time (completed_at - served_at) in minutes per service
$stmt = $c->prepare("SELECT s.code, s.name,
  AVG(TIMESTAMPDIFF(SECOND, qt.served_at, qt.completed_at))/60 AS avg_service_min
  FROM queue_tickets qt
  JOIN services s ON s.id = qt.service_id
  WHERE qt.served_at IS NOT NULL AND qt.completed_at IS NOT NULL
    AND qt.completed_at >= (NOW() - INTERVAL ? DAY)
  GROUP BY s.id
  ORDER BY s.window_no, s.code");
$stmt->bind_param('i', $days);
$stmt->execute();
$avgService = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Peak hours histogram (all services)
$stmt = $c->prepare("SELECT HOUR(created_at) AS hr, COUNT(*) AS cnt
  FROM queue_tickets
  WHERE created_at >= (NOW() - INTERVAL ? DAY)
  GROUP BY hr
  ORDER BY hr");
$stmt->bind_param('i', $days);
$stmt->execute();
$peaksRaw = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$peaks = array_fill(0, 24, 0);
foreach ($peaksRaw as $r) {
    $peaks[(int)$r['hr']] = (int)$r['cnt'];
}

$labels = [];
for ($i = 0; $i < 24; $i++) $labels[] = sprintf('%02d:00', $i);

ui_head('Analytics', [
    'extra_head' => '<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>',
]);
ui_admin_nav('analytics');
?>
    <main class="container py-4">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h5 mb-0">Service Analytics</h1>
        <form method="get" class="d-flex gap-2 align-items-center">
          <label class="small text-secondary">Range</label>
          <select class="form-select form-select-sm" name="days" onchange="this.form.submit()">
            <?php foreach ([7,14,30,60,90] as $d): ?>
              <option value="<?= $d ?>" <?= $days===$d ? 'selected' : '' ?>>Last <?= $d ?> days</option>
            <?php endforeach; ?>
          </select>
        </form>
      </div>

      <div class="row g-3">
        <div class="col-lg-6">
          <div class="card shadow-sm h-100">
            <div class="card-body p-4">
              <h2 class="h6">Requests per Service</h2>
              <canvas id="popularChart" height="160"></canvas>
            </div>
          </div>
        </div>
        <div class="col-lg-6">
          <div class="card shadow-sm h-100">
            <div class="card-body p-4">
              <h2 class="h6">Peak Hours (All Services)</h2>
              <canvas id="peaksChart" height="160"></canvas>
            </div>
          </div>
        </div>
      </div>

      <div class="row g-3 mt-0">
        <div class="col-lg-6">
          <div class="card shadow-sm h-100">
            <div class="card-body p-4">
              <h2 class="h6">Average Waiting Time (minutes)</h2>
              <canvas id="waitChart" height="160"></canvas>
            </div>
          </div>
        </div>
        <div class="col-lg-6">
          <div class="card shadow-sm h-100">
            <div class="card-body p-4">
              <h2 class="h6">Average Service Time (minutes)</h2>
              <canvas id="serviceChart" height="160"></canvas>
            </div>
          </div>
        </div>
      </div>

      <div class="card shadow-sm mt-3">
        <div class="card-body p-4">
          <h2 class="h6 mb-3">Raw Summary</h2>
          <div class="table-responsive">
            <table class="table table-sm align-middle">
              <thead>
                <tr>
                  <th>Service</th>
                  <th>Requests</th>
                  <th>Avg Wait (min)</th>
                  <th>Avg Service (min)</th>
                </tr>
              </thead>
              <tbody>
                <?php
                  $waitMap = [];
                  foreach ($avgWait as $r) $waitMap[(string)$r['code']] = (float)$r['avg_wait_min'];
                  $svcMap = [];
                  foreach ($avgService as $r) $svcMap[(string)$r['code']] = (float)$r['avg_service_min'];
                ?>
                <?php foreach ($popular as $p): ?>
                  <tr>
                    <td><?= h((string)$p['code']) ?> — <?= h((string)$p['name']) ?></td>
                    <td><?= (int)$p['cnt'] ?></td>
                    <td><?= isset($waitMap[(string)$p['code']]) ? number_format($waitMap[(string)$p['code']], 1) : '—' ?></td>
                    <td><?= isset($svcMap[(string)$p['code']]) ? number_format($svcMap[(string)$p['code']], 1) : '—' ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </main>

    <script>
      const popularLabels = <?= json_encode(array_map(fn($r) => $r['code'], $popular)) ?>;
      const popularCounts = <?= json_encode(array_map(fn($r) => (int)$r['cnt'], $popular)) ?>;

      const waitLabels = <?= json_encode(array_map(fn($r) => $r['code'], $avgWait)) ?>;
      const waitData = <?= json_encode(array_map(fn($r) => round((float)$r['avg_wait_min'], 2), $avgWait)) ?>;

      const serviceLabels = <?= json_encode(array_map(fn($r) => $r['code'], $avgService)) ?>;
      const serviceData = <?= json_encode(array_map(fn($r) => round((float)$r['avg_service_min'], 2), $avgService)) ?>;

      const peakLabels = <?= json_encode($labels) ?>;
      const peakData = <?= json_encode($peaks) ?>;

      new Chart(document.getElementById('popularChart'), {
        type: 'bar',
        data: { labels: popularLabels, datasets: [{ label: 'Requests', data: popularCounts }]},
        options: { responsive: true, plugins: { legend: { display: false } } }
      });

      new Chart(document.getElementById('peaksChart'), {
        type: 'line',
        data: { labels: peakLabels, datasets: [{ label: 'Requests', data: peakData, tension: 0.2 }]},
        options: { responsive: true, plugins: { legend: { display: false } } }
      });

      new Chart(document.getElementById('waitChart'), {
        type: 'bar',
        data: { labels: waitLabels, datasets: [{ label: 'Avg Wait (min)', data: waitData }]},
        options: { responsive: true, plugins: { legend: { display: false } } }
      });

      new Chart(document.getElementById('serviceChart'), {
        type: 'bar',
        data: { labels: serviceLabels, datasets: [{ label: 'Avg Service (min)', data: serviceData }]},
        options: { responsive: true, plugins: { legend: { display: false } } }
      });
    </script>
<?php ui_foot(); ?>

