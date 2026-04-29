<?php
session_start();
include("connect_db.php");

define('MAIL_HOST',     'smtp.gmail.com');
define('MAIL_PORT',     587);
define('MAIL_USERNAME', 'geekfigurestore.shop@gmail.com');
define('MAIL_PASSWORD', 'vjin bolb ntbu ucnt');
define('MAIL_FROM',     'geekfigurestore.shop@gmail.com');
define('MAIL_NAME',     'GEEK Figure');

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');

    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Введите корректный email';
    } else {
        $stmt = $conn->prepare("SELECT id, first_name FROM clients WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        if (!$user) {
            // Не раскрываем что пользователь не найден — редиректим как будто всё ок
            $_SESSION['reset_pending'] = null;
            header("Location: reset_verify.php");
            exit();
        }

        $code = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);

        $_SESSION['reset_pending'] = [
            'user_id' => $user['id'],
            'email'   => $email,
            'code'    => $code,
            'expires' => time() + 900,
        ];

        require __DIR__ . '/PHPMailer/src/PHPMailer.php';
        require __DIR__ . '/PHPMailer/src/SMTP.php';
        require __DIR__ . '/PHPMailer/src/Exception.php';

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
            $mail->addAddress($email, $user['first_name']);
            $mail->isHTML(true);
            $mail->Subject = 'Сброс пароля — GEEK Figure';
            $mail->Body    = "
                <div style='font-family:Arial,sans-serif;max-width:480px;margin:0 auto;padding:32px;border:1px solid #eee;border-radius:12px'>
                    <h2 style='margin:0 0 8px;font-size:22px'>GEEK Figure</h2>
                    <p style='color:#555;margin:0 0 20px'>Восстановление пароля</p>
                    <p>Привет, <strong>{$user['first_name']}</strong>!</p>
                    <p>Ваш код для сброса пароля:</p>
                    <div style='text-align:center;margin:28px 0'>
                        <span style='font-size:36px;font-weight:800;letter-spacing:10px;color:#111'>{$code}</span>
                    </div>
                    <p style='color:#888;font-size:13px'>Код действителен 15 минут.<br>Если вы не запрашивали сброс — просто проигнорируйте это письмо.</p>
                </div>
            ";
            $mail->send();
            header("Location: reset_verify.php");
            exit();
        } catch (Exception $e) {
            $error = 'Не удалось отправить письмо: ' . $mail->ErrorInfo;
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
    <title>Восстановление пароля</title>
</head>
<body>
<?php include("header.php"); ?>

<main>
<div class="auth">
  <form class="auth__form" method="POST">
    <h1 class="auth__title">Забыли пароль?</h1>
    <p style="color:#777;font-size:14px;margin-bottom:20px;text-align:center">
        Введите email — мы отправим код для сброса пароля.
    </p>

    <?php if ($error): ?>
        <div style="background:#fff0f0;border:1px solid #e63946;color:#c62828;padding:12px 16px;border-radius:8px;margin-bottom:16px;font-size:14px">
            ⚠ <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <label class="auth__label">
        Электронная почта <span>*</span>
        <input type="email" name="email" placeholder="Введите эл. почту"
               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
    </label>

    <div class="auth__actions auth__actions--center">
        <button class="btn-login" type="submit">Получить код</button>
    </div>

    <div class="auth__bottom">
        <a href="login.php">← Вернуться ко входу</a>
    </div>
  </form>
</div>
</main>

<?php include("footer.php"); ?>
</body>
</html>