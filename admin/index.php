<?php
include("php/connect_db.php");
require "php/auth.php";
require "php/header.php";
require "php/sidebar.php";

function statusLabel($status) {
    $labels = [
        'pending'   => 'Ожидает оплаты',
        'paid'      => 'Оплачен',
        'shipped'   => 'Отправлен',
        'completed' => 'Доставлен',
        'cancelled' => 'Отменён',
    ];
    return $labels[$status] ?? $status;
}

$users    = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM clients WHERE role='client'"))[0];
$orders   = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM orders"))[0];
$products = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM products"))[0];
$revenue  = mysqli_fetch_row(mysqli_query($conn, "SELECT COALESCE(SUM(total_price),0) FROM orders WHERE status='completed'"))[0];
$pending  = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM orders WHERE status='pending'"))[0];
$low_stock = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM products WHERE stock < 5"))[0];
$returns_pending = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM returns WHERE status='pending'"))[0];

$recent_orders = mysqli_fetch_all(mysqli_query($conn, "
    SELECT o.id, o.total_price, o.status, o.created_at,
           CONCAT(c.first_name, ' ', c.last_name) AS client_name
    FROM orders o
    LEFT JOIN clients c ON o.client_id = c.id
    ORDER BY o.created_at DESC
    LIMIT 5
"), MYSQLI_ASSOC);
?>

<h3 class="mb-4">Dashboard</h3>

<!-- Метрики -->
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card p-3 border-start border-dark border-3">
            <div class="text-muted small">Клиенты</div>
            <div class="fs-3 fw-semibold"><?= $users ?></div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card p-3 border-start border-primary border-3">
            <div class="text-muted small">Заказы всего</div>
            <div class="fs-3 fw-semibold"><?= $orders ?></div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card p-3 border-start border-success border-3">
            <div class="text-muted small">Выручка (завершённые)</div>
            <div class="fs-3 fw-semibold"><?= number_format($revenue, 0, '.', ' ') ?> ₽</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card p-3 border-start border-warning border-3">
            <div class="text-muted small">Товаров в каталоге</div>
            <div class="fs-3 fw-semibold"><?= $products ?></div>
        </div>
    </div>
</div>

<!-- Предупреждения -->
<div class="row g-3 mb-4">
    <?php if ($pending > 0): ?>
    <div class="col-md-4">
        <div class="alert alert-warning mb-0">
            ⏳ <strong><?= $pending ?></strong> заказов ожидают обработки
            <a href="orders.php" class="alert-link ms-2">Перейти →</a>
        </div>
    </div>
    <?php endif; ?>
    <?php if ($low_stock > 0): ?>
    <div class="col-md-4">
        <div class="alert alert-danger mb-0">
            📦 <strong><?= $low_stock ?></strong> товаров заканчиваются (менее 5 шт.)
            <a href="products.php" class="alert-link ms-2">Перейти →</a>
        </div>
    </div>
    <?php endif; ?>
    <?php if ($returns_pending > 0): ?>
    <div class="col-md-4">
        <div class="alert alert-info mb-0">
            🔄 <strong><?= $returns_pending ?></strong> возврата ожидают решения
            <a href="returns.php" class="alert-link ms-2">Перейти →</a>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- Последние заказы -->
<h5 class="mb-2">Последние заказы</h5>
<table class="table table-bordered table-hover">
    <thead class="table-dark">
        <tr><th>ID</th><th>Клиент</th><th>Сумма</th><th>Статус</th><th>Дата</th></tr>
    </thead>
    <tbody>
    <?php foreach ($recent_orders as $o):
        $badge = [
            'pending'   => 'bg-warning text-dark',
            'paid'      => 'bg-info text-dark',
            'shipped'   => 'bg-primary',
            'completed' => 'bg-success',
            'cancelled' => 'bg-danger',
        ][$o['status']] ?? 'bg-secondary';
    ?>
    <tr>
        <td>#<?= $o['id'] ?></td>
        <td><?= htmlspecialchars($o['client_name']) ?></td>
        <td><?= number_format($o['total_price'], 2) ?> ₽</td>
        <td><span class="badge <?= $badge ?>"><?= statusLabel($o['status']) ?></span></td>
        <td><?= date('d.m.Y H:i', strtotime($o['created_at'])) ?></td>
    </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<a href="orders.php" class="btn btn-outline-dark btn-sm">Все заказы →</a>

<?php require "php/footer.php"; ?>
