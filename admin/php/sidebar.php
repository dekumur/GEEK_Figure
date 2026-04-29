<?php
$current = basename($_SERVER['PHP_SELF']);
function nav_link($file, $label, $current) {
    $active = $current === $file ? 'fw-semibold' : 'text-white-50';
    echo "<li class='nav-item'><a class='nav-link text-white $active' href='$file'>$label</a></li>";
}
?>
<div class="col-md-2 bg-dark min-vh-100 p-3">
    <h5 class="text-white mb-4">⚙ ADMIN</h5>
    <ul class="nav flex-column gap-1">
        <?php nav_link('index.php',      '📊 Dashboard',    $current); ?>
        <?php nav_link('products.php',   '📦 Товары',       $current); ?>
        <?php nav_link('categories.php', '🗂 Категории',     $current); ?>
        <?php nav_link('orders.php',     '🛒 Заказы',       $current); ?>
        <?php nav_link('clients.php',    '👥 Клиенты',      $current); ?>
        <?php nav_link('discounts.php',  '🏷 Скидки',       $current); ?>
        <?php nav_link('reviews.php',    '⭐ Отзывы',       $current); ?>
        <?php nav_link('returns.php',    '🔄 Возвраты',     $current); ?>
        <?php nav_link('preorders.php',  '📅 Предзаказы',   $current); ?>
        <?php nav_link('suppliers.php',  '🚚 Поставщики',   $current); ?>
        <li class="nav-item mt-3">
            <a class="nav-link text-danger" href="php/logout.php">🚪 Выход</a>
        </li>
    </ul>
</div>

<div class="col-md-10 p-4">
