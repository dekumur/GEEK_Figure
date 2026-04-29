<?php
include("php/connect_db.php");
session_start();

// Вспомогательная функция проверки избранного
function isFav($conn, $client_id, $product_id) {
    if (!$client_id) return false;
    $r = mysqli_query($conn, "SELECT id FROM favorites WHERE client_id=$client_id AND product_id=$product_id");
    return mysqli_num_rows($r) > 0;
}
$client_id = $_SESSION['client_id'] ?? 0;
?>
  <!DOCTYPE html>
  <html lang="ru">

  <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Интернет-магазин коллекционных фигурок по аниме, играм и популярным франшизам. Новинки, предзаказы и быстрая доставка.">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@splidejs/splide@4/dist/css/splide.min.css">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/index.css">
    <link type="image/x-icon" href="favicon/diamond_16x16.ico" rel="shortcut icon">
    <link type="Image/x-icon" href="favicon/diamond_16x16.ico" rel="icon">
    <title>Главная</title>
  </head>

  <body>
    <?php include("php/header.php");?>
      <main>
        <section class="hero">
          <div class="container">
            <div class="hero-title-wrapper">
              <h1 class="page-title">Коллекционные фигурки по аниме, играм и фильмам</h1>
            </div>
            <div class="splide hero-slider">
              <div class="splide__track">
                <ul class="splide__list">
                  <li class="splide__slide"><img src="img/banner_cobra.webp" alt="cobra"></li>
                  <li class="splide__slide"><img src="img/banner_zelda.webp" alt="zelda"></li>
                  <li class="splide__slide"><img src="img/terminator_banner.webp" alt="terminator"></li>
                  <li class="splide__slide"><img src="img/avatar_banner.webp" alt="avatar"></li>
                  <li class="splide__slide"><img src="img/banner_kpop.webp" alt="kpop"></li>
                </ul>
              </div>
              <div class="splide__arrows">
                <button class="splide__arrow splide__arrow--prev">
                  <img src="img/arrow-left.svg" alt="">
                </button>
                <button class="splide__arrow splide__arrow--next">
                  <img src="img/arrow-right.svg" alt="">
                </button>
              </div>
            </div>
          </div>
        </section>

        <!-- ПОПУЛЯРНЫЕ -->
        <section class="popular">
          <div class="container">
            <h2 class="section-title">Популярные товары</h2>
            <div class="products-grid">
              <?php
                $query = mysqli_query($conn, "
                    SELECT p.*, 
                        (SELECT image_url FROM product_images WHERE product_id = p.id LIMIT 1) AS image_url
                    FROM products p
                    WHERE p.is_popular = 1
                    ORDER BY p.id DESC
                    LIMIT 8
                ");
                if (!$query) die("Ошибка запроса: " . mysqli_error($conn));
                while($product = mysqli_fetch_assoc($query)):
                    $is_fav = isFav($conn, $client_id, $product['id']);
              ?>
                <a href="product.php?id=<?= $product['id'] ?>" class="product-card">
                  <div class="product-image">
                    <?php if ($product['is_popular']): ?>
                      <span class="badge badge-hit">ХИТ</span>
                    <?php endif; ?>
                    <button class="fav-btn <?= $is_fav ? 'fav-active' : '' ?>"
                            data-id="<?= $product['id'] ?>"
                            title="<?= $is_fav ? 'Убрать из избранного' : 'В избранное' ?>"
                            onclick="event.preventDefault(); event.stopPropagation(); toggleFav(this)">
                        <?= $is_fav ? '♥' : '♡' ?>
                    </button>
                    <img src="admin/<?= $product['image_url'] ?>" alt="<?= htmlspecialchars($product['name']) ?>">
                  </div>
                  <div class="product-info">
                    <h3 class="product-title"><?= $product['name'] ?></h3>
                    <p class="product-brand"><?= $product['brand'] ?></p>
                    <div class="product-bottom">
                      <span class="product-price"><?= number_format($product['price'], 0, '', ' ') ?> ₽</span>
                      <?php if($client_id): ?>
                          <div class="btn-cart" data-id="<?= $product['id'] ?>">В корзину</div>
                      <?php else: ?>
                          <div class="btn-cart disabled">В корзину</div>
                      <?php endif; ?>
                    </div>
                  </div>
                </a>
              <?php endwhile; ?>
            </div>
          </div>
        </section>

        <!-- НОВИНКИ -->
        <section class="new">
          <div class="container">
            <h2 class="section-title">Новинки</h2>
            <div class="products-grid">
              <?php
                $query = mysqli_query($conn, "
                    SELECT p.*, 
                        (SELECT image_url FROM product_images WHERE product_id = p.id LIMIT 1) AS image_url
                    FROM products p
                    WHERE p.is_new = 1
                    ORDER BY p.id DESC
                    LIMIT 8
                ");
                if (!$query) die("Ошибка запроса: " . mysqli_error($conn));
                while($product = mysqli_fetch_assoc($query)):
                    $is_fav = isFav($conn, $client_id, $product['id']);
              ?>
                <a href="product.php?id=<?= $product['id'] ?>" class="product-card">
                  <div class="product-image">
                    <?php if ($product['is_new']): ?>
                      <span class="badge badge-new">НОВИНКА</span>
                    <?php endif; ?>
                    <button class="fav-btn <?= $is_fav ? 'fav-active' : '' ?>"
                            data-id="<?= $product['id'] ?>"
                            title="<?= $is_fav ? 'Убрать из избранного' : 'В избранное' ?>"
                            onclick="event.preventDefault(); event.stopPropagation(); toggleFav(this)">
                        <?= $is_fav ? '♥' : '♡' ?>
                    </button>
                    <img src="admin/<?= $product['image_url'] ?>" alt="<?= htmlspecialchars($product['name']) ?>">
                  </div>
                  <div class="product-info">
                    <h3 class="product-title"><?= $product['name'] ?></h3>
                    <p class="product-brand"><?= $product['brand'] ?></p>
                    <div class="product-bottom">
                      <span class="product-price"><?= number_format($product['price'], 0, '', ' ') ?> ₽</span>
                      <?php if($client_id): ?>
                          <div class="btn-cart" data-id="<?= $product['id'] ?>">В корзину</div>
                      <?php else: ?>
                          <div class="btn-cart disabled">В корзину</div>
                      <?php endif; ?>
                    </div>
                  </div>
                </a>
              <?php endwhile; ?>
            </div>
          </div>
        </section>

        <!-- ПРЕДЗАКАЗЫ -->
        <section class="pre-order">
          <div class="container">
            <h2 class="section-title">Предзаказы</h2>
            <div class="products-grid">
              <?php
                $query = mysqli_query($conn, "
                    SELECT p.*, 
                        (SELECT image_url FROM product_images WHERE product_id = p.id LIMIT 1) AS image_url
                    FROM products p
                    WHERE p.is_preorder = 1
                    ORDER BY p.id DESC
                    LIMIT 8
                ");
                if (!$query) die("Ошибка запроса: " . mysqli_error($conn));
                while($product = mysqli_fetch_assoc($query)):
                    $is_fav = isFav($conn, $client_id, $product['id']);
              ?>
                <a href="product.php?id=<?= $product['id'] ?>" class="product-card">
                  <div class="product-image">
                    <span class="badge badge-preorder">ПРЕДЗАКАЗ</span>
                    <button class="fav-btn <?= $is_fav ? 'fav-active' : '' ?>"
                            data-id="<?= $product['id'] ?>"
                            title="<?= $is_fav ? 'Убрать из избранного' : 'В избранное' ?>"
                            onclick="event.preventDefault(); event.stopPropagation(); toggleFav(this)">
                        <?= $is_fav ? '♥' : '♡' ?>
                    </button>
                    <img src="admin/<?= $product['image_url'] ?>" alt="<?= htmlspecialchars($product['name']) ?>">
                  </div>
                  <div class="product-info">
                    <h3 class="product-title"><?= $product['name'] ?></h3>
                    <p class="product-brand"><?= $product['brand'] ?></p>
                    <p class="release-date">Выход: <?= date("d.m.Y", strtotime($product['release_date'])) ?></p>
                    <div class="product-bottom">
                      <span class="product-price"><?= number_format($product['price'], 0, '', ' ') ?> ₽</span>
                      <?php if($client_id): ?>
                          <div class="btn-cart" data-id="<?= $product['id'] ?>">Предзаказ</div>
                      <?php else: ?>
                          <div class="btn-cart disabled">Предзаказ</div>
                      <?php endif; ?>
                    </div>
                  </div>
                </a>
              <?php endwhile; ?>
            </div>
          </div>
        </section>

        <section class="category">
          <div class="container">
            <h2 class="section-title">Категории</h2>
            <div class="category-wrapper">
              <a href="catalog.php?category=1" class="category-card">
                <div class="category-image">
                  <img src="img/category_anime.webp" alt="Аниме">
                </div>
                <h3 class="category-name">Аниме</h3>
              </a>
              <a href="catalog.php?category=2" class="category-card">
                <div class="category-image1">
                  <img src="img/category_game.svg" alt="Игры">
                </div>
                <h3 class="category-name">Игры</h3>
              </a>
              <a href="catalog.php?category=3" class="category-card">
                <div class="category-image">
                  <img src="img/category_marvel.svg" alt="marvel">
                </div>
                <h3 class="category-name">MARVEL/DC</h3>
              </a>
              <a href="catalog.php?category=4" class="category-card">
                <div class="category-image1">
                  <img src="img/category_film.svg" alt="Фильмы">
                </div>
                <h3 class="category-name">Фильмы и сериалы</h3>
              </a>
            </div>
          </div>
        </section>

        <section class="advanteges">
          <div class="container">
            <h2 class="section-title">Наши преимущества</h2>
            <div class="advanteges-wrapper">
              <div class="advanteges-card">
                <div class="advanteges-image"><img src="img/original.svg" alt="original"></div>
                <div class="advanteges-name"><h3 class="advanteges-title">Только оригинальная продукция</h3></div>
                <div class="description-advanteges"><p>Мы работаем напрямую с официальными поставщиками и гарантируем подлинность каждой фигурки</p></div>
              </div>
              <div class="advanteges-card">
                <div class="advanteges-image"><img src="img/delivery.svg" alt="delivery"></div>
                <div class="advanteges-name"><h3 class="advanteges-title">Быстрая доставка</h3></div>
                <div class="description-advanteges"><p>Оперативная обработка заказов и удобные способы доставки по всей стране</p></div>
              </div>
              <div class="advanteges-card">
                <div class="advanteges-image"><img src="img/payment.svg" alt="payment"></div>
                <div class="advanteges-name"><h3 class="advanteges-title">Удобная система оплаты</h3></div>
                <div class="description-advanteges"><p>Поддержка банковских карт и онлайн-платежей с безопасной обработкой данных</p></div>
              </div>
              <div class="advanteges-card">
                <div class="advanteges-image"><img src="img/package.svg" alt="package"></div>
                <div class="advanteges-name"><h3 class="advanteges-title">Надежная упаковка</h3></div>
                <div class="description-advanteges"><p>Каждая фигурка тщательно упаковывается для защиты от повреждений при транспортировке</p></div>
              </div>
            </div>
          </div>
        </section>
      </main>

      <?php include("php/footer.php");?>
      <div id="toast-container"></div>
      <script src="js/toast.js"></script>
      <script src="https://cdn.jsdelivr.net/npm/@splidejs/splide@4/dist/js/splide.min.js"></script>
      <script src="js/splide_slider.js"></script>
      <script>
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