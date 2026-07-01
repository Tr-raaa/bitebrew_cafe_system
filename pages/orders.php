<?php
$pageTitle = 'Order History';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/layout_top.php';

$db = getDB();

// All cashiers for filter dropdown
$cashiers = $db->query("SELECT id, name FROM users ORDER BY name")->fetch_all(MYSQLI_ASSOC);

// Filters
$dateFrom    = $_GET['from']     ?? date('Y-m-01');
$dateTo      = $_GET['to']       ?? date('Y-m-d');
$cashierFilter = (int)($_GET['cashier'] ?? 0);
$pmFilter    = trim($_GET['pm']  ?? '');

// Build WHERE dynamically
$conditions = ["DATE(o.created_at) BETWEEN ? AND ?"];
$params     = [$dateFrom, $dateTo];
$types      = 'ss';

if ($cashierFilter > 0) {
    $conditions[] = "o.user_id = ?";
    $params[]     = $cashierFilter;
    $types       .= 'i';
}
if ($pmFilter && in_array($pmFilter, ['Cash','QRIS','Transfer'])) {
    $conditions[] = "o.payment_method = ?";
    $params[]     = $pmFilter;
    $types       .= 's';
}

$where = 'WHERE ' . implode(' AND ', $conditions);

$stmt = $db->prepare("
  SELECT o.*, u.name cashier_name,
    (SELECT GROUP_CONCAT(mi.name, ' ×', oi.quantity SEPARATOR ', ')
     FROM order_items oi JOIN menu_items mi ON oi.menu_item_id = mi.id
     WHERE oi.order_id = o.id) AS items_summary
  FROM orders o
  LEFT JOIN users u ON o.user_id = u.id
  $where
  ORDER BY o.created_at DESC
  LIMIT 200
");
$stmt->bind_param($types, ...$params);
$stmt->execute();
$orders = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$totStmt = $db->prepare("SELECT COUNT(*) c, IFNULL(SUM(total),0) rev FROM orders o $where");
$totStmt->bind_param($types, ...$params);
$totStmt->execute();
$summary = $totStmt->get_result()->fetch_assoc();
?>

<!-- Header -->
<div class="flex items-center justify-between mb-7 fade-up">
  <div>
    <h2 class="font-playfair text-2xl font-bold text-espresso">Order History</h2>
    <p class="text-sm text-mocha mt-1">All transactions and sales records</p>
  </div>
  <a href="pos.php"
    class="flex items-center gap-2 px-4 py-2.5 rounded-xl text-white text-sm font-semibold hover:opacity-90 transition-all"
    style="background:linear-gradient(135deg,#C68B59,#6B4F3A);box-shadow:0 4px 14px rgba(107,79,58,.25)">
    <i data-lucide="plus" class="w-4 h-4"></i> New Order
  </a>
</div>

<!-- KPI Cards -->
<div class="grid grid-cols-3 gap-5 mb-7 fade-up" style="animation-delay:.05s">
  <div class="bg-white rounded-2xl border border-border p-5 shadow-card">
    <p class="text-[11px] font-semibold uppercase tracking-widest text-mocha">Period Orders</p>
    <p class="font-playfair text-3xl font-bold text-[#2B2B2B] mt-1"><?= $summary['c'] ?></p>
  </div>
  <div class="bg-white rounded-2xl border border-border p-5 shadow-card">
    <p class="text-[11px] font-semibold uppercase tracking-widest text-mocha">Period Revenue</p>
    <p class="font-playfair text-3xl font-bold text-caramel mt-1">Rp <?= number_format($summary['rev'],0,',','.') ?></p>
  </div>
  <div class="bg-white rounded-2xl border border-border p-5 shadow-card">
    <p class="text-[11px] font-semibold uppercase tracking-widest text-mocha">Avg Order Value</p>
    <p class="font-playfair text-3xl font-bold text-[#2B2B2B] mt-1">
      Rp <?= $summary['c'] > 0 ? number_format(round($summary['rev'] / $summary['c']), 0, ',', '.') : '0' ?>
    </p>
  </div>
</div>

<!-- Filter Bar -->
<div class="bg-white rounded-2xl border border-border p-5 shadow-card mb-5 fade-up" style="animation-delay:.08s">
  <form method="GET" class="flex items-end gap-4 flex-wrap">

    <!-- Date From -->
    <div>
      <label class="block text-[11px] font-semibold uppercase tracking-wide text-mocha mb-1.5">From</label>
      <input type="date" name="from" value="<?= $dateFrom ?>"
        class="border border-border rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-caramel/30 focus:border-caramel">
    </div>

    <!-- Date To -->
    <div>
      <label class="block text-[11px] font-semibold uppercase tracking-wide text-mocha mb-1.5">To</label>
      <input type="date" name="to" value="<?= $dateTo ?>"
        class="border border-border rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-caramel/30 focus:border-caramel">
    </div>

    <!-- Cashier Filter -->
    <div>
      <label class="block text-[11px] font-semibold uppercase tracking-wide text-mocha mb-1.5">
        <i data-lucide="user" class="w-3 h-3 inline"></i> Cashier / Employee
      </label>
      <select name="cashier"
        class="border border-border rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-caramel/30 focus:border-caramel bg-white min-w-[160px]">
        <option value="0">All Employees</option>
        <?php foreach ($cashiers as $c): ?>
        <option value="<?= $c['id'] ?>" <?= $cashierFilter === (int)$c['id'] ? 'selected' : '' ?>>
          <?= htmlspecialchars($c['name']) ?>
        </option>
        <?php endforeach; ?>
      </select>
    </div>

    <!-- Payment Method Filter -->
    <div>
      <label class="block text-[11px] font-semibold uppercase tracking-wide text-mocha mb-1.5">Payment</label>
      <select name="pm"
        class="border border-border rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-caramel/30 focus:border-caramel bg-white">
        <option value="">All Methods</option>
        <?php foreach (['Cash','QRIS','Transfer'] as $pm): ?>
        <option value="<?= $pm ?>" <?= $pmFilter === $pm ? 'selected' : '' ?>><?= $pm ?></option>
        <?php endforeach; ?>
      </select>
    </div>

    <!-- Buttons -->
    <div class="flex gap-2">
      <button type="submit"
        class="px-5 py-2 rounded-xl text-white text-sm font-semibold hover:opacity-90 transition-all flex items-center gap-2"
        style="background:linear-gradient(135deg,#C68B59,#6B4F3A)">
        <i data-lucide="filter" class="w-3.5 h-3.5"></i> Apply Filter
      </button>
      <a href="orders.php"
        class="px-4 py-2 rounded-xl border border-border text-sm text-mocha hover:bg-latte transition-all flex items-center gap-2">
        <i data-lucide="x" class="w-3.5 h-3.5"></i> Reset
      </a>
    </div>

  </form>

  <!-- Active filter badges -->
  <?php $hasFilter = $cashierFilter > 0 || $pmFilter || $dateFrom !== date('Y-m-01') || $dateTo !== date('Y-m-d'); ?>
  <?php if ($hasFilter): ?>
  <div class="flex items-center gap-2 mt-3 pt-3 border-t border-border flex-wrap">
    <span class="text-[11px] text-mocha font-semibold">Active filters:</span>
    <?php if ($cashierFilter > 0):
      $cName = array_column($cashiers, 'name', 'id')[$cashierFilter] ?? '';
    ?>
    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-espresso/10 text-espresso text-[11px] font-semibold">
      👤 <?= htmlspecialchars($cName) ?>
    </span>
    <?php endif; ?>
    <?php if ($pmFilter): ?>
    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-espresso/10 text-espresso text-[11px] font-semibold">
      💳 <?= htmlspecialchars($pmFilter) ?>
    </span>
    <?php endif; ?>
    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-latte text-mocha text-[11px]">
      📅 <?= $dateFrom ?> → <?= $dateTo ?>
    </span>
  </div>
  <?php endif; ?>
</div>

<!-- Table -->
<div class="bg-white rounded-2xl border border-border shadow-card overflow-hidden fade-up" style="animation-delay:.12s">
  <div class="overflow-x-auto">
    <table class="w-full">
      <thead>
        <tr class="bg-latte">
          <th class="text-left px-5 py-3.5 text-[11px] font-semibold uppercase tracking-wide text-mocha">Order</th>
          <th class="text-left px-5 py-3.5 text-[11px] font-semibold uppercase tracking-wide text-mocha">Items</th>
          <th class="text-left px-5 py-3.5 text-[11px] font-semibold uppercase tracking-wide text-mocha">Cashier</th>
          <th class="text-left px-5 py-3.5 text-[11px] font-semibold uppercase tracking-wide text-mocha">Payment</th>
          <th class="text-left px-5 py-3.5 text-[11px] font-semibold uppercase tracking-wide text-mocha">Date & Time</th>
          <th class="text-right px-5 py-3.5 text-[11px] font-semibold uppercase tracking-wide text-mocha">Total</th>
          <th class="px-5 py-3.5"></th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($orders)): ?>
        <tr>
          <td colspan="7" class="text-center py-16">
            <div class="flex flex-col items-center gap-2 text-mocha">
              <span class="text-4xl">🧾</span>
              <p class="font-semibold">No orders found for the selected filters.</p>
              <a href="orders.php" class="text-sm text-caramel hover:underline mt-1">Clear filters</a>
            </div>
          </td>
        </tr>
        <?php else: ?>
        <?php foreach ($orders as $o): ?>
        <tr class="border-t border-border hover:bg-cream transition-colors">
          <td class="px-5 py-3.5">
            <span class="font-semibold text-espresso text-sm"><?= htmlspecialchars($o['order_code']) ?></span>
          </td>
          <td class="px-5 py-3.5 text-[12.5px] text-mocha max-w-xs">
            <span class="line-clamp-2"><?= htmlspecialchars($o['items_summary'] ?? '—') ?></span>
          </td>
          <td class="px-5 py-3.5">
            <div class="flex items-center gap-2">
              <div class="w-7 h-7 rounded-full flex items-center justify-center text-white text-[11px] font-bold flex-shrink-0"
                   style="background:linear-gradient(135deg,#C68B59,#6B4F3A)">
                <?= strtoupper(mb_substr($o['cashier_name'] ?? 'W', 0, 1)) ?>
              </div>
              <span class="text-[13px]"><?= htmlspecialchars($o['cashier_name'] ?? 'Walk-in') ?></span>
            </div>
          </td>
          <td class="px-5 py-3.5">
            <?php $pmColors = ['Cash'=>'bg-green-100 text-green-700','QRIS'=>'bg-blue-100 text-blue-700','Transfer'=>'bg-purple-100 text-purple-700']; ?>
            <span class="px-2.5 py-1 rounded-full text-[11px] font-semibold <?= $pmColors[$o['payment_method']] ?? 'bg-latte text-mocha' ?>">
              <?= htmlspecialchars($o['payment_method']) ?>
            </span>
          </td>
          <td class="px-5 py-3.5 text-[12.5px] text-mocha"><?= date('d M Y, H:i', strtotime($o['created_at'])) ?></td>
          <td class="px-5 py-3.5 text-right font-bold text-espresso">Rp <?= number_format($o['total'],0,',','.') ?></td>
          <td class="px-5 py-3.5 text-right">
            <button onclick="viewOrder(<?= $o['id'] ?>)"
              class="text-xs text-caramel hover:underline font-semibold px-2 py-1 rounded-lg hover:bg-amber-50 transition-all">
              Details
            </button>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <?php if (!empty($orders)): ?>
  <div class="px-5 py-3 border-t border-border bg-latte/40 text-[12px] text-mocha">
    Showing <?= count($orders) ?> order<?= count($orders) !== 1 ? 's' : '' ?>
    · Total: <strong class="text-espresso">Rp <?= number_format($summary['rev'],0,',','.') ?></strong>
  </div>
  <?php endif; ?>
</div>

<!-- Order Detail Modal -->
<div id="detailModal" class="fixed inset-0 bg-black/40 backdrop-blur-sm z-50 hidden items-center justify-center p-4">
  <div class="bg-white rounded-2xl p-7 w-full max-w-md shadow-modal modal-in">
    <div class="flex items-center justify-between mb-5">
      <h3 class="font-playfair text-lg font-bold text-espresso">Order Details</h3>
      <button onclick="closeDetail()"
        class="w-8 h-8 flex items-center justify-center rounded-xl bg-latte text-mocha hover:bg-border transition-all">
        <i data-lucide="x" class="w-4 h-4"></i>
      </button>
    </div>
    <div id="detailContent" class="text-sm text-mocha">Loading…</div>
  </div>
</div>

<script>
async function viewOrder(id) {
  document.getElementById('detailModal').classList.replace('hidden','flex');
  document.getElementById('detailContent').innerHTML = '<p class="text-center py-8 text-mocha">Loading…</p>';
  try {
    const res  = await fetch(`../api/order_detail.php?id=${id}`);
    const data = await res.json();
    if (!data.success) { document.getElementById('detailContent').textContent = 'Error loading order.'; return; }
    const o = data.order;
    document.getElementById('detailContent').innerHTML = `
      <div class="space-y-3">
        <div class="flex justify-between"><span class="text-mocha">Order Code</span><strong class="text-espresso">${o.order_code}</strong></div>
        <div class="flex justify-between"><span class="text-mocha">Date</span><span>${o.created_at}</span></div>
        <div class="flex justify-between"><span class="text-mocha">Cashier</span><span>${o.cashier || 'Walk-in'}</span></div>
        <div class="flex justify-between"><span class="text-mocha">Payment</span><span>${o.payment_method}</span></div>
        ${o.notes ? `<div class="flex justify-between"><span class="text-mocha">Notes</span><span class="text-right max-w-[200px]">${o.notes}</span></div>` : ''}
        <hr class="border-border my-2">
        ${o.items.map(i => `
          <div class="flex justify-between items-center text-sm gap-2">
            <span class="flex-1">${i.name} <span class="text-mocha capitalize text-xs">(${i.variant})</span></span>
            <span class="text-mocha text-xs">×${i.quantity}</span>
            <strong class="text-espresso flex-shrink-0">Rp ${parseInt(i.subtotal).toLocaleString('id-ID')}</strong>
          </div>`).join('')}
        <hr class="border-border my-2">
        <div class="flex justify-between text-sm"><span class="text-mocha">Subtotal</span><span>Rp ${parseInt(o.subtotal).toLocaleString('id-ID')}</span></div>
        <div class="flex justify-between text-sm"><span class="text-mocha">Tax (5%)</span><span>Rp ${parseInt(o.tax).toLocaleString('id-ID')}</span></div>
        <div class="flex justify-between font-bold text-espresso text-base pt-1 border-t border-border mt-1">
          <span>Total</span><span>Rp ${parseInt(o.total).toLocaleString('id-ID')}</span>
        </div>
      </div>`;
  } catch(e) {
    document.getElementById('detailContent').textContent = 'Failed to load order details.';
  }
}
function closeDetail() { document.getElementById('detailModal').classList.replace('flex','hidden'); }
</script>

<?php require_once __DIR__ . '/../includes/layout_bottom.php'; ?>
