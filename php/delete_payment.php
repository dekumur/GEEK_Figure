<?php
session_start();
include("connect_db.php");

$id = $_GET['id'];
$client = $_SESSION['client_id'];

$stmt = $conn->prepare("
DELETE FROM payment_methods
WHERE id=? AND client_id=?
");

$stmt->bind_param("ii",$id,$client);
$stmt->execute();

header("Location: ../account.php");