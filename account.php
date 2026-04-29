<?php
session_start();
include("php/connect_db.php");

if(!isset($_SESSION['client_id'])){
    header("Location: login.php");
    exit();
}

$id = $_SESSION['client_id'];

$stmt = $conn->prepare("SELECT first_name, last_name, email, phone FROM clients WHERE id=?");
$stmt->bind_param("i", $id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

$stmt = $conn->prepare("SELECT id, total_price, status, created_at FROM orders WHERE client_id=? ORDER BY created_at DESC");
$stmt->bind_param("i", $id);
$stmt->execute();
$orders = $stmt->get_result();

function statusLabel($status) {
    $labels = [
        'pending'    => 'Ожидает оплаты',
        'paid'       => 'Оплачен',
        'processing' => 'Обрабатывается',
        'shipped'    => 'Отправлен',
        'completed'  => 'Доставлен',
        'cancelled'  => 'Отменён',
    ];
    return $labels[$status] ?? $status;
}

function statusColor($status) {
    $colors = [
        'pending'    => '#e6900a',
        'paid'       => '#1a7a4a',
        'processing' => '#1565c0',
        'shipped'    => '#6a1b9a',
        'completed'  => '#2e7d32',
        'cancelled'  => '#c62828',
    ];
    return $colors[$status] ?? '#555';
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/account.css">
    <link type="image/x-icon" href="favicon/diamond_16x16.ico" rel="shortcut icon">
    <link type="Image/x-icon" href="favicon/diamond_16x16.ico" rel="icon">
    <title>Личный кабинет</title>
</head>
<body>

<?php include("php/header.php"); ?>

<section class="account-page">
  <div class="account-wrapper">

    <!-- SIDEBAR -->
    <aside class="account-sidebar">
      <div class="account-user">
        <div>
          <p class="account-name"><?= htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) ?></p>
          <p class="account-email"><?= htmlspecialchars($user['email']) ?></p>
        </div>
      </div>

      <ul class="account-menu">
        <li class="active" data-tab="orders">Мои заказы</li>
        <li data-tab="profile">Профиль</li>
        <li data-tab="security">Безопасность</li>
        <li><a href="php/logout.php">Выйти</a></li>
      </ul>
    </aside>

    <!-- CONTENT -->
    <div class="account-content">

      <!-- ЗАКАЗЫ -->
      <div class="tab active" id="orders">
        <h1>Мои заказы</h1>

        <?php if($orders->num_rows == 0): ?>
          <div class="empty-state">
            <p>У вас пока нет заказов</p>
            <a href="catalog.php" class="btn-save">Перейти в каталог</a>
          </div>
        <?php else: ?>
          <div class="orders-list">
            <?php while($order = $orders->fetch_assoc()): ?>
              <div class="order-card">
                <div class="order-header">
                  <b>Заказ #<?= $order['id'] ?></b>
                  <span class="order-status" style="background: <?= statusColor($order['status']) ?>">
                    <?= statusLabel($order['status']) ?>
                  </span>
                </div>
                <div class="order-meta">
                  <span><?= date("d.m.Y", strtotime($order['created_at'])) ?></span>
                  <span><?= number_format($order['total_price'], 0, '', ' ') ?> ₽</span>
                </div>
                <a class="order-btn" href="php/order.php?id=<?= $order['id'] ?>">Открыть заказ →</a>
              </div>
            <?php endwhile; ?>
          </div>
        <?php endif; ?>
      </div>

      <!-- ПРОФИЛЬ -->
      <div class="tab" id="profile">
        <h1>Профиль</h1>
        <form class="account-form" method="POST" action="php/update_profile.php">
          <div class="form-row">
            <label>Имя</label>
            <input type="text" name="first_name" value="<?= htmlspecialchars($user['first_name']) ?>" placeholder="Имя">
          </div>
          <div class="form-row">
            <label>Фамилия</label>
            <input type="text" name="last_name" value="<?= htmlspecialchars($user['last_name']) ?>" placeholder="Фамилия">
          </div>
          <div class="form-row">
            <label>Email</label>
            <input type="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" placeholder="Email">
          </div>
          <div class="form-row">
            <label>Телефон</label>
            <input type="text" name="phone" value="<?= htmlspecialchars($user['phone']) ?>" placeholder="Телефон">
          </div>
          <button class="btn-save">Сохранить изменения</button>
        </form>
      </div>

      <!-- БЕЗОПАСНОСТЬ -->
      <div class="tab" id="security">
        <h1>Безопасность</h1>
        <form class="account-form" method="POST" action="php/change_password.php">
          <div class="form-row">
            <label>Текущий пароль</label>
            <input type="password" name="old_password" placeholder="Текущий пароль" required>
          </div>
          <div class="form-row">
            <label>Новый пароль</label>
            <input type="password" name="new_password" placeholder="Новый пароль" required>
          </div>
          <div class="form-row">
            <label>Повторите пароль</label>
            <input type="password" name="new_password_confirm" placeholder="Повторите пароль" required>
          </div>
          <button class="btn-save">Изменить пароль</button>
        </form>
      </div>

    </div>
  </div>
</section>

<?php include("php/footer.php"); ?>

<script>
const menu = document.querySelectorAll(".account-menu li[data-tab]");
const tabs = document.querySelectorAll(".tab");

menu.forEach(btn => {
    btn.onclick = function() {
        menu.forEach(i => i.classList.remove("active"));
        tabs.forEach(t => t.classList.remove("active"));
        this.classList.add("active");
        document.getElementById(this.dataset.tab).classList.add("active");
    }
});
</script>

</body>
</html>