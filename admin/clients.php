<?php
require "php/auth.php";
require "php/header.php";
require "php/sidebar.php";

// ИСПРАВЛЕНИЕ: нельзя удалить самого себя и других админов
if (isset($_GET['delete'])) {
    $del_id = (int)$_GET['delete'];
    if ($del_id !== (int)$_SESSION['admin_id']) {
        $target = mysqli_fetch_assoc(mysqli_query($conn, "SELECT role FROM clients WHERE id=$del_id"));
        if ($target && $target['role'] !== 'admin') {
            mysqli_query($conn, "DELETE FROM clients WHERE id=$del_id");
        }
    }
    header("Location: clients.php");
    exit();
}

$result = mysqli_query($conn, "
    SELECT id, first_name, last_name, email, phone, role
    FROM clients
    ORDER BY role DESC, id ASC
");
?>

<h3 class="mb-3">Клиенты</h3>

<table class="table table-bordered table-hover align-middle">
    <thead class="table-dark">
        <tr>
            <th>ID</th>
            <th>Имя</th>
            <th>Email</th>
            <th>Телефон</th>
            <th>Роль</th>
            <th></th>
        </tr>
    </thead>
    <tbody>
    <?php while ($row = mysqli_fetch_assoc($result)): ?>
    <tr>
        <td><?= $row['id'] ?></td>
        <td><?= htmlspecialchars($row['first_name'] . ' ' . $row['last_name']) ?></td>
        <td><?= htmlspecialchars($row['email']) ?></td>
        <td><?= htmlspecialchars($row['phone'] ?? '—') ?></td>
        <td>
            <?php if ($row['role'] === 'admin'): ?>
                <span class="badge bg-dark">Админ</span>
            <?php else: ?>
                <span class="badge bg-secondary">Клиент</span>
            <?php endif; ?>
        </td>
        <td>
            <?php if ($row['role'] !== 'admin'): ?>
                <a href="?delete=<?= $row['id'] ?>" class="btn btn-sm btn-danger"
                   onclick="return confirm('Удалить клиента?')">Удалить</a>
            <?php else: ?>
                <span class="text-muted small">—</span>
            <?php endif; ?>
        </td>
    </tr>
    <?php endwhile; ?>
    </tbody>
</table>

<?php require "php/footer.php"; ?>
