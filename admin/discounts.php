<?php
require "php/auth.php";
require "php/header.php";
require "php/sidebar.php";

if (isset($_POST['add'])) {
    $product_id       = (int)$_POST['product_id'];
    $discount_percent = (int)$_POST['discount_percent'];
    $start_date       = $_POST['start_date'] ?: null;
    $end_date         = $_POST['end_date'] ?: null;

    $stmt = mysqli_prepare($conn, "INSERT INTO discounts (product_id, discount_percent, start_date, end_date) VALUES (?,?,?,?)");
    mysqli_stmt_bind_param($stmt, "iiss", $product_id, $discount_percent, $start_date, $end_date);
    mysqli_stmt_execute($stmt);

    // Просто ставим флаг
    mysqli_query($conn, "UPDATE products SET is_sale = 1 WHERE id = $product_id");

    header("Location: discounts.php");
    exit();
}

if (isset($_GET['delete'])) {
    $del_id = (int)$_GET['delete'];

    $row = mysqli_fetch_assoc(mysqli_query($conn, "SELECT product_id FROM discounts WHERE id=$del_id"));
    mysqli_query($conn, "DELETE FROM discounts WHERE id=$del_id");

    if($row){
        $pid = (int)$row['product_id'];
        // Снимаем флаг только если у товара больше нет скидок
        $check = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM discounts WHERE product_id=$pid"));
        if($check['c'] == 0){
            mysqli_query($conn, "UPDATE products SET is_sale = 0 WHERE id = $pid");
        }
    }

    header("Location: discounts.php");
    exit();
}

$discounts = mysqli_fetch_all(mysqli_query($conn, "
    SELECT d.*, p.name AS product_name, p.price
    FROM discounts d
    LEFT JOIN products p ON d.product_id = p.id
    ORDER BY d.id DESC
"), MYSQLI_ASSOC);

$products = mysqli_fetch_all(mysqli_query($conn, "SELECT id, name, price FROM products ORDER BY name"), MYSQLI_ASSOC);

$today = date('Y-m-d');
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="mb-0">Скидки</h3>
</div>

<!-- Форма добавления -->
<div class="card p-3 mb-4">
    <h5 class="mb-3">Добавить скидку</h5>
    <form method="POST" class="row g-3">
        <div class="col-md-4">
            <label class="form-label">Товар *</label>
            <select class="form-select" name="product_id" required>
                <option value="">— выберите товар —</option>
                <?php foreach ($products as $p): ?>
                    <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['name']) ?> (<?= number_format($p['price'], 2) ?> ₽)</option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label">Скидка (%) *</label>
            <input class="form-control" name="discount_percent" type="number" min="1" max="99" required placeholder="10">
        </div>
        <div class="col-md-2">
            <label class="form-label">Начало</label>
            <input class="form-control" name="start_date" type="date" value="<?= $today ?>">
        </div>
        <div class="col-md-2">
            <label class="form-label">Конец</label>
            <input class="form-control" name="end_date" type="date">
        </div>
        <div class="col-md-2 d-flex align-items-end">
            <button name="add" class="btn btn-dark w-100">Добавить</button>
        </div>
    </form>
</div>

<!-- Таблица скидок -->
<table class="table table-bordered table-hover align-middle">
    <thead class="table-dark">
        <tr>
            <th>ID</th>
            <th>Товар</th>
            <th>Цена</th>
            <th>Скидка</th>
            <th>Цена со скидкой</th>
            <th>Начало</th>
            <th>Конец</th>
            <th>Статус</th>
            <th></th>
        </tr>
    </thead>
    <tbody>
    <?php foreach ($discounts as $d):
        $discounted_price = $d['price'] * (1 - $d['discount_percent'] / 100);
        $is_active = (!$d['start_date'] || $d['start_date'] <= $today) && (!$d['end_date'] || $d['end_date'] >= $today);
    ?>
    <tr>
        <td><?= $d['id'] ?></td>
        <td><?= htmlspecialchars($d['product_name'] ?? '—') ?></td>
        <td><?= number_format($d['price'], 2) ?> ₽</td>
        <td><span class="badge bg-danger"><?= $d['discount_percent'] ?>%</span></td>
        <td><strong><?= number_format($discounted_price, 2) ?> ₽</strong></td>
        <td><?= $d['start_date'] ?? '—' ?></td>
        <td><?= $d['end_date'] ?? '—' ?></td>
        <td>
            <?php if ($is_active): ?>
                <span class="badge bg-success">Активна</span>
            <?php else: ?>
                <span class="badge bg-secondary">Неактивна</span>
            <?php endif; ?>
        </td>
        <td>
            <a href="?delete=<?= $d['id'] ?>" class="btn btn-sm btn-danger"
               onclick="return confirm('Удалить скидку?')">Удалить</a>
        </td>
    </tr>
    <?php endforeach; ?>
    <?php if (empty($discounts)): ?>
        <tr><td colspan="9" class="text-center text-muted">Скидки не найдены</td></tr>
    <?php endif; ?>
    </tbody>
</table>

<?php require "php/footer.php"; ?>
