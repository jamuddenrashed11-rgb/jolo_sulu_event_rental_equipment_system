<?php
require_once __DIR__ . '/../config/config.php';
require_admin();

if (is_post()) {
    verify_csrf();
    $uid = (int)($_POST['user_id'] ?? 0);
    $action = $_POST['action'] ?? '';
    $st = db()->prepare('SELECT * FROM users WHERE id=?');
    $st->execute([$uid]);
    $u = $st->fetch();
    if ($u) {
        if ($action === 'suspend') {
            db()->prepare("UPDATE users SET status='suspended' WHERE id=?")->execute([$uid]);
            if ($u['role'] === 'lessor') db()->prepare("UPDATE lessors SET status='suspended' WHERE user_id=?")->execute([$uid]);
            notify($uid, 'Account Suspended', 'Your account has been suspended.', '');
            log_activity('user_suspend', "Admin suspended user @{$u['username']}");
            flash_set('warning', 'User suspended.');
        } elseif ($action === 'activate') {
            db()->prepare("UPDATE users SET status='active' WHERE id=?")->execute([$uid]);
            if ($u['role'] === 'lessor') db()->prepare("UPDATE lessors SET status='approved' WHERE user_id=?")->execute([$uid]);
            notify($uid, 'Account Activated', 'Your account has been activated.', '');
            log_activity('user_activate', "Admin activated user @{$u['username']}");
            flash_set('success', 'User activated.');
        } elseif ($action === 'delete') {
            db()->prepare('DELETE FROM users WHERE id=?')->execute([$uid]);
            log_activity('user_delete', "Admin deleted user @{$u['username']}");
            flash_set('info', 'User deleted.');
        }
    }
    redirect('admin/users.php');
}

$filter = $_GET['role'] ?? '';
$sql = 'SELECT u.*, l.shop_name, c.first_name, c.last_name FROM users u
  LEFT JOIN lessors l ON l.user_id=u.id LEFT JOIN customers c ON c.user_id=u.id';
$params = [];
if ($filter !== '') { $sql .= ' WHERE u.role=?'; $params[] = $filter; }
$sql .= ' ORDER BY u.created_at DESC';
$st = db()->prepare($sql);
$st->execute($params);
$rows = $st->fetchAll();

$active = 'users.php';
$pageTitle = 'Manage Users';
$breadcrumbs = [['label' => 'Manage Users']];
require __DIR__ . '/../includes/dash-start.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h4 class="fw-bold mb-0"><i class="fas fa-user-shield me-2 text-warning"></i>Users</h4>
  <div class="btn-group btn-group-sm">
    <?php foreach (['' => 'All', 'admin' => 'Admins', 'lessor' => 'Lessors', 'customer' => 'Customers'] as $k => $lbl): ?>
      <a class="btn btn-outline-secondary <?= $filter === $k ? 'active' : '' ?>" href="<?= url('admin/users.php' . ($k ? '?role=' . $k : '')) ?>"><?= $lbl ?></a>
    <?php endforeach; ?>
  </div>
</div>
<div class="card border-0 shadow-sm">
  <div class="table-responsive">
    <table class="table align-middle mb-0">
      <thead class="table-light"><tr><th>User</th><th>Email</th><th>Role</th><th>Display Name</th><th>Status</th><th>Created</th><th></th></tr></thead>
      <tbody>
      <?php if (!$rows): ?><tr><td colspan="7" class="text-center text-muted py-4">No users found.</td></tr><?php else: foreach ($rows as $u): ?>
        <tr>
          <td class="fw-semibold">@<?= e($u['username']) ?></td>
          <td class="small"><?= e($u['email']) ?></td>
          <td><span class="badge bg-<?= $u['role'] === 'admin' ? 'danger' : ($u['role'] === 'lessor' ? 'info' : 'primary') ?>"><?= e($u['role']) ?></span></td>
          <td class="small"><?= e($u['shop_name'] ?? ($u['first_name'] ?? '-')) ?></td>
          <td><span class="badge bg-<?= $u['status'] === 'active' ? 'success' : ($u['status'] === 'pending' ? 'warning' : 'danger') ?>"><?= e($u['status']) ?></span></td>
          <td class="small"><?= e(date('M j, Y', strtotime($u['created_at']))) ?></td>
          <td>
            <?php if ($u['role'] !== 'admin'): ?>
              <div class="d-flex gap-1 justify-content-end">
                <?php if ($u['status'] === 'active' || $u['status'] === 'pending'): ?>
                  <form method="post"><?= csrf_field() ?><input type="hidden" name="user_id" value="<?= $u['id'] ?>"><input type="hidden" name="action" value="suspend"><button class="btn btn-sm btn-warning" onclick="return confirm('Suspend?')">Suspend</button></form>
                <?php else: ?>
                  <form method="post"><?= csrf_field() ?><input type="hidden" name="user_id" value="<?= $u['id'] ?>"><input type="hidden" name="action" value="activate"><button class="btn btn-sm btn-success">Activate</button></form>
                <?php endif; ?>
                <form method="post" onsubmit="return confirm('Delete?')"><?= csrf_field() ?><input type="hidden" name="user_id" value="<?= $u['id'] ?>"><input type="hidden" name="action" value="delete"><button class="btn btn-sm btn-outline-danger"><i class="fas fa-trash"></i></button></form>
              </div>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require __DIR__ . '/../includes/dash-end.php'; ?>