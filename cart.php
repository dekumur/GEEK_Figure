<?php
session_start();
include('php/connect_db.php');

if(!isset($_SESSION['client_id'])){
    header("Location: login.php");
    exit();
}

$user = $_SESSION['client_id'];

$stmt = $conn->prepare("
SELECT
    ci.id,
    p.id as product_id,
    p.name,
    p.brand,
    p.price,
    ci.quantity,    
    p.is_preorder,
    p.release_date,
    (SELECT image_url FROM product_images WHERE product_id=p.id LIMIT 1) as image,
    (SELECT discount_percent FROM discounts
     WHERE product_id = p.id
     AND (start_date IS NULL OR start_date <= CURDATE())
     AND (end_date IS NULL OR end_date >= CURDATE())
     ORDER BY id DESC LIMIT 1) as discount_percent
FROM cart_items ci
JOIN cart c ON ci.cart_id=c.id
JOIN products p ON ci.product_id=p.id
WHERE c.client_id=?
");
$stmt->bind_param("i",$user);
$stmt->execute();
$result = $stmt->get_result();

$cart_items = [];
$total = 0;

while($row = $result->fetch_assoc()) {
    $row['display_price'] = $row['discount_percent'] > 0
        ? round($row['price'] * (1 - $row['discount_percent'] / 100))
        : $row['price'];
    $row['sum'] = $row['display_price'] * $row['quantity'];
    $cart_items[] = $row;

    if(!$row['is_preorder']) {
        $total += $row['sum'];
    }
}
?>

<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Интернет-магазин коллекционных фигурок по аниме, играм и популярным франшизам. Новинки, предзаказы и быстрая доставка.">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@splidejs/splide@4/dist/css/splide.min.css">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/cart.css">
    <link rel="shortcut icon" href="favicon/diamond_16x16.ico" type="image/x-icon">
    <title>Корзина</title>
</head>

<body>

<?php include('php/header.php'); ?>

<section class="cart-page">
<div class="container">

<h1 class="page-title">Корзина</h1>

<div class="cart-wrapper">

<!-- ТОВАРЫ -->
<div class="cart-items">

<?php if(!empty($cart_items)): ?>
    <?php foreach($cart_items as $item): ?>
    <div class="cart-item <?php echo $item['is_preorder'] ? 'preorder' : ''; ?>">

        <div class="cart-product">

            <img src="admin/<?php echo htmlspecialchars($item['image']); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>" class="cart-image">

            <div class="cart-info">

                <h3 class="cart-title">
                    <?php echo htmlspecialchars($item['name']); ?>
                    <?php echo $item['is_preorder'] ? ' <span class="preorder-label">(Предзаказ)</span>' : ''; ?>
                </h3>

                <p class="cart-brand">
                    <?php echo htmlspecialchars($item['brand']); ?>
                </p>

                <?php if($item['is_preorder']): ?>
                <p class="preorder-date">
                    Ожидаемая дата: <?php echo date("d.m.Y", strtotime($item['release_date'])); ?>
                </p>
                <?php endif; ?>

            </div>

        </div>

        <div class="cart-controls">

            <div class="cart-quantity">
                <button class="minus" data-id="<?php echo $item['id']; ?>">−</button>
                <input type="number" value="<?php echo $item['quantity']; ?>" readonly>
                <button class="plus" data-id="<?php echo $item['id']; ?>">+</button>
            </div>

<div class="cart-price">
    <?php if($item['discount_percent'] > 0): ?>
        <span style="text-decoration:line-through; color:#aaa; font-size:13px">
            <?= number_format($item['price'] * $item['quantity'], 0, '', ' ') ?> ₽
        </span><br>
    <?php endif; ?>
    <?= number_format($item['sum'], 0, '', ' ') ?> ₽
</div>

            <button class="cart-remove" data-id="<?php echo $item['id']; ?>">🗑</button>

        </div>

    </div>
    <?php endforeach; ?>
<?php else: ?>
<p>Корзина пуста</p>
<?php endif; ?>

</div>

<!-- БЛОК ИТОГА -->
<div class="cart-summary">

<div class="summary-row">
<span>Товары</span>
<span><?php echo number_format($total, 0, '', ' '); ?> ₽</span>
</div>

<div class="summary-row">
<span>Доставка</span>
<span>Бесплатно</span>
</div>

<div class="summary-total">
<span>Итого</span>
<span><?php echo number_format($total, 0, '', ' '); ?> ₽</span>
</div>

<?php if(!empty($cart_items)): ?>
    <a href="php/checkout.php" class="btn-checkout">Оформить заказ</a>
<?php else: ?>
    <button class="btn-checkout" disabled>Оформить заказ</button>
<?php endif; ?>

</div>
</div>
</section>

<?php include('php/footer.php'); ?>

<script>
document.querySelectorAll(".plus").forEach(btn => {
    btn.onclick = function() {
        fetch("php/update_cart.php", {
            method: "POST",
            headers: {"Content-Type": "application/x-www-form-urlencoded"},
            body: "id=" + this.dataset.id + "&type=plus"
        }).then(() => location.reload())
    }
})

document.querySelectorAll(".minus").forEach(btn => {
    btn.onclick = function() {
        fetch("php/update_cart.php", {
            method: "POST",
            headers: {"Content-Type": "application/x-www-form-urlencoded"},
            body: "id=" + this.dataset.id + "&type=minus"
        }).then(() => location.reload())
    }
})

document.querySelectorAll(".cart-remove").forEach(btn => {
    btn.onclick = function() {
        fetch("php/remove_from_cart.php", {
            method: "POST",
            headers: {"Content-Type": "application/x-www-form-urlencoded"},
            body: "id=" + this.dataset.id
        }).then(() => location.reload())
    }
})
</script>

</body>
</html>