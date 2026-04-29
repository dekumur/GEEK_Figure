<?php
include('connect_db.php');

$id = (int)$_POST['id'];
$type = $_POST['type'];

$stmt = $conn->prepare("SELECT quantity FROM cart_items WHERE id=?");
$stmt->bind_param("i",$id);
$stmt->execute();

$res = $stmt->get_result();
$item = $res->fetch_assoc();

$quantity = $item['quantity'];

if($type == "plus"){
    $quantity++;
}

if($type == "minus"){
    $quantity--;
}

if($quantity < 1){
    $quantity = 1;
}

$stmt = $conn->prepare("UPDATE cart_items SET quantity=? WHERE id=?");
$stmt->bind_param("ii",$quantity,$id);
$stmt->execute();

echo "ok";
?>