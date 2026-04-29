<?php

session_start();
include("connect_db.php");

if(!isset($_SESSION['client_id'])){
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['client_id'];

$product_id = intval($_GET['product_id']);
$order_id   = intval($_GET['order_id']);


/* ПРОВЕРКА ЧТО ТОВАР В ЗАКАЗЕ */

$stmt = $conn->prepare("
SELECT oi.product_id
FROM order_items oi
JOIN orders o ON o.id = oi.order_id
WHERE o.client_id = ?
AND oi.product_id = ?
AND oi.order_id = ?
AND o.status = 'completed'
");

$stmt->bind_param("iii", $user_id, $product_id, $order_id);
$stmt->execute();

$res = $stmt->get_result();

if($res->num_rows == 0){
    die("Вы не можете оставить отзыв на этот товар.");
}


/* ПРОВЕРКА СУЩЕСТВУЮЩЕГО ОТЗЫВА */

$stmt = $conn->prepare("
SELECT id
FROM reviews
WHERE user_id=? AND product_id=? AND order_id=?
");

$stmt->bind_param("iii", $user_id, $product_id, $order_id);
$stmt->execute();

$check = $stmt->get_result();

if($check->num_rows > 0){
    die("Отзыв уже оставлен.");
}


/* СОХРАНЕНИЕ */

if($_SERVER['REQUEST_METHOD'] == 'POST'){

    $rating  = intval($_POST['rating']);
    $comment = trim($_POST['comment']);

    $stmt = $conn->prepare("
    INSERT INTO reviews
    (product_id, user_id, order_id, rating, comment, created_at)
    VALUES (?, ?, ?, ?, ?, NOW())
    ");

    $stmt->bind_param("iiiis",
        $product_id,
        $user_id,
        $order_id,
        $rating,
        $comment
    );

    $stmt->execute();

    header("Location: order.php?id=".$order_id);
    exit();
}
?>

<!DOCTYPE html>
<html lang="ru">

<head>
<meta charset="UTF-8">
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/leave_review.css">
    <link type="image/x-icon" href="../favicon/diamond_16x16.ico" rel="shortcut icon">
    <link type="Image/x-icon" href="../favicon/diamond_16x16.ico" rel="icon">
<title>Оставить отзыв</title>


</head>

<body>
    <?php include('header.php');?>

<div class="review-page">

<h2>Оставить отзыв</h2>

<form method="POST" class="review-form">

<label>Оценка</label>

<select name="rating" required>
<option value="5">5 ⭐</option>
<option value="4">4 ⭐</option>
<option value="3">3 ⭐</option>
<option value="2">2 ⭐</option>
<option value="1">1 ⭐</option>
</select>

<label>Комментарий</label>

<textarea name="comment" required></textarea>

<button type="submit">Отправить отзыв</button>

</form>

</div>
<?php include('footer.php');?>
</body>
</html>