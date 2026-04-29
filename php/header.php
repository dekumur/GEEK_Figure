<?php
include('connect_db.php');
session_start();

$base_url = "http://localhost/GEEK_Figure/";

$cart_count = 0;
if(isset($_SESSION['client_id'])){
    $client_id = (int)$_SESSION['client_id'];
    $result = mysqli_query($conn, "
        SELECT SUM(ci.quantity) as total 
        FROM cart_items ci
        JOIN cart c ON c.id = ci.cart_id
        WHERE c.client_id = $client_id
    ");
    if($result){
        $cart_row = mysqli_fetch_assoc($result);
        $cart_count = (int)($cart_row['total'] ?? 0);
    }
}

// Бренды из БД
$brands_query = mysqli_query($conn, "SELECT DISTINCT brand FROM products WHERE brand IS NOT NULL AND brand != '' ORDER BY brand");
$all_brands = [];
while($b = mysqli_fetch_assoc($brands_query)) $all_brands[] = $b['brand'];
?>

  <header class="header">
    <div class="header__top">
      <div class="container">

        <div class="logo">
          <a href="<?= $base_url ?>index.php">
            <img src="<?= $base_url ?>img/icon.svg" alt="GEEK Figure">
          </a>
        </div>

        <form class="search__form" action="<?= $base_url ?>catalog.php" method="GET" autocomplete="off">
          <input type="text" name="search" id="searchInput" placeholder="Поиск по каталогу">
          <button type="submit">
            <img src="<?= $base_url ?>img/search.svg" alt="search">
          </button>
          <div class="search-results" id="searchResults"></div>
        </form>

        <div class="header__icon">
          <?php if(isset($_SESSION['client_id'])): ?>
            <a href="<?= $base_url ?>favorites.php"><img src="<?= $base_url ?>img/heart.svg" alt="favorites"></a>
            <a href="<?= $base_url ?>account.php"><img src="<?= $base_url ?>img/account.svg" alt="account"></a>
            <a href="<?= $base_url ?>cart.php" class="cart-link">
                <img src="<?= $base_url ?>img/cart.svg" alt="cart">
                <?php if($cart_count > 0): ?>
                    <span class="cart-badge" id="cartBadge"><?= $cart_count ?></span>
                <?php else: ?>
                    <span class="cart-badge" id="cartBadge" style="display:none">0</span>
                <?php endif; ?>
            </a>
          <?php else: ?>
            <a href="<?= $base_url ?>php/login.php" class="auth-btn">Войти</a>
            <a href="<?= $base_url ?>php/register.php" class="reg-btn">Зарегистрироваться</a>
          <?php endif; ?>
        </div>

      </div>
    </div>

    <nav class="nav">
      <div class="container">
        <ul class="menu__list">

          <li class="menu__item menu__item--mega">
            <a href="<?= $base_url ?>catalog.php">Каталог <img src="<?= $base_url ?>img/arrow-down.svg" alt="arrow-down"></a>

            <div class="mega-menu">

              <div class="mega-column">
                <h4>По типу вселенной</h4>

                <div class="mega-group">
                  <h5>Аниме</h5>
                  <ul>
                    <li><a href="<?= $base_url ?>catalog.php?universe=<?= urlencode('Naruto') ?>">Naruto</a></li>
                    <li><a href="<?= $base_url ?>catalog.php?universe=<?= urlencode('One Piece') ?>">One Piece</a></li>
                    <li><a href="<?= $base_url ?>catalog.php?universe=<?= urlencode('Demon Slayer') ?>">Demon Slayer</a></li>
                    <li><a href="<?= $base_url ?>catalog.php?universe=<?= urlencode('Chainsaw Man') ?>">Chainsaw Man</a></li>
                  </ul>
                </div>

                <div class="mega-group">
                  <h5>Игры</h5>
                  <ul>
                    <li><a href="<?= $base_url ?>catalog.php?universe=<?= urlencode('Genshin Impact') ?>">Genshin Impact</a></li>
                    <li><a href="<?= $base_url ?>catalog.php?universe=<?= urlencode('Resident Evil') ?>">Resident Evil</a></li>
                    <li><a href="<?= $base_url ?>catalog.php?universe=<?= urlencode('Silent Hill') ?>">Silent Hill</a></li>
                  </ul>
                </div>

                <div class="mega-group">
                  <h5>Marvel / DC</h5>
                  <ul>
                    <li><a href="<?= $base_url ?>catalog.php?universe=<?= urlencode('Spider-Man') ?>">Spider-Man</a></li>
                    <li><a href="<?= $base_url ?>catalog.php?universe=<?= urlencode('Batman') ?>">Batman</a></li>
                  </ul>
                </div>

                <div class="mega-group">
                  <h5>Фильмы и сериалы</h5>
                  <ul>
                    <li><a href="<?= $base_url ?>catalog.php?universe=<?= urlencode('Stranger Things') ?>">Stranger Things</a></li>
                    <li><a href="<?= $base_url ?>catalog.php?universe=<?= urlencode('Star Wars') ?>">Star Wars</a></li>
                    <li><a href="<?= $base_url ?>catalog.php?universe=<?= urlencode('Harry Potter') ?>">Harry Potter</a></li>
                  </ul>
                </div>

              </div>

              <div class="mega-column">
                <h4>По бренду производителя</h4>
                <ul>
                  <?php foreach($all_brands as $brand): ?>
                    <li>
                      <a href="<?= $base_url ?>catalog.php?brand=<?= urlencode($brand) ?>">
                        <?= htmlspecialchars($brand) ?>
                      </a>
                    </li>
                  <?php endforeach; ?>
                </ul>
              </div>

            </div>
          </li>

          <li class="menu__item"><a href="<?= $base_url ?>catalog.php?type=new">Новинки</a></li>
          <li class="menu__item"><a href="<?= $base_url ?>catalog.php?type=popular">Популярное</a></li>
          <li class="menu__item"><a href="<?= $base_url ?>catalog.php?type=preorder">Предзаказ</a></li>
          <li class="menu__item"><a href="<?= $base_url ?>catalog.php?type=sale">Скидки</a></li>
          <li class="menu__item"><a href="<?= $base_url ?>about_us.php">О нас</a></li>

        </ul>
      </div>
    </nav>
  </header>

  <script>
    const input = document.getElementById("searchInput");
    const results = document.getElementById("searchResults");

    input.addEventListener("keyup", function(){
        let query = this.value;
        if(query.length < 2){
            results.innerHTML = "";
            results.style.display = "none";
            return;
        }
        fetch("php/search.php?q=" + encodeURIComponent(query))
        .then(response => response.text())
        .then(data => {
            results.innerHTML = data;
            results.style.display = "block";
        });
    });

    document.addEventListener("click", function(e){
        if(!e.target.closest(".search__form")){
            results.style.display = "none";
        }
    });
  </script>