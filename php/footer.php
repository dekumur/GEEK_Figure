<?php
if(!isset($base_url)){
    $base_url = "http://d98281rq.beget.tech/";
}
?>

<footer class="footer">
  <div class="container footer__wrapper">

    <div class="footer__brand">
      <div class="logo">
        <a href="<?= $base_url ?>index.php">
          <img src="<?= $base_url ?>img/GEEK Figure 2.svg" alt="icon">
        </a>
      </div>
    </div>

    <div class="footer__col">
      <h3>Навигация</h3>
      <ul>
      <ul>
        <li><a href="<?= $base_url ?>catalog.php">Каталог</a></li>
        <li><a href="<?= $base_url ?>catalog.php?type=new">Новинки</a></li>
        <li><a href="<?= $base_url ?>catalog.php?type=popular">Популярное</a></li>
        <li><a href="<?= $base_url ?>catalog.php?type=preorder">Предзаказ</a></li>
        <li><a href="<?= $base_url ?>catalog.php?type=sale">Скидки</a></li>
        <li><a href="<?= $base_url ?>about_us.php">О нас</a></li>
      </ul>
    </div>

    <div class="footer__col">
      <h3>Клиентам</h3>
      <ul>
        <li><a href="<?= $base_url ?>privacy.php">Политика конфиденциальности</a></li>
        <li><a href="<?= $base_url ?>terms.php">Пользовательское соглашение</a></li>
        <li><a href="<?= $base_url ?>personal-data.php">Обработка персональных данных</a></li>
      </ul>
    </div>

    <div class="footer__col">
      <h3>Контакты</h3>
      <p>sugarloaf22822@gmail.com</p>
      <p>8 (982) 817-52-82</p>

      <div class="socials">
        <a href="#" class="social vk">
          <img src="<?= $base_url ?>img/vk.svg" alt="vk">
        </a>

        <a href="#" class="social tg">
          <img src="<?= $base_url ?>img/telegram.svg" alt="tg">
        </a>
      </div>

    </div>

  </div>
</footer>