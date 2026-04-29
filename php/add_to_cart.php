<?php
session_start();
include('connect_db.php');

if (!isset($_SESSION['client_id'])) {
    http_response_code(401);
    echo "unauthorized";
    exit();
}

$user = (int)$_SESSION['client_id'];
$product_id = (int)$_POST['product_id'];
$quantity = isset($_POST['quantity']) ? max(1, (int)$_POST['quantity']) : 1;


/* ищем корзину */
$stmt = $conn->prepare("SELECT id FROM cart WHERE client_id=?");
$stmt->bind_param("i", $user);
$stmt->execute();
$result = $stmt->get_result();

if($result->num_rows > 0){
    $cart = $result->fetch_assoc();
    $cart_id = $cart['id'];
}else{
    $stmt = $conn->prepare("INSERT INTO cart (client_id) VALUES (?)");
    $stmt->bind_param("i", $user);
    $stmt->execute();
    $cart_id = $conn->insert_id;
}


/* ищем товар в корзине */
$stmt = $conn->prepare("SELECT id, quantity FROM cart_items WHERE cart_id=? AND product_id=?");
$stmt->bind_param("ii", $cart_id, $product_id);
$stmt->execute();
$res = $stmt->get_result();

if($res->num_rows > 0){

    $item = $res->fetch_assoc();
    $new_quantity = $item['quantity'] + $quantity;

    $stmt = $conn->prepare("UPDATE cart_items SET quantity=? WHERE id=?");
    $stmt->bind_param("ii", $new_quantity, $item['id']);
    $stmt->execute();

}else{

    $stmt = $conn->prepare("INSERT INTO cart_items (cart_id, product_id, quantity) VALUES (?,?,?)");
    $stmt->bind_param("iii", $cart_id, $product_id, $quantity);
    $stmt->execute();

}

echo "ok";
?>