<?php
session_start();
include("connect_db.php");

// Только авторизованные
if (!isset($_SESSION['client_id'])) {
    header("Location: ../login.php");
    exit();
}

// Только POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../account.php");
    exit();
}

$client_id = (int)$_SESSION['client_id'];
$order_id  = (int)($_POST['order_id'] ?? 0);
$reason    = trim($_POST['reason'] ?? '');

// Валидация
if ($order_id <= 0 || $reason === '') {
    header("Location: order.php?id=$order_id&error=empty");
    exit();
}

// Проверяем что заказ принадлежит клиенту и имеет нужный статус
$stmt = $conn->prepare("SELECT id, status FROM orders WHERE id=? AND client_id=?");
$stmt->bind_param("ii", $order_id, $client_id);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();

if (!$order) {
    header("Location: ../account.php");
    exit();
}

if (!in_array($order['status'], ['completed', 'paid'])) {
    header("Location: order.php?id=$order_id&error=status");
    exit();
}

// Проверяем что возврата ещё нет
$stmt = $conn->prepare("SELECT id FROM returns WHERE order_id=?");
$stmt->bind_param("i", $order_id);
$stmt->execute();
if ($stmt->get_result()->num_rows > 0) {
    header("Location: order.php?id=$order_id&error=exists");
    exit();
}

// Создаём заявку на возврат
$stmt = $conn->prepare("INSERT INTO returns (order_id, reason, status) VALUES (?, ?, 'pending')");
$stmt->bind_param("is", $order_id, $reason);
$stmt->execute();

header("Location: order.php?id=$order_id&return=ok");
exit();
