<?php
require_once __DIR__ . '/../config/config.php';
require_lessor();
$lid = (int)$_SESSION['lessor_id'];

$year = (int)($_GET['year'] ?? date('Y'));

$st = db()->prepare("SELECT COUNT(*) total, SUM(CASE WHEN rental_status='Completed' THEN 1 ELSE 0 END) completed,
  SUM(CASE WHEN rental_status='Pending' THEN 1 ELSE 0 END) pending,
  SUM(CASE WHEN rental_status IN ('Approved','Reserved','On Rental') THEN 1 ELSE 0 END) active
  FROM rentals WHERE lessor_id=?");
$st->execute([$lid]);
$sum = $st->fetch();

$rev = db()->prepare("SELECT COALESCE(SUM(paid_amount),0) rev, COALESCE(SUM(total_amount),0) billed FROM rentals WHERE lessor_id=? AND payment_status IN ('Verified','Partial','Fully Paid')");
$rev->execute([$lid]);
$rev = $rev->fetch();

$monthly = db()->prepare("SELECT DATE_FORMAT(created_at,'%Y-%m') ym, COUNT(*) cnt, COALESCE(SUM(paid_amount),0) rev FROM rentals WHERE lessor_id=? AND YEAR(created_at)=? GROUP BY ym ORDER BY ym");
$monthly->execute([$lid, $year]);
$monthly = $monthly->fetchAll();

$popular = db()->prepare("SELECT ri.equipment_name, SUM(ri.quantity) qty, SUM(ri.subtotal) earned FROM rental_items ri JOIN rentals r ON r.id=ri.rental_id WHERE r.lessor_id=? GROUP BY ri.equipment_name ORDER BY qty DESC LIMIT 10");
$popular->execute([$lid]);
$popular = $popular->fetchAll();

$paySum = db()->prepare("SELECT payment_method, COUNT(*) cnt, COALESCE(SUM(amount),0) amt, COALESCE(SUM(CASE WHEN verification_status='Verified' THEN amount ELSE 0 END),0) verified FROM payments WHERE lessor_id=? GROUP BY payment_method");
$paySum->execute([$lid]);
$paySum = $paySum->fetchAll();

$active = 'reports.php';
$pageTitle = 'Reports';
$breadcrumbs = [['label' => 'Reports']];
require __DIR__ . '/../includes/dash-start.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
  <h4 class="fw-bold mb-0"><i class="fas fa-chart-column me-2 text-warning"></i>Lessor Reports</h4>
  <div class="d-flex gap-2">
    <form method="get" class="d-flex gap-2">
      <select name="year" class="form-select form-select-sm" style="width:auto">
        <?php for ($y = date('Y'); $y >= 2020; $y--): ?><option value="<?= $y ?>" <?= $year === $y ? 'selected' : '' ?>><?= $y ?></option><?php endfor; ?>
      </select>
      <button class="btn btn-sm btn-outline-secondary">Filter</button>
    </form>
    <button class="btn btn-sm btn-gold" onclick="window.print()"><i class="fas fa-print me-1"></i>Print</button>
  </div>
</div>

<div class="row g-3 mb-4">
  <?php
  $cards = [
    ['Total Rentals', $sum['total'], 'fa-receipt', 'primary'],
    ['Completed', $sum['completed'], 'fa-check-circle', 'success'],
    ['Pending', $sum['pending'], 'fa-hourglass-half', 'warning'],
    ['Active', $sum['active'], 'fa-calendar-check', 'info'],
    ['Revenue Collected', money($rev['rev']), 'fa-sack-dollar', 'success'],
    ['Total Billed', money($rev['billed']), 'fa-file-invoice-dollar', 'primary'],
  ];
  foreach ($cards as [$label, $val, $icon, $color]): ?>
  <div class="col-6 col-lg-2">
    <div class="card stat-card border-0 shadow-sm h-100"><div class="card-body">
      <div class="stat-icon bg-<?= $color ?> mb-2"><i class="fas <?= $icon ?>"></i></div>
      <div class="fs-6 fw-bold"><?= $val ?></div><div class="small text-muted"><?= $label ?></div>
    </div></div>
  </div>
  <?php endforeach; ?>
</div>

<div class="card border-0 shadow-sm mb-4">
  <div class="card-header bg-white fw-semibold">Monthly Revenue (<?= $year ?>)</div>
  <div class="table-responsive">
    <table class="table mb-0 align-middle">
      <thead class="table-light"><tr><th>Month</th><th class="text-end">Rentals</th><th class="text-end">Revenue</th></tr></thead>
      <tbody>
      <?php if (!$monthly): ?><tr><td colspan="3" class="text-center text-muted py-3">No data for <?= $year ?>.</td></tr><?php else: foreach ($monthly as $m): ?>
        <tr><td><?= e(date('F Y', strtotime($m['ym'] . '-01'))) ?></td><td class="text-end"><?= (int)$m['cnt'] ?></td><td class="text-end fw-semibold"><?= money($m['rev']) ?></td></tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="row g-4">
  <div class="col-lg-6">
    <div class="card border-0 shadow-sm">
      <div class="card-header bg-white fw-semibold">Popular Products</div>
      <div class="table-responsive"><table class="table mb-0 align-middle">
        <thead class="table-light"><tr><th>Product</th><th class="text-end">Units Rented</th><th class="text-end">Earned</th></tr></thead>
        <tbody>
        <?php if (!$popular): ?><tr><td colspan="3" class="text-center text-muted py-3">No data yet.</td></tr><?php else: foreach ($popular as $pp): ?>
          <tr><td><?= e($pp['equipment_name']) ?></td><td class="text-end"><?= (int)$pp['qty'] ?></td><td class="text-end fw-semibold"><?= money($pp['earned']) ?></td></tr>
        <?php endforeach; endif; ?>
        </tbody>
      </table></div>
    </div>
  </div>
  <div class="col-lg-6">
    <div class="card border-0 shadow-sm">
      <div class="card-header bg-white fw-semibold">Payment Summary</div>
      <div class="table-responsive"><table class="table mb-0 align-middle">
        <thead class="table-light"><tr><th>Method</th><th class="text-end">Payments</th><th class="text-end">Amount</th><th class="text-end">Verified</th></tr></thead>
        <tbody>
        <?php if (!$paySum): ?><tr><td colspan="4" class="text-center text-muted py-3">No data yet.</td></tr><?php else: foreach ($paySum as $ps): ?>
          <tr><td><?= e($ps['payment_method']) ?></td><td class="text-end"><?= (int)$ps['cnt'] ?></td><td class="text-end"><?= money($ps['amt']) ?></td><td class="text-end fw-semibold text-success"><?= money($ps['verified']) ?></td></tr>
        <?php endforeach; endif; ?>
        </tbody>
      </table></div>
    </div>
  </div>
</div>
<?php require __DIR__ . '/../includes/dash-end.php'; ?>