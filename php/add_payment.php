<?php
session_start();
include("connect_db.php");

$client = $_SESSION['client_id'];

$holder = $_POST['card_holder'];
$number = $_POST['card_number'];

$last4 = substr($number,-4);

$brand = "Card";

$stmt = $conn->prepare("
INSERT INTO payment_methods(client_id,card_holder,card_last4,card_brand)
VALUES (?,?,?,?)
");

$stmt->bind_param("isss",$client,$holder,$last4,$brand);
$stmt->execute();

header("Location: ../account.php");