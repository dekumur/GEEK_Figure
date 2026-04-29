<?php
session_start();
include("connect_db.php");

if (!isset($_SESSION['client_id'])) {
    header("Location: login.php");
    exit();
}

// ============================
define('YUKASSA_SHOP_ID',  '1343476');
define('YUKASSA_SECRET',   'ВАШ_SECRET_KEY');
// ============================

$order_id = (int)($_GET['order'] ?? 0);

if (!$order_id) {
    header("Location: ../index.php");
    exit();
}

// Проверяем что заказ принадлежит клиенту
$stmt = $conn->prepare("
    SELECT o.*, p.yookassa_payment_id, p.payment_status
    FROM orders o
    LEFT JOIN payments p ON p.order_id = o.id
    WHERE o.id = ? AND o.client_id = ?
");
$stmt->bind_param("ii", $order_id, $_SESSION['client_id']);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();

if (!$order) {
    header("Location: ../index.php");
    exit();
}

// Если уже обработан
if ($order['payment_status'] === 'paid') {
    header("Location: success.php?order=" . $order_id);
    exit();
}

// Проверяем статус платежа в ЮKassa
$payment_status = null;
if (!empty($order['yookassa_payment_id'])) {
    $ch = curl_init('https://api.yookassa.ru/v3/payments/' . $order['yookassa_payment_id']);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_USERPWD        => YUKASSA_SHOP_ID . ':' . YUKASSA_SECRET,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
    ]);
    $response  = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($http_code === 200) {
        $payment_data  = json_decode($response, true);
        $payment_status = $payment_data['status'] ?? null;
    }
}

// Обновляем статус в БД
if ($payment_status === 'succeeded') {
    $stmt = $conn->prepare("UPDATE payments SET payment_status='paid', paid_at=NOW() WHERE order_id=?");
    $stmt->bind_param("i", $order_id);
    $stmt->execute();

    $stmt = $conn->prepare("UPDATE orders SET status='paid' WHERE id=?");
    $stmt->bind_param("i", $order_id);
    $stmt->execute();

    header("Location: success.php?order=" . $order_id);
    exit();

} elseif ($payment_status === 'canceled') {
    // Платёж отменён
    header("Location: payment_failed.php?order=" . $order_id);
    exit();

} else {
    // Статус pending — ждём вебхук, показываем страницу ожидания
    header("Location: payment_pending.php?order=" . $order_id);
    exit();
}