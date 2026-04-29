<?php
include("php/connect_db.php");
session_start();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$client_id = $_SESSION['client_id'] ?? 0;

if($id <= 0){
    die("Товар не найден");
}

$product_query = mysqli_query($conn,"
SELECT *
FROM products
WHERE id = $id
LIMIT 1
");

$product = mysqli_fetch_assoc($product_query);

if(!$product){
    die("Товар не найден");
}

// Получаем активную скидку
$discount_row = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT discount_percent FROM discounts
    WHERE product_id = $id
    AND (start_date IS NULL OR start_date <= CURDATE())
    AND (end_date IS NULL OR end_date >= CURDATE())
    ORDER BY id DESC LIMIT 1
"));
$discount_percent = $discount_row['discount_percent'] ?? 0;
$display_price = $discount_percent > 0
    ? round($product['price'] * (1 - $discount_percent / 100))
    : $product['price'];

// Проверяем избранное
$is_fav = false;
if($client_id){
    $fav_check = mysqli_query($conn, "SELECT id FROM favorites WHERE client_id=$client_id AND product_id=$id");
    $is_fav = mysqli_num_rows($fav_check) > 0;
}

$images_query = mysqli_query($conn,"
SELECT image_url
FROM product_images
WHERE product_id = $id
");

$images = [];
while($img = mysqli_fetch_assoc($images_query)){
    $images[] = $img['image_url'];
}

$main_image = $images[0] ?? 'img/no-image.png';

$stmt = $conn->prepare("
SELECT p.*,
(SELECT image_url
 FROM product_images
 WHERE product_id = p.id
 LIMIT 1) as image
FROM products p
WHERE franchise = ?
AND id != ?
AND (is_preorder = 0 OR is_preorder IS NULL)
ORDER BY is_popular DESC, id DESC
LIMIT 4
");

$stmt->bind_param("si", $product['franchise'], $id);
$stmt->execute();
$related_query = $stmt->get_result();

/* ОТЗЫВЫ */
$reviews_query = mysqli_query($conn,"
    SELECT r.*, CONCAT(c.first_name, ' ', c.last_name) as name
    FROM reviews r
    JOIN clients c ON c.id = r.user_id
    WHERE r.product_id = $id
    ORDER BY r.created_at DESC
");

if(!$reviews_query){
    die("Ошибка запроса: " . mysqli_error($conn));
}
$reviews = [];
while($row = mysqli_fetch_assoc($reviews_query)){
    $reviews[] = $row;
}
$reviews_count = count($reviews);
$avg_rating = $reviews_count > 0
    ? round(array_sum(array_column($reviews, 'rating')) / $reviews_count, 1)
    : 0;

/* ПРОВЕРКА: покупал ли пользователь товар */
$can_review = false;
if($client_id){
    $check = $conn->prepare("
        SELECT oi.id
        FROM order_items oi
        JOIN orders o ON o.id = oi.order_id
        WHERE o.client_id = ? AND oi.product_id = ? AND o.status = 'delivered'
        LIMIT 1
    ");
    $check->bind_param("ii", $client_id, $id);
    $check->execute();
    $can_review = $check->get_result()->num_rows > 0;
}
?>

<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link type="image/x-icon" href="favicon/diamond_16x16.ico" rel="shortcut icon">
    <link type="Image/x-icon" href="favicon/diamond_16x16.ico" rel="icon">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/product.css">
    <title><?php echo $product['name']; ?></title>
</head>

<body>

<?php include("php/header.php"); ?>

<main>

    <section class="product-page">
        <div class="container product-top">

            <div class="product-gallery">
                <div class="main-image">
                    <img src="admin/<?php echo $main_image; ?>" id="mainProductImage">
                </div>
                <div class="thumbs">
                    <?php foreach($images as $img): ?>
                        <img src="admin/<?php echo $img; ?>" onclick="changeImage(this.src)">
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="product-info">

                <h1 class="product-title0"><?php echo $product['name']; ?></h1>

                <p class="product-brand0">
                    Бренд: <strong><?php echo $product['brand']; ?></strong>
                </p>

                <div class="product-rating">
                    <span style="color:#f5a623">
                        <?php echo $avg_rating > 0
                            ? str_repeat("★", round($avg_rating)) . str_repeat("☆", 5 - round($avg_rating))
                            : "☆☆☆☆☆"; ?>
                    </span>
                    <span>(<?php echo $reviews_count; ?> отзывов)</span>
                </div>

                <div class="product-price-block">
                    <?php if($discount_percent > 0): ?>
                        <span class="old-price"><?= number_format($product['price'], 0, '', ' ') ?> ₽</span>
                        <span class="discount-badge">-<?= $discount_percent ?>%</span>
                    <?php endif; ?>
                    <span class="current-price"><?= number_format($display_price, 0, '', ' ') ?> ₽</span>
                </div>

                <div class="product-status <?php echo $product['stock'] > 0 ? 'in-stock' : 'out-stock'; ?>">
                    <?php echo $product['stock'] > 0 ? 'В наличии' : 'Нет в наличии'; ?>
                </div>

                <div class="product-actions">
                    <input type="number" value="1" min="1" id="qty">
                    <button class="btn-cart" data-id="<?php echo $product['id']; ?>">В корзину</button>
                    <button class="fav-btn fav-btn--product <?= $is_fav ? 'fav-active' : '' ?>"
                            data-id="<?= $id ?>"
                            onclick="toggleFav(this)">

                        <span class="fav-icon"><?= $is_fav ? '♥' : '♡' ?></span>
                        <span class="fav-label"><?= $is_fav ? 'В избранном' : 'В избранное' ?></span>

                    </button>
                </div>

            </div>

        </div>
    </section>


    <section class="product-tabs">
        <div class="container">

            <div class="tabs-nav">
                <button class="tab active">Описание</button>
                <button class="tab">Характеристики</button>
                <button class="tab">Отзывы</button>
            </div>

            <div class="tabs-contents">

                <!-- ОПИСАНИЕ -->
                <div class="tab-content active">
                    <p><?php echo $product['description']; ?></p>
                </div>

                <!-- ХАРАКТЕРИСТИКИ -->
                <div class="tab-content">
                    <ul>
                        <li>Высота: <?php echo $product['height']; ?></li>
                        <li>Бренд: <?php echo $product['brand']; ?></li>
                        <li>Франшиза: <?php echo $product['franchise']; ?></li>
                    </ul>
                </div>

                <!-- ОТЗЫВЫ -->
                <div class="tab-content">

                    <div class="reviews-summary">
                        <span class="reviews-avg"><?php echo $avg_rating; ?> ★</span>
                        <span class="reviews-count"><?php echo $reviews_count; ?> отзывов</span>
                    </div>

                    <?php if($client_id): ?>

                        <?php if($can_review): ?>
                        <div class="review-form">
                            <h3>Оставить отзыв</h3>
                            <div class="star-select">
                                <?php for($i = 5; $i >= 1; $i--): ?>
                                    <input type="radio" name="rating" id="star<?php echo $i; ?>" value="<?php echo $i; ?>">
                                    <label for="star<?php echo $i; ?>">★</label>
                                <?php endfor; ?>
                            </div>
                            <textarea id="reviewComment" placeholder="Ваш отзыв..."></textarea>
                            <button class="btn-review" onclick="submitReview(<?php echo $id; ?>)">Отправить</button>
                            <p id="review-msg"></p>
                        </div>
                        <?php else: ?>
                            <p class="review-notice">Оставить отзыв могут только покупатели этого товара</p>
                        <?php endif; ?>

                    <?php else: ?>
                        <p class="review-notice">Чтобы оставить отзыв — <a href="php/login.php">войдите</a></p>
                    <?php endif; ?>

                    <div class="reviews-list">
                        <?php if(empty($reviews)): ?>
                            <p>Отзывов пока нет</p>
                        <?php else: ?>
                            <?php foreach($reviews as $r): ?>
                            <div class="review-item">
                                <div class="review-header">
                                    <span class="review-author"><?php echo htmlspecialchars($r['name']); ?></span>
                                    <span class="review-stars">
                                        <?php echo str_repeat("★", $r['rating']) . str_repeat("☆", 5 - $r['rating']); ?>
                                    </span>
                                    <span class="review-date"><?php echo date("d.m.Y", strtotime($r['created_at'])); ?></span>
                                </div>
                                <p class="review-text"><?php echo htmlspecialchars($r['comment']); ?></p>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>

                </div>

            </div>
        </div>
    </section>

    <section class="related-products">
        <div class="container">

            <h2 class="section-title">Похожие товары</h2>

            <div class="products-grid">
                <?php while($rel = mysqli_fetch_assoc($related_query)):
                    $rel_is_fav = false;
                    if($client_id){
                        $rel_fav = mysqli_query($conn, "SELECT id FROM favorites WHERE client_id=$client_id AND product_id={$rel['id']}");
                        $rel_is_fav = mysqli_num_rows($rel_fav) > 0;
                    }
                ?>
                    <a href="product.php?id=<?php echo $rel['id']; ?>" class="product-card">
                        <div class="product-image">
                            <button class="fav-btn <?= $rel_is_fav ? 'fav-active' : '' ?>"
                                    data-id="<?= $rel['id'] ?>"
                                    title="<?= $rel_is_fav ? 'Убрать из избранного' : 'В избранное' ?>"
                                    onclick="event.preventDefault(); event.stopPropagation(); toggleFav(this)">
                                <?= $rel_is_fav ? '♥' : '♡' ?>
                            </button>
                            <img src="admin/<?php echo $rel['image'] ?: 'img/no-image.png'; ?>">
                        </div>
                        <div class="product-info">
                            <h3 class="product-title"><?php echo $rel['name']; ?></h3>
                            <p class="product-brand"><?php echo $rel['brand']; ?></p>
                            <div class="product-bottom">
                                <span class="product-price"><?php echo number_format($rel['price'],0,'',' '); ?> ₽</span>
                                <button class="btn-cart" data-id="<?php echo $rel['id']; ?>">В корзину</button>
                            </div>
                        </div>
                    </a>
                <?php endwhile; ?>
            </div>

        </div>
    </section>

</main>

<?php include("php/footer.php"); ?>
<div id="toast-container"></div>
<script src="js/toast.js"></script>
<script>
function changeImage(src) {
    const img = document.getElementById("mainProductImage");
    img.src = src;
    img.style.transform = "scale(1)";
}

const tabs = document.querySelectorAll(".tab");
const contents = document.querySelectorAll(".tab-content");
tabs.forEach((tab, index) => {
    tab.addEventListener("click", () => {
        tabs.forEach(t => t.classList.remove("active"));
        contents.forEach(c => c.classList.remove("active"));
        tab.classList.add("active");
        contents[index].classList.add("active");
    });
});

function addToCart(productId, quantity = 1) {
    fetch("php/add_to_cart.php", {
        method: "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded" },
        body: "product_id=" + productId + "&quantity=" + quantity
    })
    .then(res => {
        if(res.status === 401){ showToast("Сначала авторизуйтесь"); return; }
        return res.text();
    })
    .then(data => {
        if(data && data.trim() === "ok"){
            showToast("Товар добавлен в корзину");
            const badge = document.getElementById("cartBadge");
            if(badge){
                const qty = parseInt(quantity) || 1;
                badge.textContent = (parseInt(badge.textContent) || 0) + qty;
                badge.style.display = "flex";
            }
        }
    });
}

const cartBtn = document.querySelector(".product-actions .btn-cart");
if(cartBtn){
    cartBtn.addEventListener("click", function(e){
        e.preventDefault();
        e.stopPropagation();
        const qty = document.getElementById("qty").value;
        addToCart(this.dataset.id, qty);
    });
}

document.querySelectorAll(".related-products .btn-cart").forEach(button => {
    button.addEventListener("click", function(e){
        e.preventDefault();
        e.stopPropagation();
        addToCart(this.dataset.id, 1);
    });
});

function toggleFav(btn) {
    if (!<?= $client_id ? 'true' : 'false' ?>) {
        showToast("Сначала авторизуйтесь");
        return;
    }
    fetch("php/toggle_favorite.php", {
        method: "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded" },
        body: "product_id=" + btn.dataset.id
    })
    .then(r => r.json())
    .then(data => {
        const icon = btn.querySelector('.fav-icon');
        const label = btn.querySelector('.fav-label');

        if (data.status === 'added') {
            btn.classList.add('fav-active');

            if(icon) icon.textContent = '♥';
            if(label) label.textContent = 'В избранном';

            btn.title = 'Убрать из избранного';
            showToast("Добавлено в избранное");

        } else if (data.status === 'removed') {
            btn.classList.remove('fav-active');

            if(icon) icon.textContent = '♡';
            if(label) label.textContent = 'В избранное';

            btn.title = 'В избранное';
            showToast("Удалено из избранного");

        } else if (data.status === 'unauthorized') {
            showToast("Сначала авторизуйтесь");
        }
    });
}

function submitReview(productId){
    const rating = document.querySelector('input[name="rating"]:checked');
    const comment = document.getElementById("reviewComment").value.trim();
    const msg = document.getElementById("review-msg");

    if(!rating){ msg.textContent = "Выберите оценку"; return; }
    if(!comment){ msg.textContent = "Напишите отзыв"; return; }

    fetch("php/save_review.php", {
        method: "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded" },
        body: "product_id=" + productId + "&rating=" + rating.value + "&comment=" + encodeURIComponent(comment)
    })
    .then(res => res.text())
    .then(data => {
        if(data.trim() === "ok"){
            msg.textContent = "Отзыв успешно добавлен!";
            setTimeout(() => location.reload(), 1000);
        } else if(data.trim() === "exists"){
            msg.textContent = "Вы уже оставляли отзыв на этот товар";
        } else if(data.trim() === "forbidden"){
            msg.textContent = "Вы не можете оставить отзыв на этот товар";
        } else {
            msg.textContent = "Ошибка, попробуйте снова";
        }
    });
}

const img = document.getElementById("mainProductImage");
img.addEventListener("mousemove", function(e) {
    const rect = img.getBoundingClientRect();
    const x = ((e.clientX - rect.left) / rect.width) * 100;
    const y = ((e.clientY - rect.top) / rect.height) * 100;
    img.style.transformOrigin = x + "% " + y + "%";
    img.style.transform = "scale(2)";
});
img.addEventListener("mouseleave", function() {
    img.style.transform = "scale(1)";
});
</script>

</body>
</html>