<?php
include("connect_db.php");
session_start();

// Если нет данных регистрации — на страницу регистрации
if (!isset($_SESSION['reg_pending'])) {
    header("Location: register.php");
    exit();
}

$pending = $_SESSION['reg_pending'];
$error   = '';
$success = '';

// Скрываем email — показываем только первые 3 символа и домен
$email = $pending['email'];
$parts = explode('@', $email);
$hidden_email = substr($parts[0], 0, 3) . str_repeat('*', max(0, strlen($parts[0]) - 3)) . '@' . $parts[1];

// Обработка формы
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Повторная отправка кода
    if (isset($_POST['resend'])) {
        // Генерируем новый код
        $new_code = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
        $_SESSION['reg_pending']['code']    = $new_code;
        $_SESSION['reg_pending']['expires'] = time() + 900;

        require 'PHPMailer/src/PHPMailer.php';
        require 'PHPMailer/src/SMTP.php';
        require 'PHPMailer/src/Exception.php';

        $mail = new PHPMailer\PHPMailer\PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host       = 'smtp.gmail.com';
            $mail->SMTPAuth   = true;
            $mail->Username   = 'geekfigurestore.shop@gmail.com';
            $mail->Password   = 'vjin bolb ntbu ucnt';
            $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = 587;
            $mail->CharSet    = 'UTF-8';
            $mail->setFrom('geekfigurestore.shop@gmail.com', 'GEEK Figure');
            $mail->addAddress($pending['email'], $pending['first_name']);
            $mail->isHTML(true);
            $mail->Subject = 'Новый код подтверждения — GEEK Figure';
            $mail->Body    = "
                <div style='font-family:Arial,sans-serif;max-width:480px;margin:0 auto;padding:32px;border:1px solid #eee;border-radius:12px'>
                    <h2 style='margin:0 0 8px'>GEEK Figure</h2>
                    <p>Ваш новый код подтверждения:</p>
                    <div style='text-align:center;margin:28px 0'>
                        <span style='font-size:36px;font-weight:800;letter-spacing:10px;color:#111'>{$new_code}</span>
                    </div>
                    <p style='color:#888;font-size:13px'>Код действителен 15 минут.</p>
                </div>
            ";
            $mail->send();
            $success = 'Новый код отправлен на вашу почту';
        } catch (Exception $e) {
            $error = 'Не удалось отправить письмо';
        }

    } else {
        // Проверка кода
        $entered_code = trim($_POST['code'] ?? '');

        if (time() > $pending['expires']) {
            $error = 'Код истёк. Запросите новый.';
        } elseif (empty($entered_code)) {
            $error = 'Введите код из письма';
        } elseif ($entered_code !== $pending['code']) {
            $error = 'Неверный код. Попробуйте ещё раз.';
        } else {
            // Код верный — создаём аккаунт
            $stmt = $conn->prepare("INSERT INTO clients (first_name, last_name, email, password) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssss",
                $pending['first_name'],
                $pending['last_name'],
                $pending['email'],
                $pending['password']
            );

            if ($stmt->execute()) {
                unset($_SESSION['reg_pending']);
                // Автоматически входим
                $_SESSION['client_id'] = $conn->insert_id;
                header("Location: ../index.php?registered=1");
                exit();
            } else {
                $error = 'Ошибка создания аккаунта. Попробуйте позже.';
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
    <title>Подтверждение email</title>
    <style>
        .verify-box {
            max-width: 420px;
            margin: 60px auto;
            padding: 40px;
            border: 1px solid #e0e0e0;
            border-radius: 16px;
            text-align: center;
        }
        .verify-icon { font-size: 52px; margin-bottom: 16px; }
        .verify-box h1 { font-size: 22px; margin: 0 0 8px; }
        .verify-box p { color: #777; font-size: 14px; margin: 0 0 28px; line-height: 1.6; }
        .verify-box strong { color: #111; }

        .code-inputs {
            display: flex;
            gap: 10px;
            justify-content: center;
            margin-bottom: 24px;
        }
        .code-inputs input {
            width: 48px;
            height: 56px;
            text-align: center;
            font-size: 24px;
            font-weight: 700;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            outline: none;
            transition: border 0.2s;
            font-family: monospace;
        }
        .code-inputs input:focus { border-color: #111; }
        .code-inputs input.filled { border-color: #127FB2; }

        .btn-verify {
            width: 100%;
            padding: 14px;
            background: #111;
            color: #fff;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.2s;
            margin-bottom: 14px;
        }
        .btn-verify:hover { background: #333; }

        .resend-row { font-size: 13px; color: #888; }
        .resend-row button {
            background: none;
            border: none;
            color: #127FB2;
            cursor: pointer;
            font-size: 13px;
            padding: 0;
            text-decoration: underline;
        }
        .resend-row button:disabled { color: #aaa; cursor: not-allowed; text-decoration: none; }

        .alert-error {
            background: #fff0f0;
            border: 1px solid #e63946;
            color: #c62828;
            padding: 10px 14px;
            border-radius: 8px;
            font-size: 14px;
            margin-bottom: 16px;
        }
        .alert-success {
            background: #f0fff4;
            border: 1px solid #2e7d32;
            color: #2e7d32;
            padding: 10px 14px;
            border-radius: 8px;
            font-size: 14px;
            margin-bottom: 16px;
        }

        .timer { font-size: 13px; color: #aaa; margin-top: 8px; }
        .change-email { font-size: 13px; color: #888; margin-top: 16px; }
        .change-email a { color: #127FB2; }
    </style>
</head>
<body>
<?php include("header.php"); ?>

<main>
<div class="verify-box">
    <div class="verify-icon">📧</div>
    <h1>Проверьте почту</h1>
    <p>Мы отправили 6-значный код на<br><strong><?= htmlspecialchars($hidden_email) ?></strong></p>

    <?php if ($error): ?>
        <div class="alert-error">⚠ <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
        <div class="alert-success">✓ <?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <form method="POST" id="verifyForm">
        <input type="hidden" name="code" id="codeHidden">

        <div class="code-inputs" id="codeInputs">
            <?php for($i = 0; $i < 6; $i++): ?>
                <input type="text" maxlength="1" class="code-digit" inputmode="numeric" pattern="[0-9]">
            <?php endfor; ?>
        </div>

        <button type="submit" class="btn-verify">Подтвердить</button>
    </form>

    <div class="resend-row">
        Не получили письмо?
        <form method="POST" style="display:inline">
            <button type="submit" name="resend" id="resendBtn">Отправить снова</button>
        </form>
    </div>
    <div class="timer" id="timerText"></div>

    <div class="change-email">
        <a href="register.php">← Изменить email</a>
    </div>
</div>
</main>

<?php include("footer.php"); ?>

<script>
// Автопереход между полями кода
const digits = document.querySelectorAll('.code-digit');
const hiddenInput = document.getElementById('codeHidden');

digits.forEach((input, index) => {
    input.addEventListener('input', function() {
        this.value = this.value.replace(/\D/g, '');
        if (this.value && index < digits.length - 1) {
            digits[index + 1].focus();
        }
        this.classList.toggle('filled', !!this.value);
        updateHidden();
    });

    input.addEventListener('keydown', function(e) {
        if (e.key === 'Backspace' && !this.value && index > 0) {
            digits[index - 1].focus();
            digits[index - 1].value = '';
            digits[index - 1].classList.remove('filled');
            updateHidden();
        }
    });

    // Вставка кода из буфера
    input.addEventListener('paste', function(e) {
        const pasted = e.clipboardData.getData('text').replace(/\D/g, '');
        if (pasted.length === 6) {
            e.preventDefault();
            digits.forEach((d, i) => {
                d.value = pasted[i] || '';
                d.classList.toggle('filled', !!d.value);
            });
            updateHidden();
            digits[5].focus();
        }
    });
});

function updateHidden() {
    hiddenInput.value = Array.from(digits).map(d => d.value).join('');
}

// Таймер повторной отправки (60 секунд)
let seconds = 60;
const resendBtn = document.getElementById('resendBtn');
const timerText = document.getElementById('timerText');

resendBtn.disabled = true;

const timer = setInterval(() => {
    seconds--;
    timerText.textContent = `Повторная отправка через ${seconds} сек.`;
    if (seconds <= 0) {
        clearInterval(timer);
        timerText.textContent = '';
        resendBtn.disabled = false;
    }
}, 1000);

// Автосабмит при вводе 6 цифр
digits[5].addEventListener('input', function() {
    if (hiddenInput.value.length === 6) {
        setTimeout(() => document.getElementById('verifyForm').submit(), 300);
    }
});
</script>
</body>
</html>