<?php
// ==================== orders.php ====================
// ИСПРАВЛЕНИЕ: select показывает текущий статус заказа
require "php/auth.php";
require "php/header.php";
require "php/sidebar.php";

if (isset($_POST['status'])) {
    $stmt = mysqli_prepare($conn, "UPDATE orders SET status=? WHERE id=?");
    mysqli_stmt_bind_param($stmt, "si", $_POST['status'], $_POST['id']);
    mysqli_stmt_execute($stmt);
    header("Location: orders.php");
    exit();
}

$statuses = ['pending', 'paid', 'shipped', 'completed', 'cancelled'];
$filter   = $_GET['status'] ?? '';
$where    = $filter ? "WHERE orders.status='" . mysqli_real_escape_string($conn, $filter) . "'" : '';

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

$result = mysqli_query($conn, "
    SELECT orders.*, 
           CONCAT(c.first_name, ' ', c.last_name) AS client_name,
           c.email
    FROM orders
    LEFT JOIN clients c ON orders.client_id = c.id
    $where
    ORDER BY orders.created_at DESC
");
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="mb-0">Заказы</h3>
    <div>
        <a href="orders.php" class="btn btn-sm <?= !$filter ? 'btn-dark' : 'btn-outline-dark' ?> me-1">Все</a>
        <?php foreach ($statuses as $s): ?>
            <a href="?status=<?= $s ?>" class="btn btn-sm <?= $filter === $s ? 'btn-dark' : 'btn-outline-dark' ?> me-1"><?= statusLabel($s) ?></a>
        <?php endforeach; ?>
    </div>
</div>

<table class="table table-bordered table-hover align-middle">
    <thead class="table-dark">
        <tr>
            <th>ID</th>
            <th>Клиент</th>
            <th>Сумма</th>
            <th>Статус</th>
            <th>Дата</th>
            <th>Изменить статус</th>
        </tr>
    </thead>
    <tbody>
    <?php while ($row = mysqli_fetch_assoc($result)):
        $badge = [
            'pending'   => 'bg-warning text-dark',
            'paid'      => 'bg-info text-dark',
            'shipped'   => 'bg-primary',
            'completed' => 'bg-success',
            'cancelled' => 'bg-danger',
        ][$row['status']] ?? 'bg-secondary';
    ?>
    <tr>
        <td>#<?= $row['id'] ?></td>
        <td>
            <?= htmlspecialchars($row['client_name']) ?>
            <br><small class="text-muted"><?= htmlspecialchars($row['email']) ?></small>
        </td>
        <td><?= number_format($row['total_price'], 2) ?> ₽</td>
        <td><span class="badge <?= $badge ?>"><?= statusLabel($row['status']) ?></span></span></td>
        <td><?= date('d.m.Y H:i', strtotime($row['created_at'])) ?></td>
        <td>
            <form method="POST" class="d-flex gap-1">
                <input type="hidden" name="id" value="<?= $row['id'] ?>">
                <select name="status" class="form-select form-select-sm"> <!-- ← эта строка пропала -->
                    <?php foreach ($statuses as $s): ?>
                        <option value="<?= $s ?>" <?= $row['status'] === $s ? 'selected' : '' ?>>
                            <?= statusLabel($s) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button class="btn btn-dark btn-sm">OK</button>
            </form>
        </td>
    </tr>
    <?php endwhile; ?>
    </tbody>
</table>

<?php require "php/footer.php"; ?>
