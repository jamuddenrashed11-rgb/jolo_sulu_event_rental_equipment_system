<?php
require_once __DIR__ . '/../config/config.php';
require_lessor();
$lid = (int)$_SESSION['lessor_id'];

if (is_post()) {
    verify_csrf();
    $ids = array_map('intval', (array)($_POST['ids'] ?? []));
    $action = $_POST['bulk'] ?? '';
    if ($ids && ($action === 'delete' || $action === 'activate' || $action === 'deactivate')) {
        $ph = implode(',', array_fill(0, count($ids), '?'));
        $st = db()->prepare("SELECT id FROM equipment WHERE id IN ($ph) AND lessor_id=?");
        $args = $ids; $args[] = $lid;
        $st->execute($args);
        $own = $st->fetchAll(PDO::FETCH_COLUMN);
        if ($own) {
            $ph2 = implode(',', array_fill(0, count($own), '?'));
            if ($action === 'delete') {
                foreach ($own as $eid) {
                    $imgs = db()->prepare('SELECT main_image FROM equipment WHERE id=?');
                    $imgs->execute([$eid]);
                    $main = $imgs->fetchColumn();
                    if ($main) delete_upload('products', $main);
                    $gi = db()->prepare('SELECT image FROM equipment_images WHERE equipment_id=?');
                    $gi->execute([$eid]);
                    foreach ($gi->fetchAll(PDO::FETCH_COLUMN) as $img) delete_upload('products', $img);
                    db()->prepare('DELETE FROM equipment WHERE id=?')->execute([$eid]);
                }
                log_activity('product_delete', 'Lessor deleted ' . count($own) . ' product(s)');
                flash_set('info', count($own) . ' product(s) deleted.');
            } else {
                $val = $action === 'activate' ? 'active' : 'inactive';
                $args2 = array_merge($own, [$val]);
                db()->prepare("UPDATE equipment SET status=? WHERE id IN ($ph2)")->execute(array_merge([$val], $own));
                log_activity('product_update', 'Lessor ' . $action . 'd ' . count($own) . ' product(s)');
                flash_set('success', count($own) . ' product(s) updated.');
            }
        }
    }
    redirect('lessor/products.php');
}

$sql = "SELECT e.*, c.name category_name,
  (SELECT COALESCE(SUM(ri.quantity),0) FROM rental_items ri JOIN rentals r ON r.id=ri.rental_id
    WHERE ri.equipment_id=e.id AND r.rental_status IN ('Pending','Approved','Reserved','On Rental')) booked
  FROM equipment e JOIN categories c ON c.id=e.category_id WHERE e.lessor_id=? ORDER BY e.created_at DESC";
$st = db()->prepare($sql);
$st->execute([$lid]);
$rows = $st->fetchAll();

$active = 'products.php';
$pageTitle = 'My Products';
$breadcrumbs = [['label' => 'Products']];
require __DIR__ . '/../includes/dash-start.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
  <h4 class="fw-bold mb-0"><i class="fas fa-boxes-stacked me-2 text-warning"></i>Products / Equipment</h4>
  <a href="<?= url('lessor/add-product.php') ?>" class="btn btn-gold fw-semibold"><i class="fas fa-plus me-2"></i>Add Equipment</a>
</div>
<form method="post" id="bulkForm">
<?= csrf_field() ?>
<div class="card border-0 shadow-sm">
  <div class="table-responsive">
    <table class="table align-middle mb-0">
      <thead class="table-light">
        <tr>
          <th style="width:36px"><input type="checkbox" class="form-check-input" onclick="document.querySelectorAll('.bulk-check').forEach(c=>c.checked=this.checked)"></th>
          <th>Product</th><th>Category</th><th class="text-end">Price</th><th>Stock (booked)</th><th>Availability</th><th>Condition</th><th>Status</th><th></th>
        </tr>
      </thead>
      <tbody>
      <?php if (!$rows): ?><tr><td colspan="9" class="text-center text-muted py-4">No products yet. <a href="<?= url('lessor/add-product.php') ?>">Add your first equipment</a>.</td></tr><?php else: foreach ($rows as $p): ?>
        <tr>
          <td><input type="checkbox" name="ids[]" value="<?= $p['id'] ?>" class="form-check-input bulk-check"></td>
          <td>
            <div class="d-flex gap-2 align-items-center">
              <img src="<?= e(image_url($p['main_image'], 'products')) ?>" class="rounded product-thumb" alt="">
              <div>
                <a href="<?= url('customer/product-details.php?id=' . $p['id']) ?>" class="fw-semibold text-dark text-decoration-none" target="_blank"><?= e($p['name']) ?></a>
                <div class="small text-muted">#<?= $p['id'] ?></div>
              </div>
            </div>
          </td>
          <td><?= e($p['category_name']) ?></td>
          <td class="text-end fw-semibold"><?= money($p['price']) ?><div class="small text-muted fw-normal">/ <?= e($p['price_unit']) ?></div></td>
          <td><?= (int)$p['quantity'] ?> <span class="text-muted small">(<?= (int)$p['booked'] ?> booked)</span></td>
          <td><span class="badge <?= ((int)$p['quantity'] - (int)$p['booked']) > 0 ? 'bg-success' : 'bg-danger' ?>"><?= max(0, (int)$p['quantity'] - (int)$p['booked']) ?></span></td>
          <td><?= e($p['condition']) ?></td>
          <td><?= status_badge($p['status']) ?></td>
          <td class="text-end">
            <a href="<?= url('lessor/edit-product.php?id=' . $p['id']) ?>" class="btn btn-sm btn-outline-primary"><i class="fas fa-pen"></i></a>
          </td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
<div class="d-flex gap-2 mt-3">
  <select name="bulk" class="form-select form-select-sm" style="width:auto" required>
    <option value="">Bulk action...</option>
    <option value="activate">Set active</option>
    <option value="deactivate">Set inactive</option>
    <option value="delete">Delete</option>
  </select>
  <button class="btn btn-sm btn-outline-secondary" onclick="return confirm('Apply bulk action?')">Apply</button>
</div>
</form>
<?php require __DIR__ . '/../includes/dash-end.php'; ?>