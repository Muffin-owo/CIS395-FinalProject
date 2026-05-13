<?php
session_start();
require_once '../config/database.php';
require_once '../config/openai.php';

if (!isset($_SESSION['student_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

$student_id = $_SESSION['student_id'];
$role       = $_SESSION['role'];
$search_query = trim($_GET['q'] ?? '');
$search_notice = '';

// Load tags once for AI search and card display
$tags_result = $conn->query("SELECT tag_id, tag_name FROM Tags ORDER BY tag_name");
$all_tags = $tags_result->fetch_all(MYSQLI_ASSOC);

// Fetch all available food items with seller name
$stmt = $conn->prepare("
    SELECT f.food_id, f.food_name, f.quantity, f.original_price, f.price, f.expired_date, f.pickup_location, f.pickup_time, f.seller_id,
           s.name AS seller_name,
           n.calories, n.protein, n.fat, n.carbohydrates, n.fiber, n.sugar, n.sodium
    FROM FoodItem f
    JOIN Student s ON f.seller_id = s.student_id
    LEFT JOIN NutritionInfo n ON f.food_id = n.food_id
    WHERE f.status = 'available'
      AND f.quantity > 0
      AND f.expired_date >= CURDATE()
    ORDER BY f.food_id DESC
");
$stmt->execute();
$foods = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Fetch tags for each food item
$tag_stmt = $conn->prepare("
    SELECT t.tag_name
    FROM FoodItem_Tags ft
    JOIN Tags t ON ft.tag_id = t.tag_id
    WHERE ft.food_id = ?
");

foreach ($foods as &$food) {
    $tag_stmt->bind_param("i", $food['food_id']);
    $tag_stmt->execute();
    $food['tags'] = $tag_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $food['tag_names'] = array_map(function ($tag) {
        return $tag['tag_name'];
    }, $food['tags']);
}
unset($food);

if ($search_query !== '') {
    $search_result = ai_search_intent($search_query, $all_tags);

    if ($search_result['ok']) {
        $intent = $search_result['data'];
        $foods = array_values(array_filter($foods, function ($food) use ($intent) {
            $text = strtolower($food['food_name'] . ' ' . $food['seller_name'] . ' ' . $food['pickup_location'] . ' ' . $food['pickup_time'] . ' ' . implode(' ', $food['tag_names']));

            foreach ($intent['keywords'] as $keyword) {
                $keyword = trim(strtolower($keyword));
                if ($keyword !== '' && strpos($text, $keyword) === false) {
                    return false;
                }
            }

            foreach ($intent['tags'] as $tag) {
                if (!in_array($tag, $food['tag_names'], true)) {
                    return false;
                }
            }

            if ($intent['max_price'] !== null && (float)$food['price'] > (float)$intent['max_price']) {
                return false;
            }

            if ($intent['min_price'] !== null && (float)$food['price'] < (float)$intent['min_price']) {
                return false;
            }

            if ($intent['min_protein'] !== null && ($food['protein'] === null || (float)$food['protein'] < (float)$intent['min_protein'])) {
                return false;
            }

            if ($intent['max_calories'] !== null && ($food['calories'] === null || (float)$food['calories'] > (float)$intent['max_calories'])) {
                return false;
            }

            if ($intent['expires_before'] !== null && $food['expired_date'] > $intent['expires_before']) {
                return false;
            }

            return true;
        }));

        if ($intent['sort'] === 'price_low') {
            usort($foods, function ($a, $b) {
                return (float)$a['price'] <=> (float)$b['price'];
            });
        } elseif ($intent['sort'] === 'expires_soon') {
            usort($foods, function ($a, $b) {
                return strcmp($a['expired_date'], $b['expired_date']);
            });
        }
    } else {
        $needle = strtolower($search_query);
        $foods = array_values(array_filter($foods, function ($food) use ($needle) {
            $text = strtolower($food['food_name'] . ' ' . $food['seller_name'] . ' ' . $food['pickup_location'] . ' ' . $food['pickup_time'] . ' ' . implode(' ', $food['tag_names']));
            return strpos($text, $needle) !== false;
        }));
        $search_notice = 'AI search is unavailable, so basic search was used.';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Browse Food — BMCC Food Market</title>
    <link rel="stylesheet" href="list.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>

<!-- Navbar -->
<nav class="navbar">
    <a class="brand" href="list.php">BMCC Food Market</a>
    <div class="nav-links">
        <span style="color:#d4edda;font-size:14px;">Hi, <?= htmlspecialchars($_SESSION['name']) ?></span>
        <a href="../index.php">Home</a>
        <?php if ($role === 'seller' || $role === 'both'): ?>
            <a href="upload.php" class="btn-upload"><i class="fa-solid fa-plus"></i> Upload Food</a>
            <a href="../orders/seller_orders.php">Sales</a>
        <?php endif; ?>
        <a href="../orders/my_orders.php">My Orders</a>
        <a href="../auth/logout.php">Logout</a>
    </div>
</nav>

<!-- Main -->
<div class="container">
    <h1 class="page-title">Browse Available Food</h1>
    <p class="page-subtitle">Fresh listings from fellow students</p>

    <form class="search-bar" method="GET">
        <div class="search-input">
            <i class="fa-solid fa-magnifying-glass"></i>
            <input type="text" name="q" value="<?= htmlspecialchars($search_query) ?>" placeholder="Try: cheap vegan food under $8">
        </div>
        <button type="submit"><i class="fa-solid fa-wand-magic-sparkles"></i> Search</button>
        <?php if ($search_query !== ''): ?>
            <a href="list.php" class="clear-search">Clear</a>
        <?php endif; ?>
    </form>

    <?php if ($search_notice): ?>
        <div class="search-notice"><?= htmlspecialchars($search_notice) ?></div>
    <?php endif; ?>

    <?php if (empty($foods)): ?>
        <div class="empty-state">
            <i class="fa-solid fa-bowl-food"></i>
            <p><?= $search_query !== '' ? 'No food items match your search.' : 'No food items available right now. Check back soon!' ?></p>
        </div>
    <?php else: ?>
        <div class="food-grid">
            <?php foreach ($foods as $food): ?>
                <div class="food-card">
                    <div class="food-name"><?= htmlspecialchars($food['food_name']) ?></div>
                    <div class="seller"><i class="fa-solid fa-user"></i> <?= htmlspecialchars($food['seller_name']) ?></div>

                    <div class="price">
                        $<?= number_format($food['price'], 2) ?>
                        <?php if (!empty($food['original_price'])): ?>
                            <span class="original-price">$<?= number_format($food['original_price'], 2) ?></span>
                        <?php endif; ?>
                    </div>

                    <?php if (!empty($food['original_price'])): ?>
                        <?php $discount_percent = round((1 - ((float)$food['price'] / (float)$food['original_price'])) * 100); ?>
                        <div class="fair-price-badge">
                            <i class="fa-solid fa-circle-check"></i>
                            <?= max(0, $discount_percent) ?>% below original price
                        </div>
                    <?php endif; ?>

                    <div class="meta">
                        <span><i class="fa-solid fa-cubes"></i> Qty: <?= $food['quantity'] ?></span>
                        <span><i class="fa-regular fa-calendar"></i> <?= $food['expired_date'] ?></span>
                    </div>

                    <div class="pickup-location">
                        <i class="fa-solid fa-location-dot"></i>
                        Pickup: <?= htmlspecialchars($food['pickup_location']) ?> at <?= date('g:i A', strtotime($food['pickup_time'])) ?>
                    </div>

                    <?php if ($food['calories'] !== null || $food['protein'] !== null): ?>
                        <div class="nutrition-line">
                            <?php if ($food['calories'] !== null): ?>
                                <span><i class="fa-solid fa-fire"></i> <?= number_format($food['calories'], 0) ?> kcal</span>
                            <?php endif; ?>
                            <?php if ($food['protein'] !== null): ?>
                                <span><i class="fa-solid fa-dumbbell"></i> <?= number_format($food['protein'], 1) ?>g protein</span>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($food['tags'])): ?>
                        <div class="tags">
                            <?php foreach ($food['tags'] as $tag): ?>
                                <span class="tag"><?= htmlspecialchars($tag['tag_name']) ?></span>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <div class="actions">
                        <?php if ($food['seller_id'] === $student_id): ?>
                            <a href="edit.php?id=<?= $food['food_id'] ?>" class="btn-edit"><i class="fa-solid fa-pen"></i> Edit</a>
                            <a href="delete.php?id=<?= $food['food_id'] ?>" class="btn-delete" onclick="return confirm('Delete this item?')"><i class="fa-solid fa-trash"></i> Delete</a>
                        <?php else: ?>
                            <a href="../orders/purchase.php?id=<?= $food['food_id'] ?>" class="btn-buy"><i class="fa-solid fa-cart-shopping"></i> Buy</a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

</body>
</html>
