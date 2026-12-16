<?php
require_once __DIR__ . '/../config/config.php';
require_customer();
$cid = (int)$_SESSION['customer_id'];

if (is_post()) {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'remove') {
        $st = db()->prepare('DELETE FROM cart_items WHERE id=? AND customer_id=?');
        $st->execute([(int)$_POST['cart_id'], $cid]);
        flash_set('info', 'Item removed from cart.');
    } elseif ($action === 'update') {
        $st = db()->prepare('UPDATE cart_items SET quantity=?, rental_date=?, return_date=? WHERE id=? AND customer_id=?');
        $st->execute([
            max(1, (int)($_POST['quantity'] ?? 1)),
            $_POST['rental_date'] ?? date('Y-m-d'),
            $_POST['return_date'] ?? date('Y-m-d'),
            (int)$_POST['cart_id'], $cid,
        ]);
        flash_set('success', 'Cart updated.');
    } elseif ($action === 'clear') {
        db()->prepare('DELETE FROM cart_items WHERE customer_id=?')->execute([$cid]);
        flash_set('info', 'Cart cleared.');
    }
    redirect('customer/cart.php');
}

$st = db()->prepare("SELECT ci.*, e.name, e.price, e.price_unit, e.main_image, e.quantity total_qty, e.lessor_id, l.shop_name
  FROM cart_items ci JOIN equipment e ON e.id=ci.equipment_id JOIN lessors l ON l.id=e.lessor_id
  WHERE ci.customer_id=? AND e.status='active' ORDER BY ci.created_at DESC");
$st->execute([$cid]);
$items = $st->fetchAll();

$byLessor = [];
$totalAll = 0;
foreach ($items as $it) {
    $days = rental_days($it['rental_date'], $it['return_date']);
    $it['days'] = $days;
    $it['line_total'] = (float)$it['price'] * (int)$it['quantity'] * $days;
    $totalAll += $it['line_total'];
    $byLessor[$it['lessor_id']]['shop_name'] = $it['shop_name'];
    $byLessor[$it['lessor_id']]['items'][] = $it;
    $byLessor[$it['lessor_id']]['subtotal'] = ($byLessor[$it['lessor_id']]['subtotal'] ?? 0) + $it['line_total'];
}

$pageTitle = 'Rental Cart';
$active = 'cart.php';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/navbar.php';
?>
<div class="container mt-4 mb-5">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="fw-bold mb-0"><i class="fas fa-shopping-cart me-2 text-warning"></i>Rental Cart</h4>
    <?php if ($items): ?>
    <form method="post" onsubmit="return confirm('Clear entire cart?')"><?= csrf_field() ?>
      <input type="hidden" name="action" value="clear">
      <button class="btn btn-sm btn-outline-danger">Clear Cart</button>
    </form>
    <?php endif; ?>
  </div>

  <?php if (!$items): ?>
    <div class="alert alert-light border text-center py-5">
      <i class="fas fa-cart-shopping fa-2x text-muted mb-2 d-block"></i>
      Your cart is empty.<br><a href="<?= url('customer/products.php') ?>" class="btn btn-primary mt-3">Browse Equipment</a>
    </div>
  <?php else: ?>
    <p class="small text-muted">Checkout is automatically grouped by lessor — each shop receives its own rental request.</p>

    <?php $gi = 0; foreach ($byLessor as $lid => $group): $gi++; ?>
    <div class="card border-0 shadow-sm mb-4">
      <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <span class="fw-semibold"><i class="fas fa-store me-2 text-primary"></i><?= e($group['shop_name']) ?></span>
        <span class="badge bg-light text-dark border">Group <?= $gi ?></span>
      </div>
      <div class="table-responsive">
        <table class="table align-middle mb-0">
          <thead class="table-light"><tr><th>Item</th><th>Dates</th><th style="width:150px">Qty</th><th>Price</th><th>Subtotal</th><th></th></tr></thead>
          <tbody>
          <?php foreach ($group['items'] as $it): ?>
            <tr>
              <td>
                <div class="d-flex align-items-center gap-2">
                  <img src="<?= e(image_url($it['main_image'], 'products')) ?>" class="rounded cart-thumb" alt="">
                  <a href="<?= url('customer/product-details.php?id=' . $it['equipment_id']) ?>" class="fw-semibold text-dark text-decoration-none"><?= e($it['name']) ?></a>
                </div>
              </td>
              <td class="small"><?= e(date('M j, Y', strtotime($it['rental_date']))) ?><br>– <?= e(date('M j, Y', strtotime($it['return_date']))) ?><br><span class="text-muted"><?= $it['days'] ?> day(s)</span></td>
              <td>
                <form method="post" class="d-flex gap-1">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="update">
                  <input type="hidden" name="cart_id" value="<?= $it['id'] ?>">
                  <input type="number" name="quantity" value="<?= (int)$it['quantity'] ?>" min="1" max="<?= (int)$it['total_qty'] ?>" class="form-control form-control-sm" style="width:70px">
                  <input type="date" name="rental_date" value="<?= e($it['rental_date']) ?>" class="form-control form-control-sm">
                  <input type="date" name="return_date" value="<?= e($it['return_date']) ?>" class="form-control form-control-sm">
                  <button class="btn btn-sm btn-outline-secondary" title="Update"><i class="fas fa-check"></i></button>
                </form>
              </td>
              <td class="small"><?= money($it['price']) ?>/<?= e($it['price_unit']) ?></td>
              <td class="fw-semibold"><?= money($it['line_total']) ?></td>
              <td>
                <form method="post" onsubmit="return confirm('Remove item?')"><?= csrf_field() ?>
                  <input type="hidden" name="action" value="remove">
                  <input type="hidden" name="cart_id" value="<?= $it['id'] ?>">
                  <button class="btn btn-sm btn-outline-danger"><i class="fas fa-trash"></i></button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
          <tfoot><tr class="table-light"><td colspan="4" class="text-end fw-semibold">Shop subtotal</td><td class="fw-bold"><?= money($group['subtotal']) ?></td><td></td></tr></tfoot>
        </table>
      </div>
      <div class="card-footer bg-white d-flex justify-content-end gap-2">
        <a href="<?= url('customer/checkout.php?lessor=' . $lid) ?>" class="btn btn-gold fw-semibold"><i class="fas fa-credit-card me-2"></i>Rent this equipment</a>
      </div>
    </div>
    <?php endforeach; ?>

    <div class="card border-0 shadow-sm mb-4">
      <div class="card-body">
        <div class="d-flex justify-content-between"><span>Grand total (all groups)</span><strong class="fs-5 text-navy"><?= money($totalAll) ?></strong></div>
        <div class="small text-muted">Delivery fee, discount and deposit are calculated per lessor at checkout.</div>
        <div class="d-flex gap-2 mt-3 justify-content-end">
          <a href="<?= url('customer/products.php') ?>" class="btn btn-outline-primary">Continue Shopping</a>
          <a href="<?= url('customer/checkout.php') ?>" class="btn btn-primary fw-semibold">Checkout All Groups <i class="fas fa-arrow-right ms-1"></i></a>
        </div>
      </div>
    </div>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
