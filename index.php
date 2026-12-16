<?php
require_once __DIR__ . '/../config/config.php';
$tab = $_GET['tab'] ?? 'products';
$lessorId = (int)($_GET['id'] ?? 0);

$st = db()->prepare("SELECT l.*, u.username FROM lessors l JOIN users u ON u.id=l.user_id WHERE l.id=? AND l.status='approved'");
$st->execute([$lessorId]);
$shop = $st->fetch();
if (!$shop) {
    // list view when no id
    $shops = db()->query("SELECT l.*, (SELECT COUNT(*) FROM equipment e WHERE e.lessor_id=l.id AND e.status='active') pcnt FROM lessors l WHERE l.status='approved' ORDER BY l.shop_name")->fetchAll();
    $pageTitle = 'Shops';
    require __DIR__ . '/../includes/header.php';
    require __DIR__ . '/../includes/navbar.php';
    ?>
    <div class="container mt-4 mb-5">
      <h4 class="fw-bold mb-3"><i class="fas fa-store me-2 text-warning"></i>Browse Shops</h4>
      <div class="row g-3">
        <?php foreach ($shops as $s): ?>
        <div class="col-6 col-md-4 col-lg-3">
          <div class="card shop-card text-center h-100 shadow-sm">
            <div class="card-body">
              <img src="<?= e(image_url($s['shop_logo'], 'lessors', url('assets/images/shop.png'))) ?>" class="shop-logo mb-2" alt="">
              <div class="fw-semibold"><?= e($s['shop_name']) ?></div>
              <div class="small text-muted"><?= e($s['owner_first_name'] . ' ' . $s['owner_last_name']) ?></div>
              <div class="small mb-1"><?= stars(lessor_avg_rating((int)$s['id'])) ?></div>
              <span class="badge bg-light text-dark border"><?= (int)$s['pcnt'] ?> products</span>
              <a href="<?= url('shop/index.php?id=' . $s['id']) ?>" class="btn btn-primary btn-sm w-100 mt-3">Visit Shop</a>
            </div>
          </div>
        </div>
        <?php endforeach; ?>
        <?php if (!$shops): ?><div class="col-12 alert alert-light border">No approved shops yet.</div><?php endif; ?>
      </div>
    </div>
    <?php
    require __DIR__ . '/../includes/footer.php';
    exit;
}

$pageTitle = $shop['shop_name'];
$isFollowing = false;
if (is_customer() && !empty($_SESSION['customer_id'])) {
    $st = db()->prepare('SELECT id FROM follows WHERE customer_id=? AND lessor_id=?');
    $st->execute([$_SESSION['customer_id'], $lessorId]);
    $isFollowing = (bool)$st->fetchColumn();
}
$st2 = db()->prepare("SELECT COUNT(*) FROM equipment WHERE lessor_id=? AND status='active'");
$st2->execute([$lessorId]);
$productCount = (int)$st2->fetchColumn();

$rating = lessor_avg_rating($lessorId);
$st3 = db()->prepare('SELECT COUNT(*) FROM reviews WHERE lessor_id=?');
$st3->execute([$lessorId]);
$reviewCount = (int)$st3->fetchColumn();

require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/navbar.php';
?>
<div class="container mt-4 mb-5">
  <div class="card shadow-sm border-0">
    <div class="card-body p-4">
      <div class="row align-items-center g-3">
        <div class="col-auto">
          <img src="<?= e(image_url($shop['shop_logo'], 'lessors', url('assets/images/shop.png')) ) ?>" class="shop-hero-logo" alt="logo">
        </div>
        <div class="col">
          <h4 class="fw-bold mb-1"><?= e($shop['shop_name']) ?></h4>
          <div class="text-muted small mb-1">
            <i class="fas fa-user me-1"></i><?= e($shop['owner_first_name'] . ' ' . $shop['owner_last_name']) ?>
            · <img src="<?= e(image_url($shop['profile_picture'], 'lessors', url('assets/images/avatar.png')) ) ?>" class="rounded-circle" width="20" height="20" alt="">
          </div>
          <div class="small mb-1"><?= stars($rating) ?> (<?= $reviewCount ?> reviews) · <?= $productCount ?> products</div>
          <div class="small text-muted mb-2"><i class="fas fa-location-dot me-1 text-danger"></i><?= e(trim(($shop['address'] ?? '') . ' ' . ($shop['barangay'] ?? '') . ', ' . ($shop['municipality'] ?? '') . ', ' . ($shop['province'] ?? ''), ' ,')) ?></div>
          <p class="small mb-2"><?= e($shop['description'] ?? '') ?></p>
        </div>
        <div class="col-auto text-end d-flex flex-column gap-2">
          <button class="btn btn-sm <?= $isFollowing ? 'btn-success' : 'btn-outline-primary' ?> follow-btn" data-lessor="<?= $lessorId ?>">
            <i class="fas fa-<?= $isFollowing ? 'check' : 'plus' ?> me-1"></i><?= $isFollowing ? 'Following' : 'Follow Shop' ?>
          </button>
          <a href="<?= url('customer/messages.php?lessor=' . $lessorId) ?>" class="btn btn-sm btn-primary"><i class="fas fa-envelope me-1"></i>Contact Seller</a>
          <?php if ($shop['official_website']): ?>
            <a href="<?= e($shop['official_website']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-dark"><i class="fas fa-globe me-1"></i>Official Website</a>
          <?php endif; ?>
        </div>
      </div>
      <div class="mt-3 small text-muted d-flex flex-wrap gap-3">
        <?php if ($shop['phone']): ?><span><i class="fas fa-phone me-1"></i><?= e($shop['phone']) ?></span><?php endif; ?>
        <?php if ($shop['facebook_url']): ?><a href="<?= e($shop['facebook_url']) ?>" target="_blank" rel="noopener"><i class="fab fa-facebook me-1"></i>Facebook</a><?php endif; ?>
      </div>
      <?php if ($shop['latitude'] && $shop['longitude']): ?>
      <div id="shopMap" class="map-box mt-3" data-lat="<?= e($shop['latitude']) ?>" data-lng="<?= e($shop['longitude']) ?>" data-label="<?= e($shop['shop_name']) ?>"></div>
      <?php endif; ?>
    </div>
  </div>

  <ul class="nav nav-tabs mt-4" role="tablist">
    <?php foreach (['products' => 'Products', 'reviews' => 'Reviews', 'about' => 'About'] as $k => $label): ?>
      <li class="nav-item"><a class="nav-link <?= $tab === $k ? 'active' : '' ?>" href="<?= url('shop/index.php?id=' . $lessorId . '&tab=' . $k) ?>"><?= $label ?></a></li>
    <?php endforeach; ?>
  </ul>

  <div class="tab-content pt-4">
    <?php if ($tab === 'reviews'):
      $rv = db()->prepare('SELECT r.*, c.first_name, c.last_name, c.profile_picture, e.name AS eq_name FROM reviews r JOIN customers c ON c.id=r.customer_id LEFT JOIN equipment e ON e.id=r.equipment_id WHERE r.lessor_id=? ORDER BY r.created_at DESC');
      $rv->execute([$lessorId]);
      $reviews = $rv->fetchAll();
    ?>
      <?php if (!$reviews): ?><div class="alert alert-light border">No reviews yet.</div><?php else: foreach ($reviews as $r): ?>
        <div class="card mb-2 shadow-sm border-0">
          <div class="card-body">
            <div class="d-flex align-items-center mb-2">
              <img src="<?= e(image_url($r['profile_picture'], 'customers', url('assets/images/avatar.png')) ) ?>" class="rounded-circle me-2" width="36" height="36" alt="">
              <div>
                <div class="fw-semibold small"><?= e($r['first_name'] . ' ' . $r['last_name']) ?></div>
                <div class="small"><?= stars((float)$r['rating']) ?> <span class="text-muted"><?= e(date('M j, Y', strtotime($r['created_at']))) ?></span></div>
              </div>
            </div>
            <?php if ($r['eq_name']): ?><div class="small text-primary mb-1"><i class="fas fa-box me-1"></i><?= e($r['eq_name']) ?></div><?php endif; ?>
            <p class="small mb-0"><?= e($r['comment']) ?></p>
          </div>
        </div>
      <?php endforeach; endif; ?>
    <?php elseif ($tab === 'about'): ?>
      <div class="card border-0 shadow-sm"><div class="card-body">
        <h6 class="fw-bold">About <?= e($shop['shop_name']) ?></h6>
        <p><?= nl2br(e($shop['description'] ?? 'No description.')) ?></p>
        <table class="table table-sm">
          <tr><th style="width:180px">Owner</th><td><?= e($shop['owner_first_name'] . ' ' . $shop['owner_last_name']) ?></td></tr>
          <tr><th>Phone</th><td><?= e($shop['phone'] ?? '-') ?></td></tr>
          <tr><th>Address</th><td><?= e(trim(($shop['address'] ?? '') . ' ' . ($shop['barangay'] ?? '') . ', ' . ($shop['municipality'] ?? '') . ', ' . ($shop['province'] ?? ''), ' ,')) ?></td></tr>
          <tr><th>Website</th><td><?php if ($shop['official_website']): ?><a target="_blank" rel="noopener" href="<?= e($shop['official_website']) ?>"><?= e($shop['official_website']) ?></a><?php else: ?>-<?php endif; ?></td></tr>
          <tr><th>Facebook</th><td><?php if ($shop['facebook_url']): ?><a target="_blank" rel="noopener" href="<?= e($shop['facebook_url']) ?>"><?= e($shop['facebook_url']) ?></a><?php else: ?>-<?php endif; ?></td></tr>
          <tr><th>Member since</th><td><?= e(date('F j, Y', strtotime($shop['created_at']))) ?></td></tr>
        </table>
      </div></div>
    <?php else:
      $st4 = db()->prepare("SELECT e.*, (e.quantity - (SELECT COALESCE(SUM(ri.quantity),0) FROM rental_items ri JOIN rentals r ON r.id=ri.rental_id WHERE ri.equipment_id=e.id AND r.rental_status IN ('Pending','Approved','Reserved','On Rental'))) available_qty FROM equipment e WHERE e.lessor_id=? AND e.status='active' ORDER BY e.created_at DESC");
      $st4->execute([$lessorId]);
      $items = $st4->fetchAll();
      if (!$items): ?>
        <div class="alert alert-light border">This shop has no equipment yet.</div>
      <?php else: ?>
        <div class="row">
        <?php foreach ($items as $p):
          $rv2 = avg_rating((int)$p['id']); $rc2 = review_count((int)$p['id']); ?>
          <div class="col-6 col-md-4 col-lg-3 mb-4">
            <div class="card product-card h-100 shadow-sm">
              <a href="<?= url('customer/product-details.php?id=' . $p['id']) ?>"><img src="<?= e(image_url($p['main_image'], 'products')) ?>" class="card-img-top product-img" alt=""></a>
              <div class="card-body p-3">
                <a href="<?= url('customer/product-details.php?id=' . $p['id']) ?>" class="product-name fw-semibold text-dark"><?= e($p['name']) ?></a>
                <div class="small text-muted mb-1"><?= stars($rv2) ?> (<?= $rc2 ?>)</div>
                <div class="price-tag fw-bold text-navy"><?= money($p['price']) ?> <small class="fw-normal text-muted">/ <?= e($p['price_unit']) ?></small></div>
                <span class="badge <?= (int)$p['available_qty'] > 0 ? 'bg-success' : 'bg-secondary' ?> mt-2"><?= (int)$p['available_qty'] ?> available</span>
                <a href="<?= url('customer/product-details.php?id=' . $p['id']) ?>" class="btn btn-primary btn-sm w-100 mt-2">View Details</a>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
        </div>
      <?php endif;
    endif; ?>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
