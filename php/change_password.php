<?php
session_start();
include("connect_db.php");

$id = $_SESSION['client_id'];

$old = $_POST['old_password'];
$new = password_hash($_POST['new_password'], PASSWORD_DEFAULT);

$stmt = $conn->prepare("
SELECT password FROM clients WHERE id=?
");

$stmt->bind_param("i",$id);
$stmt->execute();

$res = $stmt->get_result()->fetch_assoc();

if(password_verify($old,$res['password'])){

$stmt = $conn->prepare("
UPDATE clients SET password=? WHERE id=?
");

$stmt->bind_param("si",$new,$id);
$stmt->execute();

}

header("Location: ../account.php");