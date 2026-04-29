<?php
require "php/auth.php";
require "php/header.php";
require "php/sidebar.php";

$preorders = mysqli_fetch_all(mysqli_query($conn, "
    SELECT pr.*,
           p.name AS product_name,
           p.release_date,
           CONCAT(c.first_name, ' ', c.last_name) AS client_name,
           c.email
    FROM preorders pr
    LEFT JOIN products p ON pr.product_id = p.id
    LEFT JOIN clients c ON pr.client_id = c.id
    ORDER BY pr.preorder_date DESC
"), MYSQLI_ASSOC);
?>

<h3 class="mb-3">Предзаказы</h3>

<table class="table table-bordered table-hover align-middle">
    <thead class="table-dark">
        <tr>
            <th>ID</th>
            <th>Товар</th>
            <th>Ожид. выход</th>
            <th>Клиент</th>
            <th>Дата предзаказа</th>
            <th>Связанный заказ</th>
        </tr>
    </thead>
    <tbody>
    <?php foreach ($preorders as $p): ?>
    <tr>
        <td><?= $p['id'] ?></td>
        <td><?= htmlspecialchars($p['product_name'] ?? '—') ?></td>
        <td>
            <?php if ($p['release_date']): ?>
                <?= date('d.m.Y', strtotime($p['release_date'])) ?>
            <?php else: ?>
                <span class="text-muted">—</span>
            <?php endif; ?>
        </td>
        <td>
            <?= htmlspecialchars($p['client_name']) ?>
            <br><small class="text-muted"><?= htmlspecialchars($p['email']) ?></small>
        </td>
        <td><?= date('d.m.Y H:i', strtotime($p['preorder_date'])) ?></td>
        <td>
            <?php if ($p['order_id']): ?>
                <a href="orders.php" class="badge bg-dark text-decoration-none">#<?= $p['order_id'] ?></a>
            <?php else: ?>
                <span class="badge bg-secondary">Нет заказа</span>
            <?php endif; ?>
        </td>
    </tr>
    <?php endforeach; ?>
    <?php if (empty($preorders)): ?>
        <tr><td colspan="6" class="text-center text-muted">Предзаказы не найдены</td></tr>
    <?php endif; ?>
    </tbody>
</table>

<?php require "php/footer.php"; ?>
