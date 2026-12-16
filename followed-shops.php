<?php
require_once __DIR__ . '/../config/config.php';
require_customer();
$cid = (int)$_SESSION['customer_id'];

if (is_post()) {
    verify_csrf();
    $lid = (int)($_POST['lessor_id'] ?? 0);
    $st = db()->prepare('SELECT id FROM follows WHERE customer_id=? AND lessor_id=?');
    $st->execute([$cid, $lid]);
    if ($st->fetchColumn()) {
        db()->prepare('DELETE FROM follows WHERE customer_id=? AND lessor_id=?')->execute([$cid, $lid]);
        flash_set('info', 'Shop unfollowed.');
    } else {
        db()->prepare('INSERT INTO follows (customer_id,lessor_id) VALUES (?,?)')->execute([$cid, $lid]);
        flash_set('success', 'Shop followed!');
    }
    redirect('customer/followed-shops.php');
}

$st = db()->prepare('SELECT l.*, (SELECT COUNT(*) FROM equipment e WHERE e.lessor_id=l.id AND e.status="active") pcnt FROM follows f JOIN lessors l ON l.id=f.lessor_id WHERE f.customer_id=? ORDER BY f.created_at DESC');
$st = db()->prepare("SELECT l.*, (SELECT COUNT(*) FROM equipment e WHERE e.lessor_id=l.id AND e.status='active') pcnt FROM follows f JOIN lessors l ON l.id=f.lessor_id WHERE f.customer_id=? ORDER BY f.created_at DESC");
$st->execute([$cid]);
$rows = $st->fetchAll();

$pageTitle = 'Followed Shops';
$active = 'followed-shops.php';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/navbar.php';
?>
<div class="container mt-4 mb-5">
  <h4 class="fw-bold mb-3"><i class="fas fa-store me-2 text-warning"></i>Followed Shops</h4>
  <?php if (!$rows): ?>
    <div class="alert alert-light border text-center py-5">You are not following any shops. <a href="<?= url('shop/index.php') ?>">Browse shops</a>.</div>
  <?php else: ?>
  <div class="row g-3">
    <?php foreach ($rows as $s): ?>
    <div class="col-6 col-md-4 col-lg-3">
      <div class="card shop-card text-center h-100 shadow-sm">
        <div class="card-body">
          <img src="<?= e(image_url($s['shop_logo'], 'lessors', url('assets/images/shop.png')) ) ?>" class="shop-logo mb-2" alt="">
          <div class="fw-semibold"><?= e($s['shop_name']) ?></div>
          <div class="small text-muted mb-1"><?= e($s['municipality'] ?: default_province()) ?></div>
          <div class="small mb-2"><?= stars(lessor_avg_rating((int)$s['id'])) ?></div>
          <span class="badge bg-light text-dark border"><?= (int)$s['pcnt'] ?> products</span>
          <div class="d-grid gap-2 mt-3">
            <a href="<?= url('shop/index.php?id=' . $s['id']) ?>" class="btn btn-outline-primary btn-sm">Visit Shop</a>
            <form method="post"><?= csrf_field() ?><input type="hidden" name="lessor_id" value="<?= $s['id'] ?>">
              <button class="btn btn-outline-danger btn-sm w-100">Unfollow</button>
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
