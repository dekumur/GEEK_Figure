<?php
session_start();
include("connect_db.php");

// Проверяем что пользователь прошёл верификацию кода
if (!isset($_SESSION['reset_verified'])) {
    header("Location: forgot_password.php");
    exit();
}

$user_id = (int)$_SESSION['reset_verified'];
$error   = '';

// Получаем имя пользователя
$stmt = $conn->prepare("SELECT first_name FROM clients WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if (!$user) {
    header("Location: forgot_password.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password  = $_POST['password']  ?? '';
    $password2 = $_POST['password2'] ?? '';

    if (empty($password) || empty($password2)) {
        $error = 'Заполните все поля';
    } elseif (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{6,}$/', $password)) {
        $error = 'Пароль не соответствует требованиям';
    } elseif ($password !== $password2) {
        $error = 'Пароли не совпадают';
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE clients SET password = ? WHERE id = ?");
        $stmt->bind_param("si", $hash, $user_id);
        $stmt->execute();

        unset($_SESSION['reset_verified']);
        header("Location: login.php?reset=1");
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/reg-auth.css">
    <link rel="shortcut icon" href="../favicon/diamond_16x16.ico" type="image/x-icon">
    <title>Новый пароль</title>
</head>
<body>
<?php include("header.php"); ?>

<main>
<div class="auth">
  <form class="auth__form" method="POST">
    <h1 class="auth__title">Новый пароль</h1>
    <p style="color:#777;font-size:14px;margin-bottom:20px;text-align:center">
        Придумайте новый пароль для аккаунта.
    </p>

    <?php if ($error): ?>
        <div style="background:#fff0f0;border:1px solid #e63946;color:#c62828;padding:12px 16px;border-radius:8px;margin-bottom:16px;font-size:14px">
            ⚠ <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <label class="auth__label password">
        Новый пароль <span>*</span>
        <div class="password__wrapper">
            <input type="password" name="password" id="newPassword" placeholder="Введите пароль" required>
            <button type="button" class="toggle-pass" data-target="newPassword">
                <img src="<?= $base_url ?>img/eye.svg" alt="eye">
            </button>
        </div>
        <ul class="password-rules">
            <li id="rule-length">Минимум 6 символов</li>
            <li id="rule-lower">Латинская строчная буква (a-z)</li>
            <li id="rule-upper">Латинская заглавная буква (A-Z)</li>
            <li id="rule-digit">Хотя бы одна цифра (0-9)</li>
        </ul>
    </label>

    <label class="auth__label password">
        Подтвердите пароль <span>*</span>
        <div class="password__wrapper">
            <input type="password" name="password2" id="newPassword2" placeholder="Повторите пароль" required>
            <button type="button" class="toggle-pass" data-target="newPassword2">
                <img src="<?= $base_url ?>img/eye.svg" alt="eye">
            </button>
        </div>
    </label>

    <div class="auth__actions auth__actions--center">
        <button class="btn-login" type="submit">Сохранить пароль</button>
    </div>

    <div class="auth__bottom">
        <a href="login.php">← Вернуться ко входу</a>
    </div>
  </form>
</div>
</main>

<?php include("footer.php"); ?>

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

document.getElementById('newPassword').addEventListener('input', function() {
    const val = this.value;
    toggle('rule-length', val.length >= 6);
    toggle('rule-lower',  /[a-z]/.test(val));
    toggle('rule-upper',  /[A-Z]/.test(val));
    toggle('rule-digit',  /\d/.test(val));
});

function toggle(id, valid) {
    document.getElementById(id).classList.toggle('valid', valid);
}
</script>
</body>
</html>