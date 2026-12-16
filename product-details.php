<?php
require_once __DIR__ . '/../config/config.php';

$id = (int)($_GET['id'] ?? 0);
$st = db()->prepare("
  SELECT e.*, c.name AS category_name, l.shop_name, l.shop_logo, l.profile_picture AS owner_pic,
         l.municipality, l.barangay, l.address, l.province, l.official_website, l.facebook_url, l.phone AS shop_phone, l.status AS shop_status
  FROM equipment e
  JOIN categories c ON c.id = e.category_id
  JOIN lessors l ON l.id = e.lessor_id
  WHERE e.id = ? AND e.status = 'active' AND l.status = 'approved'");
$st->execute([$id]);
$p = $st->fetch();
if (!$p) { http_response_code(404); }

$pageTitle = $p['name'] ?? 'Equipment';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/navbar.php';

if (!$p) {
    echo '<div class="container mt-5"><div class="alert alert-warning">Equipment not found. <a href="' . url('customer/products.php') . '">Back to browse</a></div></div>';
    require __DIR__ . '/../includes/footer.php';
    exit;
}

$lessorId = (int)$p['lessor_id'];
$rating = avg_rating($id);
$rcount = review_count($id);
$avail = (int)$p['available_quantity'];
$liveAvailable = (int)$p['quantity'] - booked_quantity($id, date('Y-m-d'), date('Y-m-d'));

$gallery = db()->prepare('SELECT image FROM equipment_images WHERE equipment_id = ? ORDER BY sort_order');
$gallery->execute([$id]);
$images = array_column($gallery->fetchAll(), 'image');
$allImages = array_filter(array_merge([$p['main_image']], $images));

$reviews = db()->prepare('SELECT r.*, c.first_name, c.last_name, c.profile_picture FROM reviews r JOIN customers c ON c.id=r.customer_id WHERE r.equipment_id=? ORDER BY r.created_at DESC LIMIT 10');
$reviews->execute([$id]);
$reviews = $reviews->fetchAll();

// related categories mapping for "You may also need"
$relatedMap = [
    4 => [1,2,5,8], // sound -> chairs, tables, lighting, other
    1 => [2,3,7], 5 => [4,6,8], 2 => [1,3], 3 => [1,2,7], 6 => [4,5], 7 => [1,2,3], 8 => [4,5],
];
$relIds = $relatedMap[(int)$p['category_id']] ?? [1,2,3,4];
$ph = implode(',', array_fill(0, count($relIds), '?'));
$rel = db()->prepare("SELECT e.*, l.shop_name FROM equipment e JOIN lessors l ON l.id=e.lessor_id WHERE e.category_id IN ($ph) AND e.id != ? AND e.status='active' AND l.status='approved' LIMIT 4");
$args = array_merge($relIds, [$id]);
$rel->execute($args);
$related = $rel->fetchAll();

$more = db()->prepare("SELECT e.*, l.shop_name FROM equipment e JOIN lessors l ON l.id=e.lessor_id WHERE e.lessor_id=? AND e.id != ? AND e.status='active' LIMIT 4");
$more->execute([$lessorId, $id]);
$more = $more->fetchAll();

$isFav = false;
if (is_customer() && !empty($_SESSION['customer_id'])) {
    $stf = db()->prepare('SELECT id FROM favorites WHERE customer_id=? AND equipment_id=?');
    $stf->execute([$_SESSION['customer_id'], $id]);
    $isFav = (bool)$stf->fetchColumn();
}

function mini_cards(array $rows): string {
    if (!$rows) return '<div class="text-muted small">No items.</div>';
    $h = '';
    foreach ($rows as $r) {
        $h .= '<div class="col-6 col-md-3 mb-3">
          <div class="card h-100 shadow-sm">
            <a href="' . url('customer/product-details.php?id=' . $r['id']) . '"><img src="' . e(image_url($r['main_image'], 'products')) . '" class="card-img-top product-img-sm" alt=""></a>
            <div class="card-body p-2">
              <div class="small shop-link"><a href="' . url('shop/index.php?id=' . $r['lessor_id']) . '">' . e($r['shop_name']) . '</a></div>
              <a href="' . url('customer/product-details.php?id=' . $r['id']) . '" class="small fw-semibold text-dark text-decoration-none d-block text-truncate">' . e($r['name']) . '</a>
              <div class="fw-bold text-navy small">' . money($r['price']) . ' <span class="text-muted fw-normal">/ ' . e($r['price_unit']) . '</span></div>
            </div>
          </div>
        </div>';
    }
    return $h;
}
?>
<div class="container mt-4 mb-5">
  <nav aria-label="breadcrumb"><ol class="breadcrumb small">
    <li class="breadcrumb-item"><a href="<?= url('index.php') ?>">Home</a></li>
    <li class="breadcrumb-item"><a href="<?= url('customer/products.php?category=' . $p['category_id']) ?>"><?= e($p['category_name']) ?></a></li>
    <li class="breadcrumb-item active text-truncate"><?= e($p['name']) ?></li>
  </ol></nav>

  <div class="row g-4">
    <div class="col-md-5">
      <div class="card border-0 shadow-sm">
        <img id="mainImage" src="<?= e(image_url($p['main_image'], 'products')) ?>" class="detail-img w-100" alt="">
      </div>
      <?php if (count($allImages) > 1): ?>
      <div class="d-flex gap-2 mt-2 flex-wrap">
        <?php foreach ($allImages as $img): ?>
          <img src="<?= e(image_url($img, 'products')) ?>" class="thumb-img" alt="" onclick="document.getElementById('mainImage').src=this.src">
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>

    <div class="col-md-7">
      <div class="small mb-1">
        <a href="<?= url('shop/index.php?id=' . $lessorId) ?>" class="fw-semibold text-primary"><i class="fas fa-store me-1"></i><?= e($p['shop_name']) ?></a>
        <span class="text-muted">· <?= e($p['municipality'] ?: default_province()) ?></span>
      </div>
      <h3 class="fw-bold"><?= e($p['name']) ?></h3>
      <div class="mb-2"><?= stars($rating) ?> <span class="small text-muted">(<?= $rcount ?> reviews)</span></div>
      <div class="price-tag fs-3 fw-bold text-navy mb-2"><?= money($p['price']) ?> <span class="fs-6 text-muted fw-normal">/ <?= e($p['price_unit']) ?></span></div>
      <div class="row small g-2 mb-3">
        <div class="col-auto"><span class="badge bg-light text-dark border">Category: <?= e($p['category_name']) ?></span></div>
        <div class="col-auto"><span class="badge bg-light text-dark border">Condition: <?= e($p['condition']) ?></span></div>
        <div class="col-auto"><span class="badge <?= $liveAvailable > 0 ? 'bg-success' : 'bg-danger' ?>"><?= $liveAvailable ?> available of <?= (int)$p['quantity'] ?></span></div>
      </div>
      <p class="text-muted"><?= nl2br(e($p['description'])) ?></p>

      <div class="card border-0 shadow-sm p-3 mb-3 bg-light">
        <div class="row g-2 align-items-end">
          <div class="col-6 col-md-3">
            <label class="form-label small fw-semibold">Rental Date</label>
            <input type="date" id="rentalDate" class="form-control" min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>">
          </div>
          <div class="col-6 col-md-3">
            <label class="form-label small fw-semibold">Return Date</label>
            <input type="date" id="returnDate" class="form-control" min="<?= date('Y-m-d', strtotime('+1 day')) ?>" value="<?= date('Y-m-d', strtotime('+1 day')) ?>">
          </div>
          <div class="col-6 col-md-3">
            <label class="form-label small fw-semibold">Quantity</label>
            <div class="input-group">
              <button class="btn btn-outline-secondary" type="button" id="qtyMinus">−</button>
              <input type="number" id="qtyInput" class="form-control text-center" value="1" min="1" max="<?= $liveAvailable ?: 1 ?>">
              <button class="btn btn-outline-secondary" type="button" id="qtyPlus">+</button>
            </div>
          </div>
          <div class="col-6 col-md-3">
            <div class="small text-muted mb-1">Est. total: <strong id="estTotal" class="text-navy"><?= money($p['price']) ?></strong></div>
          </div>
        </div>
        <div id="availMsg" class="small mt-2"></div>
        <div class="d-flex gap-2 mt-2 flex-wrap">
          <button class="btn btn-primary fw-semibold flex-fill" id="addToCartBtn" data-eid="<?= $id ?>"><i class="fas fa-cart-plus me-2"></i>Add to Cart</button>
          <button class="btn btn-gold fw-semibold flex-fill" id="rentNowBtn" data-eid="<?= $id ?>"><i class="fas fa-bolt me-2"></i>Rent Now</button>
          <button class="btn btn-outline-danger fav-btn" data-eid="<?= $id ?>" title="Favorite"><i class="<?= $isFav ? 'fas' : 'far' ?> fa-heart"></i></button>
        </div>
      </div>

      <div class="card border-0 shadow-sm p-3">
        <div class="d-flex align-items-center gap-3 flex-wrap">
          <img src="<?= e(image_url($p['shop_logo'], 'lessors', url('assets/images/shop.png')) ) ?>" class="rounded-circle" width="54" height="54" alt="">
          <div class="flex-fill">
            <a href="<?= url('shop/index.php?id=' . $lessorId) ?>" class="fw-semibold text-dark"><?= e($p['shop_name']) ?></a>
            <div class="small text-muted"><?= stars(lessor_avg_rating($lessorId)) ?> shop rating · <?= e($p['barangay'] ?: '') ?> <?= e($p['municipality'] ? ', ' . $p['municipality'] : '') ?></div>
          </div>
          <div class="d-flex gap-2">
            <a href="<?= url('shop/index.php?id=' . $lessorId) ?>" class="btn btn-sm btn-outline-primary">Visit Shop</a>
            <?php if ($p['official_website']): ?>
              <a href="<?= e($p['official_website']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-dark">Official Website</a>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  </div>

  <?php if ($reviews): ?>
  <h5 class="fw-bold mt-5 mb-3">Reviews</h5>
  <div class="row g-3">
    <?php foreach ($reviews as $r): ?>
    <div class="col-md-6">
      <div class="card border-0 shadow-sm h-100"><div class="card-body">
        <div class="d-flex align-items-center mb-2">
          <img src="<?= e(image_url($r['profile_picture'], 'customers', url('assets/images/avatar.png')) ) ?>" class="rounded-circle me-2" width="34" height="34" alt="">
          <div><div class="small fw-semibold"><?= e($r['first_name'] . ' ' . $r['last_name']) ?></div>
          <div class="small"><?= stars((float)$r['rating']) ?> <span class="text-muted"><?= e(date('M j, Y', strtotime($r['created_at']))) ?></span></div></div>
        </div>
        <p class="small mb-0"><?= e($r['comment']) ?></p>
      </div></div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <h5 class="fw-bold mt-5 mb-3">YOU MAY ALSO NEED</h5>
  <div class="row"><?= mini_cards($related) ?></div>

  <h5 class="fw-bold mt-4 mb-3">MORE FROM THIS LESSOR</h5>
  <div class="row"><?= mini_cards($more) ?></div>
</div>

<input type="hidden" id="pricePerUnit" value="<?= e($p['price']) ?>">
<input type="hidden" id="maxAvail" value="<?= $liveAvailable ?>">
<script>
window.productDetail = { id: <?= $id ?>, price: <?= (float)$p['price'] ?>, max: <?= $liveAvailable ?> };
</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
