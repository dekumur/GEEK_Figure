<?php
session_start();
include("connect_db.php");

if (!isset($_SESSION['client_id'])) {
    header("Location: login.php");
    exit();
}

$user = $_SESSION['client_id'];

$stmt = $conn->prepare("
    SELECT ci.product_id, ci.quantity, p.name, p.price, p.is_preorder, p.release_date,
    (SELECT discount_percent FROM discounts
     WHERE product_id = p.id
     AND (start_date IS NULL OR start_date <= CURDATE())
     AND (end_date IS NULL OR end_date >= CURDATE())
     ORDER BY id DESC LIMIT 1) as discount_percent
    FROM cart_items ci
    JOIN cart c ON ci.cart_id = c.id
    JOIN products p ON ci.product_id = p.id
    WHERE c.client_id = ?
");
$stmt->bind_param("i", $user);
$stmt->execute();
$result = $stmt->get_result();

$cart_items = [];
$total = 0;
while ($row = $result->fetch_assoc()) {
    $row['display_price'] = $row['discount_percent'] > 0
        ? round($row['price'] * (1 - $row['discount_percent'] / 100))
        : $row['price'];
    $row['sum'] = $row['display_price'] * $row['quantity'];
    $cart_items[] = $row;
    if (!$row['is_preorder']) $total += $row['sum'];
}
if (empty($cart_items)) {
    header("Location: /cart.php");
    exit();
}

// Стоимость доставки
$delivery_prices = [
    'sdek'    => 300,
    'post'    => 150,
    'courier' => 500,
    'pickup'  => 0,
];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $first_name      = $_POST['first_name'];
    $last_name       = $_POST['last_name'];
    $email           = $_POST['email'];
    $phone           = $_POST['phone'];
    $city            = $_POST['city'];
    $address         = $_POST['address'];
    $payment_method  = $_POST['payment'];
    $delivery_method = $_POST['delivery_method'];
    $delivery_cost   = $delivery_prices[$delivery_method] ?? 0;
    $order_total     = $total + $delivery_cost;

    // Создаём заказ
    $stmt_order = $conn->prepare("INSERT INTO orders (client_id, total_price, status, created_at) VALUES (?, ?, 'pending', NOW())");
    $stmt_order->bind_param("id", $user, $order_total);
    $stmt_order->execute();
    $order_id = $conn->insert_id;

    // Товары и предзаказы
    $stmt_item = $conn->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?,?,?,?)");
    foreach ($cart_items as $item) {
        if ($item['is_preorder']) {
            $stmt_pre = $conn->prepare("INSERT INTO preorders (product_id, client_id, order_id, preorder_date, expected_release) VALUES (?, ?, ?, NOW(), ?)");
            $stmt_pre->bind_param("iiis", $item['product_id'], $user, $order_id, $item['release_date']);
            $stmt_pre->execute();
        } else {
            $stmt_item->bind_param("iiid", $order_id, $item['product_id'], $item['quantity'], $item['display_price']);
            $stmt_item->execute();
        }
    }

    // Доставка
    $full_address = $city . ', ' . $address;
    $stmt_del = $conn->prepare("INSERT INTO delivery (order_id, delivery_method, address, status) VALUES (?, ?, ?, 'processing')");
    $stmt_del->bind_param("iss", $order_id, $delivery_method, $full_address);
    $stmt_del->execute();

    // Оплата
    $stmt_pay = $conn->prepare("INSERT INTO payments (order_id, payment_method, payment_status) VALUES (?, ?, 'pending')");
    $stmt_pay->bind_param("is", $order_id, $payment_method);
    $stmt_pay->execute();

    // Очистить корзину
    $stmt_clear = $conn->prepare("DELETE ci FROM cart_items ci JOIN cart c ON ci.cart_id = c.id WHERE c.client_id = ?");
    $stmt_clear->bind_param("i", $user);
    $stmt_clear->execute();
    header("Location: payment.php?order=" . $order_id . "&method=" . urlencode($payment_method));
    exit();
}

// Данные клиента для автозаполнения
$client = $conn->prepare("SELECT * FROM clients WHERE id=?");
$client->bind_param("i", $user);
$client->execute();
$client = $client->get_result()->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Оформление заказа</title>
<link type="image/x-icon" href="../favicon/diamond_16x16.ico" rel="shortcut icon">
<link type="Image/x-icon" href="../favicon/diamond_16x16.ico" rel="icon">
<link rel="stylesheet" href="../css/style.css">
<style>
.checkout-page { padding: 40px 0 60px; }
.checkout-wrapper { display: grid; grid-template-columns: 1fr 380px; gap: 32px; align-items: start; }
.checkout-form h3 { font-size: 16px; font-weight: 600; margin: 24px 0 12px; padding-bottom: 8px; border-bottom: 1px solid #eee; }
.checkout-form h3:first-child { margin-top: 0; }
.form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 12px; }
.form-row input, .form-row select, .checkout-form textarea {
    width: 100%; padding: 11px 14px; border: 1px solid #ddd; border-radius: 8px;
    font-size: 14px; outline: none; transition: border 0.2s; box-sizing: border-box;
}
.form-row input:focus, .checkout-form textarea:focus { border-color: #111; }
.checkout-form textarea { width: 100%; padding: 11px 14px; border: 1px solid #ddd; border-radius: 8px; resize: vertical; min-height: 80px; font-size: 14px; box-sizing: border-box; }

/* Карточки доставки / оплаты */
.method-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 4px; }
.method-card { display: flex; flex-direction: column; gap: 4px; padding: 14px; border: 2px solid #e5e5e5; border-radius: 10px; cursor: pointer; transition: all 0.2s; }
.method-card:hover { border-color: #aaa; }
.method-card input[type=radio] { display: none; }
.method-card.selected { border-color: #111; background: #f9f9f9; }
.method-card .method-icon { font-size: 22px; }
.method-card .method-name { font-size: 14px; font-weight: 600; }
.method-card .method-desc { font-size: 12px; color: #777; }
.method-card .method-price { font-size: 13px; font-weight: 600; color: #111; margin-top: 4px; }

.btn-order {
    width: 100%; padding: 15px; background: #111; color: #fff;
    border: none; border-radius: 10px; font-size: 16px; font-weight: 600;
    cursor: pointer; margin-top: 24px; transition: background 0.2s;
}
.btn-order:hover { background: #333; }

/* Правая колонка */
.checkout-summary { background: #f9f9f9; border-radius: 14px; padding: 24px; position: sticky; top: 20px; }
.checkout-summary h3 { font-size: 16px; margin: 0 0 16px; }
.summary-row { display: flex; justify-content: space-between; font-size: 14px; padding: 6px 0; border-bottom: 1px solid #eee; }
.summary-row:last-of-type { border-bottom: none; }
.summary-item-name { max-width: 200px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.summary-delivery-row { display: flex; justify-content: space-between; font-size: 14px; padding: 8px 0; color: #555; border-bottom: 1px solid #eee; }
.summary-total { display: flex; justify-content: space-between; font-size: 17px; font-weight: 700; padding-top: 14px; margin-top: 4px; }
.preorder-badge { font-size: 11px; background: #eee; color: #555; border-radius: 4px; padding: 2px 6px; margin-left: 6px; }
@media(max-width:768px) {
    .checkout-wrapper { grid-template-columns: 1fr; }
    .method-grid { grid-template-columns: 1fr 1fr; }
}
</style>
</head>
<body>

<?php include("header.php"); ?>

<section class="checkout-page">
<div class="container">

<h1 class="page-title" style="margin-bottom:28px">Оформление заказа</h1>

<div class="checkout-wrapper">

<!-- ФОРМА -->
<form class="checkout-form" method="POST" id="checkoutForm">

    <h3>Контактные данные</h3>
    <div class="form-row">
        <input type="text" name="first_name" placeholder="Имя" required value="<?= htmlspecialchars($client['first_name'] ?? '') ?>">
        <input type="text" name="last_name" placeholder="Фамилия" required value="<?= htmlspecialchars($client['last_name'] ?? '') ?>">
    </div>
    <div class="form-row">
        <input type="email" name="email" placeholder="Email" required value="<?= htmlspecialchars($client['email'] ?? '') ?>">
        <input type="text" name="phone" placeholder="Телефон" required value="<?= htmlspecialchars($client['phone'] ?? '') ?>">
    </div>

    <h3>Адрес доставки</h3>
    <div class="form-row">
        <input type="text" name="city" placeholder="Город" required>
        <input type="text" name="address" placeholder="Улица, дом, квартира" required>
    </div>

    <h3>Способ доставки</h3>
    <div class="method-grid" id="deliveryGrid">

        <label class="method-card" onclick="selectMethod(this,'delivery')">
            <input type="radio" name="delivery_method" value="sdek" required>
            <span class="method-icon">📦</span>
            <span class="method-name">СДЭК</span>
            <span class="method-desc">3–5 рабочих дней</span>
            <span class="method-price">300 ₽</span>
        </label>

        <label class="method-card" onclick="selectMethod(this,'delivery')">
            <input type="radio" name="delivery_method" value="post">
            <span class="method-icon">✉️</span>
            <span class="method-name">Почта России</span>
            <span class="method-desc">7–14 рабочих дней</span>
            <span class="method-price">150 ₽</span>
        </label>

        <label class="method-card" onclick="selectMethod(this,'delivery')">
            <input type="radio" name="delivery_method" value="courier">
            <span class="method-icon">🚚</span>
            <span class="method-name">Курьер</span>
            <span class="method-desc">1–2 рабочих дня</span>
            <span class="method-price">500 ₽</span>
        </label>

        <label class="method-card" onclick="selectMethod(this,'delivery')">
            <input type="radio" name="delivery_method" value="pickup">
            <span class="method-icon">🏪</span>
            <span class="method-name">Самовывоз</span>
            <span class="method-desc">Сегодня–завтра</span>
            <span class="method-price">Бесплатно</span>
        </label>

    </div>

    <h3>Способ оплаты</h3>
    <div class="method-grid" id="paymentGrid">

        <label class="method-card" onclick="selectMethod(this,'payment')">
            <input type="radio" name="payment" value="card" required>
            <span class="method-icon">💳</span>
            <span class="method-name">Банковская карта</span>
            <span class="method-desc">Visa, Mastercard, МИР</span>
        </label>

        <label class="method-card" onclick="selectMethod(this,'payment')">
            <input type="radio" name="payment" value="sbp">
            <span class="method-icon">📲</span>
            <span class="method-name">СБП</span>
            <span class="method-desc">Оплата по QR-коду</span>
        </label>

    </div>

    <h3>Комментарий к заказу</h3>
    <textarea name="comment" placeholder="Ваши пожелания, уточнения..."></textarea>

    <button type="submit" class="btn-order">Перейти к оплате →</button>

</form>

<!-- СВОДКА -->
<div class="checkout-summary">
    <h3>Ваш заказ</h3>

    <?php foreach ($cart_items as $item): ?>
    <div class="summary-row">
<span class="summary-item-name">
    <?= htmlspecialchars($item['name']) ?> × <?= $item['quantity'] ?>
    <?php if ($item['is_preorder']): ?>
        <span class="preorder-badge">Предзаказ</span>
    <?php endif; ?>
</span>
<span>
    <?php if($item['discount_percent'] > 0): ?>
        <span style="text-decoration:line-through;color:#aaa;font-size:12px">
            <?= number_format($item['price'] * $item['quantity'], 0, '', ' ') ?> ₽
        </span><br>
    <?php endif; ?>
    <?= number_format($item['sum'], 0, '', ' ') ?> ₽
</span>
    </div>
    <?php endforeach; ?>

    <div class="summary-delivery-row">
        <span>Доставка</span>
        <span id="deliveryCostLabel">Выберите способ</span>
    </div>

    <div class="summary-total">
        <span>К оплате</span>
        <span id="totalLabel"><?= number_format($total, 0, '', ' ') ?> ₽</span>
    </div>
</div>

</div>
</div>
</section>

<?php include("footer.php"); ?>

<script>
const baseTotal = <?= $total ?>;
const deliveryPrices = { sdek: 300, post: 150, courier: 500, pickup: 0 };

function selectMethod(card, group) {
    // Убираем selected у всех в группе
    const grid = group === 'delivery' ? document.getElementById('deliveryGrid') : document.getElementById('paymentGrid');
    grid.querySelectorAll('.method-card').forEach(c => c.classList.remove('selected'));
    card.classList.add('selected');
    card.querySelector('input').checked = true;

    if (group === 'delivery') updateTotal();
}

function updateTotal() {
    const selected = document.querySelector('input[name="delivery_method"]:checked');
    if (!selected) return;
    const cost = deliveryPrices[selected.value] ?? 0;
    const label = document.getElementById('deliveryCostLabel');
    const totalLabel = document.getElementById('totalLabel');
    label.textContent = cost === 0 ? 'Бесплатно' : cost.toLocaleString('ru') + ' ₽';
    totalLabel.textContent = (baseTotal + cost).toLocaleString('ru') + ' ₽';
}

// Кнопка меняет текст в зависимости от способа оплаты
document.querySelectorAll('input[name="payment"]').forEach(input => {
    input.addEventListener('change', function() {
        const btn = document.querySelector('.btn-order');
        if (this.value === 'sbp') {
            btn.textContent = 'Получить QR-код →';
        } else {
            btn.textContent = 'Перейти к оплате →';
        }
    });
});
document.getElementById('checkoutForm').addEventListener('submit', function(e) {
    const phone   = document.querySelector('input[name="phone"]').value.trim();
    const city    = document.querySelector('input[name="city"]').value.trim();
    const address = document.querySelector('input[name="address"]').value.trim();
    const delivery = document.querySelector('input[name="delivery_method"]:checked');
    const payment  = document.querySelector('input[name="payment"]:checked');

    let errors = [];

    // Телефон — только цифры, скобки, дефисы, +, пробелы, длина 10-15 цифр
    const phoneDigits = phone.replace(/\D/g, '');
    if(phoneDigits.length < 10 || phoneDigits.length > 15){
        errors.push('Введите корректный номер телефона');
    }

    // Город — минимум 2 символа, только буквы
    if(city.length < 2){
        errors.push('Введите название города');
    }

    // Адрес — минимум 5 символов
    if(address.length < 5){
        errors.push('Введите полный адрес доставки');
    }

    // Способ доставки
    if(!delivery){
        errors.push('Выберите способ доставки');
    }

    // Способ оплаты
    if(!payment){
        errors.push('Выберите способ оплаты');
    }

    if(errors.length > 0){
        e.preventDefault();
        showErrors(errors);
    }
});

function showErrors(errors) {
    // Удаляем старый блок ошибок если есть
    const old = document.getElementById('validationErrors');
    if(old) old.remove();

    const box = document.createElement('div');
    box.id = 'validationErrors';
    box.style.cssText = `
        background: #fff0f0;
        border: 1.5px solid #e63946;
        border-radius: 10px;
        padding: 14px 18px;
        margin-bottom: 20px;
        font-size: 14px;
        color: #c62828;
    `;
    box.innerHTML = errors.map(e => `<div>⚠ ${e}</div>`).join('');

    const form = document.getElementById('checkoutForm');
    form.insertBefore(box, form.firstChild);
    box.scrollIntoView({ behavior: 'smooth', block: 'center' });
}
</script>

</body>
</html>
