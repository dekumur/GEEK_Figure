<?php
session_start();
include("connect_db.php");

if($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST['email'];
    $password = $_POST['password'];

    if(empty($email) || empty($password)) {
        echo "<script>showToast('Заполните все поля');</script>";
    } else {
        $stmt = $conn->prepare("SELECT id, first_name, last_name, password FROM clients WHERE email=?");
        if($stmt === false) {
            die("Ошибка запроса: " . $conn->error);
        }
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if($result->num_rows === 0) {
            echo "<script>showToast('Пользователь с таким email не найден');</script>";
        } else {
            $user = $result->fetch_assoc();
            if(password_verify($password, $user['password'])) {
                $_SESSION['client_id'] = $user['id'];
                $_SESSION['client_name'] = $user['first_name'];
                echo "<script>window.location.href='../index.php';</script>";
            } else {
                echo "<script>showToast('Неверный логин или пароль');</script>";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
  <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@splidejs/splide@4/dist/css/splide.min.css">
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/reg-auth.css">
    <link type="image/x-icon" href="../favicon/diamond_16x16.ico" rel="shortcut icon">
    <title>Вход</title>
  </head>
<body>
    <?php include("header.php");?>
    <main>
    <div class="auth">
      <form class="auth__form" method="post">

        <h1 class="auth__title">Вход в аккаунт</h1>

        <label class="auth__label">
          Электронная почта <span>*</span>
          <input type="email" name="email" placeholder="Введите эл. почту" required>
        </label>

        <label class="auth__label password">
          Пароль <span>*</span>
          <div class="password__wrapper">
            <input type="password" name="password" id="regPassword" placeholder="Введите пароль" required>
            <button type="button" class="toggle-pass" data-target="regPassword">
              <img src="<?= $base_url ?>img/eye.svg" alt="eye">
            </button>
          </div>
        </label>

        <div class="auth__actions">
          <button class="btn-login" type="submit">Войти</button>

          <label class="remember">
            <input type="checkbox" name="remember">
            <span>Запомнить меня</span>
          </label>
        </div>

        <div class="auth__links">
          <a href="forgot_password.php">Забыли пароль?</a>
          <span>Нет аккаунта?</span>
          <a href="register.php">Зарегистрироваться</a>
        </div>

      </form>
    </div>
    </main>
    <?php include("footer.php");?>
    <div id="toast-container"></div>
    <script src="js/toast.js"></script>
    <script>
    document.querySelectorAll('.toggle-pass').forEach(btn => {
      btn.addEventListener('click', () => {
        const input = document.getElementById(btn.dataset.target);
        const img = btn.querySelector('img');
        if (input.type === 'password') {
          input.type = 'text';
          img.src = "<?= $base_url ?>img/eye-off.svg";
        } else {
          input.type = 'password';
          img.src = "<?= $base_url ?>img/eye.svg";
        }
      });
    });
    </script>
</body>
</html>