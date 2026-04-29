<?php
include("php/connect_db.php");
session_start();
$limit = 9;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if($page < 1) $page = 1;
$offset = ($page - 1) * $limit;
$where = [];
$search = $_GET['search'] ?? '';
$client_id = $_SESSION['client_id'] ?? 0;

if($search != ''){
    $search = mysqli_real_escape_string($conn, $search);
    $where[] = "(name LIKE '%$search%' 
                OR brand LIKE '%$search%' 
                OR franchise LIKE '%$search%')";
}

$type = $_GET['type'] ?? '';
$category_name = "Каталог";

switch($type){
    case "new":
        $where[] = "is_new = 1";
        $category_name = "Новинки";
        break;
    case "popular":
        $where[] = "is_popular = 1";
        $category_name = "Популярное";
        break;
    case "preorder":
        $where[] = "is_preorder = 1";
        $category_name = "Предзаказы";
        break;
    case "sale":
        $where[] = "is_sale = 1";
        $category_name = "Скидки";
        break;
    case "statue":
        $where[] = "type = 'statue'";
        $category_name = "Статуэтки";
        break;
    case "action":
        $where[] = "type = 'action'";
        $category_name = "Экшен-фигурки";
        break;
    case "nendoroid":
        $where[] = "type = 'nendoroid'";
        $category_name = "Nendoroid";
        break;
    case "figma":
        $where[] = "type = 'figma'";
        $category_name = "Figma";
        break;
    case "funko":
        $where[] = "type = 'funko'";
        $category_name = "POP! Vinyl";
        break;
}

if($type != "preorder"){
    $where[] = "(is_preorder = 0 OR is_preorder IS NULL)";
}

$universe = $_GET['universe'] ?? '';
if($universe !== ''){
    $universe_esc = mysqli_real_escape_string($conn, $universe);
    $where[] = "franchise = '$universe_esc'";
    if($category_name === "Каталог") $category_name = htmlspecialchars($universe);
}

$brand_filter = $_GET['brand'] ?? '';
if($brand_filter !== ''){
    $brand_esc = mysqli_real_escape_string($conn, $brand_filter);
    $where[] = "brand = '$brand_esc'";
    if($category_name === "Каталог"){
        $category_name = htmlspecialchars($brand_filter);
    }
}

$category_id = isset($_GET['category']) ? (int)$_GET['category'] : 0;
if($category_id > 0){
    $where[] = "category_id = $category_id";
}

$price_from = $_GET['price_from'] ?? '';
$price_to   = $_GET['price_to']   ?? '';
if($price_from != '') $where[] = "price >= ".(int)$price_from;
if($price_to   != '') $where[] = "price <= ".(int)$price_to;

if(isset($_GET['stock'])) $where[] = "stock > 0";

if(isset($_GET['height'])){
    if($_GET['height'] == "small")  $where[] = "height = 'До 15 см'";
    if($_GET['height'] == "medium") $where[] = "height = '15–25 см'";
    if($_GET['height'] == "big")    $where[] = "height = '25 см +'";
}

if(isset($_GET['release']) && $type == "preorder"){
    $days = (int)$_GET['release'];
    if($days > 0) $where[] = "release_date <= DATE_ADD(NOW(), INTERVAL $days DAY)";
}

$sort = "id DESC";
if(isset($_GET['sort'])){
    if($_GET['sort'] == "price_asc")  $sort = "price ASC";
    if($_GET['sort'] == "price_desc") $sort = "price DESC";
    if($_GET['sort'] == "new")        $sort = "created_at DESC";
}

$where_sql = count($where) > 0 ? "WHERE ".implode(" AND ", $where) : "";

$brands_query = mysqli_query($conn, "SELECT DISTINCT brand FROM products WHERE brand IS NOT NULL AND brand != '' ORDER BY brand");
$all_brands = [];
while($b = mysqli_fetch_assoc($brands_query)) $all_brands[] = $b['brand'];

$count_row = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM products $where_sql"));
$total_products = $count_row['total'];
$total_pages    = ceil($total_products / $limit);

$query = mysqli_query($conn,"
    SELECT p.*,
    (SELECT image_url FROM product_images WHERE product_id = p.id LIMIT 1) as image,
    (SELECT discount_percent FROM discounts 
     WHERE product_id = p.id 
     AND (start_date IS NULL OR start_date <= CURDATE())
     AND (end_date IS NULL OR end_date >= CURDATE())
     ORDER BY id DESC LIMIT 1) as discount_percent
    FROM products p
    $where_sql
    ORDER BY $sort
    LIMIT $limit OFFSET $offset
");
if(!$query) die("Ошибка: " . mysqli_error($conn));

$params = $_GET;

if($category_id > 0){
    $cat_query = mysqli_query($conn,"SELECT name FROM categories WHERE id = $category_id");
    if($cat = mysqli_fetch_assoc($cat_query)) $category_name = $cat['name'];
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/catalog.css">
    <link type="image/x-icon" href="favicon/diamond_16x16.ico" rel="shortcut icon">
    <link type="image/x-icon" href="favicon/diamond_16x16.ico" rel="icon">
    <title>Каталог</title>
</head>
<body>
    <?php include("php/header.php"); ?>
    <main>
        <section class="catalog-page">
            <div class="container">
                <nav class="breadcrumbs">
                <a href="/">Главная</a>
                <?php if($type == "preorder"): ?>
                    <span> / </span><a href="catalog.php">Каталог</a>
                    <span> / </span><span>Предзаказы</span>
                <?php elseif($type == "new"): ?>
                    <span> / </span><span>Новинки</span>
                <?php elseif($type == "popular"): ?>
                    <span> / </span><span>Популярное</span>
                <?php elseif($type == "sale"): ?>
                    <span> / </span><span>Скидки</span>
                <?php elseif($category_id > 0): ?>
                    <span> / </span><span><?php echo $category_name; ?></span>
                <?php else: ?>
                    <span> / </span><span>Каталог</span>
                <?php endif; ?>
                </nav>

                <div class="catalog-header">
                    <div>
                        <h1 class="catalog-title"><?php echo $category_name; ?></h1>
                        <p class="catalog-count">Найдено <?php echo $total_products; ?> товаров</p>
                    </div>
                    <div class="catalog-sort">
                        <form method="GET">
                            <?php foreach($params as $key => $val): ?>
                                <?php if($key !== 'sort'): ?>
                                    <input type="hidden" name="<?php echo htmlspecialchars($key); ?>"
                                           value="<?php echo htmlspecialchars($val); ?>">
                                <?php endif; ?>
                            <?php endforeach; ?>
                            <select name="sort" onchange="this.form.submit()">
                                <option value="">По популярности</option>
                                <option value="price_asc" <?php if(($params['sort'] ?? '') == 'price_asc') echo "selected"; ?>>По цене ↑</option>
                                <option value="price_desc" <?php if(($params['sort'] ?? '') == 'price_desc') echo "selected"; ?>>По цене ↓</option>
                            </select>
                        </form>
                    </div>
                </div>

                <div class="catalog-layout">
                    <aside class="catalog-sidebar">
                        <form method="GET" class="filters-card">
                            <input type="hidden" name="type" value="<?php echo htmlspecialchars($type); ?>">
                            <?php if($category_id > 0): ?>
                                <input type="hidden" name="category" value="<?php echo $category_id; ?>">
                            <?php endif; ?>
                            <?php if($search != ''): ?>
                                <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                            <?php endif; ?>

                            <div class="filter-block">
                                <h3>Цена</h3>
                                <div class="price-display">
                                    <span id="priceFromDisplay"><?= $price_from ?: 0 ?> ₽</span>
                                    <span>—</span>
                                    <span id="priceToDisplay"><?= $price_to ?: 50000 ?> ₽</span>
                                </div>
                                <div class="range-slider">
                                    <div class="range-track">
                                        <div class="range-fill" id="rangeFill"></div>
                                    </div>
                                    <input type="range" id="rangeMin" min="0" max="50000" step="100"
                                        value="<?= $price_from ?: 0 ?>">
                                    <input type="range" id="rangeMax" min="0" max="50000" step="100"
                                        value="<?= $price_to ?: 50000 ?>">
                                </div>
                                <input type="hidden" name="price_from" id="priceFromInput" value="<?= $price_from ?: 0 ?>">
                                <input type="hidden" name="price_to" id="priceToInput" value="<?= $price_to ?: 50000 ?>">
                            </div>

                            <?php if($type == "preorder"): ?>
                            <div class="filter-block">
                                <h3>Дата выхода</h3>
                                <label class="custom-checkbox">
                                    <input type="radio" name="release" value="30" <?php if(($params['release'] ?? '') == '30') echo "checked"; ?>>
                                    <span></span> До 30 дней
                                </label>
                                <label class="custom-checkbox">
                                    <input type="radio" name="release" value="90" <?php if(($params['release'] ?? '') == '90') echo "checked"; ?>>
                                    <span></span> До 3 месяцев
                                </label>
                                <label class="custom-checkbox">
                                    <input type="radio" name="release" value="180" <?php if(($params['release'] ?? '') == '180') echo "checked"; ?>>
                                    <span></span> До 6 месяцев
                                </label>
                            </div>
                            <?php endif; ?>

                            <?php if($type != "preorder"): ?>
                            <div class="filter-block">
                                <h3>Наличие</h3>
                                <label class="custom-checkbox">
                                    <input type="checkbox" name="stock" <?php if(isset($_GET['stock'])) echo "checked"; ?>>
                                    <span></span> В наличии
                                </label>
                            </div>
                            <?php endif; ?>

                            <div class="filter-block">
                                <h3>Высота</h3>
                                <label class="custom-checkbox">
                                    <input type="radio" name="height" value="small" <?php if(($params['height'] ?? '') == 'small') echo "checked"; ?>>
                                    <span></span> До 15 см
                                </label>
                                <label class="custom-checkbox">
                                    <input type="radio" name="height" value="medium" <?php if(($params['height'] ?? '') == 'medium') echo "checked"; ?>>
                                    <span></span> 15–25 см
                                </label>
                                <label class="custom-checkbox">
                                    <input type="radio" name="height" value="big" <?php if(($params['height'] ?? '') == 'big') echo "checked"; ?>>
                                    <span></span> 25+ см
                                </label>
                            </div>

                            <div class="filter-block">
                                <h3>Бренд</h3>
                                <?php if (!empty($all_brands)): ?>
                                    <div style="max-height:180px; overflow-y:auto; padding-right:4px">
                                        <?php foreach ($all_brands as $brand): ?>
                                        <label class="custom-checkbox">
                                            <input type="radio" name="brand"
                                                value="<?= htmlspecialchars($brand) ?>"
                                                <?= ($brand_filter === $brand) ? 'checked' : '' ?>>
                                            <span></span> <?= htmlspecialchars($brand) ?>
                                        </label>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <button class="btn-filter" type="submit">Применить</button>
                            <a href="catalog.php?type=<?= htmlspecialchars($type) ?>&<?= $category_id ? 'category='.$category_id : '' ?>" class="btn-reset">Сбросить</a>
                        </form>
                    </aside>

                    <div class="catalog-content">
                        <div class="products-grid">
                            <?php while($product = mysqli_fetch_assoc($query)):
                                $is_fav = false;
                                if($client_id){
                                    $fav_check = mysqli_query($conn, "SELECT id FROM favorites WHERE client_id=$client_id AND product_id={$product['id']}");
                                    $is_fav = mysqli_num_rows($fav_check) > 0;
                                }
                                $display_price = $product['price'];
                                if(!empty($product['discount_percent'])){
                                    $display_price = round($product['price'] * (1 - $product['discount_percent'] / 100));
                                }
                            ?>
                                <a href="product.php?id=<?php echo $product['id']; ?>" class="product-card">
                                    <div class="product-image">
                                        <?php if($product['is_new']): ?>
                                            <span class="badge badge-new">НОВИНКА</span>
                                        <?php endif; ?>
                                        <?php if($product['is_popular']): ?>
                                            <span class="badge badge-hit">ХИТ</span>
                                        <?php endif; ?>
                                        <?php if($product['is_sale']): ?>
                                            <span class="badge badge-sale">СКИДКА</span>
                                        <?php endif; ?>
                                        <?php if($product['is_preorder']): ?>
                                            <span class="badge badge-preorder">ПРЕДЗАКАЗ</span>
                                        <?php endif; ?>

                                        <button class="fav-btn <?= $is_fav ? 'fav-active' : '' ?>"
                                                data-id="<?= $product['id'] ?>"
                                                title="<?= $is_fav ? 'Убрать из избранного' : 'В избранное' ?>"
                                                onclick="event.preventDefault(); event.stopPropagation(); toggleFav(this)">
                                            <?= $is_fav ? '♥' : '♡' ?>
                                        </button>

                                        <img src="admin/<?php echo $product['image'] ?: 'img/no-image.png'; ?>" alt="<?php echo htmlspecialchars($product['name']); ?>">
                                    </div>
                                    <div class="product-info">
                                        <h3 class="product-title"><?php echo $product['name']; ?></h3>
                                        <p class="product-brand"><?php echo $product['brand']; ?></p>
                                        <?php if($product['is_preorder'] && !empty($product['release_date'])): ?>
                                            <p class="release-date">Выход: <?php echo date("d.m.Y", strtotime($product['release_date'])); ?></p>
                                        <?php endif; ?>
                                        <div class="product-bottom">
                                            <span class="product-price">
                                                <?php if(!empty($product['discount_percent'])): ?>
                                                    <span style="text-decoration:line-through; color:#aaa; font-size:12px">
                                                        <?= number_format($product['price'], 0, '', ' ') ?> ₽
                                                    </span><br>
                                                <?php endif; ?>
                                                <?= number_format($display_price, 0, '', ' ') ?> ₽
                                            </span>
                                            <?php $btn_text = $product['is_preorder'] ? "Предзаказ" : "В корзину"; ?>
                                            <?php if($client_id): ?>
                                                <div class="btn-cart" data-id="<?php echo $product['id']; ?>">
                                                    <?php echo $btn_text; ?>
                                                </div>
                                            <?php else: ?>
                                                <div class="btn-cart disabled">
                                                    <?php echo $btn_text; ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </a>
                            <?php endwhile; ?>
                        </div>

                        <?php if($total_pages > 1): ?>
                        <div class="pagination">
                            <?php if($page > 1): ?>
                                <?php $params['page'] = $page - 1; ?>
                                <a href="?<?php echo http_build_query($params); ?>">←</a>
                            <?php endif; ?>
                            <?php for($i = 1; $i <= $total_pages; $i++): ?>
                                <?php $params['page'] = $i; ?>
                                <a href="?<?php echo http_build_query($params); ?>" class="<?php if($i == $page) echo 'active'; ?>">
                                    <?php echo $i; ?>
                                </a>
                            <?php endfor; ?>
                            <?php if($page < $total_pages): ?>
                                <?php $params['page'] = $page + 1; ?>
                                <a href="?<?php echo http_build_query($params); ?>">→</a>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <?php include("php/footer.php"); ?>
    <div id="toast-container"></div>
    <script src="js/toast.js"></script>
    <script>
        const rangeMin = document.getElementById('rangeMin');
        const rangeMax = document.getElementById('rangeMax');
        const rangeFill = document.getElementById('rangeFill');
        const priceFromInput = document.getElementById('priceFromInput');
        const priceToInput = document.getElementById('priceToInput');
        const priceFromDisplay = document.getElementById('priceFromDisplay');
        const priceToDisplay = document.getElementById('priceToDisplay');

        function updateSlider() {
            const min = parseInt(rangeMin.value);
            const max = parseInt(rangeMax.value);
            const total = parseInt(rangeMin.max);
            const leftPct  = (min / total) * 100;
            const rightPct = (max / total) * 100;
            rangeFill.style.left  = leftPct + '%';
            rangeFill.style.width = (rightPct - leftPct) + '%';
            priceFromDisplay.textContent = min.toLocaleString('ru') + ' ₽';
            priceToDisplay.textContent   = max.toLocaleString('ru') + ' ₽';
            priceFromInput.value = min;
            priceToInput.value   = max;
        }

        rangeMin.addEventListener('input', function() {
            if(parseInt(this.value) > parseInt(rangeMax.value) - 100){
                this.value = parseInt(rangeMax.value) - 100;
            }
            updateSlider();
        });

        rangeMax.addEventListener('input', function() {
            if(parseInt(this.value) < parseInt(rangeMin.value) + 100){
                this.value = parseInt(rangeMin.value) + 100;
            }
            updateSlider();
        });

        updateSlider();

        document.querySelectorAll(".btn-cart").forEach(button => {
            button.addEventListener("click", function(e) {
                e.preventDefault();
                e.stopPropagation();
                if (this.classList.contains("disabled")) {
                    showToast("Сначала авторизуйтесь");
                    return;
                }
                fetch("php/add_to_cart.php", {
                    method: "POST",
                    headers: { "Content-Type": "application/x-www-form-urlencoded" },
                    body: "product_id=" + this.dataset.id
                })
                .then(res => {
                    if (res.status === 401) { showToast("Сначала авторизуйтесь"); return; }
                    return res.text();
                })
                .then(data => {
                    if (data && data.trim() === "ok") {
                        showToast("Товар добавлен в корзину");
                        const badge = document.getElementById("cartBadge");
                        if(badge){
                            badge.textContent = (parseInt(badge.textContent) || 0) + 1;
                            badge.style.display = "flex";
                        }
                    }
                });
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
                if (data.status === 'added') {
                    btn.textContent = '♥';
                    btn.classList.add('fav-active');
                    btn.title = 'Убрать из избранного';
                    showToast("Добавлено в избранное");
                } else if (data.status === 'removed') {
                    btn.textContent = '♡';
                    btn.classList.remove('fav-active');
                    btn.title = 'В избранное';
                    showToast("Удалено из избранного");
                } else if (data.status === 'unauthorized') {
                    showToast("Сначала авторизуйтесь");
                }
            });
        }
    </script>
</body>
</html>