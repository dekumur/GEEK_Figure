<?php
require "php/auth.php";
require "php/header.php";
require "php/sidebar.php";

if(isset($_POST['add'])){
    $stmt=mysqli_prepare($conn,"INSERT INTO categories(name) VALUES(?)");
    mysqli_stmt_bind_param($stmt,"s",$_POST['name']);
    mysqli_stmt_execute($stmt);
}

if(isset($_GET['delete'])){
    mysqli_query($conn,"DELETE FROM categories WHERE id=".(int)$_GET['delete']);
}

$result=mysqli_query($conn,"SELECT * FROM categories");
?>

<h3>Категории</h3>

<form method="POST" class="mb-3">
<input class="form-control w-25 d-inline" name="name" placeholder="Название">
<button name="add" class="btn btn-dark">Добавить</button>
</form>

<table class="table table-bordered">
<?php while($row=mysqli_fetch_assoc($result)): ?>
<tr>
<td><?= $row['name'] ?></td>
<td><a href="?delete=<?= $row['id'] ?>" class="btn btn-sm btn-danger">Удалить</a></td>
</tr>
<?php endwhile; ?>
</table>

<?php require "php/footer.php"; ?>