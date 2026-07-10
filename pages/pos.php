<?php
$pageTitle = 'POS — New Order';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/layout_top.php';

$db = getDB();
$categories = $db->query("SELECT * FROM categories ORDER BY sort_order")->fetch_all(MYSQLI_ASSOC);
$menuItems  = $db->query("SELECT mi.*, c.name cat_name, c.slug cat_slug FROM menu_items mi JOIN categories c ON mi.category_id=c.id WHERE mi.status='active' ORDER BY mi.category_id, mi.name")->fetch_all(MYSQLI_ASSOC);
?>

<style>
  main { padding: 0 !important; height: calc(100vh - 57px); display: flex; overflow: hidden; }
</style>

<!-- LEFT: Product Grid -->
<div class="flex-1 flex flex-col overflow-hidden">

  <!-- Category Tabs + Search -->
  <div class="px-6 pt-5 pb-4 border-b border-border bg-white">
    <div class="flex items-center gap-4 flex-wrap">
      <div class="relative">
        <i data-lucide="search" class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-mocha"></i>
        <input id="searchInput" type="text" placeholder="Search menu…"
          class="pl-9 pr-4 py-2 text-[13px] border border-border rounded-xl bg-cream focus:outline-none focus:ring-2 focus:ring-caramel/30 focus:border-caramel w-52">
      </div>
      <div class="flex gap-2 flex-wrap">
        <button onclick="filterCat('all')" data-cat="all"
          class="cat-btn px-4 py-1.5 rounded-xl text-[13px] font-medium transition-all bg-espresso text-white">All</button>
        <?php foreach ($categories as $cat): ?>
        <button onclick="filterCat('<?= $cat['slug'] ?>')" data-cat="<?= $cat['slug'] ?>"
          class="cat-btn px-4 py-1.5 rounded-xl text-[13px] font-medium transition-all bg-latte text-mocha hover:bg-espresso hover:text-white">
          <?= htmlspecialchars($cat['name']) ?>
        </button>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <!-- Product Grid -->
  <div class="flex-1 overflow-y-auto p-6">
    <div id="productGrid" class="grid grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
      <?php foreach ($menuItems as $item):
        $isOut = $item['stock_qty'] == 0;
        $isLow = !$isOut && $item['stock_min'] > 0 && $item['stock_qty'] <= $item['stock_min'];
      ?>
      <div class="product-card bg-white rounded-2xl border shadow-card transition-all overflow-hidden <?= $isOut ? 'opacity-60 cursor-not-allowed border-red-100' : 'border-border hover:shadow-hover hover:-translate-y-0.5 cursor-pointer' ?>"
           data-cat="<?= $item['cat_slug'] ?>"
           data-name="<?= htmlspecialchars(strtolower($item['name'])) ?>"
           data-id="<?= $item['id'] ?>"
           data-name-display="<?= htmlspecialchars($item['name']) ?>"
           data-price-hot="<?= $item['price_hot'] ?? '' ?>"
           data-price-iced="<?= $item['price_iced'] ?? '' ?>"
           data-price="<?= $item['price'] ?>"
           data-has-hot="<?= $item['price_hot'] ? '1':'0' ?>"
           data-has-iced="<?= $item['price_iced'] ? '1':'0' ?>"
           data-stock="<?= $item['stock_qty'] ?>"
           data-stock-min="<?= $item['stock_min'] ?>"
           data-out="<?= $isOut ? '1':'0' ?>"
           data-low="<?= $isLow ? '1':'0' ?>"
           onclick="addToCart(this)">
        <div class="h-28 flex items-center justify-center text-4xl relative overflow-hidden"
             style="background:linear-gradient(135deg,#F4EDE5,#EDE0D2)">
          <?php 
          if (!empty($item['image_url'])) {
              $imgUrl = htmlspecialchars($item['image_url']);
              if (strpos($imgUrl, 'http') !== 0 && strpos($imgUrl, '/') !== 0) {
                  $imgUrl = '../' . $imgUrl;
              }
          } else {
              $imgUrl = "../assets/images/default_" . str_replace('-', '_', $item['cat_slug']) . ".png";
          }
          ?>
          <img src="<?= $imgUrl ?>" alt="<?= htmlspecialchars($item['name']) ?>" class="w-full h-full object-cover">
          <?php if ($item['is_featured'] && !$isOut): ?>
          <span class="absolute top-2 left-2 text-[10px] px-2 py-0.5 rounded-full bg-caramel text-white font-bold">★ Featured</span>
          <?php endif; ?>
          <?php if ($isOut): ?>
          <div class="absolute inset-0 flex items-center justify-center bg-white/60 rounded-t-2xl">
            <span class="bg-red-500 text-white text-[11px] font-bold px-3 py-1 rounded-full">Out of Stock</span>
          </div>
          <?php elseif ($isLow): ?>
          <span class="absolute top-2 right-2 text-[10px] px-2 py-0.5 rounded-full bg-amber-400 text-white font-bold">Low Stock</span>
          <?php endif; ?>
        </div>
        <div class="p-3.5">
          <p class="text-[13px] font-semibold text-[#2B2B2B] leading-tight"><?= htmlspecialchars($item['name']) ?></p>
          <p class="text-[11px] text-mocha mt-0.5"><?= htmlspecialchars($item['cat_name']) ?></p>
          <div class="mt-2 flex items-center justify-between">
            <span class="text-[13px] font-bold <?= $isOut ? 'text-red-400' : 'text-caramel' ?>">
              <?= $isOut ? 'Unavailable' : 'Rp ' . number_format($item['price'], 0, ',', '.') ?>
            </span>
            <?php if ($item['price_hot'] && $item['price_iced'] && !$isOut): ?>
            <span class="text-[10px] px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 font-semibold">Hot/Iced</span>
            <?php endif; ?>
          </div>
          <?php if (!$isOut): ?>
          <p class="text-[10.5px] text-mocha mt-1"><?= $item['stock_qty'] ?> pcs left</p>
          <?php endif; ?>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <div id="emptyState" class="hidden flex-col items-center justify-center py-20 text-center">
      <span class="text-5xl mb-4">🔍</span>
      <p class="text-mocha font-semibold">No items found</p>
    </div>
  </div>
</div>

<!-- RIGHT: Cart Panel -->
<div class="w-80 xl:w-96 bg-white border-l border-border flex flex-col shadow-lg flex-shrink-0">
  <div class="px-6 py-4 border-b border-border flex items-center justify-between">
    <h3 class="font-playfair text-lg font-bold text-espresso">Current Order</h3>
    <button onclick="clearCart()" class="text-xs text-red-400 hover:text-red-600 font-semibold transition-colors">Clear all</button>
  </div>

  <!-- Cart items scroll area — always visible, grows to fill space -->
  <div class="flex-1 overflow-y-auto px-4 py-3 min-h-0">
    <!-- Empty state (shown when cart is empty) -->
    <div id="cartEmpty" class="flex flex-col items-center justify-center h-full text-center py-10">
      <span class="text-5xl mb-3">🛒</span>
      <p class="text-mocha text-sm font-semibold">Cart is empty</p>
      <p class="text-mocha text-xs mt-1">Click a menu item to add it.</p>
    </div>
    <!-- Cart items (shown when cart has items) -->
    <div id="cartItems" class="space-y-2"></div>
  </div>

  <!-- Order Summary + Checkout — always pinned to bottom, shown/hidden via JS -->
  <div id="orderSummary" class="hidden flex-col px-5 py-4 border-t border-border space-y-2.5 bg-cream/50">
    <div class="flex justify-between text-sm text-mocha">
      <span>Subtotal</span><span id="subtotalDisplay">Rp 0</span>
    </div>
    <div class="flex justify-between text-sm text-mocha">
      <span>Tax (5%)</span><span id="taxDisplay">Rp 0</span>
    </div>
    <div class="flex justify-between font-bold text-base text-espresso border-t border-border pt-2">
      <span>Total</span><span id="totalDisplay">Rp 0</span>
    </div>

    <!-- Payment Method -->
    <div class="mt-1">
      <p class="text-[11px] font-semibold uppercase tracking-wide text-mocha mb-2">Payment Method</p>
      <div class="grid grid-cols-3 gap-2" id="paymentButtons">
        <?php foreach (['Cash','QRIS','Transfer'] as $pm): ?>
        <button type="button" data-pm="<?= $pm ?>"
          onclick="selectPayment(this)"
          class="pay-btn py-2 rounded-xl border border-border text-[12px] font-semibold cursor-pointer transition-all hover:border-caramel text-mocha">
          <?= $pm ?>
        </button>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- Notes -->
    <textarea id="orderNotes" rows="2" placeholder="Order notes (optional)…"
      class="w-full text-xs border border-border rounded-xl px-3 py-2 bg-white focus:outline-none focus:ring-2 focus:ring-caramel/30 resize-none mt-1"></textarea>

    <!-- Checkout -->
    <button onclick="submitOrder()" id="checkoutBtn"
      class="w-full py-3.5 rounded-xl font-semibold text-[14px] text-white transition-all hover:opacity-90 active:scale-95"
      style="background:linear-gradient(135deg,#C68B59,#6B4F3A);box-shadow:0 4px 14px rgba(107,79,58,.3)">
      ✓ Checkout
    </button>
  </div>
</div>

<!-- Variant Modal -->
<div id="variantModal" class="fixed inset-0 bg-black/40 backdrop-blur-sm z-50 hidden items-center justify-center">
  <div class="bg-white rounded-2xl p-6 w-80 shadow-modal modal-in">
    <h3 class="font-playfair text-lg font-bold text-espresso mb-1" id="modalItemName"></h3>
    <p class="text-xs text-mocha mb-5">Choose your preferred variant</p>
    <div class="grid grid-cols-2 gap-3">
      <button onclick="selectVariant('hot')" id="btnHot"
        class="py-3 rounded-xl border border-border font-semibold text-sm text-mocha hover:border-caramel hover:bg-latte transition-all">
        ☕ Hot
      </button>
      <button onclick="selectVariant('iced')" id="btnIced"
        class="py-3 rounded-xl border border-border font-semibold text-sm text-mocha hover:border-caramel hover:bg-latte transition-all">
        🧊 Iced
      </button>
    </div>
    <button onclick="closeVariantModal()" class="w-full mt-3 py-2 text-sm text-mocha hover:text-espresso transition-colors">Cancel</button>
  </div>
</div>

<!-- Success Modal -->
<div id="successModal" class="fixed inset-0 bg-black/40 backdrop-blur-sm z-50 hidden items-center justify-center">
  <div class="bg-white rounded-2xl p-8 w-80 text-center shadow-modal modal-in">
    <div class="text-6xl mb-4" style="animation:bounce 0.5s ease">✅</div>
    <h3 class="font-playfair text-xl font-bold text-espresso mb-1">Payment Successful!</h3>
    <p class="text-sm text-mocha mb-2" id="successOrderCode"></p>
    <p class="font-playfair text-2xl font-bold text-caramel mb-5" id="successTotal"></p>
    <p class="text-xs text-mocha mb-6">Thank you! See you again. ☕</p>
    <button onclick="closeSuccess()"
      class="w-full py-3 rounded-xl font-semibold text-white text-sm transition-all hover:opacity-90"
      style="background:linear-gradient(135deg,#C68B59,#6B4F3A)">New Order</button>
  </div>
</div>

<!-- Stock Alert Modal (dismissible, requires X click) -->
<div id="stockAlertModal" class="fixed inset-0 bg-black/40 backdrop-blur-sm z-[60] hidden items-center justify-center">
  <div class="bg-white rounded-2xl p-7 w-80 text-center shadow-modal modal-in">
    <div id="stockAlertIcon" class="text-5xl mb-4"></div>
    <h3 id="stockAlertTitle" class="font-playfair text-lg font-bold mb-2"></h3>
    <p id="stockAlertMsg" class="text-sm text-mocha mb-6 leading-relaxed"></p>
    <div id="stockAlertButtons" class="flex gap-3"></div>
  </div>
</div>

<script>
const TAX_RATE = 0.05;
let cart = {};
let pendingItem = null;
let selectedPayment = 'Cash';

// ── Payment selection
function selectPayment(btn) {
  selectedPayment = btn.dataset.pm;
  document.querySelectorAll('.pay-btn').forEach(b => {
    b.classList.remove('bg-espresso','text-white','border-espresso');
    b.classList.add('text-mocha','border-border');
  });
  btn.classList.add('bg-espresso','text-white','border-espresso');
  btn.classList.remove('text-mocha','border-border');
}
document.addEventListener('DOMContentLoaded', () => {
  const cashBtn = document.querySelector('.pay-btn[data-pm="Cash"]');
  if (cashBtn) selectPayment(cashBtn);
});

// ── Category filter
function filterCat(slug) {
  document.querySelectorAll('.cat-btn').forEach(b => {
    const active = b.dataset.cat === slug;
    b.classList.toggle('bg-espresso', active);
    b.classList.toggle('text-white',  active);
    b.classList.toggle('bg-latte',   !active);
    b.classList.toggle('text-mocha', !active);
  });
  applyFilters();
}
document.getElementById('searchInput').addEventListener('input', applyFilters);
function applyFilters() {
  const activeCat  = document.querySelector('.cat-btn.bg-espresso')?.dataset.cat || 'all';
  const searchTerm = document.getElementById('searchInput').value.toLowerCase();
  let visible = 0;
  document.querySelectorAll('.product-card').forEach(c => {
    const show = (activeCat === 'all' || c.dataset.cat === activeCat)
              && (!searchTerm || c.dataset.name.includes(searchTerm));
    c.style.display = show ? '' : 'none';
    if (show) visible++;
  });
  document.getElementById('emptyState').classList.toggle('hidden', visible > 0);
  document.getElementById('emptyState').classList.toggle('flex',   visible === 0);
}

// ── Stock alert modal helper
function showStockAlert({ icon, title, msg, buttons }) {
  document.getElementById('stockAlertIcon').textContent  = icon;
  document.getElementById('stockAlertTitle').textContent = title;
  document.getElementById('stockAlertMsg').textContent   = msg;
  document.getElementById('stockAlertButtons').innerHTML = buttons;
  document.getElementById('stockAlertModal').classList.replace('hidden','flex');
}
function closeStockAlert() {
  document.getElementById('stockAlertModal').classList.replace('flex','hidden');
}

// ── Add to cart (stock-aware)
function addToCart(el) {
  const isOut = el.dataset.out === '1';
  const isLow = el.dataset.low === '1';
  const stock = parseInt(el.dataset.stock);
  const name  = el.dataset.nameDisplay;

  // Block out-of-stock — requires X click to dismiss
  if (isOut) {
    showStockAlert({
      icon: '🚫',
      title: 'Out of Stock',
      msg: `"${name}" is currently unavailable. Please restock this item in the Inventory page before taking orders.`,
      buttons: `<button onclick="closeStockAlert()"
        class="w-full py-3 rounded-xl font-semibold text-white text-sm"
        style="background:linear-gradient(135deg,#EF4444,#B91C1C)">
        ✕ Close
      </button>`
    });
    return;
  }

  // Warn on low stock — can still order, but must acknowledge
  if (isLow) {
    showStockAlert({
      icon: '⚠️',
      title: 'Low Stock Warning',
      msg: `"${name}" only has ${stock} pcs remaining. You can still add it to the order, but consider restocking soon.`,
      buttons: `
        <button onclick="closeStockAlert()"
          class="flex-1 py-2.5 rounded-xl border border-border text-sm font-semibold text-mocha hover:bg-latte transition-all">
          ✕ Cancel
        </button>
        <button onclick="closeStockAlert(); proceedAddToCart(document.querySelector('[data-id=\\'${el.dataset.id}\\'][data-out=\\'0\\']'))"
          class="flex-1 py-2.5 rounded-xl text-white text-sm font-semibold hover:opacity-90"
          style="background:linear-gradient(135deg,#C68B59,#6B4F3A)">
          Add anyway
        </button>`
    });
    return;
  }

  proceedAddToCart(el);
}

function proceedAddToCart(el) {
  if (!el) return;
  const hasHot  = el.dataset.hasHot  === '1';
  const hasIced = el.dataset.hasIced === '1';
  if (hasHot && hasIced) {
    pendingItem = el;
    document.getElementById('modalItemName').textContent = el.dataset.nameDisplay;
    document.getElementById('btnHot').textContent  = '☕ Hot — Rp ' + fmtNum(el.dataset.priceHot);
    document.getElementById('btnIced').textContent = '🧊 Iced — Rp ' + fmtNum(el.dataset.priceIced);
    document.getElementById('variantModal').classList.replace('hidden','flex');
    return;
  }
  const variant = hasHot ? 'hot' : (hasIced ? 'iced' : 'regular');
  const price   = hasHot ? parseInt(el.dataset.priceHot) : (hasIced ? parseInt(el.dataset.priceIced) : parseInt(el.dataset.price));
  pushCart(el.dataset.id, el.dataset.nameDisplay, variant, price);
}

function selectVariant(v) {
  if (!pendingItem) return;
  const price = v === 'hot' ? parseInt(pendingItem.dataset.priceHot) : parseInt(pendingItem.dataset.priceIced);
  pushCart(pendingItem.dataset.id, pendingItem.dataset.nameDisplay, v, price);
  closeVariantModal();
}
function closeVariantModal() {
  pendingItem = null;
  document.getElementById('variantModal').classList.replace('flex','hidden');
}
function pushCart(id, name, variant, price) {
  const key = id + '_' + variant;
  if (cart[key]) { cart[key].qty++; }
  else { cart[key] = { id, name, variant, price, qty: 1 }; }
  renderCart();
}

// ── Render cart
function renderCart() {
  const keys = Object.keys(cart);
  const cartEmptyEl = document.getElementById('cartEmpty');
  const cartItemsEl = document.getElementById('cartItems');
  const summaryEl   = document.getElementById('orderSummary');

  if (keys.length === 0) {
    cartEmptyEl.classList.remove('hidden'); cartEmptyEl.classList.add('flex');
    cartItemsEl.innerHTML = '';
    summaryEl.classList.remove('flex'); summaryEl.classList.add('hidden');
    return;
  }
  cartEmptyEl.classList.add('hidden'); cartEmptyEl.classList.remove('flex');
  summaryEl.classList.remove('hidden'); summaryEl.classList.add('flex');

  cartItemsEl.innerHTML = keys.map(k => {
    const i = cart[k];
    return `
    <div class="flex items-center gap-3 bg-cream rounded-xl px-3 py-2.5">
      <div class="flex-1 min-w-0">
        <p class="text-[13px] font-semibold text-[#2B2B2B] truncate">${i.name}</p>
        <p class="text-[11px] text-mocha capitalize">${i.variant} · Rp ${fmtNum(i.price)}</p>
      </div>
      <div class="flex items-center gap-1.5">
        <button onclick="adjustQty('${k}',-1)"
          class="w-6 h-6 rounded-lg bg-white border border-border text-espresso font-bold text-sm hover:bg-red-50 hover:border-red-200 hover:text-red-500 transition-colors flex items-center justify-center">−</button>
        <span class="text-[13px] font-semibold w-5 text-center">${i.qty}</span>
        <button onclick="adjustQty('${k}',1)"
          class="w-6 h-6 rounded-lg bg-white border border-border text-espresso font-bold text-sm hover:bg-latte transition-colors flex items-center justify-center">+</button>
      </div>
      <span class="text-[13px] font-bold text-espresso w-20 text-right flex-shrink-0">Rp ${fmtNum(i.price * i.qty)}</span>
    </div>`;
  }).join('');

  const subtotal = keys.reduce((s, k) => s + cart[k].price * cart[k].qty, 0);
  const tax = Math.round(subtotal * TAX_RATE);
  document.getElementById('subtotalDisplay').textContent = 'Rp ' + fmtNum(subtotal);
  document.getElementById('taxDisplay').textContent      = 'Rp ' + fmtNum(tax);
  document.getElementById('totalDisplay').textContent    = 'Rp ' + fmtNum(subtotal + tax);
}

function adjustQty(key, delta) {
  cart[key].qty += delta;
  if (cart[key].qty <= 0) delete cart[key];
  renderCart();
}
function clearCart() { cart = {}; renderCart(); }

// ── Submit order
async function submitOrder() {
  const keys = Object.keys(cart);
  if (keys.length === 0) { showToast('Cart is empty!', 'error'); return; }
  const btn = document.getElementById('checkoutBtn');
  btn.disabled = true; btn.textContent = 'Processing…';
  const payload = {
    items: Object.values(cart),
    payment_method: selectedPayment,
    notes: document.getElementById('orderNotes').value,
  };
  try {
    const res  = await fetch('../api/orders.php', { method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify(payload) });
    const data = await res.json();
    if (data.success) {
      document.getElementById('successOrderCode').textContent = 'Order ' + data.order_code;
      document.getElementById('successTotal').textContent = 'Rp ' + fmtNum(data.total);
      document.getElementById('successModal').classList.replace('hidden','flex');
      cart = {}; renderCart();
    } else {
      showToast(data.message || 'Order failed.', 'error');
    }
  } catch(e) { showToast('Server error. Please try again.', 'error'); }
  finally { btn.disabled = false; btn.textContent = '✓ Checkout'; }
}

function closeSuccess() {
  document.getElementById('successModal').classList.replace('flex','hidden');
  document.getElementById('orderNotes').value = '';
  const cashBtn = document.querySelector('.pay-btn[data-pm="Cash"]');
  if (cashBtn) selectPayment(cashBtn);
  selectedPayment = 'Cash';
  // Reload page so stock numbers refresh
  location.reload();
}

function fmtNum(n) { return parseInt(n).toLocaleString('id-ID'); }
</script>

<?php require_once __DIR__ . '/../includes/layout_bottom.php'; ?>
