<?php
session_start();
require_once 'auth.php';
requireAdmin();
require_once 'config/database.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $order_id = $_POST['order_id'];
    $worker_snils = $_POST['worker_snils'];
    
    $database = new Database();
    $db = $database->getConnection();
    
    $stmt = $db->prepare("UPDATE `Order` SET worker_snils = :worker WHERE order_id = :id");
    $stmt->execute([':worker' => $worker_snils, ':id' => $order_id]);
    
    header("Location: orders.php");
    exit;
}