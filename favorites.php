<?php
session_start();
include("php/connect_db.php");

if (!isset($_SESSION['client_id'])) {
    header("Location: php/login.php");
    exit();
}

$client_id = (int)$_SESSION['client_id'];

$stmt = $conn->prepare("
    SELECT p.*,
        (SELECT image_url FROM product_images WHERE product_id = p.id LIMIT 1) as image,
        (SELECT discount_percent FROM discounts
         WHERE product_id = p.id
         AND (start_date IS NULL OR start_date <= CURDATE())
         AND (end_date IS NULL OR end_date >= CURDATE())
         ORDER BY id DESC LIMIT 1) as discount_percent
    FROM favorites f
    JOIN products p ON p.id = f.product_id
    WHERE f.client_id = ?
    ORDER BY f.created_at DESC
");
$stmt->bind_param("i", $client_id);
$stmt->execute();
$favorites = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/index.css">
    <link rel="shortcut icon" href="favicon/diamond_16x16.ico" type="image/x-icon">
    <title>Избранное</title>
    <style>
        .favorites-page { padding: 40px 0 60px; }
        .favorites-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 32px; }
        .favorites-header h1 { font-size: 28px; font-weight: 700; margin: 0; }
        .favorites-count { font-size: 14px; color: #777; margin-top: 4px; }
        .empty-favorites { text-align: center; padding: 80px 20px; }
        .empty-favorites .empty-icon { font-size: 64px; margin-bottom: 20px; }
        .empty-favorites h2 { font-size: 22px; margin: 0 0 10px; }
        .empty-favorites p { color: #777; margin: 0 0 28px; }
        .btn-catalog { display: inline-block; padding: 13px 32px; background: #111; color: #fff; border-radius: 10px; font-size: 15px; font-weight: 600; text-decoration: none; transition: 0.2s; }
        .btn-catalog:hover { background: #333; }
    </style>
</head>
<body>
<?php include("php/header.php"); ?>

<main>
<section class="favorites-page">
<div class="container">

    <div class="favorites-header">
        <div>
            <h1>Избранное</h1>
            <p class="favorites-count"><?= count($favorites) ?> товаров</p>
        </div>
    </div>

    <?php if (empty($favorites)): ?>
    <div class="empty-favorites">
        <div class="empty-icon">🤍</div>
        <h2>Список избранного пуст</h2>
        <p>Добавляйте понравившиеся товары, нажимая на ♡</p>
        <a href="catalog.php" class="btn-catalog">Перейти в каталог</a>
    </div>
    <?php else: ?>

    <div class="products-grid">
        <?php foreach ($favorites as $product):
            $display_price = $product['discount_percent'] > 0
                ? round($product['price'] * (1 - $product['discount_percent'] / 100))
                : $product['price'];
        ?>
        <a href="product.php?id=<?= $product['id'] ?>" class="product-card">
            <div class="product-image">
                <?php if ($product['is_new']): ?>
                    <span class="badge badge-new">НОВИНКА</span>
                <?php endif; ?>
                <?php if ($product['is_popular']): ?>
                    <span class="badge badge-hit">ХИТ</span>
                <?php endif; ?>
                <?php if ($product['is_sale']): ?>
                    <span class="badge badge-sale">СКИДКА</span>
                <?php endif; ?>

                <!-- Кнопка избранного -->
                <button class="fav-btn fav-active"
                        data-id="<?= $product['id'] ?>"
                        title="Убрать из избранного"
                        onclick="event.preventDefault(); event.stopPropagation(); toggleFav(this)">
                    ♥
                </button>

                <img src="admin/<?= htmlspecialchars($product['image'] ?: 'img/no-image.png') ?>"
                     alt="<?= htmlspecialchars($product['name']) ?>">
            </div>
            <div class="product-info">
                <h3 class="product-title"><?= htmlspecialchars($product['name']) ?></h3>
                <p class="product-brand"><?= htmlspecialchars($product['brand']) ?></p>
                <div class="product-bottom">
                    <span class="product-price">
                        <?php if ($product['discount_percent'] > 0): ?>
                            <span style="text-decoration:line-through;color:#aaa;font-size:12px">
                                <?= number_format($product['price'], 0, '', ' ') ?> ₽
                            </span><br>
                        <?php endif; ?>
                        <?= number_format($display_price, 0, '', ' ') ?> ₽
                    </span>
                    <div class="btn-cart" data-id="<?= $product['id'] ?>"
                         onclick="event.preventDefault(); event.stopPropagation();">
                        В корзину
                    </div>
                </div>
            </div>
        </a>
        <?php endforeach; ?>
    </div>

    <?php endif; ?>

</div>
</section>
</main>
<div id="toast-container"></div>
<?php include("php/footer.php"); ?>
<script src = "js/toast.js"></script>
<script>
function toggleFav(btn) {
    const productId = btn.dataset.id;
    fetch("php/toggle_favorite.php", {
        method: "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded" },
        body: "product_id=" + productId
    })
    .then(r => r.json())
    .then(data => {
        if (data.status === 'removed') {
            // Убираем карточку со страницы
            btn.closest('.product-card').style.opacity = '0';
            btn.closest('.product-card').style.transition = 'opacity 0.3s';
            setTimeout(() => {
                btn.closest('.product-card').remove();
                // Обновляем счётчик
                const count = document.querySelectorAll('.product-card').length;
                document.querySelector('.favorites-count').textContent = count + ' товаров';
                if (count === 0) location.reload();
            }, 300);
        }
    });
}

// Кнопка В корзину
document.querySelectorAll(".btn-cart").forEach(btn => {
    btn.addEventListener("click", function(e) {
        e.preventDefault();
        e.stopPropagation();
        fetch("php/add_to_cart.php", {
            method: "POST",
            headers: { "Content-Type": "application/x-www-form-urlencoded" },
            body: "product_id=" + this.dataset.id
        })
        .then(res => {
            if (res.status === 401) { alert("Сначала авторизуйтесь"); return; }
            return res.text();
        })
        .then(data => {
            if (data && data.trim() === "ok") {
                showToast("Товар добавлен в корзину");
                const badge = document.getElementById("cartBadge");
                if (badge) {
                    badge.textContent = (parseInt(badge.textContent) || 0) + 1;
                    badge.style.display = "flex";
                }
            }
        });
    });
});
</script>
</body>
</html>