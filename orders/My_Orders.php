<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['student_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

$buyer_id = $_SESSION['student_id'];

// Fetch all orders for this buyer
$stmt = $conn->prepare("
    SELECT o.order_id, o.order_quantity, o.total_price, o.order_date,
           f.food_name, f.price, f.pickup_location, f.pickup_time,
           s.name AS seller_name,
           s.email AS seller_email
    FROM Orders o
    JOIN FoodItem f ON o.food_id = f.food_id
    JOIN Student s  ON f.seller_id = s.student_id
    WHERE o.buyer_id = ?
    ORDER BY o.order_date DESC
");
$stmt->bind_param("i", $buyer_id);
$stmt->execute();
$orders = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders — BMCC Food Market</title>
    <link rel="stylesheet" href="my_orders.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>

<!-- Navbar -->
<nav class="navbar">
    <a class="brand" href="../food/list.php">BMCC Food Market</a>
    <div class="nav-links">
        <span style="color:#d4edda;font-size:14px;">Hi, <?= htmlspecialchars($_SESSION['name']) ?></span>
        <a href="../index.php">Home</a>
        <a href="../food/list.php">Browse Food</a>
        <?php if ($_SESSION['role'] === 'seller' || $_SESSION['role'] === 'both'): ?>
            <a href="../food/upload.php">Upload Food</a>
            <a href="seller_orders.php">Sales</a>
        <?php endif; ?>
        <a href="../auth/logout.php">Logout</a>
    </div>
</nav>

<!-- Main -->
<div class="container">
    <h1 class="page-title">My Orders</h1>
    <p class="page-subtitle">Your food purchase history</p>

    <?php if (empty($orders)): ?>
        <div class="empty-state">
            <i class="fa-solid fa-bag-shopping"></i>
            <p>You haven't placed any orders yet.</p>
            <a href="../food/list.php" class="btn-browse">Browse Food</a>
        </div>
    <?php else: ?>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Food Item</th>
                        <th>Qty</th>
                        <th>Unit Price</th>
                        <th>Total</th>
                        <th>Pickup</th>
                        <th>Seller Contact</th>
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
                                <div class="seller"><i class="fa-solid fa-user"></i> <?= htmlspecialchars($order['seller_name']) ?></div>
                            </td>
                            <td><?= $order['order_quantity'] ?></td>
                            <td>$<?= number_format($order['price'], 2) ?></td>
                            <td class="price">$<?= number_format($order['total_price'], 2) ?></td>
                            <td><span class="pickup-cell"><i class="fa-solid fa-location-dot"></i> <?= htmlspecialchars($order['pickup_location']) ?> at <?= date('g:i A', strtotime($order['pickup_time'])) ?></span></td>
                            <td>
                                <a class="contact-link" href="mailto:<?= htmlspecialchars($order['seller_email']) ?>">
                                    <i class="fa-solid fa-envelope"></i>
                                    <?= htmlspecialchars($order['seller_email']) ?>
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
