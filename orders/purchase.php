<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['student_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

$buyer_id = $_SESSION['student_id'];
$food_id  = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($food_id === 0) {
    header("Location: ../food/list.php");
    exit;
}

// Load food item
$stmt = $conn->prepare("
    SELECT f.*, s.name AS seller_name
    FROM FoodItem f
    JOIN Student s ON f.seller_id = s.student_id
    WHERE f.food_id = ? AND f.status = 'available' AND f.quantity > 0
");
$stmt->bind_param("i", $food_id);
$stmt->execute();
$food = $stmt->get_result()->fetch_assoc();

if (!$food) {
    header("Location: ../food/list.php");
    exit;
}

// Block seller from buying their own item
if ($food['seller_id'] == $buyer_id) {
    header("Location: ../food/list.php");
    exit;
}

// Load tags
$tag_stmt = $conn->prepare("
    SELECT t.tag_name FROM FoodItem_Tags ft
    JOIN Tags t ON ft.tag_id = t.tag_id
    WHERE ft.food_id = ?
");
$tag_stmt->bind_param("i", $food_id);
$tag_stmt->execute();
$tags = $tag_stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $order_qty = (int)$_POST['order_quantity'];

    if ($order_qty <= 0) {
        $error = "Quantity must be at least 1.";
    } elseif ($order_qty > $food['quantity']) {
        $error = "Only {$food['quantity']} unit(s) available.";
    } else {
        $total_price = $order_qty * $food['price'];

        // INSERT into Orders
        $order = $conn->prepare("INSERT INTO Orders (buyer_id, food_id, order_quantity, total_price) VALUES (?, ?, ?, ?)");
        $order->bind_param("iiid", $buyer_id, $food_id, $order_qty, $total_price);
        $order->execute();

        // UPDATE FoodItem quantity
        $new_qty = $food['quantity'] - $order_qty;
        $status  = $new_qty <= 0 ? 'sold_out' : 'available';

        $update = $conn->prepare("UPDATE FoodItem SET quantity = ?, status = ? WHERE food_id = ?");
        $update->bind_param("isi", $new_qty, $status, $food_id);
        $update->execute();

        header("Location: my_orders.php");
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Purchase — BMCC Food Market</title>
    <link rel="stylesheet" href="purchase.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>

<div class="wrapper">
    <header>Confirm Purchase</header>
    <p class="subheader">Review your order before confirming</p>

    <?php if ($error): ?>
        <div class="alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <!-- Food Summary -->
    <div class="food-summary">
        <div class="food-name"><?= htmlspecialchars($food['food_name']) ?></div>
        <div class="info-row">
            <span>Seller</span>
            <span><?= htmlspecialchars($food['seller_name']) ?></span>
        </div>
        <div class="info-row">
            <span>Price per unit</span>
            <span>$<?= number_format($food['price'], 2) ?></span>
        </div>
        <?php if (!empty($food['original_price'])): ?>
            <?php $discount_percent = round((1 - ((float)$food['price'] / (float)$food['original_price'])) * 100); ?>
            <div class="info-row">
                <span>Original price</span>
                <span>$<?= number_format($food['original_price'], 2) ?></span>
            </div>
            <div class="info-row fair-price-row">
                <span>Affordability check</span>
                <span><?= max(0, $discount_percent) ?>% below original</span>
            </div>
        <?php endif; ?>
        <div class="info-row">
            <span>Available</span>
            <span><?= $food['quantity'] ?> unit(s)</span>
        </div>
        <div class="info-row">
            <span>Expires</span>
            <span><?= $food['expired_date'] ?></span>
        </div>
        <div class="info-row">
            <span>Pickup location</span>
            <span><?= htmlspecialchars($food['pickup_location']) ?></span>
        </div>
        <div class="info-row">
            <span>Pickup time</span>
            <span><?= date('g:i A', strtotime($food['pickup_time'])) ?></span>
        </div>
        <?php if (!empty($tags)): ?>
            <div class="tags">
                <?php foreach ($tags as $tag): ?>
                    <span class="tag"><?= htmlspecialchars($tag['tag_name']) ?></span>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <form method="POST">
        <div class="section-title">Your Order</div>

        <div class="pickup-rule">
            <i class="fa-solid fa-location-dot"></i>
            Seller pickup and food handoff must happen at <?= htmlspecialchars($food['pickup_location']) ?> at <?= date('g:i A', strtotime($food['pickup_time'])) ?>.
        </div>

        <div class="field">
            <label>Quantity *</label>
            <div class="input-area">
                <input type="number" name="order_quantity" id="qty"
                       placeholder="Enter quantity" min="1"
                       max="<?= $food['quantity'] ?>" required>
                <i class="fa-solid fa-cubes"></i>
            </div>
        </div>

        <div class="total-box">
            <span>Total Price</span>
            <span class="total-amount" id="total">$0.00</span>
        </div>

        <input type="submit" value="Confirm Purchase">
    </form>

    <div class="back-link">
        <a href="../food/list.php"><i class="fa-solid fa-arrow-left"></i> Back to listings</a>
    </div>
</div>

<script>
    const price = <?= $food['price'] ?>;
    document.getElementById('qty').addEventListener('input', function () {
        const qty = parseInt(this.value) || 0;
        document.getElementById('total').textContent = '$' + (qty * price).toFixed(2);
    });
</script>

</body>
</html>
