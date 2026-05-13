<?php
session_start();
require_once '../config/database.php';

//Check is it seller
if (!isset($_SESSION['student_id']) || $_SESSION['role'] === 'buyer') {
    header("Location: ../auth/login.php");
    exit;
}

$error   = '';
$success = '';
$affordable_rate = 0.70;
$pickup_locations = [
    'Main Campus Cafeteria',
    'Fiterman Cafe'
];
$pickup_hours = [
    'Main Campus Cafeteria' => 'Mon-Thu 7:30 a.m.-7 p.m., Fri 7:30 a.m.-5 p.m., Sat 8 a.m.-1 p.m.',
    'Fiterman Cafe' => 'Mon-Thu 8 a.m.-5 p.m.'
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $seller_id   = $_SESSION['student_id'];
    $food_name   = trim($_POST['food_name']);
    $quantity    = (int) $_POST['quantity'];
    $original_price = (float) $_POST['original_price'];
    $price       = (float) $_POST['price'];
    $expiry_date = $_POST['expired_date'];
    $pickup_location = trim($_POST['pickup_location'] ?? '');
    $pickup_time = $_POST['pickup_time'] ?? '';
    $tags        = isset($_POST['tags']) ? $_POST['tags'] : [];
    $max_allowed_price = round($original_price * $affordable_rate, 2);

    // Validation
    if (empty($food_name) || empty($quantity) || empty($original_price) || empty($price) || empty($expiry_date) || empty($pickup_location) || empty($pickup_time)) {
        $error = "Food name, quantity, original price, selling price, expiry date, pickup location, and pickup time are required.";
    } elseif ($quantity <= 0) {
        $error = "Quantity must be greater than 0";
    } elseif ($original_price <= 0) {
        $error = "Original price must be greater than 0.";
    } elseif ($price <= 0) {
        $error = "Selling price must be greater than 0.";
    } elseif (!in_array($pickup_location, $pickup_locations, true)) {
        $error = "Pickup location must be Main Campus Cafeteria or Fiterman Cafe.";
    } elseif (!preg_match('/^\d{2}:\d{2}$/', $pickup_time)) {
        $error = "Please choose a valid pickup time.";
    } elseif ($price > $max_allowed_price) {
        $error = "Selling price must be affordable. Maximum allowed price is $" . number_format($max_allowed_price, 2) . " (70% of original price).";
    } elseif ($expiry_date < date('Y-m-d')) {
        $error = "Expiry date cannot be in the past.";
    } else {

        // 1. Insert into FoodItem database
        $stmt = $conn->prepare("INSERT INTO FoodItem (seller_id, food_name, quantity, original_price, price, expired_date, pickup_location, pickup_time) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("isiddsss", $seller_id, $food_name, $quantity, $original_price, $price, $expiry_date, $pickup_location, $pickup_time);

        if ($stmt->execute()) {
            $food_id = $conn->insert_id;

            // 2. Insert into NutritionInfo database
            $calories      = !empty($_POST['calories'])      ? (float)$_POST['calories']      : null;
            $protein       = !empty($_POST['protein'])       ? (float)$_POST['protein']       : null;
            $fat           = !empty($_POST['fat'])           ? (float)$_POST['fat']           : null;
            $carbohydrates = !empty($_POST['carbohydrates']) ? (float)$_POST['carbohydrates'] : null;
            $fiber         = !empty($_POST['fiber'])         ? (float)$_POST['fiber']         : null;
            $sugar         = !empty($_POST['sugar'])         ? (float)$_POST['sugar']         : null;
            $sodium        = !empty($_POST['sodium'])        ? (float)$_POST['sodium']        : null;
            $vitamin_a     = !empty($_POST['vitamin_a'])     ? (float)$_POST['vitamin_a']     : null;
            $vitamin_c     = !empty($_POST['vitamin_c'])     ? (float)$_POST['vitamin_c']     : null;
            $calcium       = !empty($_POST['calcium'])       ? (float)$_POST['calcium']       : null;
            $iron          = !empty($_POST['iron'])          ? (float)$_POST['iron']          : null;

            $nutri = $conn->prepare("INSERT INTO NutritionInfo (food_id, calories, protein, fat, carbohydrates, fiber, sugar, sodium, vitamin_a, vitamin_c, calcium, iron) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $nutri->bind_param("iddddddddddd", $food_id, $calories, $protein, $fat, $carbohydrates, $fiber, $sugar, $sodium, $vitamin_a, $vitamin_c, $calcium, $iron);
            $nutri->execute();

            // 3. INSERT into FoodItem_Tags
            if (!empty($tags)) {
                $tag_stmt = $conn->prepare("INSERT INTO FoodItem_Tags (food_id, tag_id) VALUES (?, ?)");
                foreach ($tags as $tag_id) {
                    $tag_id = (int)$tag_id;
                    $tag_stmt->bind_param("ii", $food_id, $tag_id);
                    $tag_stmt->execute();
                }
            }

            $success = "Food item listed successfully!";
        } else {
            $error = "Failed to upload food item. Please try again.";
        }
    }
}

// Load tags from DB for checkboxes
$tags_result = $conn->query("SELECT tag_id, tag_name FROM Tags ORDER BY tag_name");
$all_tags = $tags_result->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload Food — BMCC Food Market</title>
    <link rel="stylesheet" href="upload.css?v=2">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>

<div class="wrapper">
    <header>Upload Food Item</header>
    <p class="subheader">List your extra food for other students</p>

    <?php if ($error): ?>
        <div class="alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert-success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <form method="POST">

        <div class="section-title">Basic Info</div>

        <div class="field">
            <label>Food Name *</label>
            <div class="input-area">
                <input type="text" name="food_name" id="food_name" placeholder="e.g. Cookie" required>
                <i class="fa-solid fa-burger icon"></i>
            </div>
        </div>

        <button type="button" class="ai-button" id="aiSuggest">
            <i class="fa-solid fa-wand-magic-sparkles"></i>
            AI fill nutrition and tags
        </button>
        <div class="ai-message" id="aiMessage"></div>

        <div class="field">
            <label>Quantity *</label>
            <div class="input-area">
                <input type="number" name="quantity" placeholder="Number of units" min="1" required>
                <i class="fa-solid fa-cubes icon"></i>
            </div>
        </div>

        <div class="field">
            <label>Original market price ($) *</label>
            <div class="input-area">
                <input type="number" name="original_price" id="original_price" placeholder="e.g. 10.00" step="0.01" min="0.01" required>
                <i class="fa-solid fa-store icon"></i>
            </div>
        </div>

        <div class="field">
            <label>Selling price per unit ($) *</label>
            <div class="input-area">
                <input type="number" name="price" id="price" placeholder="e.g. 7.00" step="0.01" min="0.01" required>
                <i class="fa-solid fa-money-bill icon"></i>
            </div>
            <div class="fair-price-note" id="fairPriceNote">Selling price must be 70% or less of the original price.</div>
        </div>

        <div class="field">
            <label>Expiry Date *</label>
            <div class="input-area">
                <input type="date" name="expired_date" min="<?= date('Y-m-d') ?>" required>
                <i class="fa-regular fa-calendar icon"></i>
            </div>
        </div>

        <div class="pickup-rule">
            <i class="fa-solid fa-location-dot"></i>
            Seller must give the food at Main Campus Cafeteria or Fiterman Cafe during open hours.
        </div>

        <div class="field">
            <label>Pickup Location *</label>
            <div class="input-area">
                <select name="pickup_location" required>
                    <option value="">Choose pickup location</option>
                    <?php foreach ($pickup_locations as $location): ?>
                        <option value="<?= htmlspecialchars($location) ?>"><?= htmlspecialchars($location) ?></option>
                    <?php endforeach; ?>
                </select>
                <i class="fa-solid fa-location-dot icon"></i>
            </div>
        </div>

        <div class="field">
            <label>Pickup Time *</label>
            <div class="input-area">
                <input type="time" name="pickup_time" required>
                <i class="fa-regular fa-clock icon"></i>
            </div>
        </div>

        <div class="pickup-hours">
            <?php foreach ($pickup_hours as $location => $hours): ?>
                <div><strong><?= htmlspecialchars($location) ?>:</strong> <?= htmlspecialchars($hours) ?></div>
            <?php endforeach; ?>
        </div>

        
        <div class="section-title">Nutrition Info <span style="font-weight:400;font-size:12px;color:#9ca3af;">(optional)</span></div>

        <div class="nutrition-grid">
            <div class="field">
                <label>Calories (kcal)</label>
                <div class="input-area">
                    <input type="number" name="calories" placeholder="e.g. 250" step="0.01" min="0">
                    <i class="fa-solid fa-fire icon"></i>
                </div>
            </div>
            <div class="field">
                <label>Protein (g)</label>
                <div class="input-area">
                    <input type="number" name="protein" placeholder="e.g. 10" step="0.01" min="0">
                    <i class="fa-solid fa-dumbbell icon"></i>
                </div>
            </div>
            <div class="field">
                <label>Fat (g)</label>
                <div class="input-area">
                    <input type="number" name="fat" placeholder="e.g. 5" step="0.01" min="0">
                    <i class="fa-solid fa-droplet icon"></i>
                </div>
            </div>
            <div class="field">
                <label>Carbohydrates (g)</label>
                <div class="input-area">
                    <input type="number" name="carbohydrates" placeholder="e.g. 40" step="0.01" min="0">
                    <i class="fa-solid fa-wheat-awn icon"></i>
                </div>
            </div>
            <div class="field">
                <label>Fiber (g)</label>
                <div class="input-area">
                    <input type="number" name="fiber" placeholder="e.g. 3" step="0.01" min="0">
                    <i class="fa-solid fa-seedling icon"></i>
                </div>
            </div>
            <div class="field">
                <label>Sugar (g)</label>
                <div class="input-area">
                    <input type="number" name="sugar" placeholder="e.g. 8" step="0.01" min="0">
                    <i class="fa-solid fa-candy-cane icon"></i>
                </div>
            </div>
            <div class="field">
                <label>Sodium (mg)</label>
                <div class="input-area">
                    <input type="number" name="sodium" placeholder="e.g. 200" step="0.01" min="0">
                    <i class="fa-solid fa-s icon"></i>
                </div>
            </div>
            <div class="field">
                <label>Vitamin A (mg)</label>
                <div class="input-area">
                    <input type="number" name="vitamin_a" placeholder="e.g. 0.5" step="0.01" min="0">
                    <i class="fa-solid fa-sun icon"></i>
                </div>
            </div>
            <div class="field">
                <label>Vitamin C (mg)</label>
                <div class="input-area">
                    <input type="number" name="vitamin_c" placeholder="e.g. 15" step="0.01" min="0">
                    <i class="fa-solid fa-lemon icon"></i>
                </div>
            </div>
            <div class="field">
                <label>Calcium (mg)</label>
                <div class="input-area">
                    <input type="number" name="calcium" placeholder="e.g. 100" step="0.01" min="0">
                    <i class="fa-solid fa-bone icon"></i>
                </div>
            </div>
            <div class="field">
                <label>Iron (mg)</label>
                <div class="input-area">
                    <input type="number" name="iron" placeholder="e.g. 2" step="0.01" min="0">
                    <i class="fa-solid fa-circle-dot icon"></i>
                </div>
            </div>
        </div>

        <!-- Tags -->
        <div class="section-title">Tags <span style="font-weight:400;font-size:12px;color:#9ca3af;">(optional)</span></div>

        <div class="tags-grid">
            <?php foreach ($all_tags as $tag): ?>
                <label class="tag-item">
                    <input type="checkbox" name="tags[]" value="<?= $tag['tag_id'] ?>">
                    <?= htmlspecialchars($tag['tag_name']) ?>
                </label>
            <?php endforeach; ?>
        </div>

        <input type="submit" value="Upload Food Item">

    </form>

    <div class="back-link">
        <a href="list.php"><i class="fa-solid fa-arrow-left"></i> Back to listings</a>
    </div>
</div>

<script>
    const aiButton = document.getElementById('aiSuggest');
    const aiMessage = document.getElementById('aiMessage');
    const nutritionFields = [
        'calories',
        'protein',
        'fat',
        'carbohydrates',
        'fiber',
        'sugar',
        'sodium',
        'vitamin_a',
        'vitamin_c',
        'calcium',
        'iron'
    ];

    aiButton.addEventListener('click', async () => {
        const foodName = document.getElementById('food_name').value.trim();
        if (!foodName) {
            aiMessage.textContent = 'Enter a food name first.';
            aiMessage.className = 'ai-message error';
            return;
        }

        aiButton.disabled = true;
        aiMessage.textContent = 'Getting AI suggestions...';
        aiMessage.className = 'ai-message';

        try {
            const formData = new FormData();
            formData.append('food_name', foodName);

            const response = await fetch('ai_suggest.php', {
                method: 'POST',
                body: formData
            });
            const result = await response.json();

            if (!result.ok) {
                throw new Error(result.error || 'AI suggestions failed.');
            }

            nutritionFields.forEach((field) => {
                const input = document.querySelector(`[name="${field}"]`);
                const value = result.data[field];
                if (input && value !== null && value !== undefined) {
                    input.value = value;
                }
            });

            document.querySelectorAll('[name="tags[]"]').forEach((checkbox) => {
                checkbox.checked = result.data.tag_ids.includes(Number(checkbox.value));
            });

            const originalPriceInput = document.getElementById('original_price');
            const sellingPriceInput = document.getElementById('price');

            if (originalPriceInput && result.data.estimated_market_price !== null && result.data.estimated_market_price !== undefined) {
                originalPriceInput.value = Number(result.data.estimated_market_price).toFixed(2);
            }

            if (sellingPriceInput && result.data.suggested_selling_price !== null && result.data.suggested_selling_price !== undefined) {
                sellingPriceInput.value = Number(result.data.suggested_selling_price).toFixed(2);
            }

            updateFairPriceNote();
            aiMessage.textContent = 'Suggestions added, including estimated market price. Please review before uploading.';
            aiMessage.className = 'ai-message success';
        } catch (error) {
            aiMessage.textContent = error.message;
            aiMessage.className = 'ai-message error';
        } finally {
            aiButton.disabled = false;
        }
    });

    const originalPriceInput = document.getElementById('original_price');
    const sellingPriceInput = document.getElementById('price');
    const fairPriceNote = document.getElementById('fairPriceNote');

    function updateFairPriceNote() {
        const originalPrice = parseFloat(originalPriceInput.value) || 0;
        const maxPrice = originalPrice * 0.70;

        if (maxPrice > 0) {
            fairPriceNote.textContent = 'Maximum affordable selling price: $' + maxPrice.toFixed(2);
        } else {
            fairPriceNote.textContent = 'Selling price must be 70% or less of the original price.';
        }

        sellingPriceInput.max = maxPrice > 0 ? maxPrice.toFixed(2) : '';
    }

    originalPriceInput.addEventListener('input', updateFairPriceNote);
    updateFairPriceNote();
</script>
</body>
</html>
