/* SULU EVENT RENTAL - shared frontend behaviors */
(function () {
  'use strict';

  const API = BASE_URL + '/api/';

  function toast(msg, type) {
    type = type || 'success';
    let c = document.querySelector('.toast-container');
    if (!c) { c = document.createElement('div'); c.className = 'toast-container position-fixed top-0 end-0 p-3'; c.style.zIndex = 9999; document.body.appendChild(c); }
    const el = document.createElement('div');
    el.className = 'toast align-items-center text-bg-' + type + ' border-0 show';
    el.innerHTML = '<div class="d-flex"><div class="toast-body">' + msg + '</div><button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button></div>';
    c.appendChild(el);
    setTimeout(function () { el.remove(); }, 4200);
  }

  function ajax(url, data, cb) {
    const opts = { method: 'POST', headers: { 'X-CSRF-Token': CSRF } };
    const fd = new FormData();
    Object.keys(data || {}).forEach(function (k) { fd.append(k, data[k]); });
    opts.body = fd;
    fetch(API + url, opts)
      .then(function (r) { return r.json().then(function (j) { return { status: r.status, body: j }; }); })
      .then(function (res) {
        if (res.status === 401) { window.location = BASE_URL + '/auth/login.php?next=' + encodeURIComponent(window.location.pathname + window.location.search); return; }
        cb(res.body, res.status);
      })
      .catch(function () { toast('Network error. Please try again.', 'danger'); });
  }

  /* ---------- Favorites + Follows ---------- */
  document.addEventListener('click', function (e) {
    const fav = e.target.closest('.fav-btn');
    if (fav) {
      e.preventDefault();
      ajax('favorites.php', { action: 'fav', equipment_id: fav.dataset.eid }, function (res) {
        if (!res.ok) return toast(res.error || 'Error', 'danger');
        const icon = fav.querySelector('i');
        icon.className = (res.fav ? 'fas' : 'far') + ' fa-heart';
        fav.classList.toggle('active', res.fav);
        toast(res.message);
      });
      return;
    }
    const fl = e.target.closest('.follow-btn');
    if (fl) {
      e.preventDefault();
      ajax('favorites.php', { action: 'follow', lessor_id: fl.dataset.lessor }, function (res) {
        if (!res.ok) return toast(res.error || 'Error', 'danger');
        fl.textContent = res.follow ? 'Following' : 'Follow';
        fl.className = fl.className.replace(/btn-\S+/g, '') + (res.follow ? 'btn-success' : 'btn-outline-primary') + ' btn btn-sm';
        toast(res.message);
      });
    }
  });

  /* ---------- Map auto-init ---------- */
  function initMap(el) {
    if (!window.L) return;
    const lat = parseFloat(el.dataset.lat), lng = parseFloat(el.dataset.lng);
    if (isNaN(lat) || isNaN(lng)) return;
    const map = L.map(el).setView([lat, lng], 13);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '&copy; OpenStreetMap' }).addTo(map);
    L.marker([lat, lng]).addTo(map).bindPopup(el.dataset.label || 'Location').openPopup();
  }

  document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('#shopMap,#rentalMap,[data-map]').forEach(initMap);
  });

  /* ---------- Product details: qty, estimate, availability ---------- */
  document.addEventListener('DOMContentLoaded', function () {
    const qty = document.getElementById('qtyInput');
    const rd = document.getElementById('rentalDate');
    const td = document.getElementById('returnDate');
    const est = document.getElementById('estTotal');
    const msg = document.getElementById('availMsg');
    const addBtn = document.getElementById('addToCartBtn');
    const rentBtn = document.getElementById('rentNowBtn');
    if (!qty || !rd || !td) return;

    const pd = window.productDetail || { id: 0, price: 0, max: 0 };
    const pricePer = pd.price || 0;

    function daysDiff() {
      if (!rd.value || !td.value) return 1;
      const a = new Date(rd.value), b = new Date(td.value);
      return Math.max(1, Math.round((b - a) / 86400000));
    }

    function calc() {
      const estTotal = pricePer * parseInt(qty.value || 1, 10) * daysDiff();
      if (est) est.textContent = '₱' + estTotal.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function refreshAvail() {
      if (!rd.value || !td.value) return;
      fetch(API + 'availability.php?equipment_id=' + pd.id + '&rental_date=' + rd.value + '&return_date=' + td.value + '&quantity=' + (parseInt(qty.value, 10) || 1))
        .then(function (r) { return r.json(); })
        .then(function (j) {
          if (!j.ok) { if (msg) msg.innerHTML = '<span class="text-danger">' + (j.error || 'Invalid dates') + '</span>'; return; }
          qty.max = Math.max(1, j.max);
          if (parseInt(qty.value, 10) > j.max) qty.value = Math.max(1, j.max);
          pd.max = j.max;
          calc();
          if (!j.available) {
            if (msg) msg.innerHTML = '<span class="text-danger">Only ' + j.max + ' available for these dates.</span>';
            if (addBtn) addBtn.disabled = true;
            if (rentBtn) rentBtn.disabled = true;
          } else {
            if (msg) msg.innerHTML = '<span class="text-success">' + j.max + ' unit(s) available for these dates.</span>';
            if (addBtn) addBtn.disabled = false;
            if (rentBtn) rentBtn.disabled = false;
          }
        })
        .catch(function () {});
    }

    const dec = document.getElementById('qtyMinus');
    const inc = document.getElementById('qtyPlus');
    if (dec) dec.addEventListener('click', function () { qty.value = Math.max(1, parseInt(qty.value, 10) - 1); refreshAvail(); });
    if (inc) inc.addEventListener('click', function () { qty.value = Math.min(pd.max || 1, parseInt(qty.value, 10) + 1); refreshAvail(); });
    qty.addEventListener('change', refreshAvail);
    rd.addEventListener('change', refreshAvail);
    td.addEventListener('change', refreshAvail);

    function addToCart(goNow) {
      if (addBtn && addBtn.disabled) return;
      ajax('cart.php', {
        action: 'add', equipment_id: pd.id, quantity: qty.value,
        rental_date: rd.value, return_date: td.value,
      }, function (res) {
        if (!res.ok) return toast(res.error || 'Cannot add to cart.', 'danger');
        toast(res.message);
        const badge = document.querySelector('.badge-count[data-badge=cart]');
        if (badge) badge.textContent = res.cart_count;
        if (goNow) window.location = BASE_URL + '/customer/cart.php';
      });
    }

    if (addBtn) addBtn.addEventListener('click', function () { addToCart(false); });
    if (rentBtn) rentBtn.addEventListener('click', function () { addToCart(true); });
    refreshAvail();
  });
})();