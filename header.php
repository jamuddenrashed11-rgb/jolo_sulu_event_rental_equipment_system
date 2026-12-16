<?php
require_once __DIR__ . '/../config/config.php';
$flash = flash_get();
$unreadNotif = 0;
$unreadMsg = 0;
$cartItems = 0;
if (is_logged_in()) {
    $unreadNotif = unread_notifications((int)$_SESSION['user_id']);
    $unreadMsg = unread_messages($_SESSION['role'], (int)$_SESSION['user_id']);
    if (is_customer() && !empty($_SESSION['customer_id'])) {
        $cartItems = cart_count((int)$_SESSION['customer_id']);
    }
}
$navCategories = db()->query('SELECT id, name, slug FROM categories WHERE status = 1 ORDER BY name')->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle ?? BRAND_NAME) ?> | <?= e(BRAND_NAME) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
<link href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" rel="stylesheet">
<link href="<?= url('assets/css/style.css') ?>" rel="stylesheet">
<script>const BASE_URL = '<?= e(BASE_URL) ?>'; const CSRF = '<?= e(csrf_token()) ?>';</script>
</head>
<body>
<?php if ($flash): ?>
<?php $fT = $flash['type'] === 'danger' ? 'danger' : ($flash['type'] === 'warning' ? 'warning' : ($flash['type'] === 'info' ? 'info' : 'success')); ?>
<div class="toast-container position-fixed top-0 end-0 p-3" style="z-index:9999">
  <div class="toast align-items-center text-bg-<?= e($fT) ?> border-0 show" role="alert">
    <div class="d-flex">
      <div class="toast-body"><i class="fas fa-info-circle me-1"></i> <?= e($flash['msg']) ?></div>
      <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
    </div>
  </div>
</div>
<?php endif; ?>
