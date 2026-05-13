<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['student_id']) || $_SESSION['role'] === 'buyer') {
    header("Location: ../auth/login.php");
    exit;
}

$student_id = $_SESSION['student_id'];
$food_id    = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($food_id === 0) {
    header("Location: list.php");
    exit;
}

// Verify this food belongs to this seller
$stmt = $conn->prepare("SELECT food_id FROM FoodItem WHERE food_id = ? AND seller_id = ?");
$stmt->bind_param("ii", $food_id, $student_id);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows === 0) {
    header("Location: list.php");
    exit;
}

// Delete in correct order — child records first
$del_tags = $conn->prepare("DELETE FROM FoodItem_Tags WHERE food_id = ?");
$del_tags->bind_param("i", $food_id);
$del_tags->execute();

$del_nutri = $conn->prepare("DELETE FROM NutritionInfo WHERE food_id = ?");
$del_nutri->bind_param("i", $food_id);
$del_nutri->execute();

$del_food = $conn->prepare("DELETE FROM FoodItem WHERE food_id = ? AND seller_id = ?");
$del_food->bind_param("ii", $food_id, $student_id);
$del_food->execute();

header("Location: list.php");
exit;
?>
