<footer class="site-footer mt-5">
  <div class="container">
    <div class="row g-4 py-4">
      <div class="col-md-4">
        <div class="brand-mark mb-2"><i class="fas fa-gears"></i> <strong><?= e(BRAND_NAME) ?></strong></div>
        <p class="small text-white-50 mb-1"><?= e(APP_NAME) ?></p>
        <p class="small text-white-50"><?= e(get_setting('system_address')) ?><br><?= e(get_setting('system_phone')) ?></p>
      </div>
      <div class="col-md-4">
        <h6 class="text-uppercase text-warning">Quick Links</h6>
        <ul class="list-unstyled small">
          <li><a href="<?= url('index.php') ?>">Home</a></li>
          <li><a href="<?= url('customer/products.php') ?>">Browse Equipment</a></li>
          <li><a href="<?= url('shop/index.php') ?>">Browse Shops</a></li>
          <li><a href="<?= url('auth/lessor-register.php') ?>">Become a Lessor</a></li>
        </ul>
      </div>
      <div class="col-md-4">
        <h6 class="text-uppercase text-warning">Contact</h6>
        <p class="small text-white-50 mb-1"><i class="fas fa-envelope me-2"></i><?= e(get_setting('system_email')) ?></p>
        <p class="small text-white-50"><i class="fas fa-phone me-2"></i><?= e(get_setting('system_phone')) ?></p>
      </div>
    </div>
    <div class="border-top border-secondary py-3 text-center small text-white-50">
      &copy; <?= date('Y') ?> <?= e(BRAND_NAME) ?>. <?= e(site_text('footer_text', 'All rights reserved.')) ?>
    </div>
  </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="<?= url('assets/js/app.js') ?>"></script>
</body>
</html>
