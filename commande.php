<?php

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);
if (!$data) $data = $_POST;

$client = $data['client'] ?? null;
$cart = $data['cart'] ?? null;
if (!$client || !is_array($cart)) {
    http_response_code(400);
    echo json_encode(['success'=>false, 'error'=>'Données invalides']);
    exit;
}

$pdo = include __DIR__ . '/db.php';
try {
    $pdo->beginTransaction();
    $total = 0;
    foreach ($cart as &$it) {
        $price = isset($it['price']) ? floatval($it['price']) : 0.0;
        $qty = isset($it['quantity']) ? intval($it['quantity']) : 1;
        $it['price'] = $price;
        $it['quantity'] = $qty;
        $it['subtotal'] = $price * $qty;
        $total += $it['subtotal'];
    }

    $orderUid = bin2hex(random_bytes(8));
    $stmt = $pdo->prepare('INSERT INTO orders (order_uid, client_name, client_phone, client_address, total, created_at) VALUES (:uid, :name, :phone, :address, :total, NOW())');
    $stmt->execute([
        ':uid'=>$orderUid,
        ':name'=>substr($client['name'] ?? '', 0, 255),
        ':phone'=>substr($client['phone'] ?? '', 0, 50),
        ':address'=>$client['address'] ?? '',
        ':total'=>$total
    ]);
    $orderId = $pdo->lastInsertId();

    $itemStmt = $pdo->prepare('INSERT INTO commande (order_id, product_name, product_price, quantity, subtotal, image) VALUES (:order_id, :name, :price, :qty, :subtotal, :image)');
    foreach ($cart as $it) {
        $itemStmt->execute([
            ':order_id'=>$orderId,
            ':name'=>substr($it['name'] ?? '', 0, 255),
            ':price'=>$it['price'] ?? 0,
            ':qty'=>$it['quantity'] ?? 1,
            ':subtotal'=>$it['subtotal'] ?? 0,
            ':image'=>$it['image'] ?? null
        ]);
    }

    $pdo->commit();
    echo json_encode(['success'=>true, 'orderId'=>$orderUid, 'total'=>$total]);
    exit;
} catch (Exception $e) {
    if ($pdo && $pdo->inTransaction()) $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['success'=>false, 'error'=>$e->getMessage()]);
    exit;
}
