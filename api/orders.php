<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['user_id'])) { echo json_encode(['success'=>false,'message'=>'Unauthorized']); exit; }

$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $body   = json_decode(file_get_contents('php://input'), true);
    $items  = $body['items']          ?? [];
    $method = $body['payment_method'] ?? 'Cash';
    $notes  = $body['notes']          ?? '';
    $userId = (int)$_SESSION['user_id'];

    if (empty($items)) { echo json_encode(['success'=>false,'message'=>'No items']); exit; }

    // Generate order code
    $last = $db->query("SELECT order_code FROM orders ORDER BY id DESC LIMIT 1")->fetch_assoc();
    $num  = $last ? (intval(substr($last['order_code'], 2)) + 1) : 1;
    $code = 'BB' . str_pad($num, 5, '0', STR_PAD_LEFT);

    // Calculate totals (5% tax)
    $subtotal = 0;
    foreach ($items as $item) { $subtotal += (int)$item['price'] * (int)$item['qty']; }
    $tax    = (int)round($subtotal * 0.05);
    $total  = $subtotal + $tax;
    $method = in_array($method, ['Cash','QRIS','Transfer']) ? $method : 'Cash';
    $notes  = substr(trim($notes), 0, 255);

    // Insert order
    $stmt = $db->prepare("INSERT INTO orders (order_code,user_id,subtotal,tax,total,payment_method,notes,status) VALUES (?,?,?,?,?,?,?,'completed')");
    $stmt->bind_param('siiiiss', $code, $userId, $subtotal, $tax, $total, $method, $notes);
    if (!$stmt->execute()) { echo json_encode(['success'=>false,'message'=>'DB error: '.$db->error]); exit; }
    $orderId = $db->insert_id;

    // Insert order items + deduct stock
    $stmtItem = $db->prepare("INSERT INTO order_items (order_id,menu_item_id,variant,quantity,unit_price,subtotal) VALUES (?,?,?,?,?,?)");
    $stmtStock = $db->prepare("UPDATE menu_items SET stock_qty = GREATEST(0, stock_qty - ?) WHERE id = ?");
    $stmtLog   = $db->prepare("INSERT INTO stock_log (menu_item_id, user_id, type, change_qty, note) VALUES (?, ?, 'sale', ?, ?)");

    foreach ($items as $item) {
        $variant  = in_array($item['variant'], ['hot','iced','regular']) ? $item['variant'] : 'regular';
        $itemId   = (int)$item['id'];
        $qty      = (int)$item['qty'];
        $price    = (int)$item['price'];
        $sub      = $price * $qty;
        $negQty   = -$qty;
        $logNote  = 'Sold via Order ' . $code;

        $stmtItem->bind_param('iisiii', $orderId, $itemId, $variant, $qty, $price, $sub);
        $stmtItem->execute();

        // Deduct stock
        $stmtStock->bind_param('ii', $qty, $itemId);
        $stmtStock->execute();

        // Log the stock deduction
        $stmtLog->bind_param('iiis', $itemId, $userId, $negQty, $logNote);
        $stmtLog->execute();
    }

    echo json_encode(['success'=>true, 'order_code'=>$code, 'total'=>$total]);
}
