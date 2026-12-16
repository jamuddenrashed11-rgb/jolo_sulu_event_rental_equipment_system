<?php
require_once __DIR__ . '/../config/config.php';
require_customer();
$cid = (int)$_SESSION['customer_id'];

if (is_post()) {
    verify_csrf();
    $eq = (int)($_POST['equipment_id'] ?? 0);
    $st = db()->prepare('SELECT id FROM favorites WHERE customer_id=? AND equipment_id=?');
    $st->execute([$cid, $eq]);
    if ($st->fetchColumn()) {
        db()->prepare('DELETE FROM favorites WHERE customer_id=? AND equipment_id=?')->execute([$cid, $eq]);
        flash_set('info', 'Removed from favorites.');
    }
    redirect('customer/favorites.php');
}

$st = db()->prepare('SELECT f.id fav_id, e.*, l.shop_name, l.municipality FROM favorites f JOIN equipment e ON e.id=f.equipment_id JOIN lessors l ON l.id=e.lessor_id WHERE f.customer_id=? ORDER BY f.created_at DESC');
$st->execute([$cid]);
$rows = $st->fetchAll();

$pageTitle = 'Favorites';
$active = 'favorites.php';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/navbar.php';
?>
<div class="container mt-4 mb-5">
  <h4 class="fw-bold mb-3"><i class="fas fa-heart me-2 text-danger"></i>Favorite Equipment</h4>
  <?php if (!$rows): ?>
    <div class="alert alert-light border text-center py-5"><i class="fas fa-heart fa-2x text-muted mb-2 d-block"></i>No favorites yet. <a href="<?= url('customer/products.php') ?>">Browse equipment</a>.</div>
  <?php else: ?>
  <div class="row">
    <?php foreach ($rows as $p):
      $r = avg_rating((int)$p['id']); ?>
      <div class="col-6 col-md-4 col-lg-3 mb-4">
        <div class="card product-card h-100 shadow-sm">
          <a href="<?= url('customer/product-details.php?id=' . $p['id']) ?>"><img src="<?= e(image_url($p['main_image'], 'products')) ?>" class="card-img-top product-img" alt=""></a>
          <div class="card-body p-3">
            <a class="shop-link small text-primary" href="<?= url('shop/index.php?id=' . $p['lessor_id']) ?>"><i class="fas fa-store me-1"></i><?= e($p['shop_name']) ?></a>
            <a href="<?= url('customer/product-details.php?id=' . $p['id']) ?>" class="product-name fw-semibold text-dark"><?= e($p['name']) ?></a>
            <div class="small text-muted mb-1"><?= stars($r) ?> · <?= e($p['municipality'] ?: default_province()) ?></div>
            <div class="price-tag fw-bold text-navy"><?= money($p['price']) ?> <small class="fw-normal text-muted">/ <?= e($p['price_unit']) ?></small></div>
            <div class="d-flex gap-2 mt-2">
              <a href="<?= url('customer/product-details.php?id=' . $p['id']) ?>" class="btn btn-primary btn-sm flex-fill">View</a>
              <form method="post" class="flex-fill"><?= csrf_field() ?><input type="hidden" name="equipment_id" value="<?= $p['id'] ?>">
                <button class="btn btn-outline-danger btn-sm w-100"><i class="fas fa-heart-crack me-1"></i>Remove</button>
              </form>
            </div>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
