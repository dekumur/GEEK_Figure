<?php
session_start();
include("connect_db.php");

if (!isset($_SESSION['admin_id'])) {
    header("Location: php/login.php");
    exit();
}
?>