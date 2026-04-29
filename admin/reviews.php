<?php
require "php/auth.php";
require "php/header.php";
require "php/sidebar.php";

if (isset($_GET['delete'])) {
    mysqli_query($conn, "DELETE FROM reviews WHERE id=" . (int)$_GET['delete']);
    header("Location: reviews.php");
    exit();
}

$filter = $_GET['rating'] ?? '';
$where  = $filter ? "WHERE r.rating = " . (int)$filter : '';

$reviews = mysqli_fetch_all(mysqli_query($conn, "
    SELECT r.*, 
           p.name AS product_name,
           CONCAT(c.first_name, ' ', c.last_name) AS client_name,
           c.email
    FROM reviews r
    LEFT JOIN products p ON r.product_id = p.id
    LEFT JOIN clients c ON r.user_id = c.id
    $where
    ORDER BY r.created_at DESC
"), MYSQLI_ASSOC);
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="mb-0">Отзывы</h3>
    <div>
        <?php foreach (['' => 'Все', 5 => '★★★★★', 4 => '★★★★', 3 => '★★★', 2 => '★★', 1 => '★'] as $val => $label): ?>
            <a href="?rating=<?= $val ?>" class="btn btn-sm <?= $filter == $val ? 'btn-dark' : 'btn-outline-dark' ?> me-1"><?= $label ?></a>
        <?php endforeach; ?>
    </div>
</div>

<table class="table table-bordered table-hover align-middle">
    <thead class="table-dark">
        <tr>
            <th>ID</th>
            <th>Товар</th>
            <th>Клиент</th>
            <th>Оценка</th>
            <th>Отзыв</th>
            <th>Дата</th>
            <th></th>
        </tr>
    </thead>
    <tbody>
    <?php foreach ($reviews as $r): ?>
    <tr>
        <td><?= $r['id'] ?></td>
        <td><?= htmlspecialchars($r['product_name'] ?? '—') ?></td>
        <td>
            <?= htmlspecialchars($r['client_name']) ?>
            <br><small class="text-muted"><?= htmlspecialchars($r['email']) ?></small>
        </td>
        <td>
            <?php
            $stars = $r['rating'] ?? 0;
            echo '<span class="text-warning">' . str_repeat('★', $stars) . '</span>';
            echo '<span class="text-muted">' . str_repeat('★', 5 - $stars) . '</span>';
            ?>
        </td>
        <td style="max-width:300px"><?= nl2br(htmlspecialchars($r['comment'] ?? '—')) ?></td>
        <td><?= date('d.m.Y H:i', strtotime($r['created_at'])) ?></td>
        <td>
            <a href="?delete=<?= $r['id'] ?><?= $filter ? '&rating=' . $filter : '' ?>" 
               class="btn btn-sm btn-danger"
               onclick="return confirm('Удалить отзыв?')">Удалить</a>
        </td>
    </tr>
    <?php endforeach; ?>
    <?php if (empty($reviews)): ?>
        <tr><td colspan="7" class="text-center text-muted">Отзывы не найдены</td></tr>
    <?php endif; ?>
    </tbody>
</table>

<?php require "php/footer.php"; ?>
