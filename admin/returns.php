<?php
require "php/auth.php";
require "php/header.php";
require "php/sidebar.php";

if (isset($_POST['status'])) {
    $stmt = mysqli_prepare($conn, "UPDATE returns SET status=? WHERE id=?");
    mysqli_stmt_bind_param($stmt, "si", $_POST['status'], $_POST['id']);
    mysqli_stmt_execute($stmt);
    header("Location: returns.php");
    exit();
}

$filter = $_GET['status'] ?? '';
$where  = $filter ? "WHERE r.status = '" . mysqli_real_escape_string($conn, $filter) . "'" : '';

$returns = mysqli_fetch_all(mysqli_query($conn, "
    SELECT r.*,
           o.total_price,
           CONCAT(c.first_name, ' ', c.last_name) AS client_name,
           c.email
    FROM returns r
    LEFT JOIN orders o ON r.order_id = o.id
    LEFT JOIN clients c ON o.client_id = c.id
    $where
    ORDER BY r.created_at DESC
"), MYSQLI_ASSOC);
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="mb-0">Возвраты</h3>
    <div>
        <?php foreach (['' => 'Все', 'pending' => 'Ожидают', 'approved' => 'Одобрены', 'rejected' => 'Отклонены'] as $val => $label): ?>
            <a href="?status=<?= $val ?>" class="btn btn-sm <?= $filter === $val ? 'btn-dark' : 'btn-outline-dark' ?> me-1"><?= $label ?></a>
        <?php endforeach; ?>
    </div>
</div>

<table class="table table-bordered table-hover align-middle">
    <thead class="table-dark">
        <tr>
            <th>ID</th>
            <th>Заказ</th>
            <th>Клиент</th>
            <th>Сумма заказа</th>
            <th>Причина</th>
            <th>Статус</th>
            <th>Дата</th>
            <th>Изменить статус</th>
        </tr>
    </thead>
    <tbody>
    <?php foreach ($returns as $r): ?>
    <tr>
        <td><?= $r['id'] ?></td>
        <td>#<?= $r['order_id'] ?></td>
        <td>
            <?= htmlspecialchars($r['client_name']) ?>
            <br><small class="text-muted"><?= htmlspecialchars($r['email']) ?></small>
        </td>
        <td><?= number_format($r['total_price'], 2) ?> ₽</td>
        <td style="max-width:250px"><?= nl2br(htmlspecialchars($r['reason'] ?? '—')) ?></td>
        <td>
            <?php
            $badges = [
                'pending'  => 'bg-warning text-dark',
                'approved' => 'bg-success',
                'rejected' => 'bg-danger',
            ];
            $labels = ['pending' => 'Ожидает', 'approved' => 'Одобрен', 'rejected' => 'Отклонён'];
            $class  = $badges[$r['status']] ?? 'bg-secondary';
            $label  = $labels[$r['status']] ?? $r['status'];
            ?>
            <span class="badge <?= $class ?>"><?= $label ?></span>
        </td>
        <td><?= date('d.m.Y H:i', strtotime($r['created_at'])) ?></td>
        <td>
            <?php if ($r['status'] === 'pending'): ?>
            <form method="POST" class="d-flex gap-1">
                <input type="hidden" name="id" value="<?= $r['id'] ?>">
                <button name="status" value="approved" class="btn btn-sm btn-success">Одобрить</button>
                <button name="status" value="rejected" class="btn btn-sm btn-danger">Отклонить</button>
            </form>
            <?php else: ?>
                <span class="text-muted">—</span>
            <?php endif; ?>
        </td>
    </tr>
    <?php endforeach; ?>
    <?php if (empty($returns)): ?>
        <tr><td colspan="8" class="text-center text-muted">Возвраты не найдены</td></tr>
    <?php endif; ?>
    </tbody>
</table>

<?php require "php/footer.php"; ?>
