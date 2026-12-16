<?php
require_once __DIR__ . '/../config/config.php';
require_admin();

if (is_post()) {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'create') {
        $name = trim($_POST['name'] ?? '');
        $icon = trim($_POST['icon'] ?? 'fa-box');
        if ($name !== '') {
            db()->prepare('INSERT INTO categories (name,slug,icon) VALUES (?,?,?)')->execute([$name, slugify($name) . '-' . time(), $icon]);
            log_activity('category_create', "Category created: $name");
            flash_set('success', 'Category added.');
        } else {
            flash_set('danger', 'Name is required.');
        }
    } elseif ($action === 'update') {
        $cid = (int)($_POST['category_id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $icon = trim($_POST['icon'] ?? 'fa-box');
        $status = (int)($_POST['status'] ?? 1);
        if ($name !== '') {
            db()->prepare('UPDATE categories SET name=?, icon=?, status=? WHERE id=?')->execute([$name, $icon, $status, $cid]);
            log_activity('category_update', "Category updated: $name");
            flash_set('success', 'Category updated.');
        }
    } elseif ($action === 'delete') {
        $cid = (int)($_POST['category_id'] ?? 0);
        $cnt = db()->prepare('SELECT COUNT(*) FROM equipment WHERE category_id=?');
        $cnt->execute([$cid]);
        if ((int)$cnt->fetchColumn() > 0) {
            flash_set('warning', 'Cannot delete: equipment still uses this category. Deactivate it instead.');
        } else {
            db()->prepare('DELETE FROM categories WHERE id=?')->execute([$cid]);
            flash_set('info', 'Category deleted.');
        }
    }
    redirect('admin/categories.php');
}

$rows = db()->query("SELECT c.*, (SELECT COUNT(*) FROM equipment e WHERE e.category_id=c.id) eq_count FROM categories c ORDER BY c.name")->fetchAll();

$active = 'categories.php';
$pageTitle = 'Manage Categories';
$breadcrumbs = [['label' => 'Manage Categories']];
require __DIR__ . '/../includes/dash-start.php';
?>
<div class="row g-4">
  <div class="col-lg-4">
    <div class="card border-0 shadow-sm">
      <div class="card-header bg-white fw-semibold">Add Category</div>
      <div class="card-body">
        <form method="post"><?= csrf_field() ?>
          <input type="hidden" name="action" value="create">
          <div class="mb-3"><label class="form-label">Name*</label><input name="name" class="form-control" required></div>
          <div class="mb-3"><label class="form-label">Font Awesome icon</label><input name="icon" class="form-control" placeholder="fa-chair" value="fa-box"></div>
          <button class="btn btn-primary w-100">Add Category</button>
        </form>
      </div>
    </div>
  </div>
  <div class="col-lg-8">
    <div class="card border-0 shadow-sm">
      <div class="table-responsive">
        <table class="table align-middle mb-0">
          <thead class="table-light"><tr><th>ID</th><th>Name</th><th>Icon</th><th>Equipment</th><th>Status</th><th></th></tr></thead>
          <tbody>
          <?php foreach ($rows as $c): ?>
            <tr>
              <td><?= $c['id'] ?></td>
              <td><input name="name" class="form-control form-control-sm cname" data-id="<?= $c['id'] ?>" value="<?= e($c['name']) ?>" required></td>
              <td><input name="icon" class="form-control form-control-sm cicon" data-id="<?= $c['id'] ?>" value="<?= e($c['icon'] ?? '') ?>"></td>
              <td><?= (int)$c['eq_count'] ?></td>
              <td><select class="form-select form-select-sm cstatus" data-id="<?= $c['id'] ?>"><option value="1" <?= $c['status'] ? 'selected' : '' ?>>Active</option><option value="0" <?= !$c['status'] ? 'selected' : '' ?>>Inactive</option></select></td>
              <td class="text-end">
                <button type="button" class="btn btn-sm btn-primary upd-cat" data-id="<?= $c['id'] ?>">Save</button>
                <form method="post" onsubmit="return confirm('Delete this category?')" style="display:inline"><?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete"><input type="hidden" name="category_id" value="<?= $c['id'] ?>">
                  <button class="btn btn-sm btn-outline-danger"><i class="fas fa-trash"></i></button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<form method="post" id="catUpdateForm"><?= csrf_field() ?><input type="hidden" name="action" value="update"><input type="hidden" name="category_id" id="updCid"><input type="hidden" name="name" id="updName"><input type="hidden" name="icon" id="updIcon"><input type="hidden" name="status" id="updStatus"></form>
<?php require __DIR__ . '/../includes/dash-end.php'; ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('.upd-cat').forEach(b => b.addEventListener('click', function () {
    const id = b.dataset.id;
    document.getElementById('updCid').value = id;
    document.getElementById('updName').value = document.querySelector('.cname[data-id="' + id + '"]').value;
    document.getElementById('updIcon').value = document.querySelector('.cicon[data-id="' + id + '"]').value;
    document.getElementById('updStatus').value = document.querySelector('.cstatus[data-id="' + id + '"]').value;
    document.getElementById('catUpdateForm').submit();
  }));
});
</script>