<?php
session_start();
require_once 'auth.php';
requireAdmin();
require_once 'config/database.php';

$database = new Database();
$db = $database->getConnection();

$client_id = $_GET['client_id'] ?? 0;

$stmt = $db->prepare("SELECT car_vin, car_brand, car_model FROM Car WHERE client_id = :client_id");
$stmt->execute([':client_id' => $client_id]);
$cars = $stmt->fetchAll(PDO::FETCH_ASSOC);

header('Content-Type: application/json');
echo json_encode($cars);