<?php
require_once __DIR__ . '/../config/config.php';
require_lessor();
$lid = (int)$_SESSION['lessor_id'];
$errors = [];
$old = [];

$categories = db()->query("SELECT id,name FROM categories WHERE status=1 ORDER BY name")->fetchAll();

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
    if ($name === '') $errors[] = 'Product name is required.';
    if ($cat <= 0 || !in_array($cat, array_column($categories, 'id'), true)) $errors[] = 'Select a valid category.';
    if (!is_numeric($price) || $price < 0) $errors[] = 'Valid rental price is required.';
    if ($qty < 1) $errors[] = 'Quantity must be at least 1.';
    if (!in_array($cond, ['New', 'Like New', 'Good', 'Fair'], true)) $errors[] = 'Invalid condition.';

    $main = null;
    if (!empty($_FILES['main_image']['name'])) {
        $main = upload_image($_FILES['main_image'], 'products');
        if (!$main) $errors[] = 'Main image could not be uploaded. Use JPG/PNG/WEBP, max 3MB.';
    } else {
        $errors[] = 'Main image is required.';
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
        db()->beginTransaction();
        $st = db()->prepare("INSERT INTO equipment (lessor_id,category_id,name,description,price,price_unit,quantity,available_quantity,`condition`,status,main_image)
            VALUES (?,?,?,?,?,?,?,?,?,'active',?)");
        $st->execute([$lid, $cat, $name, $desc, $price, $priceUnit, $qty, $qty, $cond, $main]);
        $eid = (int)db()->lastInsertId();
        $stImg = db()->prepare('INSERT INTO equipment_images (equipment_id,image,sort_order) VALUES (?,?,?)');
        foreach ($extra as $i => $img) $stImg->execute([$eid, $img, $i]);
        db()->commit();
        log_activity('product_create', "Equipment added: $name (#$eid)");
        flash_set('success', 'Equipment "' . $name . '" added successfully.');
        redirect('lessor/products.php');
    }
    if ($main) delete_upload('products', $main);
    foreach ($extra as $img) delete_upload('products', $img);
}

$active = 'add-product.php';
$pageTitle = 'Add Equipment';
$breadcrumbs = [['label' => 'Products', 'url' => url('lessor/products.php')], ['label' => 'Add Equipment']];
require __DIR__ . '/../includes/dash-start.php';
?>
<h4 class="fw-bold mb-3"><i class="fas fa-circle-plus me-2 text-warning"></i>Add Equipment</h4>
<?php if ($errors): ?><div class="alert alert-danger py-2 small"><ul class="mb-0 ps-3"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form method="post" enctype="multipart/form-data" class="card border-0 shadow-sm">
  <?= csrf_field() ?>
  <div class="card-body">
    <div class="row g-3">
      <div class="col-md-8 mb-3"><label class="form-label">Product Name*</label><input name="name" class="form-control" value="<?= e($old['name'] ?? '') ?>" required placeholder="e.g. White Plastic Monoblock Chair"></div>
      <div class="col-md-4 mb-3"><label class="form-label">Category*</label>
        <select name="category_id" class="form-select" required>
          <option value="">Select category...</option>
          <?php foreach ($categories as $c): ?><option value="<?= $c['id'] ?>" <?= (int)($old['category_id'] ?? 0) === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-3 mb-3"><label class="form-label">Rental Price (₱)*</label><input type="number" step="0.01" min="0" name="price" class="form-control" value="<?= e($old['price'] ?? '') ?>" required></div>
      <div class="col-md-3 mb-3"><label class="form-label">Price Unit*</label><input name="price_unit" class="form-control" value="<?= e($old['price_unit'] ?? 'day') ?>" placeholder="day / set / chair/day"></div>
      <div class="col-md-3 mb-3"><label class="form-label">Quantity*</label><input type="number" min="1" name="quantity" class="form-control" value="<?= e($old['quantity'] ?? '1') ?>" required></div>
      <div class="col-md-3 mb-3"><label class="form-label">Condition</label>
        <select name="condition" class="form-select"><?php foreach (['New','Like New','Good','Fair'] as $c): ?><option <?= ($old['condition'] ?? 'Good') === $c ? 'selected' : '' ?>><?= $c ?></option><?php endforeach; ?></select>
      </div>
      <div class="col-12 mb-3"><label class="form-label">Description</label><textarea name="description" class="form-control" rows="3"><?= e($old['description'] ?? '') ?></textarea></div>
      <div class="col-md-6 mb-3"><label class="form-label">Main Image* (JPG/PNG/WEBP, max 3MB)</label><input type="file" name="main_image" class="form-control" accept=".jpg,.jpeg,.png,.webp" required></div>
      <div class="col-md-6 mb-3"><label class="form-label">Additional Images (optional, multi-select)</label><input type="file" name="extra_images[]" class="form-control" accept=".jpg,.jpeg,.png,.webp" multiple></div>
    </div>
    <button class="btn btn-primary fw-semibold"><i class="fas fa-save me-2"></i>Save Equipment</button>
  </div>
</form>
<?php require __DIR__ . '/../includes/dash-end.php'; ?>