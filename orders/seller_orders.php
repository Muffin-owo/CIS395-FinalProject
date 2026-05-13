<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['student_id']) || $_SESSION['role'] === 'buyer') {
    header("Location: ../auth/login.php");
    exit;
}

$seller_id = $_SESSION['student_id'];

// Fetch completed purchases for food listed by this seller.
$stmt = $conn->prepare("
    SELECT o.order_id, o.order_quantity, o.total_price, o.order_date,
           f.food_name, f.price, f.pickup_location, f.pickup_time,
           b.name AS buyer_name,
           b.email AS buyer_email
    FROM Orders o
    JOIN FoodItem f ON o.food_id = f.food_id
    JOIN Student b ON o.buyer_id = b.student_id
    WHERE f.seller_id = ?
    ORDER BY o.order_date DESC
");
$stmt->bind_param("i", $seller_id);
$stmt->execute();
$orders = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Seller Orders — BMCC Food Market</title>
    <link rel="stylesheet" href="my_orders.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>

<nav class="navbar">
    <a class="brand" href="../index.php">BMCC Food Market</a>
    <div class="nav-links">
        <span style="color:#d4edda;font-size:14px;">Hi, <?= htmlspecialchars($_SESSION['name']) ?></span>
        <a href="../index.php">Home</a>
        <a href="../food/list.php">Browse Food</a>
        <a href="../food/upload.php">Upload Food</a>
        <a href="my_orders.php">My Orders</a>
        <a href="../auth/logout.php">Logout</a>
    </div>
</nav>

<div class="container wide-container">
    <h1 class="page-title">Seller Orders</h1>
    <p class="page-subtitle">Completed purchases from students, including buyer contact</p>

    <?php if (empty($orders)): ?>
        <div class="empty-state">
            <i class="fa-solid fa-receipt"></i>
            <p>No students have purchased your food listings yet.</p>
            <a href="../food/upload.php" class="btn-browse">Upload Food</a>
        </div>
    <?php else: ?>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Food Item</th>
                        <th>Qty</th>
                        <th>Total</th>
                        <th>Pickup</th>
                        <th>Buyer Contact</th>
                        <th>Date</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $i => $order): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td>
                                <div class="food-name"><?= htmlspecialchars($order['food_name']) ?></div>
                                <div class="seller"><i class="fa-solid fa-user"></i> <?= htmlspecialchars($order['buyer_name']) ?></div>
                            </td>
                            <td><?= $order['order_quantity'] ?></td>
                            <td class="price">$<?= number_format($order['total_price'], 2) ?></td>
                            <td><span class="pickup-cell"><i class="fa-solid fa-location-dot"></i> <?= htmlspecialchars($order['pickup_location']) ?> at <?= date('g:i A', strtotime($order['pickup_time'])) ?></span></td>
                            <td>
                                <a class="contact-link" href="mailto:<?= htmlspecialchars($order['buyer_email']) ?>">
                                    <i class="fa-solid fa-envelope"></i>
                                    <?= htmlspecialchars($order['buyer_email']) ?>
                                </a>
                            </td>
                            <td><?= date('M d, Y', strtotime($order['order_date'])) ?></td>
                            <td><span class="badge badge-success">Completed</span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

</body>
</html>
