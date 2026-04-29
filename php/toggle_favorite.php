<?php
session_start();
include("connect_db.php");

header("Content-Type: application/json");

if (!isset($_SESSION['client_id'])) {
    echo json_encode(['status' => 'unauthorized']);
    exit();
}

$client_id  = (int)$_SESSION['client_id'];
$product_id = (int)($_POST['product_id'] ?? 0);

if (!$product_id) {
    echo json_encode(['status' => 'error']);
    exit();
}

// Проверяем есть ли уже в избранном
$stmt = $conn->prepare("SELECT id FROM favorites WHERE client_id = ? AND product_id = ?");
$stmt->bind_param("ii", $client_id, $product_id);
$stmt->execute();
$exists = $stmt->get_result()->num_rows > 0;

if ($exists) {
    // Удаляем
    $stmt = $conn->prepare("DELETE FROM favorites WHERE client_id = ? AND product_id = ?");
    $stmt->bind_param("ii", $client_id, $product_id);
    $stmt->execute();
    echo json_encode(['status' => 'removed']);
} else {
    // Добавляем
    $stmt = $conn->prepare("INSERT INTO favorites (client_id, product_id) VALUES (?, ?)");
    $stmt->bind_param("ii", $client_id, $product_id);
    $stmt->execute();
    echo json_encode(['status' => 'added']);
}