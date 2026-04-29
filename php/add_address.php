<?php
session_start();
include("connect_db.php");

$client = $_SESSION['client_id'];

$stmt = $conn->prepare("
INSERT INTO addresses(client_id,country,city,street,zip)
VALUES (?,?,?,?,?)
");

$stmt->bind_param(
"issss",
$client,
$_POST['country'],
$_POST['city'],
$_POST['street'],
$_POST['zip']
);

$stmt->execute();

header("Location: ../account.php");