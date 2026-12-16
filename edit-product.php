<?php
require_once __DIR__ . '/../config/config.php';
require_lessor();
$lid = (int)$_SESSION['lessor_id'];
$id = (int)($_GET['id'] ?? 0);
$lid2 = assert_lessor_owns_equipment($id);
$errors = [];
$old = [];

$categories = db()->query("SELECT id,name FROM categories WHERE status=1 ORDER BY name")->fetchAll();

$st = db()->prepare('SELECT * FROM equipment WHERE id=?');
$st->execute([$id]);
$p = $st->fetch();
$st = db()->prepare('SELECT * FROM equipment_images WHERE equipment_id=? ORDER BY sort_order');
$st->execute([$id]);
$pics = $st->fetchAll();

if (is_post()) {
    verify_csrf();
    $old = $_POST;
    $name = trim($_POST['name'] ?? '');
    $cat = (int)($_POST['category_id'] ?? 0);
    $price = $_POST['price'] ?? '';
    $priceUnit = trim($_POST['price_unit'] ?? 'day');
    $qty = (int)($_POST['quantity'] ?? 1);
    $cond = $_POST['condition'] ?? 'Good';
    $desc = trim($_POST['description'] ?? '');
    $status = $_POST['status'] ?? 'active';
    if ($name === '') $errors[] = 'Product name is required.';
    if ($cat <= 0 || !in_array($cat, array_column($categories, 'id'), true)) $errors[] = 'Select a valid category.';
    if (!is_numeric($price) || $price < 0) $errors[] = 'Valid rental price is required.';
    if ($qty < 1) $errors[] = 'Quantity must be at least 1.';
    if (!in_array($cond, ['New', 'Like New', 'Good', 'Fair'], true)) $errors[] = 'Invalid condition.';
    if (!in_array($status, ['active', 'inactive'], true)) $status = 'active';

    $main = null;
    if (!empty($_FILES['main_image']['name'])) {
        $main = upload_image($_FILES['main_image'], 'products');
        if (!$main) $errors[] = 'Main image could not be uploaded. Use JPG/PNG/WEBP, max 3MB.';
    }
    $extra = [];
    if (!empty($_FILES['extra_images']['name']) && is_array($_FILES['extra_images']['name'])) {
        foreach ($_FILES['extra_images']['name'] as $i => $fn) {
            if ($fn === '') continue;
            $f = ['name' => $fn, 'tmp_name' => $_FILES['extra_images']['tmp_name'][$i], 'error' => $_FILES['extra_images']['error'][$i], 'size' => $_FILES['extra_images']['size'][$i], 'type' => $_FILES['extra_images']['type'][$i]];
            $up = upload_image($f, 'products');
            if ($up) $extra[] = $up; else $errors[] = 'Additional image "' . $fn . '" was not uploaded (JPG/PNG/WEBP, max 3MB).';
        }
    }
    if (!$errors) {
        $savedOk = false;
        try {
            db()->beginTransaction();

            // delete the images the lessor ticked (only after validation passed)
            $toDelete = [];
            foreach ((array)($_POST['delete_images'] ?? []) as $di) {
                $di = (int)$di;
                $stD = db()->prepare('SELECT image FROM equipment_images WHERE id=? AND equipment_id=?');
                $stD->execute([$di, $id]);
                $img = $stD->fetchColumn();
                if ($img) {
                    $toDelete[] = $img;
                    db()->prepare('DELETE FROM equipment_images WHERE id=? AND equipment_id=?')->execute([$di, $id]);
                }
            }

            // FIX: the INSERT had 2 placeholders but 3 values -> SQLSTATE[HY093]
            $stMax = db()->prepare('SELECT COALESCE(MAX(sort_order), -1) FROM equipment_images WHERE equipment_id=?');
            $stMax->execute([$id]);
            $nextSort = (int)$stMax->fetchColumn() + 1;
            $stImg = db()->prepare('INSERT INTO equipment_images (equipment_id,image,sort_order) VALUES (?,?,?)');
            foreach ($extra as $i => $img) $stImg->execute([$id, $img, $nextSort + $i]);

            $oldMain = null;
            if ($main) {
                $stM = db()->prepare('SELECT main_image FROM equipment WHERE id=?');
                $stM->execute([$id]);
                $oldMain = $stM->fetchColumn();
            }
            $stU = db()->prepare('UPDATE equipment SET category_id=?,name=?,description=?,price=?,price_unit=?,quantity=?,`condition`=?,status=?' . ($main ? ',main_image=?' : '') . ' WHERE id=? AND lessor_id=?');
            $args = [$cat, $name, $desc, $price, $priceUnit, $qty, $cond, $status];
            if ($main) $args[] = $main;
            $args[] = $id; $args[] = $lid;
            $stU->execute($args);
            db()->commit();
            $savedOk = true;

            // remove old files only after the database was saved successfully
            foreach ($toDelete as $f) delete_upload('products', $f);
            if ($oldMain) delete_upload('products', $oldMain);
        } catch (Throwable $ex) {
            if (db()->inTransaction()) db()->rollBack();
            $errors[] = 'Could not save the equipment: ' . $ex->getMessage();
        }
        if ($savedOk) {
            log_activity('product_update', "Equipment updated: $name (#$id)");
            flash_set('success', 'Equipment updated successfully.');
            redirect('lessor/edit-product.php?id=' . $id);
        }
    }
    // validation/DB failed: discard the files that were just uploaded
    if ($main) delete_upload('products', $main);
    foreach ($extra as $img) delete_upload('products', $img);
}

$active = 'products.php';
$pageTitle = 'Edit Equipment';
$breadcrumbs = [['label' => 'Products', 'url' => url('lessor/products.php')], ['label' => 'Edit ' . (int)$id]];
require __DIR__ . '/../includes/dash-start.php';
?>
<h4 class="fw-bold mb-3"><i class="fas fa-pen me-2 text-warning"></i>Edit Equipment #<?= $id ?></h4>
<?php if ($errors): ?><div class="alert alert-danger py-2 small"><ul class="mb-0 ps-3"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form method="post" enctype="multipart/form-data" class="card border-0 shadow-sm">
  <?= csrf_field() ?>
  <div class="card-body">
    <div class="row g-3">
      <div class="col-md-8 mb-3"><label class="form-label">Product Name*</label><input name="name" class="form-control" value="<?= e($old['name'] ?? $p['name']) ?>" required></div>
      <div class="col-md-4 mb-3"><label class="form-label">Category*</label>
        <select name="category_id" class="form-select" required>
          <?php foreach ($categories as $c): ?><option value="<?= $c['id'] ?>" <?= (int)($old['category_id'] ?? $p['category_id']) === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-3 mb-3"><label class="form-label">Rental Price (₱)*</label><input type="number" step="0.01" min="0" name="price" class="form-control" value="<?= e($old['price'] ?? $p['price']) ?>" required></div>
      <div class="col-md-3 mb-3"><label class="form-label">Price Unit*</label><input name="price_unit" class="form-control" value="<?= e($old['price_unit'] ?? $p['price_unit']) ?>" required></div>
      <div class="col-md-3 mb-3"><label class="form-label">Quantity*</label><input type="number" min="1" name="quantity" class="form-control" value="<?= e($old['quantity'] ?? $p['quantity']) ?>" required></div>
      <div class="col-md-3 mb-3"><label class="form-label">Status</label>
        <select name="status" class="form-select"><?php $curStatus = $old['status'] ?? $p['status']; ?><option value="active" <?= $curStatus === 'active' ? 'selected' : '' ?>>Active</option><option value="inactive" <?= $curStatus === 'inactive' ? 'selected' : '' ?>>Inactive</option></select>
      </div>
      <div class="col-md-3 mb-3"><label class="form-label">Condition</label>
        <select name="condition" class="form-select"><?php foreach (['New','Like New','Good','Fair'] as $c): ?><option <?= ($old['condition'] ?? $p['condition']) === $c ? 'selected' : '' ?>><?= $c ?></option><?php endforeach; ?></select>
      </div>
      <div class="col-12 mb-3"><label class="form-label">Description</label><textarea name="description" class="form-control" rows="3"><?= e($old['description'] ?? $p['description']) ?></textarea></div>

      <div class="col-md-6 mb-3">
        <label class="form-label">Current Main Image</label>
        <div class="d-flex align-items-center gap-2">
          <img src="<?= e(image_url($p['main_image'], 'products')) ?>" class="rounded border" style="height:80px" alt="">
          <div>Replace: <input type="file" name="main_image" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.webp"></div>
        </div>
      </div>
      <div class="col-md-6 mb-3"><label class="form-label">Add More Images</label><input type="file" name="extra_images[]" class="form-control" accept=".jpg,.jpeg,.png,.webp" multiple></div>

      <?php if ($pics): ?>
      <div class="col-12 mb-3">
        <label class="form-label">Existing Additional Images</label>
        <div class="d-flex gap-2 flex-wrap">
          <?php foreach ($pics as $pi): ?>
            <div class="border rounded p-1 text-center" style="width:110px">
              <img src="<?= e(image_url($pi['image'], 'products')) ?>" style="height:60px" class="w-100 object-fit-cover rounded" alt="">
              <div class="form-check form-switch mt-1">
                <input class="form-check-input" type="checkbox" name="delete_images[]" value="<?= $pi['id'] ?>" id="delimg<?= $pi['id'] ?>">
                <label class="form-check-label small" for="delimg<?= $pi['id'] ?>">Delete</label>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>
    </div>
    <button class="btn btn-primary fw-semibold"><i class="fas fa-save me-2"></i>Update Equipment</button>
    <a href="<?= url('lessor/products.php') ?>" class="btn btn-outline-secondary">Cancel</a>
  </div>
</form>
<?php require __DIR__ . '/../includes/dash-end.php'; ?>