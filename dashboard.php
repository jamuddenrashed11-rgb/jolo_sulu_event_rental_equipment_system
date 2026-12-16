<?php
require_once __DIR__ . '/../config/config.php';
require_lessor();
$lid = (int)$_SESSION['lessor_id'];

function lessor_stat(string $sql, int $lid) {
    $st = db()->prepare($sql);
    $st->execute([$lid]);
    return $st->fetchColumn();
}

$stats = [
    'products'   => lessor_stat("SELECT COUNT(*) FROM equipment WHERE lessor_id=? AND status='active'", $lid),
    'pending'    => lessor_stat("SELECT COUNT(*) FROM rentals WHERE lessor_id=? AND rental_status='Pending'", $lid),
    'active'     => lessor_stat("SELECT COUNT(*) FROM rentals WHERE lessor_id=? AND rental_status IN ('Approved','Reserved','On Rental')", $lid),
    'revenue'    => lessor_stat("SELECT COALESCE(SUM(paid_amount),0) FROM rentals WHERE lessor_id=? AND payment_status IN ('Verified','Partial','Fully Paid')", $lid),
];

$recentRentals = db()->prepare('SELECT r.*, c.first_name, c.last_name FROM rentals r JOIN customers c ON c.id=r.customer_id WHERE r.lessor_id=? ORDER BY r.created_at DESC LIMIT 5');
$recentRentals->execute([$lid]);
$recentRentals = $recentRentals->fetchAll();

$unreadMsg = db()->prepare("SELECT COUNT(*) FROM messages WHERE receiver_role='lessor' AND receiver_id=(SELECT user_id FROM lessors WHERE id=?) AND is_read=0");
$unreadMsg->execute([$lid]);
$unreadMsg = (int)$unreadMsg->fetchColumn();

$recentReviews = db()->prepare('SELECT r.*, c.first_name, c.last_name, e.name eq_name FROM reviews r JOIN customers c ON c.id=r.customer_id LEFT JOIN equipment e ON e.id=r.equipment_id WHERE r.lessor_id=? ORDER BY r.created_at DESC LIMIT 5');
$recentReviews->execute([$lid]);
$recentReviews = $recentReviews->fetchAll();

$active = 'dashboard.php';
$pageTitle = 'Lessor Dashboard';
$breadcrumbs = [['label' => 'Dashboard']];
require __DIR__ . '/../includes/dash-start.php';
?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-1">
  <h4 class="fw-bold mb-0"><?= e(lessor_shop_name($lid)) ?> Dashboard</h4>
  <?php if ($unreadMsg > 0): ?><a href="<?= url('lessor/messages.php') ?>" class="btn btn-sm btn-outline-warning"><i class="fas fa-envelope me-1"></i><?= $unreadMsg ?> unread message(s)</a><?php endif; ?>
</div>
<p class="text-muted small">Manage your equipment, rentals and payments.</p>

<div class="row g-3 mb-4">
  <?php
  $cards = [
    ['Active Products', $stats['products'], 'fa-boxes-stacked', 'primary'],
    ['Pending Rentals', $stats['pending'], 'fa-hourglass-half', 'warning'],
    ['Active Rentals', $stats['active'], 'fa-calendar-check', 'success'],
    ['Collected Revenue', money($stats['revenue']), 'fa-sack-dollar', 'info'],
  ];
  foreach ($cards as [$label, $val, $icon, $color]): ?>
  <div class="col-6 col-lg-3">
    <div class="card stat-card border-0 shadow-sm h-100">
      <div class="card-body d-flex align-items-center gap-3">
        <div class="stat-icon bg-<?= $color ?>"><i class="fas <?= $icon ?>"></i></div>
        <div><div class="fs-5 fw-bold"><?= $val ?></div><div class="small text-muted"><?= $label ?></div></div>
      </div>
    </div>
  </div>
  <?php endforeach; ?>
</div>

<div class="row g-4">
  <div class="col-lg-7">
    <div class="card border-0 shadow-sm">
      <div class="card-header bg-white fw-semibold d-flex justify-content-between">
        <span>Recent Rentals</span><a class="small" href="<?= url('lessor/rentals.php') ?>">View all</a>
      </div>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light"><tr><th>#</th><th>Customer</th><th>Event</th><th>Dates</th><th>Total</th><th>Status</th></tr></thead>
          <tbody>
          <?php if (!$recentRentals): ?><tr><td colspan="6" class="text-center text-muted py-4">No rentals yet.</td></tr><?php else: foreach ($recentRentals as $r): ?>
            <tr style="cursor:pointer" onclick="location.href='<?= url('lessor/rentals.php?id=' . $r['id']) ?>'">
              <td>#<?= $r['id'] ?></td>
              <td><?= e($r['first_name'] . ' ' . $r['last_name']) ?></td>
              <td><?= e($r['event_name'] ?: '-') ?></td>
              <td class="small"><?= e(date('M j', strtotime($r['rental_date']))) ?> – <?= e(date('M j Y', strtotime($r['return_date']))) ?></td>
              <td class="fw-semibold"><?= money($r['total_amount']) ?></td>
              <td><?= status_badge($r['rental_status']) ?></td>
            </tr>
          <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <div class="col-lg-5">
    <div class="card border-0 shadow-sm mb-4">
      <div class="card-header bg-white fw-semibold">Recent Reviews</div>
      <div class="card-body p-0">
        <?php if (!$recentReviews): ?><div class="text-muted small p-3">No reviews yet.</div><?php else: foreach ($recentReviews as $rv): ?>
          <div class="border-bottom p-3">
            <div class="small fw-semibold"><?= e($rv['first_name'] . ' ' . $rv['last_name']) ?> <span class="text-muted">on <?= e($rv['eq_name'] ?: 'shop') ?></span></div>
            <div class="small"><?= stars((float)$rv['rating']) ?></div>
            <div class="small text-muted"><?= e($rv['comment']) ?></div>
          </div>
        <?php endforeach; endif; ?>
      </div>
    </div>
    <div class="card border-0 shadow-sm">
      <div class="card-header bg-white fw-semibold">Quick Actions</div>
      <div class="card-body d-grid gap-2">
        <a class="btn btn-outline-primary" href="<?= url('lessor/add-product.php') ?>"><i class="fas fa-plus me-2"></i>Add Equipment</a>
        <a class="btn btn-outline-success" href="<?= url('lessor/rentals.php') ?>"><i class="fas fa-receipt me-2"></i>Manage Rentals</a>
        <a class="btn btn-outline-info" href="<?= url('lessor/payments.php') ?>"><i class="fas fa-money-bill-wave me-2"></i>Verify Payments</a>
        <a class="btn btn-outline-warning" href="<?= url('lessor/payment-settings.php') ?>"><i class="fas fa-wallet me-2"></i>Payment Settings</a>
      </div>
    </div>
  </div>
</div>
<?php require __DIR__ . '/../includes/dash-end.php'; ?>