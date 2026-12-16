<?php
// expects header.php loaded
$profilePic = current_profile_picture($_SESSION['role'] ?? 'guest');
?>
<nav class="navbar navbar-expand-lg navbar-dark topbar sticky-top">
  <div class="container">
    <a class="navbar-brand fw-bold" href="<?= url('index.php') ?>">
      <span class="brand-mark"><i class="fas fa-gears"></i></span>
      <?= e(BRAND_NAME) ?>
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="mainNav">
      <form class="d-flex mx-lg-3 my-2 my-lg-0 search-form" action="<?= url('customer/products.php') ?>" method="get" role="search">
        <div class="input-group">
          <input class="form-control" type="search" name="q" placeholder="Search equipment, shops..." value="<?= e($_GET['q'] ?? '') ?>" aria-label="Search">
          <button class="btn btn-gold" type="submit"><i class="fas fa-search"></i></button>
        </div>
      </form>
      <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-2">
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown"><i class="fas fa-list"></i> Categories</a>
          <ul class="dropdown-menu dropdown-menu-end">
            <?php foreach ($navCategories as $c): ?>
            <li><a class="dropdown-item" href="<?= url('customer/products.php?category=' . $c['id']) ?>"><?= e($c['name']) ?></a></li>
            <?php endforeach; ?>
          </ul>
        </li>
        <?php if (!is_logged_in()): ?>
          <li class="nav-item"><a class="nav-link" href="<?= url('auth/login.php') ?>">Login</a></li>
          <li class="nav-item"><a class="btn btn-gold btn-sm fw-semibold px-3" href="<?= url('auth/register.php') ?>">Register</a></li>
        <?php else:
          $role = $_SESSION['role'];
          $dash = $role === 'admin' ? 'admin/dashboard.php' : ($role === 'lessor' ? 'lessor/dashboard.php' : 'customer/dashboard.php');
        ?>
          <?php if ($role === 'customer'): ?>
          <li class="nav-item">
            <a class="nav-link position-relative" href="<?= url('customer/cart.php') ?>" title="Cart">
              <i class="fas fa-shopping-cart"></i>
              <?php if ($cartItems > 0): ?><span class="badge rounded-pill bg-danger badge-count" data-badge="cart"><?= $cartItems ?></span><?php endif; ?>
            </a>
          </li>
          <?php endif; ?>
          <li class="nav-item dropdown">
            <a class="nav-link position-relative" href="#" data-bs-toggle="dropdown" title="Notifications">
              <i class="fas fa-bell"></i>
              <?php if ($unreadNotif > 0): ?><span class="badge rounded-pill bg-danger badge-count"><?= $unreadNotif ?></span><?php endif; ?>
            </a>
            <ul class="dropdown-menu dropdown-menu-end notif-menu" style="min-width:320px">
              <li class="dropdown-header">Notifications</li>
              <li class="dropdown-item-text small text-muted px-3 pb-2">
                <a href="<?= url(($role === 'customer' ? 'customer' : ($role === 'lessor' ? 'lessor' : 'admin')) . '/notifications.php') ?>">View all</a>
              </li>
              <?php
              $nst = db()->prepare('SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 8');
              $nst->execute([$_SESSION['user_id']]);
              $notifs = $nst->fetchAll();
              if (!$notifs): ?>
                <li><span class="dropdown-item-text text-muted">No notifications yet.</span></li>
              <?php else: foreach ($notifs as $n): ?>
                <li><a class="dropdown-item small <?= $n['is_read'] ? '' : 'fw-bold' ?>" href="<?= e($n['link'] ? url($n['link']) : '#') ?>">
                  <?= e($n['title']) ?><br><span class="text-muted fw-normal"><?= e($n['message']) ?></span>
                </a></li>
              <?php endforeach; endif; ?>
            </ul>
          </li>
          <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" data-bs-toggle="dropdown">
              <img src="<?= e($profilePic) ?>" class="rounded-circle nav-avatar" alt="avatar">
            </a>
            <ul class="dropdown-menu dropdown-menu-end">
              <li><span class="dropdown-item-text fw-semibold"><?= e($_SESSION['username']) ?></span></li>
              <li><hr class="dropdown-divider"></li>
              <li><a class="dropdown-item" href="<?= url($dash) ?>"><i class="fas fa-gauge me-2"></i>Dashboard</a></li>
              <?php if ($role === 'customer'): ?>
                <li><a class="dropdown-item" href="<?= url('customer/profile.php') ?>"><i class="fas fa-user me-2"></i>Profile</a></li>
                <li><a class="dropdown-item" href="<?= url('customer/rentals.php') ?>"><i class="fas fa-receipt me-2"></i>My Rentals</a></li>
              <?php elseif ($role === 'lessor'): ?>
                <li><a class="dropdown-item" href="<?= url('lessor/settings.php') ?>"><i class="fas fa-user-gear me-2"></i>Settings</a></li>
              <?php else: ?>
                <li><a class="dropdown-item" href="<?= url('admin/settings.php') ?>"><i class="fas fa-gear me-2"></i>Settings</a></li>
              <?php endif; ?>
              <li><hr class="dropdown-divider"></li>
              <li><a class="dropdown-item text-danger" href="<?= url('auth/logout.php') ?>"><i class="fas fa-right-from-bracket me-2"></i>Logout</a></li>
            </ul>
          </li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>
