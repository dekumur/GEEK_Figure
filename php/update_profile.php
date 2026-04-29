<?php
session_start();
include("connect_db.php");

$id = $_SESSION['client_id'];

$first = $_POST['first_name'];
$last = $_POST['last_name'];
$email = $_POST['email'];
$phone = $_POST['phone'];

$stmt = $conn->prepare("
UPDATE clients
SET first_name=?, last_name=?, email=?, phone=?
WHERE id=?
");

$stmt->bind_param("ssssi",$first,$last,$email,$phone,$id);
$stmt->execute();

header("Location: ../account.php");