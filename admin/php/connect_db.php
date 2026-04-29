<?php
$conn = new mysqli("localhost", "root", "", "geek_figure_store");
if ($conn->connect_error) {
    die("Ошибка подключения: " . $conn->connect_error);
}
?>