<?php
$pageTitle = 'Dashboard';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/layout_top.php';

$db = getDB();

// ── KPI: today
$today = date('Y-m-d');
$r = $db->query("SELECT COUNT(*) c, IFNULL(SUM(total),0) rev FROM orders WHERE DATE(created_at)='$today' AND status='completed'")->fetch_assoc();
$todayOrders = $r['c'];
$todayRev    = $r['rev'];
$avgOrder    = $todayOrders ? round($todayRev / $todayOrders) : 0;

// ── KPI: yesterday comparison
$yesterday = date('Y-m-d', strtotime('-1 day'));
$y = $db->query("SELECT IFNULL(SUM(total),0) rev, COUNT(*) c FROM orders WHERE DATE(created_at)='$yesterday' AND status='completed'")->fetch_assoc();
$revChange = $y['rev'] > 0 ? round(($todayRev - $y['rev']) / $y['rev'] * 100, 1) : 0;
$ordChange = $y['c']   > 0 ? round(($todayOrders - $y['c']) / $y['c'] * 100, 1) : 0;

// ── Revenue last 7 days
$chart7 = [];
for ($i = 6; $i >= 0; $i--) {
    $d  = date('Y-m-d', strtotime("-$i days"));
    $rv = $db->query("SELECT IFNULL(SUM(total),0) v FROM orders WHERE DATE(created_at)='$d' AND status='completed'")->fetch_assoc()['v'];
    $chart7[] = ['label' => date('D', strtotime($d)), 'value' => (int)$rv];
}

// ── Revenue by payment method
$payRows = $db->query("SELECT payment_method, COUNT(*) c FROM orders WHERE status='completed' GROUP BY payment_method")->fetch_all(MYSQLI_ASSOC);

// ── Top selling items
$topItems = $db->query("
  SELECT mi.name, c.name cat, SUM(oi.quantity) qty, SUM(oi.subtotal) rev
  FROM order_items oi
  JOIN menu_items mi ON oi.menu_item_id = mi.id
  JOIN categories c  ON mi.category_id  = c.id
  JOIN orders o      ON oi.order_id      = o.id
  WHERE o.status = 'completed'
  GROUP BY mi.id ORDER BY qty DESC LIMIT 6
")->fetch_all(MYSQLI_ASSOC);

// ── Low stock: query menu_items directly (the new inventory system)
$lowStockItems = $db->query("
  SELECT name, stock_qty, stock_min
  FROM menu_items
  WHERE stock_min > 0 AND stock_qty <= stock_min AND status='active'
  ORDER BY stock_qty ASC LIMIT 5
")->fetch_all(MYSQLI_ASSOC);

$outOfStockItems = $db->query("
  SELECT COUNT(*) c FROM menu_items WHERE stock_qty = 0 AND status='active'
")->fetch_assoc()['c'];

$totalLow = count($lowStockItems);

// ── Recent orders
$recent = $db->query("
  SELECT o.*, u.name cashier FROM orders o
  LEFT JOIN users u ON o.user_id = u.id
  ORDER BY o.created_at DESC LIMIT 6
")->fetch_all(MYSQLI_ASSOC);

// ── Real data-driven insights (generated from actual DB data, no static templates)
$insights = [];

// Insight 1: best seller
if (!empty($topItems)) {
    $top = $topItems[0];
    $insights[] = "🏆 <strong>{$top['name']}</strong> is your best seller with {$top['qty']} units sold — consider keeping stock high.";
}

// Insight 2: revenue trend
$last7total = array_sum(array_column($chart7, 'value'));
$prev7 = [];
for ($i = 13; $i >= 7; $i--) {
    $d   = date('Y-m-d', strtotime("-$i days"));
    $rv  = $db->query("SELECT IFNULL(SUM(total),0) v FROM orders WHERE DATE(created_at)='$d' AND status='completed'")->fetch_assoc()['v'];
    $prev7[] = (int)$rv;
}
$prev7total = array_sum($prev7);
if ($prev7total > 0 && $last7total > 0) {
    $pct   = round(($last7total - $prev7total) / $prev7total * 100, 1);
    $arrow = $pct >= 0 ? '📈' : '📉';
    $word  = $pct >= 0 ? 'up' : 'down';
    $insights[] = "$arrow Revenue this week is <strong>$word " . abs($pct) . "%</strong> compared to last week.";
} elseif ($last7total > 0) {
    $insights[] = "📊 Total revenue this week: <strong>Rp " . number_format($last7total, 0, ',', '.') . "</strong>.";
}

// Insight 3: out of stock / low stock warning
if ($outOfStockItems > 0) {
    $insights[] = "⚠️ <strong>$outOfStockItems menu item" . ($outOfStockItems > 1 ? 's are' : ' is') . " out of stock</strong> — customers cannot order these items.";
} elseif ($totalLow > 0) {
    $names = implode(', ', array_column(array_slice($lowStockItems, 0, 2), 'name'));
    $insights[] = "⚠️ Stock running low on <strong>$names</strong>" . ($totalLow > 2 ? " and " . ($totalLow - 2) . " more" : "") . ". Restock soon.";
}

// Insight 4: payment method preference
if (!empty($payRows)) {
    usort($payRows, fn($a,$b) => $b['c'] - $a['c']);
    $topPay = $payRows[0];
    $insights[] = "💳 Most customers prefer paying with <strong>{$topPay['payment_method']}</strong> ({$topPay['c']} orders).";
}

// Insight 5: today vs yesterday
if ($todayOrders > 0 && $y['c'] > 0) {
    if ($ordChange > 0)
        $insights[] = "☀️ Today is busier than yesterday — <strong>$ordChange% more orders</strong> so far. Keep it up!";
    elseif ($ordChange < 0)
        $insights[] = "🌙 Today is <strong>" . abs($ordChange) . "% slower</strong> than yesterday. A good day to run a promotion.";
} elseif ($todayOrders > 0) {
    $insights[] = "✨ <strong>$todayOrders order" . ($todayOrders > 1 ? 's' : '') . "</strong> processed today. Great start!";
}

function formatRp(int $v): string {
    return 'Rp ' . number_format($v, 0, ',', '.');
}
?>

<!-- GREETING HERO -->
<div class="mb-8 fade-up">
  <h1 class="font-playfair text-3xl font-bold text-espresso">
    Good <?= date('H') < 12 ? 'Morning' : (date('H') < 17 ? 'Afternoon' : 'Evening') ?>,
    <?= htmlspecialchars(explode(' ', $user['name'])[0]) ?> ☕
  </h1>
  <p class="text-mocha text-sm mt-1">Here's what's happening at Bite & Brew today.</p>
</div>

<!-- KPI CARDS -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-5 mb-8 fade-up" style="animation-delay:.05s">

  <div class="bg-white rounded-2xl border border-border p-5 shadow-card hover:shadow-hover hover:-translate-y-0.5 transition-all relative overflow-hidden">
    <p class="text-[11px] font-semibold uppercase tracking-widest text-mocha">Today's Revenue</p>
    <p class="font-playfair text-2xl font-bold text-[#2B2B2B] mt-1"><?= formatRp($todayRev) ?></p>
    <p class="text-xs mt-1 <?= $revChange >= 0 ? 'text-green-600':'text-red-500' ?>">
      <?= $revChange >= 0 ? '↑':'↓' ?> <?= abs($revChange) ?>% from yesterday
    </p>
    <div class="absolute right-5 top-1/2 -translate-y-1/2 w-10 h-10 rounded-xl flex items-center justify-center bg-amber-50">
      <i data-lucide="trending-up" class="w-5 h-5 text-caramel"></i>
    </div>
  </div>

  <div class="bg-white rounded-2xl border border-border p-5 shadow-card hover:shadow-hover hover:-translate-y-0.5 transition-all relative overflow-hidden">
    <p class="text-[11px] font-semibold uppercase tracking-widest text-mocha">Total Orders</p>
    <p class="font-playfair text-2xl font-bold text-[#2B2B2B] mt-1"><?= $todayOrders ?></p>
    <p class="text-xs mt-1 <?= $ordChange >= 0 ? 'text-green-600':'text-red-500' ?>">
      <?= $ordChange >= 0 ? '↑':'↓' ?> <?= abs($ordChange) ?>% from yesterday
    </p>
    <div class="absolute right-5 top-1/2 -translate-y-1/2 w-10 h-10 rounded-xl flex items-center justify-center bg-green-50">
      <i data-lucide="shopping-bag" class="w-5 h-5 text-sage"></i>
    </div>
  </div>

  <div class="bg-white rounded-2xl border border-border p-5 shadow-card hover:shadow-hover hover:-translate-y-0.5 transition-all relative overflow-hidden">
    <p class="text-[11px] font-semibold uppercase tracking-widest text-mocha">Avg Order Value</p>
    <p class="font-playfair text-2xl font-bold text-[#2B2B2B] mt-1"><?= formatRp($avgOrder) ?></p>
    <p class="text-xs mt-1 text-mocha">Per transaction today</p>
    <div class="absolute right-5 top-1/2 -translate-y-1/2 w-10 h-10 rounded-xl flex items-center justify-center bg-orange-50">
      <i data-lucide="receipt" class="w-5 h-5 text-pastry"></i>
    </div>
  </div>

  <div class="bg-white rounded-2xl border border-border p-5 shadow-card hover:shadow-hover hover:-translate-y-0.5 transition-all relative overflow-hidden">
    <p class="text-[11px] font-semibold uppercase tracking-widest text-mocha">Stock Alerts</p>
    <p class="font-playfair text-2xl font-bold text-[#2B2B2B] mt-1"><?= $totalLow ?></p>
    <p class="text-xs mt-1 <?= $totalLow > 0 ? 'text-amber-600' : 'text-green-600' ?>">
      <?= $outOfStockItems > 0 ? "$outOfStockItems out of stock" : ($totalLow > 0 ? "$totalLow running low" : "All stocked up") ?>
    </p>
    <div class="absolute right-5 top-1/2 -translate-y-1/2 w-10 h-10 rounded-xl flex items-center justify-center bg-red-50">
      <i data-lucide="package" class="w-5 h-5 text-red-400"></i>
    </div>
  </div>
</div>

<!-- CHARTS ROW -->
<div class="grid grid-cols-3 gap-5 mb-8 fade-up" style="animation-delay:.1s">

  <div class="col-span-2 bg-white rounded-2xl border border-border p-6 shadow-card">
    <div class="mb-5">
      <h3 class="font-playfair text-lg font-bold text-espresso">Revenue Trend</h3>
      <p class="text-xs text-mocha mt-0.5">Last 7 days</p>
    </div>
    <div class="chart-container" style="height:200px">
      <canvas id="revenueChart"></canvas>
    </div>
  </div>

  <div class="bg-white rounded-2xl border border-border p-6 shadow-card">
    <h3 class="font-playfair text-lg font-bold text-espresso mb-1">Payments</h3>
    <p class="text-xs text-mocha mb-5">By method (all time)</p>
    <div class="chart-container" style="height:160px">
      <canvas id="payChart"></canvas>
    </div>
    <div class="mt-4 space-y-1.5">
      <?php foreach ($payRows as $pr): ?>
      <div class="flex items-center justify-between text-xs">
        <span class="text-mocha"><?= htmlspecialchars($pr['payment_method']) ?></span>
        <span class="font-semibold text-espresso"><?= $pr['c'] ?> orders</span>
      </div>
      <?php endforeach; ?>
      <?php if (empty($payRows)): ?>
      <p class="text-xs text-mocha text-center py-4">No transactions yet</p>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- TOP SELLERS + INSIGHTS -->
<div class="grid grid-cols-3 gap-5 mb-8 fade-up" style="animation-delay:.15s">

  <!-- Top Sellers -->
  <div class="col-span-2 bg-white rounded-2xl border border-border p-6 shadow-card">
    <h3 class="font-playfair text-lg font-bold text-espresso mb-5">Top Selling Items</h3>
    <?php if (empty($topItems)): ?>
    <div class="flex flex-col items-center justify-center py-10 text-center">
      <span class="text-4xl mb-3">📊</span>
      <p class="text-mocha text-sm font-semibold">No sales data yet.</p>
      <p class="text-mocha text-xs mt-1">Start processing orders via POS to see top sellers.</p>
    </div>
    <?php else: ?>
    <div class="space-y-3">
      <?php foreach ($topItems as $idx => $item): ?>
      <div class="flex items-center gap-4">
        <span class="w-6 h-6 rounded-full bg-latte text-espresso text-xs font-bold flex items-center justify-center flex-shrink-0"><?= $idx+1 ?></span>
        <div class="flex-1 min-w-0">
          <p class="text-sm font-semibold text-[#2B2B2B] truncate"><?= htmlspecialchars($item['name']) ?></p>
          <p class="text-xs text-mocha"><?= htmlspecialchars($item['cat']) ?></p>
        </div>
        <div class="text-right flex-shrink-0">
          <p class="text-sm font-semibold text-espresso"><?= $item['qty'] ?> sold</p>
          <p class="text-xs text-mocha"><?= formatRp($item['rev']) ?></p>
        </div>
        <div class="w-20 bg-latte rounded-full h-1.5 flex-shrink-0">
          <div class="h-1.5 rounded-full bg-caramel" style="width:<?= min(100, round($item['qty'] / max(1, $topItems[0]['qty']) * 100)) ?>%"></div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>

  <!-- Insights: only show if there is actual data -->
  <?php if (!empty($insights)): ?>
  <div class="space-y-3">
    <h3 class="font-playfair text-lg font-bold text-espresso">✦ Insights</h3>
    <?php foreach ($insights as $ins): ?>
    <div class="rounded-2xl p-4 border border-border" style="background:linear-gradient(135deg,#F4EDE5,#EDE0D2)">
      <p class="text-[13px] text-espresso leading-relaxed"><?= $ins ?></p>
    </div>
    <?php endforeach; ?>
  </div>
  <?php else: ?>
  <div class="flex flex-col justify-center">
    <h3 class="font-playfair text-lg font-bold text-espresso mb-3">✦ Insights</h3>
    <div class="rounded-2xl p-5 border border-border text-center" style="background:linear-gradient(135deg,#F4EDE5,#EDE0D2)">
      <p class="text-3xl mb-2">📊</p>
      <p class="text-sm font-semibold text-espresso">No data yet</p>
      <p class="text-xs text-mocha mt-1">Insights will appear automatically once you start processing orders.</p>
    </div>
  </div>
  <?php endif; ?>
</div>

<!-- STOCK ALERTS + RECENT ORDERS -->
<div class="grid grid-cols-2 gap-5 fade-up" style="animation-delay:.2s">

  <!-- Stock Alerts -->
  <div class="bg-white rounded-2xl border border-border p-6 shadow-card">
    <div class="flex items-center justify-between mb-4">
      <h3 class="font-playfair text-lg font-bold text-espresso">Stock Alerts</h3>
      <a href="inventory.php" class="text-xs text-caramel font-semibold hover:underline">Manage stock →</a>
    </div>

    <?php if (empty($lowStockItems) && $outOfStockItems == 0): ?>
    <div class="flex items-center gap-3 bg-green-50 border border-green-100 rounded-xl p-4 text-green-700 text-sm">
      <i data-lucide="check-circle" class="w-5 h-5 flex-shrink-0"></i>
      <span>All menu items are sufficiently stocked.</span>
    </div>
    <?php else: ?>
    <div class="space-y-2.5">
      <?php foreach ($lowStockItems as $item):
        $isZero = $item['stock_qty'] == 0;
      ?>
      <div class="flex items-center justify-between rounded-xl px-4 py-3 border
        <?= $isZero ? 'bg-red-50 border-red-100' : 'bg-amber-50 border-amber-100' ?>">
        <div>
          <p class="text-sm font-semibold text-[#2B2B2B]"><?= htmlspecialchars($item['name']) ?></p>
          <p class="text-xs mt-0.5 <?= $isZero ? 'text-red-500' : 'text-amber-600' ?>">
            <?= $isZero ? 'Out of stock' : 'Low — min ' . $item['stock_min'] . ' pcs' ?>
          </p>
        </div>
        <span class="text-sm font-bold <?= $isZero ? 'text-red-600' : 'text-amber-600' ?>">
          <?= $item['stock_qty'] ?> pcs
        </span>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>

  <!-- Recent Orders -->
  <div class="bg-white rounded-2xl border border-border p-6 shadow-card">
    <div class="flex items-center justify-between mb-4">
      <h3 class="font-playfair text-lg font-bold text-espresso">Recent Orders</h3>
      <a href="orders.php" class="text-xs text-caramel font-semibold hover:underline">View all →</a>
    </div>
    <?php if (empty($recent)): ?>
    <div class="flex flex-col items-center py-8 text-center">
      <span class="text-3xl mb-2">🧾</span>
      <p class="text-mocha text-sm font-semibold">No orders yet.</p>
      <p class="text-mocha text-xs mt-1">Completed orders will show up here.</p>
    </div>
    <?php else: ?>
    <div class="space-y-2.5">
      <?php foreach ($recent as $ord): ?>
      <div class="flex items-center justify-between py-2 border-b border-border last:border-0">
        <div>
          <p class="text-sm font-semibold text-[#2B2B2B]"><?= htmlspecialchars($ord['order_code']) ?></p>
          <p class="text-xs text-mocha"><?= htmlspecialchars($ord['cashier'] ?? 'Walk-in') ?> · <?= date('H:i', strtotime($ord['created_at'])) ?></p>
        </div>
        <div class="text-right">
          <p class="text-sm font-semibold text-espresso"><?= formatRp($ord['total']) ?></p>
          <span class="inline-block text-[10px] px-2 py-0.5 rounded-full bg-green-100 text-green-700 font-semibold"><?= $ord['payment_method'] ?></span>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</div>

<script>
Chart.defaults.font = { family: 'Poppins', size: 12 };
Chart.defaults.color = '#6F6F6F';

const revData   = <?= json_encode(array_column($chart7, 'value')) ?>;
const revLabels = <?= json_encode(array_column($chart7, 'label')) ?>;
new Chart(document.getElementById('revenueChart'), {
  type: 'line',
  data: {
    labels: revLabels,
    datasets: [{
      label: 'Revenue',
      data: revData,
      borderColor: '#C68B59',
      backgroundColor: 'rgba(198,139,89,.08)',
      borderWidth: 2.5,
      pointBackgroundColor: '#C68B59',
      pointRadius: 4,
      pointHoverRadius: 6,
      tension: 0.45,
      fill: true,
    }]
  },
  options: {
    responsive: true, maintainAspectRatio: false,
    plugins: { legend: { display: false } },
    scales: {
      y: { grid: { color: '#F0EBE4' }, ticks: { callback: v => 'Rp ' + v.toLocaleString('id') } },
      x: { grid: { display: false } }
    }
  }
});

const payLabels = <?= json_encode(array_column($payRows, 'payment_method')) ?>;
const payVals   = <?= json_encode(array_column($payRows, 'c')) ?>;
if (payLabels.length > 0) {
  new Chart(document.getElementById('payChart'), {
    type: 'doughnut',
    data: {
      labels: payLabels,
      datasets: [{ data: payVals, backgroundColor: ['#C68B59','#A8B5A2','#8B6B55'], borderWidth: 0, hoverOffset: 6 }]
    },
    options: {
      responsive: true, maintainAspectRatio: false,
      plugins: { legend: { display: false } },
      cutout: '70%',
    }
  });
}
</script>

<?php require_once __DIR__ . '/../includes/layout_bottom.php'; ?>