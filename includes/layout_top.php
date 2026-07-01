<?php
require_once __DIR__ . '/auth.php';
requireLogin();
$user = getCurrentUser();
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($pageTitle ?? 'Dashboard') ?> — Bite & Brew</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
  <script>
    tailwind.config = {
      theme: {
        extend: {
          colors: {
            cream:    '#F8F5F1',
            latte:    '#EFE7DD',
            espresso: '#6B4F3A',
            mocha:    '#8B6B55',
            caramel:  '#C68B59',
            pastry:   '#D8B08C',
            sage:     '#A8B5A2',
            olive:    '#BBC3B2',
            border:   '#E5DED6',
          },
          fontFamily: {
            playfair: ['"Playfair Display"', 'serif'],
            poppins:  ['Poppins', 'sans-serif'],
          },
          borderRadius: { xl2: '16px', xl3: '20px', xl4: '24px' },
          boxShadow: {
            card:   '0 2px 16px rgba(107,79,58,.08)',
            hover:  '0 8px 40px rgba(107,79,58,.13)',
            modal:  '0 24px 80px rgba(43,31,24,.2)',
          },
        }
      }
    }
  </script>
  <style>
    body { font-family: 'Poppins', sans-serif; }
    .font-playfair { font-family: 'Playfair Display', serif; }
    ::-webkit-scrollbar { width: 5px; height: 5px; }
    ::-webkit-scrollbar-thumb { background: #E5DED6; border-radius: 99px; }
    @keyframes fadeUp   { from{opacity:0;transform:translateY(14px)} to{opacity:1;transform:translateY(0)} }
    @keyframes toastIn  { from{opacity:0;transform:translateX(20px)} to{opacity:1;transform:translateX(0)} }
    @keyframes modalIn  { from{opacity:0;transform:scale(.96)} to{opacity:1;transform:scale(1)} }
    .fade-up  { animation: fadeUp  .4s ease both; }
    .toast-in { animation: toastIn .3s ease both; }
    .modal-in { animation: modalIn .25s ease both; }
    .nav-active {
      background: linear-gradient(135deg,#F4EDE5,#EDE0D2);
      color: #6B4F3A !important;
      font-weight: 600;
    }
    .nav-active svg { color: #C68B59 !important; }
    .chart-container { position: relative; }
  </style>
</head>
<body class="bg-cream min-h-screen flex">

<!-- SIDEBAR -->
<aside class="w-64 min-h-screen bg-white border-r border-border flex flex-col fixed top-0 left-0 z-50"
       style="box-shadow:4px 0 24px rgba(107,79,58,.04)">

  <!-- Brand -->
  <div class="px-6 py-7 border-b border-border">
    <h1 class="font-playfair text-2xl font-bold text-espresso">
      Bite <span class="text-caramel">&</span> Brew
    </h1>
    <p class="text-[10.5px] text-mocha tracking-widest uppercase mt-1">Cafe Management</p>
  </div>

  <!-- Nav -->
  <nav class="flex-1 px-3 py-5 overflow-y-auto space-y-0.5">
    <p class="text-[10px] font-semibold uppercase tracking-widest text-olive px-3 pb-2">Overview</p>
    <a href="dashboard.php" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-mocha text-[13.5px] hover:bg-latte hover:text-espresso transition-all <?= $currentPage==='dashboard'?'nav-active':'' ?>">
      <i data-lucide="layout-dashboard" class="w-4 h-4"></i> Dashboard
    </a>

    <p class="text-[10px] font-semibold uppercase tracking-widest text-olive px-3 pt-4 pb-2">Operations</p>
    <a href="pos.php" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-mocha text-[13.5px] hover:bg-latte hover:text-espresso transition-all <?= $currentPage==='pos'?'nav-active':'' ?>">
      <i data-lucide="shopping-cart" class="w-4 h-4"></i> POS — New Order
    </a>
    <a href="orders.php" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-mocha text-[13.5px] hover:bg-latte hover:text-espresso transition-all <?= $currentPage==='orders'?'nav-active':'' ?>">
      <i data-lucide="receipt" class="w-4 h-4"></i> Order History
    </a>

    <p class="text-[10px] font-semibold uppercase tracking-widest text-olive px-3 pt-4 pb-2">Catalog</p>
    <a href="menu.php" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-mocha text-[13.5px] hover:bg-latte hover:text-espresso transition-all <?= $currentPage==='menu'?'nav-active':'' ?>">
      <i data-lucide="book-open" class="w-4 h-4"></i> Menu Management
    </a>
    <a href="inventory.php" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-mocha text-[13.5px] hover:bg-latte hover:text-espresso transition-all <?= $currentPage==='inventory'?'nav-active':'' ?>">
      <i data-lucide="package" class="w-4 h-4"></i> Inventory
    </a>
  </nav>

  <!-- User Footer -->
  <div class="px-3 py-4 border-t border-border space-y-2">
    <div class="flex items-center gap-3 bg-latte px-3 py-2.5 rounded-xl">
      <div class="w-9 h-9 rounded-full flex items-center justify-center text-white text-[13px] font-semibold flex-shrink-0"
           style="background:linear-gradient(135deg,#C68B59,#6B4F3A)">
        <?= strtoupper(mb_substr($user['name'], 0, 1)) ?>
      </div>
      <div class="min-w-0">
        <p class="text-[13px] font-semibold text-[#2B2B2B] truncate"><?= htmlspecialchars($user['name']) ?></p>
        <span class="text-[11px] text-mocha capitalize"><?= htmlspecialchars($user['role']) ?></span>
      </div>
    </div>
    <a href="logout.php" class="flex items-center justify-center gap-2 w-full py-2.5 rounded-xl border border-border text-[13px] text-mocha hover:bg-red-50 hover:border-red-200 hover:text-red-700 transition-all">
      <i data-lucide="log-out" class="w-3.5 h-3.5"></i> Sign Out
    </a>
  </div>
</aside>

<!-- MAIN -->
<div class="ml-64 flex-1 flex flex-col min-h-screen">

  <!-- Topbar -->
  <header class="sticky top-0 z-40 bg-cream/90 backdrop-blur border-b border-border px-8 py-3.5 flex items-center justify-between">
    <h2 class="font-playfair text-xl font-bold text-espresso"><?= htmlspecialchars($pageTitle ?? '') ?></h2>
    <span class="text-[13px] text-mocha"><?= date('l, d M Y') ?></span>
  </header>

  <!-- Page Content -->
  <main class="flex-1 p-8">

<!-- Toast Container -->
<div id="toast-container" class="fixed bottom-7 right-7 z-[9999] flex flex-col gap-2.5"></div>
<script>
function showToast(msg, type='success') {
  const colors = { success:'#15803D', error:'#B91C1C', info:'#6B4F3A' };
  const t = document.createElement('div');
  t.className = 'toast-in text-white text-[13.5px] px-5 py-3 rounded-xl shadow-hover max-w-xs';
  t.style.background = colors[type] || colors.info;
  t.textContent = msg;
  document.getElementById('toast-container').appendChild(t);
  setTimeout(() => t.remove(), 3200);
}
</script>
