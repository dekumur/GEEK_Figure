<?php
include('connect_db.php');

$id = (int)$_POST['id'];

$stmt = $conn->prepare("DELETE FROM cart_items WHERE id=?");
$stmt->bind_param("i",$id);
$stmt->execute();

echo "ok";
?>