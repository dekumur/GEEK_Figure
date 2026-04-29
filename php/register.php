<?php
include("connect_db.php");
session_start();

// ============================
// НАСТРОЙКИ ПОЧТЫ (Gmail)
// ============================
define('MAIL_HOST',     'smtp.gmail.com');
define('MAIL_PORT',     587);
define('MAIL_USERNAME', 'geekfigurestore.shop@gmail.com');
define('MAIL_PASSWORD', 'vjin bolb ntbu ucnt');
define('MAIL_FROM',     'geekfigurestore.shop@gmail.com');
define('MAIL_NAME',     'GEEK Figure');
// ============================

function sendVerificationEmail($email, $name, $code) {
    // Подключаем PHPMailer
    require 'PHPMailer/src/PHPMailer.php';
    require 'PHPMailer/src/SMTP.php';
    require 'PHPMailer/src/Exception.php';

    $mail = new PHPMailer\PHPMailer\PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host       = MAIL_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = MAIL_USERNAME;
        $mail->Password   = MAIL_PASSWORD;
        $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = MAIL_PORT;
        $mail->CharSet    = 'UTF-8';

        $mail->setFrom(MAIL_FROM, MAIL_NAME);
        $mail->addAddress($email, $name);

        $mail->isHTML(true);
        $mail->Subject = 'Подтверждение регистрации — GEEK Figure';
        $mail->Body    = "
            <div style='font-family:Arial,sans-serif;max-width:480px;margin:0 auto;padding:32px;border:1px solid #eee;border-radius:12px'>
                <h2 style='margin:0 0 8px;font-size:22px'>GEEK Figure</h2>
                <p style='color:#555;margin:0 0 24px'>Подтверждение регистрации</p>
                <p>Привет, <strong>{$name}</strong>!</p>
                <p>Для завершения регистрации введите код подтверждения:</p>
                <div style='text-align:center;margin:28px 0'>
                    <span style='font-size:36px;font-weight:800;letter-spacing:10px;color:#111'>{$code}</span>
                </div>
                <p style='color:#888;font-size:13px'>Код действителен в течение 15 минут.<br>Если вы не регистрировались — просто проигнорируйте это письмо.</p>
            </div>
        ";

        $mail->send();
        return true;
    } catch (Exception $e) {
        return false;
    }
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $first_name = trim($_POST['first_name']);
    $last_name  = trim($_POST['last_name']);
    $email      = trim($_POST['email']);
    $password   = $_POST['password'];
    $password2  = $_POST['password2'];

    if (empty($first_name) || empty($last_name) || empty($email) || empty($password) || empty($password2)) {
        $error = 'Заполните все поля';
    } elseif (!preg_match('/^[А-Яа-яЁё\-]+$/u', $first_name)) {
        $error = 'Имя должно содержать только русские буквы';
    } elseif (!preg_match('/^[А-Яа-яЁё\-]+$/u', $last_name)) {
        $error = 'Фамилия должна содержать только русские буквы';
    } elseif (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{6,}$/', $password)) {
        $error = 'Пароль не соответствует требованиям';
    } elseif ($password !== $password2) {
        $error = 'Пароли не совпадают';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Некорректный email';
    } else {
        // Проверяем существующий email
        $stmt = $conn->prepare("SELECT id FROM clients WHERE email=?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $error = 'Пользователь с таким email уже существует';
        } else {
            // Генерируем 6-значный код
            $code = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);

            // Сохраняем данные в сессию
            $_SESSION['reg_pending'] = [
                'first_name' => $first_name,
                'last_name'  => $last_name,
                'email'      => $email,
                'password'   => password_hash($password, PASSWORD_DEFAULT),
                'code'       => $code,
                'expires'    => time() + 900, // 15 минут
            ];

            // Отправляем письмо
            $sent = sendVerificationEmail($email, $first_name, $code);

            if ($sent) {
                header("Location: verify_email.php");
                exit();
            } else {
                $error = 'Не удалось отправить письмо. Проверьте настройки почты.';
            }
        }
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
    <title>Регистрация</title>
</head>
<body>
<?php include("header.php"); ?>

<main>
<div class="auth">
  <form class="auth__form" method="post">
    <h1 class="auth__title">Регистрация</h1>

    <?php if (!empty($error)): ?>
        <div style="background:#fff0f0;border:1px solid #e63946;color:#c62828;padding:12px 16px;border-radius:8px;margin-bottom:16px;font-size:14px">
            ⚠ <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <label class="auth__label">Имя <span>*</span>
      <input type="text" name="first_name" placeholder="Введите имя"
             value="<?= htmlspecialchars($_POST['first_name'] ?? '') ?>" required>
    </label>

    <label class="auth__label">Фамилия <span>*</span>
      <input type="text" name="last_name" placeholder="Введите фамилию"
             value="<?= htmlspecialchars($_POST['last_name'] ?? '') ?>" required>
    </label>

    <label class="auth__label">Электронная почта <span>*</span>
      <input type="email" name="email" placeholder="Введите эл. почту"
             value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
    </label>

    <label class="auth__label password">Пароль <span>*</span>
      <div class="password__wrapper">
        <input type="password" name="password" id="regPassword" placeholder="Введите пароль" required>
        <button type="button" class="toggle-pass" data-target="regPassword">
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

    <label class="auth__label">Подтвердите пароль <span>*</span>
      <input type="password" name="password2" id="regPassword2" placeholder="Подтвердите пароль" required>
    </label>

    <label class="agree">
      <input type="checkbox" required>
      <span>Я согласен с <a href="#">политикой конфиденциальности</a></span>
    </label>

    <div class="auth__actions auth__actions--center">
      <button class="btn-login" type="submit">Зарегистрироваться</button>
    </div>

    <div class="auth__bottom">Уже есть аккаунт? <a href="login.php">Войти</a></div>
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

const passInput = document.getElementById('regPassword');
passInput.addEventListener('input', function() {
    const val = this.value;
    toggle('rule-length', val.length >= 6);
    toggle('rule-lower', /[a-z]/.test(val));
    toggle('rule-upper', /[A-Z]/.test(val));
    toggle('rule-digit', /\d/.test(val));
});

function toggle(id, valid) {
    document.getElementById(id).classList.toggle('valid', valid);
}

['first_name', 'last_name'].forEach(name => {
    const input = document.querySelector(`input[name="${name}"]`);
    input.addEventListener('input', function() {
        this.value = this.value.replace(/[^А-Яа-яЁё\-\s]/gu, '');
    });
});
</script>
</body>
</html>