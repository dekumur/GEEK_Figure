<?php
require "php/auth.php";
require "php/header.php";
require "php/sidebar.php";

if (isset($_POST['add'])) {
    $stmt = mysqli_prepare($conn, "INSERT INTO suppliers(name) VALUES(?)");
    mysqli_stmt_bind_param($stmt, "s", $_POST['name']);
    mysqli_stmt_execute($stmt);
    header("Location: suppliers.php");
    exit();
}

if (isset($_GET['delete'])) {
    mysqli_query($conn, "DELETE FROM suppliers WHERE id=" . (int)$_GET['delete']);
    header("Location: suppliers.php");
    exit();
}

$result = mysqli_query($conn, "
    SELECT s.*, COUNT(p.id) AS products_count
    FROM suppliers s
    LEFT JOIN products p ON p.supplier_id = s.id
    GROUP BY s.id
    ORDER BY s.name
");
?>

<h3 class="mb-3">Поставщики</h3>  <!-- ИСПРАВЛЕНО: было "Категории" -->

<form method="POST" class="mb-3 d-flex gap-2">
    <input class="form-control w-25" name="name" placeholder="Название поставщика" required>
    <button name="add" class="btn btn-dark">Добавить</button>
</form>

<table class="table table-bordered table-hover">
    <thead class="table-dark">
        <tr>
            <th>ID</th>
            <th>Название</th>
            <th>Товаров</th>
            <th></th>
        </tr>
    </thead>
    <tbody>
    <?php while ($row = mysqli_fetch_assoc($result)): ?>
    <tr>
        <td><?= $row['id'] ?></td>
        <td><?= htmlspecialchars($row['name']) ?></td>
        <td><span class="badge bg-secondary"><?= $row['products_count'] ?></span></td>
        <td>
            <?php if ($row['products_count'] == 0): ?>
                <a href="?delete=<?= $row['id'] ?>" class="btn btn-sm btn-danger"
                   onclick="return confirm('Удалить поставщика?')">Удалить</a>
            <?php else: ?>
                <span class="text-muted small">Есть товары</span>
            <?php endif; ?>
        </td>
    </tr>
    <?php endwhile; ?>
    </tbody>
</table>

<?php require "php/footer.php"; ?>
