<?php
// Этот файл принимает уведомления от ЮKassa
// Укажи его URL в личном кабинете ЮKassa:
// http://твой-сайт/GEEK_Figure/php/payment_webhook.php

include("connect_db.php");

// ============================
define('YUKASSA_SHOP_ID',  '1343476');
define('YUKASSA_SECRET',   'ВАШ_SECRET_KEY');
// ============================

// Читаем тело запроса
$body = file_get_contents('php://input');
$data = json_decode($body, true);

if (!$data || !isset($data['event'])) {
    http_response_code(400);
    exit();
}

$event   = $data['event'];
$payment = $data['object'] ?? null;

if (!$payment) {
    http_response_code(400);
    exit();
}

$yookassa_payment_id = $payment['id'];
$status              = $payment['status'];
$order_id            = (int)($payment['metadata']['order_id'] ?? 0);

if (!$order_id) {
    http_response_code(400);
    exit();
}

// Верифицируем — проверяем платёж напрямую через API
$ch = curl_init('https://api.yookassa.ru/v3/payments/' . $yookassa_payment_id);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_USERPWD        => YUKASSA_SHOP_ID . ':' . YUKASSA_SECRET,
    CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
]);
$response  = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($http_code !== 200) {
    http_response_code(500);
    exit();
}

$verified = json_decode($response, true);

// Обрабатываем только подтверждённые платежи
if ($verified['status'] === 'succeeded' && $event === 'payment.succeeded') {
    $stmt = $conn->prepare("UPDATE payments SET payment_status='paid', paid_at=NOW() WHERE order_id=?");
    $stmt->bind_param("i", $order_id);
    $stmt->execute();

    $stmt = $conn->prepare("UPDATE orders SET status='paid' WHERE id=?");
    $stmt->bind_param("i", $order_id);
    $stmt->execute();
}

if ($verified['status'] === 'canceled' && $event === 'payment.canceled') {
    $stmt = $conn->prepare("UPDATE payments SET payment_status='failed' WHERE order_id=?");
    $stmt->bind_param("i", $order_id);
    $stmt->execute();
}

http_response_code(200);
echo 'ok';