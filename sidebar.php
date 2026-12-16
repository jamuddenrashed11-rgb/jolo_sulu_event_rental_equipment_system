<?php
// Dashboard sidebar. Define $active before including. Role from session.
$role = $_SESSION['role'] ?? '';
$active = $active ?? '';
$profilePic = current_profile_picture($role);

$menus = [
    'admin' => [
        ['dashboard.php', 'Dashboard', 'fa-gauge'],
        ['lessors.php', 'Manage Lessors', 'fa-store'],
        ['customers.php', 'Manage Customers', 'fa-users'],
        ['users.php', 'Manage Users', 'fa-user-shield'],
        ['products.php', 'Manage Equipment', 'fa-boxes-stacked'],
        ['categories.php', 'Manage Categories', 'fa-list'],
        ['rentals.php', 'Manage Rentals', 'fa-receipt'],
        ['payments.php', 'Manage Payments', 'fa-money-bill-transfer'],
        ['reviews.php', 'Manage Reviews', 'fa-star'],
        ['reports.php', 'Reports', 'fa-chart-column'],
        ['activity-logs.php', 'Activity Logs', 'fa-clock-rotate-left'],
        ['settings.php', 'System Settings', 'fa-gear'],
    ],
    'lessor' => [
        ['dashboard.php', 'Dashboard', 'fa-gauge'],
        ['shop.php', 'My Shop', 'fa-store'],
        ['products.php', 'Products / Equipment', 'fa-boxes-stacked'],
        ['add-product.php', 'Add Equipment', 'fa-circle-plus'],
        ['rentals.php', 'Rentals', 'fa-receipt'],
        ['customers.php', 'Customers', 'fa-users'],
        ['payments.php', 'Payments', 'fa-money-bill-transfer'],
        ['reviews.php', 'Reviews', 'fa-star'],
        ['messages.php', 'Messages', 'fa-envelope'],
        ['reports.php', 'Reports', 'fa-chart-column'],
        ['payment-settings.php', 'Payment Settings', 'fa-wallet'],
        ['settings.php', 'Profile Settings', 'fa-user-gear'],
    ],
    'customer' => [
        ['dashboard.php', 'Dashboard', 'fa-gauge'],
        ['products.php', 'Browse Equipment', 'fa-magnifying-glass'],
        ['cart.php', 'Rental Cart', 'fa-shopping-cart'],
        ['rentals.php', 'My Rentals', 'fa-receipt'],
        ['payments.php', 'Payments', 'fa-money-bill-transfer'],
        ['favorites.php', 'Favorites', 'fa-heart'],
        ['followed-shops.php', 'Followed Shops', 'fa-store'],
        ['messages.php', 'Messages', 'fa-envelope'],
        ['profile.php', 'Profile Settings', 'fa-user-gear'],
    ],
];
$menus[$role] = $menus[$role] ?? [];
?>
<aside class="dash-sidebar" id="dashSidebar">
  <div class="sidebar-profile text-center py-3">
    <img src="<?= e($profilePic) ?>" class="rounded-circle sidebar-avatar" alt="avatar">
    <div class="small text-white mt-2 fw-semibold text-truncate px-2"><?= e($_SESSION['username'] ?? '') ?></div>
    <span class="badge bg-warning text-dark text-uppercase"><?= e($role) ?></span>
  </div>
  <nav class="nav flex-column">
    <?php foreach ($menus[$role] as [$file, $label, $icon]): ?>
      <a class="nav-link sidebar-link <?= $active === $file ? 'active' : '' ?>" href="<?= url(($role === 'admin' ? 'admin' : ($role === 'lessor' ? 'lessor' : 'customer')) . '/' . $file) ?>">
        <i class="fas <?= $icon ?> me-2"></i><?= e($label) ?>
      </a>
    <?php endforeach; ?>
    <a class="nav-link sidebar-link text-danger" href="<?= url('auth/logout.php') ?>"><i class="fas fa-right-from-bracket me-2"></i>Logout</a>
  </nav>
</aside>
