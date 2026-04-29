<?php
session_start();
include("connect_db.php");

if (!isset($_SESSION['client_id'])) {
    header("Location: login.php");
    exit();
}

// ============================
// НАСТРОЙКИ ЮKASSA
// ============================
define('YUKASSA_SHOP_ID',  '1343476');   // замените на свой
define('YUKASSA_SECRET',   'ВАШ_SECRET_KEY'); // замените на свой
define('RETURN_URL', 'http://d98281rq.beget.tech/php/payment_return.php');
// ============================

$order_id = (int)($_GET['order'] ?? 0);
$method   = $_GET['method'] ?? 'card';

// Проверяем что заказ принадлежит клиенту
$stmt = $conn->prepare("
    SELECT o.*, p.payment_method, p.payment_status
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

// Если уже оплачен — сразу на success
if ($order['payment_status'] === 'paid') {
    header("Location: success.php?order=" . $order_id);
    exit();
}

// Если оплата наличными — просто редирект на success
if ($method === 'cash') {
    header("Location: success.php?order=" . $order_id);
    exit();
}

$total = number_format($order['total_price'], 2, '.', '');

// Создаём платёж в ЮKassa
function createYooKassaPayment($amount, $order_id, $method) {
    $idempotence_key = uniqid('order_' . $order_id . '_', true);

    // Способ оплаты
    $payment_method_data = match($method) {
        'sbp'  => ['type' => 'sbp'],
        'card' => ['type' => 'bank_card'],
        default => ['type' => 'bank_card'],
    };

    $payload = [
        'amount' => [
            'value'    => $amount,
            'currency' => 'RUB',
        ],
        'confirmation' => [
            'type'       => 'redirect',
            'return_url' => RETURN_URL . '?order=' . $order_id,
        ],
        'payment_method_data' => $payment_method_data,
        'description' => 'Оплата заказа №' . $order_id . ' в GEEK Figure',
        'capture'     => true,
        'metadata'    => [
            'order_id' => $order_id,
        ],
    ];

    $ch = curl_init('https://api.yookassa.ru/v3/payments');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => json_encode($payload),
        CURLOPT_USERPWD        => YUKASSA_SHOP_ID . ':' . YUKASSA_SECRET,
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            'Idempotence-Key: ' . $idempotence_key,
        ],
    ]);

    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($http_code !== 200) return null;
    return json_decode($response, true);
}

$payment = createYooKassaPayment($total, $order_id, $method);

if ($payment && isset($payment['confirmation']['confirmation_url'])) {
    // Сохраняем yookassa_payment_id в БД
    $yookassa_id = $payment['id'];
    $stmt = $conn->prepare("UPDATE payments SET yookassa_payment_id = ? WHERE order_id = ?");
    $stmt->bind_param("si", $yookassa_id, $order_id);
    $stmt->execute();

    // Редиректим на страницу оплаты ЮKassa
    header("Location: " . $payment['confirmation']['confirmation_url']);
    exit();
} else {
    // Если API недоступен (тест без ключей) — показываем заглушку
    $show_fallback = true;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Оплата заказа #<?= $order_id ?></title>
<link rel="stylesheet" href="../css/style.css">
<style>
.payment-page { min-height: 80vh; display: flex; align-items: center; justify-content: center; padding: 40px 16px; }
.payment-box { background: #fff; border-radius: 18px; box-shadow: 0 4px 32px rgba(0,0,0,0.10); padding: 40px 36px; width: 100%; max-width: 440px; text-align: center; }
.payment-box h2 { font-size: 20px; font-weight: 700; margin: 0 0 12px; }
.payment-box p { color: #777; font-size: 14px; margin: 0 0 24px; line-height: 1.6; }
.payment-amount { font-size: 32px; font-weight: 800; margin: 0 0 28px; }
.btn-retry { display: inline-block; padding: 14px 32px; background: #111; color: #fff; border-radius: 10px; font-size: 15px; font-weight: 600; text-decoration: none; transition: 0.2s; }
.btn-retry:hover { background: #333; }
.error-icon { font-size: 52px; margin-bottom: 16px; }
.order-info { background: #f7f7f7; border-radius: 8px; padding: 10px 14px; font-size: 13px; color: #555; margin-bottom: 20px; display: flex; justify-content: space-between; }
</style>
</head>
<body>

<?php include("header.php"); ?>

<section class="payment-page">
<div class="payment-box">
    <?php if (isset($show_fallback)): ?>
    <div class="error-icon">⚠️</div>
    <h2>Не удалось подключиться к платёжной системе</h2>
    <div class="order-info">
        <span>Заказ №<?= $order_id ?></span>
        <span><?= number_format($order['total_price'], 0, '', ' ') ?> ₽</span>
    </div>
    <p>Проверьте настройки SHOP_ID и SECRET_KEY в файле payment.php, или попробуйте позже.</p>
    <a href="checkout.php" class="btn-retry">← Вернуться к оформлению</a>
    <?php endif; ?>
</div>
</section>

<?php include("footer.php"); ?>
</body>
</html>