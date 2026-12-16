<?php
require_once __DIR__ . '/../config/config.php';
require_lessor();
$lid = (int)$_SESSION['lessor_id'];

$st = db()->prepare('SELECT DISTINCT c.*, u.username,
  (SELECT COUNT(*) FROM rentals r WHERE r.customer_id=c.id AND r.lessor_id=?) rental_count,
  (SELECT COALESCE(SUM(r.paid_amount),0) FROM rentals r WHERE r.customer_id=c.id AND r.lessor_id=?) total_spent
  FROM rentals r JOIN customers c ON c.id=r.customer_id JOIN users u ON u.id=c.user_id
  WHERE r.lessor_id=? ORDER BY total_spent DESC');
$st->execute([$lid, $lid, $lid]);
$rows = $st->fetchAll();

$active = 'customers.php';
$pageTitle = 'Customers';
$breadcrumbs = [['label' => 'Customers']];
require __DIR__ . '/../includes/dash-start.php';
?>
<h4 class="fw-bold mb-3"><i class="fas fa-users me-2 text-warning"></i>My Customers</h4>
<div class="card border-0 shadow-sm">
  <div class="table-responsive">
    <table class="table align-middle mb-0">
      <thead class="table-light"><tr><th>Customer</th><th>Contact</th><th>Location</th><th>Rentals</th><th>Total Spent</th></tr></thead>
      <tbody>
      <?php if (!$rows): ?><tr><td colspan="5" class="text-center text-muted py-4">No customers yet.</td></tr><?php else: foreach ($rows as $c): ?>
        <tr>
          <td>
            <div class="d-flex align-items-center gap-2">
              <img src="<?= e(image_url($c['profile_picture'], 'customers', url('assets/images/avatar.png')) ) ?>" class="rounded-circle" width="36" height="36" alt="">
              <div><div class="fw-semibold"><?= e($c['first_name'] . ' ' . $c['last_name']) ?></div><div class="small text-muted">@<?= e($c['username']) ?></div></div>
            </div>
          </td>
          <td class="small"><?= e($c['phone'] ?? '-') ?><div class="text-muted"><?= e($c['email'] ?? '-') ?></div></td>
          <td class="small"><?= e(trim(($c['barangay'] ?? '') . ', ' . ($c['municipality'] ?? '') . ', ' . ($c['province'] ?? ''), ' ,')) ?></td>
          <td><?= (int)$c['rental_count'] ?></td>
          <td class="fw-semibold"><?= money($c['total_spent']) ?></td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require __DIR__ . '/../includes/dash-end.php'; ?>