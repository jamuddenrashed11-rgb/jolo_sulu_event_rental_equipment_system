<?php
require_once __DIR__ . '/../config/config.php';
require_lessor();
$lid = (int)$_SESSION['lessor_id'];

$st = db()->prepare('SELECT l.*, u.email, u.username FROM lessors l JOIN users u ON u.id=l.user_id WHERE l.id=?');
$st->execute([$lid]);
$shop = $st->fetch();

$pm = db()->prepare('SELECT * FROM lessor_payment_methods WHERE lessor_id=?');
$pm->execute([$lid]);
$pm = $pm->fetch() ?: [];

$active = 'shop.php';
$pageTitle = 'My Shop';
$breadcrumbs = [['label' => 'My Shop']];
require __DIR__ . '/../includes/dash-start.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
  <h4 class="fw-bold mb-0"><i class="fas fa-store me-2 text-warning"></i>My Shop</h4>
  <div>
    <span class="badge <?= $shop['status'] === 'approved' ? 'bg-success' : 'bg-warning text-dark' ?> me-2">Status: <?= e($shop['status']) ?></span>
    <a href="<?= url('shop/index.php?id=' . $lid) ?>" target="_blank" class="btn btn-sm btn-outline-primary"><i class="fas fa-eye me-1"></i>View Public Page</a>
  </div>
</div>

<div class="card border-0 shadow-sm mb-4">
  <div class="card-body">
    <div class="row align-items-center g-3">
      <div class="col-auto">
        <img src="<?= e(image_url($shop['shop_logo'], 'lessors', url('assets/images/shop.png')) ) ?>" class="shop-hero-logo" alt="">
        <img src="<?= e(image_url($shop['profile_picture'], 'lessors', url('assets/images/avatar.png')) ) ?>" class="rounded-circle ms-2" width="54" height="54" alt="">
      </div>
      <div class="col">
        <h5 class="fw-bold mb-0"><?= e($shop['shop_name']) ?></h5>
        <div class="small text-muted">Owned by <?= e($shop['owner_first_name'] . ' ' . $shop['owner_last_name']) ?> · @<?= e($shop['username']) ?></div>
        <div class="small text-muted"><?= e($shop['email']) ?> · <?= e($shop['phone'] ?? '-') ?></div>
        <div class="small text-muted"><i class="fas fa-location-dot me-1 text-danger"></i><?= e(trim(($shop['address'] ?? '') . ' ' . ($shop['barangay'] ?? '') . ', ' . ($shop['municipality'] ?? '') . ', ' . ($shop['province'] ?? default_province()), ' ,')) ?></div>
        <div class="small mt-2"><?= stars(lessor_avg_rating($lid)) ?> shop rating</div>
      </div>
      <div class="col-auto text-end small">
        <div>Member since <?= e(date('M Y', strtotime($shop['created_at']))) ?></div>
        <?php if ($shop['official_website']): ?><a href="<?= e($shop['official_website']) ?>" target="_blank" rel="noopener" class="d-block mb-1"><i class="fas fa-globe me-1"></i>Website</a><?php endif; ?>
        <?php if ($shop['facebook_url']): ?><a href="<?= e($shop['facebook_url']) ?>" target="_blank" rel="noopener"><i class="fab fa-facebook me-1"></i>Facebook</a><?php endif; ?>
      </div>
    </div>
    <div class="mt-3"><strong>Description:</strong><p class="mb-2"><?= nl2br(e($shop['description'] ?: '-')) ?></p></div>
    <?php if ($shop['latitude'] && $shop['longitude']): ?>
      <div id="shopMap" class="map-box" data-lat="<?= e($shop['latitude']) ?>" data-lng="<?= e($shop['longitude']) ?>" data-label="<?= e($shop['shop_name']) ?>"></div>
    <?php endif; ?>
  </div>
</div>

<div class="card border-0 shadow-sm">
  <div class="card-header bg-white fw-semibold">Payment Methods (as configured in Payment Settings)</div>
  <div class="table-responsive">
    <table class="table mb-0 align-middle">
      <thead class="table-light"><tr><th>Method</th><th>Details</th><th>QR</th></tr></thead>
      <tbody>
        <tr>
          <td><i class="fas fa-mobile-screen me-2 text-primary"></i>GCash</td>
          <td><?= e($pm['gcash_name'] ?? '-') ?> · <?= e($pm['gcash_number'] ?? '-') ?></td>
          <td><?= !empty($pm['gcash_qr']) ? '<img src="' . e(image_url($pm['gcash_qr'], 'gcash')) . '" style="height:60px" alt="">' : '<span class="text-muted small">No QR</span>' ?></td>
        </tr>
        <tr>
          <td><i class="fas fa-building-columns me-2 text-success"></i>Bank</td>
          <td><?= e($pm['bank_name'] ?? '-') ?> · <?= e($pm['bank_account_name'] ?? '-') ?> · <?= e($pm['bank_account_number'] ?? '-') ?></td>
          <td><?= !empty($pm['bank_qr']) ? '<img src="' . e(image_url($pm['bank_qr'], 'qr')) . '" style="height:60px" alt="">' : '<span class="text-muted small">No QR</span>' ?></td>
        </tr>
      </tbody>
    </table>
  </div>
</div>
<?php require __DIR__ . '/../includes/dash-end.php'; ?>