<?php
session_start();
require_once "connect_db.php";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $stmt = mysqli_prepare($conn, "SELECT id, password FROM clients WHERE email=? AND role='admin'");
    mysqli_stmt_bind_param($stmt, "s", $_POST['email']);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $admin = mysqli_fetch_assoc($result);

    if ($admin && password_verify($_POST['password'], $admin['password'])) {
        $_SESSION['admin_id'] = $admin['id'];
        header("Location: ../index.php");
        exit();
    } else {
        $error = "Неверный логин или пароль";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container mt-5">
<div class="col-md-4 offset-md-4">
<div class="card p-4">

<h4 class="mb-3">Админ вход</h4>

<?php if(isset($error)) echo "<div class='alert alert-danger'>$error</div>"; ?>

<form method="POST">
<input class="form-control mb-2" type="email" name="email" placeholder="Email" required>
<input class="form-control mb-2" type="password" name="password" placeholder="Пароль" required>
<button class="btn btn-dark w-100">Войти</button>
</form>

</div>
</div>
</div>

</body>
</html>