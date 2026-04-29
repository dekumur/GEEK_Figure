<?php
include("php/connect_db.php");
session_start();
?>

  <!DOCTYPE html>
  <html lang="ru">

  <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/about_us.css">
    <link type="image/x-icon" href="favicon/diamond_16x16.ico" rel="shortcut icon">
    <link type="Image/x-icon" href="favicon/diamond_16x16.ico" rel="icon">
    <title>О нас</title>
  </head>

  <body>
    <?php include("php/header.php");?>
      <main>
        <section class="about-hero">
          <div class="container">
            <h1>О магазине GEEK Figure</h1>
            <p>Коллекционные фигурки по аниме, играм, комиксам и фильмам</p>
          </div>
        </section>
        <section class="about-section">
          <div class="container about-flex">
            <div class="about-text">
              <h2>Наш склад</h2>
              <p>
                Мы храним продукцию в оборудованном складе, соблюдаем температурный режим и аккуратную сортировку.
              </p>
            </div>
            <div class="about-image">
              <img src="img/sklad.png" alt="Склад">
            </div>
          </div>
        </section>
        <section class="about-section light-bg">
          <div class="container about-flex reverse">
            <div class="about-image">
              <img src="img/package.png" alt="Упаковка">
            </div>
            <div class="about-text">
              <h2>Надёжная упаковка</h2>
              <p>
                Каждая фигурка проходит дополнительную защитную упаковку. Мы используем пузырчатую плёнку и жёсткие коробки.
              </p>
            </div>
          </div>
        </section>
        <section class="trusted">
          <div class="container">
            <h2>Нам доверяют</h2>
            <div class="trusted-logos">
            <img src="img/abystylestudio.webp">
            <img src="img/maxfactory.webp">
            <img src="img/hottoys.webp">
            <img src="img/funkopop.webp">
            <img src="img/banpresto.webp">
            <img src="img/beastkingdom.webp"> 
            </div>
          </div>
        </section>
        <section class="reviews light-bg">
          <div class="container">
            <h2>Отзывы клиентов</h2>

            <div class="reviews-grid">
              <div class="review-card">
                <p>«Фигурка пришла идеально упакованной. Коробка без единой вмятины!»</p>
                <span>— Анна, Москва</span>
              </div>

              <div class="review-card">
                <p>«Заказывал предзаказ — получил в день релиза. Отличный сервис!»</p>
                <span>— Дмитрий, Санкт-Петербург</span>
              </div>

              <div class="review-card">
                <p>«Оригинальная продукция, проверил по серийному номеру.»</p>
                <span>— Кирилл, Казань</span>
              </div>
            </div>
          </div>
        </section>
        <section class="map">
          <div class="container">
            <h2>Наш офис</h2>
            <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d5615.133970353085!2d100.49720744382341!3d13.75223714098151!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x30e29911342ae283%3A0x39817ec4fcf1d3d1!2z0JLQsNGCINCh0YPRgtGF0LDRgg!5e0!3m2!1sru!2sru!4v1772284272281!5m2!1sru!2sru" width="100%" height="450" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
            </iframe>
          </div>
        </section>
      </main>
      <?php include("php/footer.php");?>
  </body>

  </html>