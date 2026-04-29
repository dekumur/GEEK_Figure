<?php
session_start();
include("connect_db.php");
if(!isset($_SESSION['client_id'])){
    header("Location: login.php");
    exit();
}
if(!isset($_GET['order'])){
    die("Заказ не найден");
}
$order_id = (int)$_GET['order'];
$user_id = $_SESSION['client_id'];

/* Получаем заказ */
$stmt = $conn->prepare("
    SELECT id, total_price, status, created_at
    FROM orders
    WHERE id=? AND client_id=?
");
$stmt->bind_param("ii", $order_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();
if($result->num_rows == 0){
    die("Заказ не найден или доступ запрещён");
}
$order = $result->fetch_assoc();

/* Получаем обычные товары заказа */
$items = [];
$stmt = $conn->prepare("
    SELECT p.name, p.brand, oi.price, oi.quantity, 0 as is_preorder, NULL as expected_release
    FROM order_items oi
    JOIN products p ON oi.product_id = p.id
    WHERE oi.order_id = ?
");
$stmt->bind_param("i", $order_id);
$stmt->execute();
$res = $stmt->get_result();
while($row = $res->fetch_assoc()){
    $items[] = $row;
}

/* Получаем предзаказы */
$stmt = $conn->prepare("
    SELECT p.name, p.brand, p.price, 1 as quantity, 1 as is_preorder, pr.expected_release
    FROM preorders pr
    JOIN products p ON pr.product_id = p.id
    WHERE pr.order_id = ?
");
$stmt->bind_param("i", $order_id);
$stmt->execute();
$res = $stmt->get_result();
while($row = $res->fetch_assoc()){
    $items[] = $row;
}

$status_labels = [
    'pending' => 'Ожидает обработки',
    'paid'    => 'Оплачен',
    'failed'  => 'Неуспешно',
];
$status = $status_labels[$order['status']] ?? $order['status'];
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Интернет-магазин коллекционных фигурок по аниме, играм и популярным франшизам. Новинки, предзаказы и быстрая доставка.">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@splidejs/splide@4/dist/css/splide.min.css">
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/success.css">
    <link rel="shortcut icon" href="../favicon/diamond_16x16.ico" type="image/x-icon">
    <title>Заказ оформлен</title>
</head>
<body>

<?php include("header.php"); ?>

<div class="receipt-wrapper">

    <div class="receipt-header">
        <div class="success">✅ Заказ успешно оформлен</div>
        <h1>Электронный чек</h1>
        <div class="receipt-order">Заказ №<?= $order['id'] ?></div>
    </div>

    <table class="receipt-table">
        <thead>
            <tr>
                <th>Товар</th>
                <th>Кол-во</th>
                <th>Цена</th>
                <th>Сумма</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($items as $item): ?>
            <tr>
                <td>
                    <div class="receipt-product">
                        <?= htmlspecialchars($item['name']) ?>
                        <?php if($item['is_preorder']): ?>
                            <span style="font-size:11px; background:#eee; color:#555; border-radius:4px; padding:2px 6px; margin-left:6px">Предзаказ</span>
                        <?php endif; ?>
                    </div>
                    <div class="receipt-brand"><?= htmlspecialchars($item['brand']) ?></div>
                    <?php if(!empty($item['expected_release'])): ?>
                        <div style="font-size:12px; color:#777">
                            Ожидаемый выход: <?= date("d.m.Y", strtotime($item['expected_release'])) ?>
                        </div>
                    <?php endif; ?>
                </td>
                <td><?= $item['quantity'] ?></td>
                <td><?= number_format($item['price'], 0, '', ' ') ?> ₽</td>
                <td><?= number_format($item['price'] * $item['quantity'], 0, '', ' ') ?> ₽</td>
            </tr>
            <?php endforeach; ?>

            <?php if(empty($items)): ?>
                <tr>
                    <td colspan="4" style="text-align:center; color:#aaa">Нет товаров</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>

    <div class="receipt-total">
        <span>Итого</span>
        <span><?= number_format($order['total_price'], 0, '', ' ') ?> ₽</span>
    </div>

    <div class="receipt-info">
        <p><strong>Статус заказа:</strong> <?= $status ?></p>
        <p><strong>Дата оформления:</strong> <?= date("d.m.Y H:i", strtotime($order['created_at'])) ?></p>
    </div>

    <div class="receipt-footer">
        <p>Спасибо за покупку!</p>
        <a href="../index.php" class="btn-home">Вернуться на главную</a>
    </div>

</div>

<?php include("footer.php"); ?>

</body>
</html>