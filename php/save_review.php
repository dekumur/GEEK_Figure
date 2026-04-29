<?php
session_start();
include('connect_db.php');

if(!isset($_SESSION['client_id'])){
    http_response_code(401);
    echo "unauthorized";
    exit();
}

$user_id = (int)$_SESSION['client_id'];
$product_id = (int)$_POST['product_id'];
$rating = (int)$_POST['rating'];
$comment = trim($_POST['comment']);

if($rating < 1 || $rating > 5){
    echo "error";
    exit();
}

if(empty($comment)){
    echo "empty";
    exit();
}

/* Проверяем, покупал ли пользователь товар */
$check = $conn->prepare("
    SELECT oi.id
    FROM order_items oi
    JOIN orders o ON o.id = oi.order_id
    WHERE o.client_id = ? AND oi.product_id = ? AND o.status = 'delivered'
    LIMIT 1
");
$check->bind_param("ii", $user_id, $product_id);
$check->execute();
if($check->get_result()->num_rows === 0){
    echo "forbidden";
    exit();
}

/* Проверяем, не оставлял ли уже отзыв */
$stmt = $conn->prepare("SELECT id FROM reviews WHERE product_id=? AND user_id=?");
$stmt->bind_param("ii", $product_id, $user_id);
$stmt->execute();
if($stmt->get_result()->num_rows > 0){
    echo "exists";
    exit();
}

/* Сохраняем отзыв */
$stmt = $conn->prepare("
    INSERT INTO reviews (product_id, user_id, rating, comment, created_at)
    VALUES (?, ?, ?, ?, NOW())
");
$stmt->bind_param("iiis", $product_id, $user_id, $rating, $comment);
$stmt->execute();

echo "ok";
?>