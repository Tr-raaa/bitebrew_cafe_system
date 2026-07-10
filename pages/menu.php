<?php
$pageTitle = 'Menu Management';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/layout_top.php';

$db = getDB();

// Handle CRUD actions
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add' || $action === 'edit') {
        $name    = trim($_POST['name'] ?? '');
        $catId   = (int)($_POST['category_id'] ?? 0);
        $desc    = trim($_POST['description'] ?? '');
        $price   = (int)($_POST['price'] ?? 0);
        $priceH  = $_POST['price_hot']  !== '' ? (int)$_POST['price_hot']  : null;
        $priceI  = $_POST['price_iced'] !== '' ? (int)$_POST['price_iced'] : null;
        $status  = $_POST['status'] ?? 'active';
        $feat    = isset($_POST['is_featured']) ? 1 : 0;

        $imageUrl = trim($_POST['image_url'] ?? '');

        if ($action === 'add') {
            $s = $db->prepare("INSERT INTO menu_items (category_id,name,description,price,price_hot,price_iced,image_url,status,is_featured) VALUES (?,?,?,?,?,?,?,?,?)");
            $s->bind_param('issiiissi', $catId, $name, $desc, $price, $priceH, $priceI, $imageUrl, $status, $feat);
            $s->execute();
            $msg = 'Menu item added successfully!';
        } else {
            $id = (int)$_POST['item_id'];
            $s  = $db->prepare("UPDATE menu_items SET category_id=?,name=?,description=?,price=?,price_hot=?,price_iced=?,image_url=?,status=?,is_featured=? WHERE id=?");
            $s->bind_param('issiiissii', $catId, $name, $desc, $price, $priceH, $priceI, $imageUrl, $status, $feat, $id);
            $s->execute();
            $msg = 'Menu item updated!';
        }
    } elseif ($action === 'delete') {
        $id = (int)$_POST['item_id'];
        $db->query("DELETE FROM menu_items WHERE id=$id");
        $msg = 'Item deleted.';
    } elseif ($action === 'toggle') {
        $id  = (int)$_POST['item_id'];
        $cur = $db->query("SELECT status FROM menu_items WHERE id=$id")->fetch_assoc()['status'];
        $new = $cur === 'active' ? 'inactive' : 'active';
        $db->query("UPDATE menu_items SET status='$new' WHERE id=$id");
        $msg = "Item set to $new.";
    }
}

$categories = $db->query("SELECT * FROM categories ORDER BY sort_order")->fetch_all(MYSQLI_ASSOC);
$filterCat  = $_GET['cat'] ?? 'all';
$searchQ    = trim($_GET['q'] ?? '');

$catCond = $filterCat !== 'all' ? "AND c.slug='".addslashes($filterCat)."'" : '';
$srCond  = $searchQ ? "AND mi.name LIKE '%".addslashes($searchQ)."%'" : '';

$items = $db->query("
  SELECT mi.*, c.name cat_name, c.slug cat_slug,
    (SELECT SUM(oi.quantity) FROM order_items oi JOIN orders o2 ON oi.order_id=o2.id
     WHERE oi.menu_item_id=mi.id AND o2.status='completed') total_sold
  FROM menu_items mi JOIN categories c ON mi.category_id=c.id
  WHERE 1=1 $catCond $srCond
  ORDER BY c.sort_order, mi.name
")->fetch_all(MYSQLI_ASSOC);

$emojiMap = ['coffee'=>'☕','non-coffee'=>'🍵','classic'=>'🥐','savory'=>'🥪','sweet'=>'🍰'];
?>

<?php if ($msg): ?>
<div class="mb-5 bg-green-50 border border-green-200 text-green-700 px-5 py-3 rounded-xl text-sm font-medium fade-up">
  ✓ <?= htmlspecialchars($msg) ?>
</div>
<?php endif; ?>

<!-- Header -->
<div class="flex items-center justify-between mb-7 fade-up">
  <div>
    <h2 class="font-playfair text-2xl font-bold text-espresso">Menu Management</h2>
    <p class="text-sm text-mocha mt-1"><?= count($items) ?> items across <?= count($categories) ?> categories</p>
  </div>
  <button onclick="openAddModal()"
    class="flex items-center gap-2 px-4 py-2.5 rounded-xl text-white text-sm font-semibold hover:opacity-90 transition-all"
    style="background:linear-gradient(135deg,#C68B59,#6B4F3A);box-shadow:0 4px 14px rgba(107,79,58,.25)">
    <i data-lucide="plus" class="w-4 h-4"></i> Add Item
  </button>
</div>

<!-- Filters -->
<div class="flex items-center gap-3 mb-6 flex-wrap fade-up" style="animation-delay:.05s">
  <form method="GET" class="flex items-center gap-3 flex-wrap w-full">
    <!-- Category Tabs -->
    <div class="flex gap-2 flex-wrap flex-1">
      <a href="?cat=all<?= $searchQ?'&q='.urlencode($searchQ):'' ?>"
        class="px-4 py-1.5 rounded-xl text-[13px] font-medium transition-all <?= $filterCat==='all'?'bg-espresso text-white':'bg-white border border-border text-mocha hover:bg-latte' ?>">All</a>
      <?php foreach ($categories as $cat): ?>
      <a href="?cat=<?= $cat['slug'] ?><?= $searchQ?'&q='.urlencode($searchQ):'' ?>"
        class="px-4 py-1.5 rounded-xl text-[13px] font-medium transition-all <?= $filterCat===$cat['slug']?'bg-espresso text-white':'bg-white border border-border text-mocha hover:bg-latte' ?>">
        <?= htmlspecialchars($cat['name']) ?>
      </a>
      <?php endforeach; ?>
    </div>
    <!-- Search -->
    <div class="relative">
      <i data-lucide="search" class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-mocha"></i>
      <input type="text" name="q" placeholder="Search…" value="<?= htmlspecialchars($searchQ) ?>"
        class="pl-9 pr-4 py-2 text-[13px] border border-border rounded-xl bg-white focus:outline-none focus:ring-2 focus:ring-caramel/30 w-44"
        onchange="this.form.submit()">
      <input type="hidden" name="cat" value="<?= htmlspecialchars($filterCat) ?>">
    </div>
  </form>
</div>

<!-- Menu Grid -->
<div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-5 fade-up" style="animation-delay:.1s">
  <?php if (empty($items)): ?>
  <div class="col-span-4 flex flex-col items-center justify-center py-20 text-center">
    <span class="text-5xl mb-3">🍽️</span>
    <p class="font-semibold text-mocha">No menu items found.</p>
    <button onclick="openAddModal()" class="mt-4 text-caramel text-sm font-semibold hover:underline">+ Add your first item</button>
  </div>
  <?php else: ?>
  <?php foreach ($items as $item): ?>
  <div class="bg-white rounded-2xl border border-border shadow-card hover:shadow-hover hover:-translate-y-0.5 transition-all overflow-hidden group">
    <!-- Card Image/Emoji area -->
    <div class="h-32 flex items-center justify-center text-5xl relative overflow-hidden"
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
      <?php if ($item['is_featured']): ?>
      <span class="absolute top-2 left-2 text-[10px] px-2 py-0.5 rounded-full bg-caramel text-white font-bold">★ Featured</span>
      <?php endif; ?>
      <span class="absolute top-2 right-2 text-[10px] px-2 py-0.5 rounded-full font-semibold
        <?= $item['status']==='active' ? 'bg-green-100 text-green-700':'bg-red-100 text-red-500' ?>">
        <?= ucfirst($item['status']) ?>
      </span>
    </div>
    <div class="p-4">
      <p class="text-[13px] font-semibold text-[#2B2B2B] leading-tight mb-0.5"><?= htmlspecialchars($item['name']) ?></p>
      <p class="text-[11px] text-mocha mb-2"><?= htmlspecialchars($item['cat_name']) ?></p>
      <?php if ($item['description']): ?>
      <p class="text-[11.5px] text-mocha leading-relaxed mb-2 line-clamp-2"><?= htmlspecialchars($item['description']) ?></p>
      <?php endif; ?>
      <!-- Prices -->
      <div class="space-y-0.5 mb-3">
        <?php if ($item['price_hot'] && $item['price_iced']): ?>
          <p class="text-xs text-mocha">☕ Hot: <strong class="text-espresso">Rp <?= number_format($item['price_hot'],0,',','.') ?></strong></p>
          <p class="text-xs text-mocha">🧊 Iced: <strong class="text-espresso">Rp <?= number_format($item['price_iced'],0,',','.') ?></strong></p>
        <?php else: ?>
          <p class="text-sm font-bold text-caramel">Rp <?= number_format($item['price'],0,',','.') ?></p>
        <?php endif; ?>
      </div>
      <?php if ($item['total_sold']): ?>
      <p class="text-[11px] text-sage font-semibold mb-3">📊 <?= $item['total_sold'] ?> sold</p>
      <?php endif; ?>
      <!-- Actions -->
      <div class="flex gap-2">
        <button onclick='openEditModal(<?= json_encode($item) ?>)'
          class="flex-1 py-1.5 rounded-xl border border-border text-[12px] font-semibold text-mocha hover:bg-latte transition-all">Edit</button>
        <form method="POST" class="flex-1">
          <input type="hidden" name="action" value="toggle">
          <input type="hidden" name="item_id" value="<?= $item['id'] ?>">
          <input type="hidden" name="cat" value="<?= htmlspecialchars($filterCat) ?>">
          <button type="submit" class="w-full py-1.5 rounded-xl border border-border text-[12px] font-semibold transition-all
            <?= $item['status']==='active' ? 'text-amber-600 hover:bg-amber-50':'text-green-600 hover:bg-green-50' ?>">
            <?= $item['status']==='active' ? 'Deactivate':'Activate' ?>
          </button>
        </form>
        <form method="POST" onsubmit="return confirm('Delete this item?')">
          <input type="hidden" name="action" value="delete">
          <input type="hidden" name="item_id" value="<?= $item['id'] ?>">
          <input type="hidden" name="cat" value="<?= htmlspecialchars($filterCat) ?>">
          <button type="submit" class="py-1.5 px-2.5 rounded-xl border border-red-100 text-red-400 hover:bg-red-50 text-[12px] font-semibold transition-all">
            <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
          </button>
        </form>
      </div>
    </div>
  </div>
  <?php endforeach; ?>
  <?php endif; ?>
</div>

<!-- Add/Edit Modal -->
<div id="itemModal" class="fixed inset-0 bg-black/40 backdrop-blur-sm z-50 hidden items-center justify-center p-4">
  <div class="bg-white rounded-2xl p-7 w-full max-w-lg shadow-modal modal-in max-h-[90vh] overflow-y-auto">
    <div class="flex items-center justify-between mb-6">
      <h3 id="modalTitle" class="font-playfair text-xl font-bold text-espresso">Add Menu Item</h3>
      <button onclick="closeModal()" class="w-8 h-8 flex items-center justify-center rounded-xl bg-latte text-mocha hover:bg-border transition-all">
        <i data-lucide="x" class="w-4 h-4"></i>
      </button>
    </div>
    <form method="POST" id="itemForm" class="space-y-4">
      <input type="hidden" name="action" id="formAction" value="add">
      <input type="hidden" name="item_id" id="formItemId" value="">

      <div class="grid grid-cols-2 gap-4">
        <div class="col-span-2">
          <label class="block text-[11px] font-semibold uppercase tracking-wide text-mocha mb-1.5">Item Name *</label>
          <input type="text" name="name" id="fName" required class="w-full border border-border rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-caramel/30">
        </div>
        <div>
          <label class="block text-[11px] font-semibold uppercase tracking-wide text-mocha mb-1.5">Category *</label>
          <select name="category_id" id="fCat" class="w-full border border-border rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-caramel/30">
            <?php foreach ($categories as $cat): ?>
            <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label class="block text-[11px] font-semibold uppercase tracking-wide text-mocha mb-1.5">Status</label>
          <select name="status" id="fStatus" class="w-full border border-border rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-caramel/30">
            <option value="active">Active</option>
            <option value="inactive">Inactive</option>
          </select>
        </div>
        <div>
          <label class="block text-[11px] font-semibold uppercase tracking-wide text-mocha mb-1.5">Base Price (Rp)</label>
          <input type="number" name="price" id="fPrice" min="0" class="w-full border border-border rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-caramel/30">
        </div>
        <div>
          <label class="block text-[11px] font-semibold uppercase tracking-wide text-mocha mb-1.5">Hot Price (Rp, optional)</label>
          <input type="number" name="price_hot" id="fPriceH" min="0" class="w-full border border-border rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-caramel/30">
        </div>
        <div>
          <label class="block text-[11px] font-semibold uppercase tracking-wide text-mocha mb-1.5">Iced Price (Rp, optional)</label>
          <input type="number" name="price_iced" id="fPriceI" min="0" class="w-full border border-border rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-caramel/30">
        </div>
        <div class="col-span-2">
          <label class="block text-[11px] font-semibold uppercase tracking-wide text-mocha mb-1.5">Description</label>
          <textarea name="description" id="fDesc" rows="2" class="w-full border border-border rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-caramel/30 resize-none"></textarea>
        </div>
        <div class="col-span-2">
          <label class="block text-[11px] font-semibold uppercase tracking-wide text-mocha mb-1.5">Image URL (Link Foto)</label>
          <input type="text" name="image_url" id="fImage" placeholder="https://example.com/photo.jpg or assets/images/photo.png" class="w-full border border-border rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-caramel/30">
        </div>
        <div class="col-span-2">
          <label class="flex items-center gap-3 cursor-pointer">
            <input type="checkbox" name="is_featured" id="fFeat" class="w-4 h-4 accent-caramel">
            <span class="text-sm font-medium text-[#2B2B2B]">Mark as Featured</span>
          </label>
        </div>
      </div>

      <div class="flex gap-3 pt-2">
        <button type="submit" class="flex-1 py-3 rounded-xl text-white font-semibold text-sm hover:opacity-90 transition-all"
          style="background:linear-gradient(135deg,#C68B59,#6B4F3A)">Save Item</button>
        <button type="button" onclick="closeModal()" class="px-5 py-3 rounded-xl border border-border text-sm font-semibold text-mocha hover:bg-latte transition-all">Cancel</button>
      </div>
    </form>
  </div>
</div>

<script>
function openAddModal() {
  document.getElementById('modalTitle').textContent = 'Add Menu Item';
  document.getElementById('formAction').value = 'add';
  document.getElementById('itemForm').reset();
  document.getElementById('itemModal').classList.replace('hidden','flex');
}
function openEditModal(item) {
  document.getElementById('modalTitle').textContent = 'Edit Menu Item';
  document.getElementById('formAction').value = 'edit';
  document.getElementById('formItemId').value = item.id;
  document.getElementById('fName').value    = item.name;
  document.getElementById('fCat').value     = item.category_id;
  document.getElementById('fDesc').value    = item.description || '';
  document.getElementById('fPrice').value   = item.price;
  document.getElementById('fPriceH').value  = item.price_hot  || '';
  document.getElementById('fPriceI').value  = item.price_iced || '';
  document.getElementById('fImage').value   = item.image_url    || '';
  document.getElementById('fStatus').value  = item.status;
  document.getElementById('fFeat').checked  = item.is_featured == 1;
  document.getElementById('itemModal').classList.replace('hidden','flex');
}
function closeModal() { document.getElementById('itemModal').classList.replace('flex','hidden'); }
</script>

<?php require_once __DIR__ . '/../includes/layout_bottom.php'; ?>
