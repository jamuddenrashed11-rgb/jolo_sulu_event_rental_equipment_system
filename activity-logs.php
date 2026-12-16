<?php
require_once __DIR__ . '/../config/config.php';
require_admin();

$q = trim($_GET['q'] ?? '');
$sql = 'SELECT * FROM activity_logs';
$params = [];
if ($q !== '') { $sql .= ' WHERE username LIKE ? OR action LIKE ? OR description LIKE ?'; $like = '%' . $q . '%'; array_push($params, $like, $like, $like); }
$sql .= ' ORDER BY created_at DESC LIMIT 1000';
$st = db()->prepare($sql);
$st->execute($params);
$rows = $st->fetchAll();

$active = 'activity-logs.php';
$pageTitle = 'Activity Logs';
$breadcrumbs = [['label' => 'Activity Logs']];
require __DIR__ . '/../includes/dash-start.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
  <h4 class="fw-bold mb-0"><i class="fas fa-clock-rotate-left me-2 text-warning"></i>Activity Logs</h4>
  <form method="get" class="d-flex gap-2">
    <input name="q" class="form-control form-control-sm" placeholder="Search..." value="<?= e($q) ?>">
    <button class="btn btn-sm btn-outline-secondary">Search</button>
    <button class="btn btn-sm btn-gold" onclick="window.print()"><i class="fas fa-print"></i></button>
  </form>
</div>
<div class="card border-0 shadow-sm">
  <div class="table-responsive">
    <table class="table table-sm align-middle mb-0">
      <thead class="table-light"><tr><th>User</th><th>Action</th><th>Description</th><th>IP</th><th>When</th></tr></thead>
      <tbody>
      <?php if (!$rows): ?><tr><td colspan="5" class="text-center text-muted py-4">No activity found.</td></tr><?php else: foreach ($rows as $a): ?>
        <tr>
          <td>@<?= e($a['username']) ?></td>
          <td><span class="badge bg-secondary"><?= e($a['action']) ?></span></td>
          <td class="small"><?= e($a['description']) ?></td>
          <td class="small text-muted"><?= e($a['ip_address']) ?></td>
          <td class="small text-muted"><?= e(date('M j, Y g:i:s A', strtotime($a['created_at']))) ?></td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require __DIR__ . '/../includes/dash-end.php'; ?>