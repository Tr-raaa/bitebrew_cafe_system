<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
if (session_status()===PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['user_id'])) { echo json_encode(['success'=>false]); exit; }
$db = getDB();
$id = (int)($_GET['id'] ?? 0);
$o  = $db->query("SELECT o.*, u.name cashier FROM orders o LEFT JOIN users u ON o.user_id=u.id WHERE o.id=$id")->fetch_assoc();
if (!$o) { echo json_encode(['success'=>false]); exit; }
$items = $db->query("SELECT oi.*, mi.name FROM order_items oi JOIN menu_items mi ON oi.menu_item_id=mi.id WHERE oi.order_id=$id")->fetch_all(MYSQLI_ASSOC);
$o['items'] = $items;
$o['created_at'] = date('d M Y, H:i', strtotime($o['created_at']));
echo json_encode(['success'=>true,'order'=>$o]);
