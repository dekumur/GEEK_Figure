<?php
session_start();
include("connect_db.php");

if (!isset($_SESSION['reset_pending'])) {
    header("Location: forgot_password.php");
    exit();
}

$pending = $_SESSION['reset_pending'];
$error   = '';

// Скрываем email
$email = $pending['email'] ?? '';
$parts = explode('@', $email);
$hidden_email = substr($parts[0], 0, 3) . str_repeat('*', max(0, strlen($parts[0]) - 3)) . '@' . ($parts[1] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Повторная отправка
    if (isset($_POST['resend'])) {
        header("Location: forgot_password.php");
        exit();
    }

    $entered = trim($_POST['code'] ?? '');

    if (!$pending) {
        $error = 'Сессия истекла. Запросите код снова.';
    } elseif (time() > $pending['expires']) {
        unset($_SESSION['reset_pending']);
        $error = 'Код истёк. Запросите новый.';
    } elseif (empty($entered)) {
        $error = 'Введите код из письма';
    } elseif ($entered !== $pending['code']) {
        $error = 'Неверный код. Попробуйте ещё раз.';
    } else {
        // Код верный — переходим к форме нового пароля
        $_SESSION['reset_verified'] = $pending['user_id'];
        unset($_SESSION['reset_pending']);
        header("Location: reset_password.php");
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
    <title>Введите код</title>
    <style>
        .verify-box { max-width: 420px; margin: 60px auto; padding: 40px; border: 1px solid #e0e0e0; border-radius: 16px; text-align: center; }
        .verify-icon { font-size: 52px; margin-bottom: 16px; }
        .verify-box h1 { font-size: 22px; margin: 0 0 8px; }
        .verify-box p { color: #777; font-size: 14px; margin: 0 0 28px; line-height: 1.6; }
        .code-inputs { display: flex; gap: 10px; justify-content: center; margin-bottom: 24px; }
        .code-inputs input { width: 48px; height: 56px; text-align: center; font-size: 24px; font-weight: 700; border: 2px solid #e0e0e0; border-radius: 10px; outline: none; transition: border 0.2s; font-family: monospace; }
        .code-inputs input:focus { border-color: #111; }
        .code-inputs input.filled { border-color: #127FB2; }
        .btn-verify { width: 100%; padding: 14px; background: #111; color: #fff; border: none; border-radius: 10px; font-size: 16px; font-weight: 600; cursor: pointer; transition: 0.2s; margin-bottom: 14px; }
        .btn-verify:hover { background: #333; }
        .resend-row { font-size: 13px; color: #888; }
        .resend-row a { color: #127FB2; }
        .alert-error { background: #fff0f0; border: 1px solid #e63946; color: #c62828; padding: 10px 14px; border-radius: 8px; font-size: 14px; margin-bottom: 16px; }
        .timer { font-size: 13px; color: #aaa; margin-top: 8px; }
    </style>
</head>
<body>
<?php include("header.php"); ?>

<main>
<div class="auth">
<div class="auth__form" style="text-align:center">
    <div style="font-size:52px;margin-bottom:16px">📧</div>
    <h1 class="auth__title">Введите код</h1>
    <p style="color:#777;font-size:14px;margin-bottom:28px">
        Мы отправили 6-значный код на<br><strong><?= htmlspecialchars($hidden_email) ?></strong>
    </p>

    <?php if ($error): ?>
        <div style="background:#fff0f0;border:1px solid #e63946;color:#c62828;padding:12px 16px;border-radius:8px;margin-bottom:16px;font-size:14px;text-align:left">
            ⚠ <?= htmlspecialchars($error) ?>
        </div>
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
        Не получили письмо? <a href="forgot_password.php">Отправить снова</a>
    </div>
    <div class="timer" id="timerText"></div>

    <div class="auth__bottom" style="margin-top:16px">
        <a href="login.php">← Вернуться ко входу</a>
    </div>
</div>
</div>
</main>

<?php include("footer.php"); ?>

<script>
const digits = document.querySelectorAll('.code-digit');
const hiddenInput = document.getElementById('codeHidden');

digits.forEach((input, index) => {
    input.addEventListener('input', function() {
        this.value = this.value.replace(/\D/g, '');
        if (this.value && index < digits.length - 1) digits[index + 1].focus();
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

digits[5].addEventListener('input', function() {
    if (hiddenInput.value.length === 6) {
        setTimeout(() => document.getElementById('verifyForm').submit(), 300);
    }
});

// Таймер
let seconds = 900;
const timerEl = document.getElementById('timerText');
const t = setInterval(() => {
    seconds--;
    const m = Math.floor(seconds / 60).toString().padStart(2, '0');
    const s = (seconds % 60).toString().padStart(2, '0');
    timerEl.textContent = 'Код истекает через ' + m + ':' + s;
    if (seconds <= 0) { clearInterval(t); timerEl.textContent = 'Код истёк'; timerEl.style.color = '#c00'; }
}, 1000);
</script>
</body>
</html>