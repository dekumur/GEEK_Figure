<?php
session_start();
include("connect_db.php");

if (!isset($_SESSION['client_id'])) {
    header("Location: login.php");
    exit();
}

$client_id = $_SESSION['client_id'];
$order_id  = intval($_GET['id']);

// Сразу после этих строк:
if(isset($_POST['cancel_order'])){
    $cancel_id = (int)$_POST['order_id'];
    $stmt = $conn->prepare("SELECT status FROM orders WHERE id=? AND client_id=?");
    $stmt->bind_param("ii", $cancel_id, $client_id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    if($row && in_array($row['status'], ['pending', 'paid'])){
        $stmt2 = $conn->prepare("UPDATE orders SET status='cancelled' WHERE id=?");
        $stmt2->bind_param("i", $cancel_id);
        $stmt2->execute();
    }
    header("Location: order.php?id=" . $cancel_id);
    exit();
}

// Отмена заказа
if(isset($_POST['cancel_order'])){
    $cancel_id = (int)$_POST['order_id'];
    $stmt = $conn->prepare("SELECT status FROM orders WHERE id=? AND client_id=?");
    $stmt->bind_param("ii", $cancel_id, $client_id);
    $stmt->execute();
    $cancel_order = $stmt->get_result()->fetch_assoc();

    if($cancel_order && in_array($cancel_order['status'], ['pending', 'paid'])){
        $conn->prepare("UPDATE orders SET status='cancelled' WHERE id=?")->bind_param("i", $cancel_id);
        $stmt2 = $conn->prepare("UPDATE orders SET status='cancelled' WHERE id=?");
        $stmt2->bind_param("i", $cancel_id);
        $stmt2->execute();
    }
    header("Location: order.php?id=" . $cancel_id);
    exit();
}

$stmt = $conn->prepare("SELECT * FROM orders WHERE id=? AND client_id=?");
$stmt->bind_param("ii", $order_id, $client_id);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();
if (!$order) { echo "Заказ не найден"; exit(); }

$stmt = $conn->prepare("SELECT * FROM delivery WHERE order_id=?");
$stmt->bind_param("i", $order_id);
$stmt->execute();
$delivery = $stmt->get_result()->fetch_assoc();

$stmt = $conn->prepare("SELECT * FROM payments WHERE order_id=?");
$stmt->bind_param("i", $order_id);
$stmt->execute();
$payment = $stmt->get_result()->fetch_assoc();

$stmt = $conn->prepare("
    SELECT oi.*, p.name, pi.image_url
    FROM order_items oi
    JOIN products p ON p.id = oi.product_id
    LEFT JOIN product_images pi ON pi.product_id = p.id AND pi.is_main = 1
    WHERE oi.order_id = ?
");
$stmt->bind_param("i", $order_id);
$stmt->execute();
$items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$stmt = $conn->prepare("
    SELECT pr.*, p.name, pi.image_url
    FROM preorders pr
    JOIN products p ON p.id = pr.product_id
    LEFT JOIN product_images pi ON pi.product_id = p.id AND pi.is_main = 1
    WHERE pr.order_id = ?
");
$stmt->bind_param("i", $order_id);
$stmt->execute();
$preorders = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$stmt = $conn->prepare("SELECT product_id FROM reviews WHERE user_id=? AND order_id=?");
$stmt->bind_param("ii", $client_id, $order_id);
$stmt->execute();
$reviewed = array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC), 'product_id');

// Проверяем существующий возврат
$stmt = $conn->prepare("SELECT * FROM returns WHERE order_id=?");
$stmt->bind_param("i", $order_id);
$stmt->execute();
$existing_return = $stmt->get_result()->fetch_assoc();

// Можно ли подать возврат: только completed или paid, и возврата ещё нет
$can_return = $order['status'] === 'completed' && !$existing_return;

$delivery_steps = [
    'sdek' => [
        ['label' => 'Заказ принят',       'icon' => '📋', 'statuses' => ['pending','paid','processing','shipped','completed','cancelled']],
        ['label' => 'Передан в СДЭК',     'icon' => '📦', 'statuses' => ['processing','shipped','completed']],
        ['label' => 'В пути',             'icon' => '🚛', 'statuses' => ['shipped','completed']],
        ['label' => 'Готов к выдаче',     'icon' => '🏪', 'statuses' => ['completed']],
        ['label' => 'Получен',            'icon' => '✅', 'statuses' => ['completed']],
    ],
    'post' => [
        ['label' => 'Заказ принят',       'icon' => '📋', 'statuses' => ['pending','paid','processing','shipped','completed','cancelled']],
        ['label' => 'Отправлен почтой',   'icon' => '✉️', 'statuses' => ['processing','shipped','completed']],
        ['label' => 'В пути',             'icon' => '🚚', 'statuses' => ['shipped','completed']],
        ['label' => 'Прибыл в отделение', 'icon' => '🏤', 'statuses' => ['completed']],
        ['label' => 'Получен',            'icon' => '✅', 'statuses' => ['completed']],
    ],
    'courier' => [
        ['label' => 'Заказ принят',       'icon' => '📋', 'statuses' => ['pending','paid','processing','shipped','completed','cancelled']],
        ['label' => 'Подготовка',         'icon' => '🛒', 'statuses' => ['processing','shipped','completed']],
        ['label' => 'Курьер в пути',      'icon' => '🛵', 'statuses' => ['shipped','completed']],
        ['label' => 'Доставлен',          'icon' => '✅', 'statuses' => ['completed']],
    ],
    'pickup' => [
        ['label' => 'Заказ принят',       'icon' => '📋', 'statuses' => ['pending','paid','processing','shipped','completed','cancelled']],
        ['label' => 'Собирается',         'icon' => '🛒', 'statuses' => ['processing','shipped','completed']],
        ['label' => 'Готов к выдаче',     'icon' => '🏪', 'statuses' => ['shipped','completed']],
        ['label' => 'Получен',            'icon' => '✅', 'statuses' => ['completed']],
    ],
];

$method_key = $delivery['delivery_method'] ?? 'courier';
$steps      = $delivery_steps[$method_key] ?? $delivery_steps['courier'];

$delivery_labels = ['sdek' => 'СДЭК', 'post' => 'Почта России', 'courier' => 'Курьер', 'pickup' => 'Самовывоз'];
$payment_labels  = ['card' => 'Банковская карта', 'sbp' => 'СБП', 'cash' => 'Наличными при получении'];
$status_labels   = [
    'pending'    => ['text' => 'Ожидает оплаты', 'color' => '#e6900a'],
    'paid'       => ['text' => 'Оплачен',         'color' => '#1a7a4a'],
    'processing' => ['text' => 'Обрабатывается',  'color' => '#1565c0'],
    'shipped'    => ['text' => 'Отправлен',        'color' => '#6a1b9a'],
    'completed'  => ['text' => 'Доставлен',        'color' => '#2e7d32'],
    'cancelled'  => ['text' => 'Отменён',          'color' => '#c62828'],
];
$return_status_labels = [
    'pending'  => ['text' => 'Ожидает рассмотрения', 'color' => '#e6900a'],
    'approved' => ['text' => 'Одобрен',               'color' => '#2e7d32'],
    'rejected' => ['text' => 'Отклонён',              'color' => '#c62828'],
];
$st = $status_labels[$order['status']] ?? ['text' => $order['status'], 'color' => '#555'];

$active_steps   = array_filter($steps, fn($s) => in_array($order['status'], $s['statuses']));
$progress_count = count($active_steps);
$total_steps    = count($steps);
$progress_pct   = $total_steps > 1 ? round(($progress_count - 1) / ($total_steps - 1) * 100) : 0;
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Заказ #<?= $order_id ?></title>
<link rel="stylesheet" href="../css/style.css">
<link type="image/x-icon" href="../favicon/diamond_16x16.ico" rel="shortcut icon">
<link type="Image/x-icon" href="../favicon/diamond_16x16.ico" rel="icon">
<style>
.order-page { padding: 40px 0 60px; }
.order-page h1 { font-size: 24px; font-weight: 700; margin: 0 0 6px; }
.order-meta { display: flex; align-items: center; gap: 16px; margin-bottom: 28px; flex-wrap: wrap; }
.order-date { color: #888; font-size: 14px; }
.status-badge { padding: 5px 14px; border-radius: 20px; font-size: 13px; font-weight: 600; color: #fff; }

.tracking-card { background: #fff; border: 1px solid #eee; border-radius: 14px; padding: 28px; margin-bottom: 24px; }
.tracking-card h3 { font-size: 15px; font-weight: 700; margin: 0 0 24px; }
.tracking-steps { display: flex; align-items: flex-start; position: relative; }
.tracking-bar { position: absolute; top: 22px; left: 0; right: 0; height: 4px; background: #eee; z-index: 0; }
.tracking-bar-fill { height: 100%; background: #111; transition: width 0.6s ease; border-radius: 2px; }
.step-list { display: flex; justify-content: space-between; width: 100%; position: relative; z-index: 1; }
.step-item { display: flex; flex-direction: column; align-items: center; flex: 1; }
.step-icon { width: 44px; height: 44px; border-radius: 50%; background: #eee; display: flex; align-items: center; justify-content: center; font-size: 18px; border: 3px solid #eee; margin-bottom: 8px; transition: all 0.3s; }
.step-item.done .step-icon { background: #111; border-color: #111; }
.step-label { font-size: 11px; color: #aaa; text-align: center; max-width: 70px; line-height: 1.3; }
.step-item.done .step-label { color: #111; font-weight: 600; }

.cancelled-banner { background: #fff0f0; border: 1px solid #f5c6c6; border-radius: 10px; padding: 16px 20px; color: #c62828; font-weight: 600; margin-bottom: 24px; }

.order-grid { display: grid; grid-template-columns: 1fr 320px; gap: 24px; align-items: start; }
.order-section { background: #fff; border: 1px solid #eee; border-radius: 14px; padding: 24px; }
.order-section h3 { font-size: 15px; font-weight: 700; margin: 0 0 18px; padding-bottom: 12px; border-bottom: 1px solid #f0f0f0; }

.order-item { display: flex; gap: 14px; padding: 14px 0; border-bottom: 1px solid #f5f5f5; }
.order-item:last-child { border-bottom: none; }
.order-item img { width: 70px; height: 70px; object-fit: cover; border-radius: 8px; flex-shrink: 0; background: #f5f5f5; }
.item-name { font-size: 14px; font-weight: 600; margin: 0 0 4px; }
.item-sub { font-size: 13px; color: #888; margin: 0 0 2px; }
.item-price { font-size: 14px; font-weight: 700; }
.btn-review { display: inline-block; margin-top: 8px; padding: 5px 12px; background: #111; color: #fff; border-radius: 6px; font-size: 12px; text-decoration: none; }
.review-done { font-size: 12px; color: #2e7d32; margin-top: 8px; display: block; }

.info-row { display: flex; justify-content: space-between; font-size: 14px; padding: 8px 0; border-bottom: 1px solid #f5f5f5; }
.info-row:last-child { border-bottom: none; }
.info-row .label { color: #888; }
.tracking-number { font-family: monospace; background: #f5f5f5; padding: 4px 8px; border-radius: 5px; font-size: 13px; }
.order-total-row { display: flex; justify-content: space-between; font-size: 16px; font-weight: 700; padding-top: 14px; margin-top: 8px; border-top: 2px solid #111; }

/* Возврат */
.return-section { margin-top: 20px; }
.return-existing { background: #f9f9f9; border: 1px solid #eee; border-radius: 14px; padding: 20px 24px; }
.return-existing h3 { font-size: 15px; font-weight: 700; margin: 0 0 14px; padding-bottom: 12px; border-bottom: 1px solid #f0f0f0; }
.return-status-badge { display: inline-block; padding: 4px 12px; border-radius: 20px; font-size: 13px; font-weight: 600; color: #fff; }
.return-reason-text { font-size: 14px; color: #555; margin-top: 10px; line-height: 1.6; background: #f5f5f5; border-radius: 8px; padding: 12px 14px; }
.return-note { margin-top: 12px; padding: 10px 14px; border-radius: 8px; font-size: 13px; }
.return-note.approved { background: #f0fff4; color: #2e7d32; }
.return-note.rejected { background: #fff0f0; color: #c62828; }

.btn-return-toggle { width: 100%; padding: 12px; background: #fff; color: #c62828; border: 1.5px solid #c62828; border-radius: 8px; font-size: 14px; font-weight: 600; cursor: pointer; margin-top: 14px; transition: all 0.2s; }
.btn-return-toggle:hover { background: #c62828; color: #fff; }

.return-form-box { display: none; margin-top: 14px; background: #fff8f8; border: 1.5px solid #f5c6c6; border-radius: 10px; padding: 20px; }
.return-form-box.open { display: block; }
.return-form-box label { font-size: 13px; font-weight: 600; display: block; margin-bottom: 8px; color: #333; }
.return-form-box textarea { width: 100%; padding: 10px 12px; border: 1px solid #ddd; border-radius: 8px; font-size: 14px; resize: vertical; min-height: 100px; outline: none; font-family: inherit; box-sizing: border-box; }
.return-form-box textarea:focus { border-color: #c62828; }
.return-form-hint { font-size: 12px; color: #999; margin: 6px 0 14px; }
.btn-return-submit { width: 100%; padding: 12px; background: #c62828; color: #fff; border: none; border-radius: 8px; font-size: 14px; font-weight: 600; cursor: pointer; transition: background 0.2s; }
.btn-return-submit:hover { background: #a31f1f; }
.btn-return-cancel { display: block; text-align: center; margin-top: 10px; font-size: 13px; color: #888; cursor: pointer; }
.btn-return-cancel:hover { color: #333; }

@media(max-width:768px) {
    .order-grid { grid-template-columns: 1fr; }
    .step-label { font-size: 10px; max-width: 56px; }
    .step-icon { width: 36px; height: 36px; font-size: 14px; }
}
</style>
</head>
<body>

<?php include("header.php"); ?>

<section class="order-page">
<div class="container">

    <div style="margin-bottom:16px">
        <a href="../account.php" style="color:#888;font-size:14px;text-decoration:none">← Мои заказы</a>
    </div>

    <h1>Заказ №<?= $order_id ?></h1>
        <div class="order-meta">
            <span class="order-date">от <?= date("d.m.Y", strtotime($order['created_at'])) ?></span>
            <span class="status-badge" style="background:<?= $st['color'] ?>"><?= $st['text'] ?></span>
        </div>

    <?php if ($order['status'] === 'cancelled'): ?>
    <div class="cancelled-banner">❌ Этот заказ был отменён</div>
    <?php else: ?>

    <div class="tracking-card">
        <h3>
            <?= $delivery_labels[$method_key] ?? 'Доставка' ?>
            <?php if (!empty($delivery['tracking_number'])): ?>
                · <span class="tracking-number"><?= htmlspecialchars($delivery['tracking_number']) ?></span>
            <?php endif; ?>
        </h3>
        <div class="tracking-steps">
            <div class="tracking-bar">
                <div class="tracking-bar-fill" style="width:<?= $progress_pct ?>%"></div>
            </div>
            <div class="step-list">
                <?php foreach ($steps as $step):
                    $done = in_array($order['status'], $step['statuses']);
                ?>
                <div class="step-item <?= $done ? 'done' : '' ?>">
                    <div class="step-icon"><?= $done ? $step['icon'] : '' ?></div>
                    <span class="step-label"><?= $step['label'] ?></span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <?php endif; ?>

    <div class="order-grid">

        <div>
            <?php if (!empty($items)): ?>
            <div class="order-section" style="margin-bottom:20px">
                <h3>Товары</h3>
                <?php foreach ($items as $item):
                    $img = !empty($item['image_url']) ? '../admin/' . $item['image_url'] : '../img/no-image.png';
                ?>
                <div class="order-item">
                    <img src="../admin/<?= htmlspecialchars($img) ?>" alt="<?= htmlspecialchars($item['name']) ?>">
                    <div>
                        <p class="item-name"><?= htmlspecialchars($item['name']) ?></p>
                        <p class="item-sub">Количество: <?= $item['quantity'] ?></p>
                        <p class="item-price"><?= number_format($item['price'], 0, '', ' ') ?> ₽</p>
                        <?php if ($order['status'] === 'completed'): ?>
                            <?php if (!in_array($item['product_id'], $reviewed)): ?>
                                <a class="btn-review" href="leave_review.php?product_id=<?= $item['product_id'] ?>&order_id=<?= $order_id ?>">Оставить отзыв</a>
                            <?php else: ?>
                                <span class="review-done">✓ Отзыв оставлен</span>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <?php if (!empty($preorders)): ?>
            <div class="order-section" style="margin-bottom:20px">
                <h3>Предзаказы</h3>
                <?php foreach ($preorders as $pre):
                    $img = !empty($pre['image_url']) ? '../admin/' . $pre['image_url'] : '../img/no-image.png';
                ?>
                <div class="order-item">
                    <img src="<?= htmlspecialchars($img) ?>" alt="<?= htmlspecialchars($pre['name']) ?>">
                    <div>
                        <p class="item-name"><?= htmlspecialchars($pre['name']) ?></p>
                        <p class="item-sub">Предзаказ от <?= date("d.m.Y", strtotime($pre['preorder_date'])) ?></p>
                        <?php if ($pre['expected_release']): ?>
                        <p class="item-sub">Ожидаемый выход: <strong><?= date("d.m.Y", strtotime($pre['expected_release'])) ?></strong></p>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <!-- ВОЗВРАТ -->
            <div class="return-section">

                <?php if ($existing_return):
                    $rs = $return_status_labels[$existing_return['status']] ?? ['text' => $existing_return['status'], 'color' => '#888'];
                ?>
                <div class="return-existing">
                    <h3>🔄 Заявка на возврат</h3>
                    <div class="info-row">
                        <span class="label">Статус</span>
                        <span class="return-status-badge" style="background:<?= $rs['color'] ?>"><?= $rs['text'] ?></span>
                    </div>
                    <div class="info-row">
                        <span class="label">Дата подачи</span>
                        <span><?= date("d.m.Y", strtotime($existing_return['created_at'])) ?></span>
                    </div>
                    <?php if ($existing_return['reason']): ?>
                        <div class="return-reason-text"><?= nl2br(htmlspecialchars($existing_return['reason'])) ?></div>
                    <?php endif; ?>
                    <?php if ($existing_return['status'] === 'approved'): ?>
                        <div class="return-note approved">✓ Возврат одобрен. С вами свяжутся для уточнения деталей.</div>
                    <?php elseif ($existing_return['status'] === 'rejected'): ?>
                        <div class="return-note rejected">✗ Возврат отклонён. Свяжитесь с поддержкой для уточнения причин.</div>
                    <?php endif; ?>
                </div>

                <?php elseif ($can_return): ?>
                <div>
                    <button class="btn-return-toggle" onclick="toggleReturnForm()">🔄 Оформить возврат</button>
                    <div class="return-form-box" id="returnFormBox">
                        <form action="submit_return.php" method="POST">
                            <input type="hidden" name="order_id" value="<?= $order_id ?>">
                            <label>Причина возврата *</label>
                            <textarea name="reason" placeholder="Опишите причину возврата: брак, не соответствует описанию, передумали..." required></textarea>
                            <p class="return-form-hint">Заявка рассматривается в течение 3–5 рабочих дней</p>
                            <button type="submit" class="btn-return-submit">Отправить заявку</button>
                        </form>
                        <span class="btn-return-cancel" onclick="toggleReturnForm()">Отмена</span>
                    </div>
                </div>
                <?php endif; ?>

            </div>
        </div>

        <!-- БОКОВАЯ КОЛОНКА -->
        <div>
            <?php if ($delivery): ?>
            <div class="order-section" style="margin-bottom:20px">
                <h3>Доставка</h3>
                <div class="info-row">
                    <span class="label">Способ</span>
                    <span><?= $delivery_labels[$delivery['delivery_method']] ?? $delivery['delivery_method'] ?></span>
                </div>
                <div class="info-row">
                    <span class="label">Адрес</span>
                    <span style="text-align:right;max-width:180px"><?= htmlspecialchars($delivery['address']) ?></span>
                </div>
                <?php if ($delivery['tracking_number']): ?>
                <div class="info-row">
                    <span class="label">Трек-номер</span>
                    <span class="tracking-number"><?= htmlspecialchars($delivery['tracking_number']) ?></span>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <div class="order-section">
                <h3>Оплата</h3>
                <?php if ($payment): ?>
                <div class="info-row">
                    <span class="label">Способ</span>
                    <span><?= $payment_labels[$payment['payment_method']] ?? $payment['payment_method'] ?></span>
                </div>
                <div class="info-row">
                    <span class="label">Статус</span>
                    <span style="color:<?php
                        if($payment['payment_status'] === 'paid') echo '#2e7d32';
                        elseif($order['status'] === 'cancelled') echo '#c62828';
                        else echo '#e6900a';
                    ?>;font-weight:600">
                        <?php
                        if($payment['payment_status'] === 'paid') echo '✓ Оплачено';
                        elseif($order['status'] === 'cancelled') echo '✗ Отменён';
                        else echo 'Ожидает оплаты';
                        ?>
                    </span>
                </div>
                <?php if ($payment['paid_at']): ?>
                <div class="info-row">
                    <span class="label">Дата оплаты</span>
                    <span><?= date("d.m.Y H:i", strtotime($payment['paid_at'])) ?></span>
                </div>
                <?php endif; ?>
                <?php endif; ?>
                <div class="order-total-row">
                    <span>Итого</span>
                    <span><?= number_format($order['total_price'], 0, '', ' ') ?> ₽</span>
                </div>
                <?php if ($order['status'] === 'pending' && $payment && $payment['payment_status'] === 'pending' && $payment['payment_method'] !== 'cash'): ?>
                <a href="payment.php?order=<?= $order_id ?>&method=<?= $payment['payment_method'] ?>"
                style="display:block;margin-top:14px;padding:12px;background:#111;color:#fff;border-radius:8px;text-align:center;text-decoration:none;font-weight:600">
                    Оплатить →
                </a>
                <?php endif; ?>

                <?php if(in_array($order['status'], ['pending', 'paid'])): ?>
                <form method="POST" onsubmit="return confirm('Вы уверены, что хотите отменить заказ?')">
                    <input type="hidden" name="order_id" value="<?= $order_id ?>">
                    <button type="submit" name="cancel_order"
                        style="display:block;width:100%;margin-top:10px;padding:12px;background:#fff;color:#c62828;border:1.5px solid #c62828;border-radius:8px;font-size:14px;font-weight:600;cursor:pointer;transition:0.2s"
                        onmouseover="this.style.background='#c62828';this.style.color='#fff'"
                        onmouseout="this.style.background='#fff';this.style.color='#c62828'">
                        Отменить заказ
                    </button>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </div>

</div>
</section>

<?php include("footer.php"); ?>

<script>
function toggleReturnForm() {
    document.getElementById('returnFormBox').classList.toggle('open');
}
</script>

</body>
</html>
