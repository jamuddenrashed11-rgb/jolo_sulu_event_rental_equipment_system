<?php
require_once __DIR__ . '/../config/config.php';
require_lessor();
$lid = (int)$_SESSION['lessor_id'];
$st = db()->prepare('SELECT r.*, c.first_name, c.last_name, c.profile_picture, e.name eq_name FROM reviews r JOIN customers c ON c.id=r.customer_id LEFT JOIN equipment e ON e.id=r.equipment_id WHERE r.lessor_id=? ORDER BY r.created_at DESC');
$st->execute([$lid]);
$rows = $st->fetchAll();

$avg = lessor_avg_rating($lid);

$active = 'reviews.php';
$pageTitle = 'Reviews';
$breadcrumbs = [['label' => 'Reviews']];
require __DIR__ . '/../includes/dash-start.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h4 class="fw-bold mb-0"><i class="fas fa-star me-2 text-warning"></i>Reviews</h4>
  <div class="fs-5"><?= stars($avg) ?> <span class="small text-muted">avg rating</span></div>
</div>
<div class="row g-3">
  <?php if (!$rows): ?><div class="col-12"><div class="alert alert-light border">No reviews yet.</div></div><?php else: foreach ($rows as $r): ?>
  <div class="col-md-6">
    <div class="card border-0 shadow-sm h-100">
      <div class="card-body">
        <div class="d-flex align-items-center mb-2">
          <img src="<?= e(image_url($r['profile_picture'], 'customers', url('assets/images/avatar.png')) ) ?>" class="rounded-circle me-2" width="38" height="38" alt="">
          <div>
            <div class="fw-semibold small"><?= e($r['first_name'] . ' ' . $r['last_name']) ?></div>
            <div class="small"><?= stars((float)$r['rating']) ?> <span class="text-muted"><?= e(date('M j, Y', strtotime($r['created_at']))) ?></span></div>
          </div>
        </div>
        <?php if ($r['eq_name']): ?><div class="small text-primary mb-1"><i class="fas fa-box me-1"></i><?= e($r['eq_name']) ?></div><?php endif; ?>
        <p class="small mb-0"><?= e($r['comment']) ?></p>
      </div>
    </div>
  </div>
  <?php endforeach; endif; ?>
</div>
<?php require __DIR__ . '/../includes/dash-end.php'; ?>