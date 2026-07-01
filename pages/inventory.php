<?php
$pageTitle = 'Inventory';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/layout_top.php';

$db  = getDB();
$msg = $msgType = '';

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'set_stock') {
        // Manually set / adjust stock for a menu item
        $menuId  = (int)$_POST['menu_id'];
        $stock   = (int)$_POST['stock'];
        $minStock = (int)$_POST['min_stock'];
        $db->prepare("UPDATE menu_items SET stock_qty=?, stock_min=? WHERE id=?")->bind_param('iii', $stock, $minStock, $menuId) && true;
        $s = $db->prepare("UPDATE menu_items SET stock_qty=?, stock_min=? WHERE id=?");
        $s->bind_param('iii', $stock, $minStock, $menuId);
        $s->execute();
        // Log it
        $userId = (int)$_SESSION['user_id'];
        $note   = trim($_POST['note'] ?? 'Manual stock update');
        $log    = $db->prepare("INSERT INTO stock_log (menu_item_id, user_id, change_qty, note, type) VALUES (?,?,?,?,'adjustment')");
        $log->bind_param('iiis', $menuId, $userId, $stock, $note);
        $log->execute();
        $msg = 'Stock updated!'; $msgType = 'success';

    } elseif ($action === 'restock') {
        $menuId  = (int)$_POST['menu_id'];
        $qty     = (int)$_POST['qty'];
        $note    = trim($_POST['note'] ?? 'Restock');
        $userId  = (int)$_SESSION['user_id'];
        $db->query("UPDATE menu_items SET stock_qty = stock_qty + $qty WHERE id = $menuId");
        $log = $db->prepare("INSERT INTO stock_log (menu_item_id, user_id, change_qty, note, type) VALUES (?,?,?,?,'in')");
        $log->bind_param('iiis', $menuId, $userId, $qty, $note);
        $log->execute();
        $msg = "Added $qty units to stock."; $msgType = 'success';
    }
}

// Filters
$filterStatus = $_GET['status'] ?? 'all';
$search       = trim($_GET['q'] ?? '');
$catFilter    = (int)($_GET['cat'] ?? 0);

$conditions = ['1=1'];
if ($filterStatus === 'low')  $conditions[] = 'mi.stock_qty > 0 AND mi.stock_qty <= mi.stock_min AND mi.stock_min > 0';
if ($filterStatus === 'ok')   $conditions[] = 'mi.stock_qty > mi.stock_min OR mi.stock_min = 0';
if ($filterStatus === 'zero') $conditions[] = 'mi.stock_qty = 0';
if ($search)   $conditions[] = "mi.name LIKE '%".addslashes($search)."%'";
if ($catFilter > 0) $conditions[] = "mi.category_id = $catFilter";

$whereStr = implode(' AND ', $conditions);

$items = $db->query("
  SELECT mi.*, c.name cat_name, c.slug cat_slug
  FROM menu_items mi
  JOIN categories c ON mi.category_id = c.id
  WHERE $whereStr
  ORDER BY c.sort_order, mi.name
")->fetch_all(MYSQLI_ASSOC);

$categories = $db->query("SELECT * FROM categories ORDER BY sort_order")->fetch_all(MYSQLI_ASSOC);

// Stats
$allItems  = $db->query("SELECT COUNT(*) c, SUM(stock_qty) total_stock FROM menu_items WHERE status='active'")->fetch_assoc();
$lowCount  = $db->query("SELECT COUNT(*) c FROM menu_items WHERE stock_qty > 0 AND stock_qty <= stock_min AND stock_min > 0 AND status='active'")->fetch_assoc()['c'];
$zeroCount = $db->query("SELECT COUNT(*) c FROM menu_items WHERE stock_qty = 0 AND status='active'")->fetch_assoc()['c'];

// Recent stock log
$recentLog = $db->query("
  SELECT sl.*, mi.name item_name, u.name user_name
  FROM stock_log sl
  JOIN menu_items mi ON sl.menu_item_id = mi.id
  LEFT JOIN users u ON sl.user_id = u.id
  ORDER BY sl.created_at DESC LIMIT 15
")->fetch_all(MYSQLI_ASSOC);

$emojiMap = ['coffee'=>'☕','non-coffee'=>'🍵','classic'=>'🥐','savory'=>'🥪','sweet'=>'🍰'];
?>

<?php if ($msg): ?>
<div class="mb-5 px-5 py-3 rounded-xl text-sm font-medium fade-up border <?= $msgType==='success'?'bg-green-50 border-green-200 text-green-700':'bg-red-50 border-red-200 text-red-600' ?>">
  <?= $msgType==='success'?'✓':'⚠' ?> <?= htmlspecialchars($msg) ?>
</div>
<?php endif; ?>

<!-- Header -->
<div class="flex items-center justify-between mb-7 fade-up">
  <div>
    <h2 class="font-playfair text-2xl font-bold text-espresso">Inventory</h2>
    <p class="text-sm text-mocha mt-1">Track stock per menu item — auto-deducted on every sale</p>
  </div>
</div>

<!-- KPI Cards -->
<div class="grid grid-cols-4 gap-5 mb-7 fade-up" style="animation-delay:.05s">
  <div class="bg-white rounded-2xl border border-border p-5 shadow-card">
    <p class="text-[11px] font-semibold uppercase tracking-widest text-mocha">Active Items</p>
    <p class="font-playfair text-3xl font-bold text-[#2B2B2B] mt-1"><?= $allItems['c'] ?></p>
  </div>
  <div class="bg-white rounded-2xl border border-border p-5 shadow-card">
    <p class="text-[11px] font-semibold uppercase tracking-widest text-mocha">Total Units</p>
    <p class="font-playfair text-3xl font-bold text-espresso mt-1"><?= number_format($allItems['total_stock'] ?? 0) ?></p>
  </div>
  <div class="bg-white rounded-2xl border border-border p-5 shadow-card">
    <p class="text-[11px] font-semibold uppercase tracking-widest text-mocha">Low Stock</p>
    <p class="font-playfair text-3xl font-bold mt-1 <?= $lowCount > 0 ? 'text-amber-500':'text-green-600' ?>"><?= $lowCount ?></p>
    <p class="text-xs text-mocha mt-0.5">Items below minimum</p>
  </div>
  <div class="bg-white rounded-2xl border border-border p-5 shadow-card">
    <p class="text-[11px] font-semibold uppercase tracking-widest text-mocha">Out of Stock</p>
    <p class="font-playfair text-3xl font-bold mt-1 <?= $zeroCount > 0 ? 'text-red-500':'text-green-600' ?>"><?= $zeroCount ?></p>
    <p class="text-xs text-mocha mt-0.5">Zero units remaining</p>
  </div>
</div>

<!-- Low Stock Alert Banner -->
<?php if ($lowCount > 0 || $zeroCount > 0): ?>
<div class="mb-5 flex items-start gap-3 bg-amber-50 border border-amber-200 rounded-2xl p-4 fade-up" style="animation-delay:.07s">
  <i data-lucide="alert-triangle" class="w-5 h-5 text-amber-500 flex-shrink-0 mt-0.5"></i>
  <div>
    <p class="text-sm font-semibold text-amber-800">Stock Alert</p>
    <p class="text-xs text-amber-700 mt-0.5">
      <?= $zeroCount ?> item<?= $zeroCount !== 1?'s':'' ?> out of stock
      <?= $lowCount > 0 ? "· $lowCount item".($lowCount!==1?'s':'')." running low" : '' ?>.
      Restock soon to avoid disrupting orders.
    </p>
  </div>
</div>
<?php endif; ?>

<div class="grid grid-cols-3 gap-5">
<!-- LEFT: Stock Table (2 cols wide) -->
<div class="col-span-2">

  <!-- Filters -->
  <div class="flex items-center gap-3 mb-4 flex-wrap">
    <!-- Status tabs -->
    <div class="flex gap-2">
      <?php foreach (['all'=>'All','low'=>'⚠ Low','zero'=>'🔴 Empty','ok'=>'✓ OK'] as $v=>$l): ?>
      <a href="?status=<?= $v ?><?= $search?"&q=".urlencode($search):'' ?><?= $catFilter?"&cat=$catFilter":'' ?>"
        class="px-3 py-1.5 rounded-xl text-[12px] font-medium transition-all
          <?= $filterStatus===$v
            ? ($v==='low'?'bg-amber-500 text-white':($v==='zero'?'bg-red-500 text-white':($v==='ok'?'bg-green-600 text-white':'bg-espresso text-white')))
            : 'bg-white border border-border text-mocha hover:bg-latte' ?>">
        <?= $l ?>
      </a>
      <?php endforeach; ?>
    </div>
    <!-- Category -->
    <select onchange="window.location='?status=<?= $filterStatus ?>&cat='+this.value+'<?= $search?'&q='.urlencode($search):'' ?>'"
      class="border border-border rounded-xl px-3 py-1.5 text-[12px] bg-white focus:outline-none focus:ring-2 focus:ring-caramel/30">
      <option value="0">All Categories</option>
      <?php foreach ($categories as $cat): ?>
      <option value="<?= $cat['id'] ?>" <?= $catFilter===$cat['id']?'selected':'' ?>><?= htmlspecialchars($cat['name']) ?></option>
      <?php endforeach; ?>
    </select>
    <!-- Search -->
    <form method="GET" class="ml-auto relative flex-shrink-0">
      <input type="hidden" name="status" value="<?= $filterStatus ?>">
      <input type="hidden" name="cat"    value="<?= $catFilter ?>">
      <i data-lucide="search" class="absolute left-3 top-1/2 -translate-y-1/2 w-3.5 h-3.5 text-mocha"></i>
      <input type="text" name="q" placeholder="Search…" value="<?= htmlspecialchars($search) ?>"
        class="pl-8 pr-3 py-1.5 text-[12px] border border-border rounded-xl bg-white focus:outline-none focus:ring-2 focus:ring-caramel/30 w-40"
        onchange="this.form.submit()">
    </form>
  </div>

  <!-- Table -->
  <div class="bg-white rounded-2xl border border-border shadow-card overflow-hidden">
    <table class="w-full">
      <thead>
        <tr class="bg-latte">
          <th class="text-left px-4 py-3 text-[10.5px] font-semibold uppercase tracking-wide text-mocha">Menu Item</th>
          <th class="text-center px-4 py-3 text-[10.5px] font-semibold uppercase tracking-wide text-mocha">Stock</th>
          <th class="text-center px-4 py-3 text-[10.5px] font-semibold uppercase tracking-wide text-mocha">Min</th>
          <th class="text-center px-4 py-3 text-[10.5px] font-semibold uppercase tracking-wide text-mocha">Status</th>
          <th class="text-right px-4 py-3 text-[10.5px] font-semibold uppercase tracking-wide text-mocha">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($items)): ?>
        <tr><td colspan="5" class="text-center py-12">
          <div class="flex flex-col items-center gap-2 text-mocha">
            <span class="text-3xl">📦</span>
            <p class="text-sm font-semibold">No items match this filter.</p>
          </div>
        </td></tr>
        <?php else: ?>
        <?php foreach ($items as $item):
          $isZero = $item['stock_qty'] == 0;
          $isLow  = !$isZero && $item['stock_min'] > 0 && $item['stock_qty'] <= $item['stock_min'];
          $pct    = $item['stock_min'] > 0 ? min(100, round($item['stock_qty'] / ($item['stock_min'] * 2) * 100)) : 100;
        ?>
        <tr class="border-t border-border hover:bg-cream transition-colors">
          <td class="px-4 py-3">
            <div class="flex items-center gap-2.5">
              <span class="text-xl flex-shrink-0"><?= $emojiMap[$item['cat_slug']] ?? '🍽️' ?></span>
              <div>
                <p class="text-[13px] font-semibold text-[#2B2B2B]"><?= htmlspecialchars($item['name']) ?></p>
                <p class="text-[11px] text-mocha"><?= htmlspecialchars($item['cat_name']) ?></p>
              </div>
            </div>
          </td>
          <td class="px-4 py-3 text-center">
            <div class="flex flex-col items-center gap-1">
              <span class="font-bold text-sm <?= $isZero?'text-red-600':($isLow?'text-amber-600':'text-[#2B2B2B]') ?>">
                <?= $item['stock_qty'] ?> pcs
              </span>
              <div class="w-14 bg-latte rounded-full h-1.5">
                <div class="h-1.5 rounded-full transition-all <?= $isZero?'bg-red-400':($isLow?'bg-amber-400':'bg-sage') ?>"
                     style="width:<?= $pct ?>%"></div>
              </div>
            </div>
          </td>
          <td class="px-4 py-3 text-center text-[12.5px] text-mocha"><?= $item['stock_min'] > 0 ? $item['stock_min'].' pcs' : '—' ?></td>
          <td class="px-4 py-3 text-center">
            <?php if ($isZero): ?>
              <span class="px-2.5 py-1 rounded-full text-[11px] font-semibold bg-red-100 text-red-600">Out of Stock</span>
            <?php elseif ($isLow): ?>
              <span class="px-2.5 py-1 rounded-full text-[11px] font-semibold bg-amber-100 text-amber-700">⚠ Low</span>
            <?php else: ?>
              <span class="px-2.5 py-1 rounded-full text-[11px] font-semibold bg-green-100 text-green-700">✓ OK</span>
            <?php endif; ?>
          </td>
          <td class="px-4 py-3 text-right">
            <div class="flex items-center justify-end gap-1.5">
              <button onclick='openRestock(<?= $item["id"] ?>, "<?= addslashes($item["name"]) ?>", <?= $item["stock_qty"] ?>)'
                class="px-2.5 py-1.5 rounded-lg text-[11px] font-semibold border border-green-200 text-green-700 bg-green-50 hover:bg-green-100 transition-all">
                + Restock
              </button>
              <button onclick='openSetStock(<?= $item["id"] ?>, "<?= addslashes($item["name"]) ?>", <?= $item["stock_qty"] ?>, <?= $item["stock_min"] ?>)'
                class="px-2.5 py-1.5 rounded-lg text-[11px] font-semibold border border-border text-mocha hover:bg-latte transition-all">
                Set
              </button>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
    <?php if (!empty($items)): ?>
    <div class="px-4 py-2.5 bg-latte/40 border-t border-border text-[11.5px] text-mocha">
      Showing <?= count($items) ?> item<?= count($items)!==1?'s':'' ?>
    </div>
    <?php endif; ?>
  </div>
</div>

<!-- RIGHT: Stock Activity Log -->
<div class="col-span-1">
  <h3 class="font-playfair text-lg font-bold text-espresso mb-4">Stock Activity</h3>
  <div class="bg-white rounded-2xl border border-border shadow-card overflow-hidden">
    <?php if (empty($recentLog)): ?>
    <div class="flex flex-col items-center py-10 text-center px-4">
      <span class="text-3xl mb-2">📋</span>
      <p class="text-sm text-mocha font-semibold">No activity yet</p>
      <p class="text-xs text-mocha mt-1">Stock changes appear here</p>
    </div>
    <?php else: ?>
    <div class="divide-y divide-border max-h-[520px] overflow-y-auto">
      <?php foreach ($recentLog as $log): ?>
      <div class="px-4 py-3 hover:bg-cream transition-colors">
        <div class="flex items-start gap-2.5">
          <div class="w-7 h-7 rounded-full flex items-center justify-center flex-shrink-0 mt-0.5 text-xs font-bold
            <?= $log['type']==='in'?'bg-green-100 text-green-700':($log['type']==='out'?'bg-red-100 text-red-600':'bg-amber-100 text-amber-700') ?>">
            <?= $log['type']==='in'?'↑':($log['type']==='out'?'↓':'~') ?>
          </div>
          <div class="min-w-0 flex-1">
            <p class="text-[12.5px] font-semibold text-[#2B2B2B] truncate"><?= htmlspecialchars($log['item_name']) ?></p>
            <p class="text-[11px] text-mocha">
              <?= $log['type']==='in'?'+':($log['type']==='out'?'-':'=') ?><?= abs($log['change_qty']) ?> pcs
              · <?= htmlspecialchars($log['user_name'] ?? 'System') ?>
            </p>
            <?php if ($log['note']): ?>
            <p class="text-[10.5px] text-mocha/70 mt-0.5 truncate"><?= htmlspecialchars($log['note']) ?></p>
            <?php endif; ?>
            <p class="text-[10px] text-mocha/60 mt-0.5"><?= date('d M, H:i', strtotime($log['created_at'])) ?></p>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>

  <!-- Info Box -->
  <div class="mt-4 bg-latte rounded-2xl border border-border p-4">
    <p class="text-[11px] font-bold uppercase tracking-wide text-espresso mb-2">ℹ How it works</p>
    <ul class="space-y-1.5 text-[12px] text-mocha">
      <li class="flex gap-2"><span class="text-caramel">→</span> Stock decreases automatically each time an order is completed via POS</li>
      <li class="flex gap-2"><span class="text-caramel">→</span> Use <strong>+ Restock</strong> to add new batches</li>
      <li class="flex gap-2"><span class="text-caramel">→</span> Use <strong>Set</strong> to manually correct quantities</li>
    </ul>
  </div>
</div>
</div>

<!-- Restock Modal -->
<div id="restockModal" class="fixed inset-0 bg-black/40 backdrop-blur-sm z-50 hidden items-center justify-center p-4">
  <div class="bg-white rounded-2xl p-6 w-full max-w-sm shadow-modal modal-in">
    <div class="flex items-center justify-between mb-5">
      <h3 class="font-playfair text-lg font-bold text-espresso">Restock Item</h3>
      <button onclick="document.getElementById('restockModal').classList.replace('flex','hidden')"
        class="w-8 h-8 flex items-center justify-center rounded-xl bg-latte hover:bg-border transition-all">
        <i data-lucide="x" class="w-4 h-4 text-mocha"></i>
      </button>
    </div>
    <p class="text-sm font-semibold text-espresso mb-0.5" id="restockItemName"></p>
    <p class="text-xs text-mocha mb-4" id="restockCurrent"></p>
    <form method="POST" class="space-y-4">
      <input type="hidden" name="action" value="restock">
      <input type="hidden" name="menu_id" id="restockMenuId">
      <div>
        <label class="block text-[11px] font-semibold uppercase tracking-wide text-mocha mb-1.5">Units to Add *</label>
        <input type="number" name="qty" min="1" required
          class="w-full border border-border rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-caramel/30"
          placeholder="e.g. 20">
      </div>
      <div>
        <label class="block text-[11px] font-semibold uppercase tracking-wide text-mocha mb-1.5">Note</label>
        <input type="text" name="note" placeholder="e.g. Morning batch delivery"
          class="w-full border border-border rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-caramel/30">
      </div>
      <button type="submit"
        class="w-full py-3 rounded-xl text-white font-semibold text-sm hover:opacity-90 transition-all"
        style="background:linear-gradient(135deg,#22C55E,#16A34A)">
        + Add to Stock
      </button>
    </form>
  </div>
</div>

<!-- Set Stock Modal -->
<div id="setStockModal" class="fixed inset-0 bg-black/40 backdrop-blur-sm z-50 hidden items-center justify-center p-4">
  <div class="bg-white rounded-2xl p-6 w-full max-w-sm shadow-modal modal-in">
    <div class="flex items-center justify-between mb-5">
      <h3 class="font-playfair text-lg font-bold text-espresso">Set Stock</h3>
      <button onclick="document.getElementById('setStockModal').classList.replace('flex','hidden')"
        class="w-8 h-8 flex items-center justify-center rounded-xl bg-latte hover:bg-border transition-all">
        <i data-lucide="x" class="w-4 h-4 text-mocha"></i>
      </button>
    </div>
    <p class="text-sm font-semibold text-espresso mb-4" id="setStockItemName"></p>
    <form method="POST" class="space-y-4">
      <input type="hidden" name="action" value="set_stock">
      <input type="hidden" name="menu_id" id="setStockMenuId">
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="block text-[11px] font-semibold uppercase tracking-wide text-mocha mb-1.5">Current Stock</label>
          <input type="number" name="stock" id="setStockQty" min="0" required
            class="w-full border border-border rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-caramel/30">
        </div>
        <div>
          <label class="block text-[11px] font-semibold uppercase tracking-wide text-mocha mb-1.5">Min Alert At</label>
          <input type="number" name="min_stock" id="setStockMin" min="0" required
            class="w-full border border-border rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-caramel/30">
        </div>
      </div>
      <div>
        <label class="block text-[11px] font-semibold uppercase tracking-wide text-mocha mb-1.5">Note</label>
        <input type="text" name="note" placeholder="e.g. Correction after count"
          class="w-full border border-border rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-caramel/30">
      </div>
      <button type="submit"
        class="w-full py-3 rounded-xl text-white font-semibold text-sm hover:opacity-90 transition-all"
        style="background:linear-gradient(135deg,#C68B59,#6B4F3A)">
        Save Stock
      </button>
    </form>
  </div>
</div>

<script>
function openRestock(id, name, current) {
  document.getElementById('restockMenuId').value   = id;
  document.getElementById('restockItemName').textContent = name;
  document.getElementById('restockCurrent').textContent  = 'Current stock: ' + current + ' pcs';
  document.getElementById('restockModal').classList.replace('hidden','flex');
}
function openSetStock(id, name, current, min) {
  document.getElementById('setStockMenuId').value  = id;
  document.getElementById('setStockItemName').textContent = name;
  document.getElementById('setStockQty').value     = current;
  document.getElementById('setStockMin').value     = min;
  document.getElementById('setStockModal').classList.replace('hidden','flex');
}
</script>

<?php require_once __DIR__ . '/../includes/layout_bottom.php'; ?>
