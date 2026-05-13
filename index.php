<?php
session_start();

$is_logged_in = isset($_SESSION['student_id']);
$student_name = $_SESSION['name'] ?? '';
$student_role = $_SESSION['role'] ?? '';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BMCC Food Market</title>
    <link rel="stylesheet" href="index.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>

<nav class="navbar">
    <a class="brand" href="index.php">BMCC Food Market</a>
    <div class="nav-links">
        <?php if ($is_logged_in): ?>
            <span class="greeting">Hi, <?= htmlspecialchars($student_name) ?></span>
            <a href="food/list.php">Browse Food</a>
            <?php if ($student_role === 'seller' || $student_role === 'both'): ?>
                <a href="food/upload.php" class="btn-upload"><i class="fa-solid fa-plus"></i> Upload Food</a>
                <a href="orders/seller_orders.php">Sales</a>
            <?php endif; ?>
            <a href="orders/my_orders.php">My Orders</a>
            <a href="auth/logout.php">Logout</a>
        <?php else: ?>
            <a href="auth/login.php">Login</a>
            <a href="auth/register.php" class="btn-upload">Register</a>
        <?php endif; ?>
    </div>
</nav>

<main>
    <section class="intro">
        <div class="intro-content">
            <p class="eyebrow">Student food sharing on campus</p>
            <h1>BMCC Food Market</h1>
            <p class="purpose">
                The purpose of this project is to create a simple and useful food market platform for students.
                It helps reduce food waste, supports affordable food sharing, and makes it easier for students to
                find available meals or snacks on campus.
            </p>
            <div class="intro-actions">
                <a href="<?= $is_logged_in ? 'food/list.php' : 'auth/login.php' ?>" class="primary-action">
                    <i class="fa-solid fa-basket-shopping"></i>
                    Browse Food
                </a>
                <?php if (!$is_logged_in): ?>
                    <a href="auth/register.php" class="secondary-action">Create Account</a>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <section class="info-section">
        <div class="section-heading">
            <h2>Market Rules</h2>
            <p>Keep every listing clear, affordable, and respectful for the BMCC student community.</p>
        </div>

        <div class="info-grid">
            <article class="info-card">
                <i class="fa-solid fa-circle-check"></i>
                <h3>List safe food only</h3>
                <p>Post food that is fresh, sealed or clearly described, and not past the expiration date.</p>
            </article>

            <article class="info-card">
                <i class="fa-solid fa-tags"></i>
                <h3>Use fair prices</h3>
                <p>Prices should stay affordable for students and follow the app's 70% of original price rule.</p>
            </article>

            <article class="info-card">
                <i class="fa-solid fa-message"></i>
                <h3>Share clear details</h3>
                <p>Include the food name, quantity, price, expiration date, and helpful dietary tags when possible.</p>
            </article>

            <article class="info-card">
                <i class="fa-solid fa-handshake"></i>
                <h3>Be respectful</h3>
                <p>Pick up orders on time, communicate politely, and cancel only when necessary.</p>
            </article>
        </div>
    </section>

    <section class="pickup-section">
        <div class="pickup-content">
            <div>
                <p class="eyebrow">Pickup Location</p>
                <h2>Pickup happens at approved BMCC locations</h2>
                <p>
                    Sellers must choose a pickup time and give the food at either Main Campus Cafeteria or Fiterman
                    Cafe. Buyers must pick up the food at the selected place and time.
                </p>
            </div>

            <div class="pickup-list">
                <div><i class="fa-solid fa-location-dot"></i> Locations: Main Campus Cafeteria or Fiterman Cafe.</div>
                <div><i class="fa-solid fa-clock"></i> Main Campus Cafeteria: Mon-Thu 7:30 a.m.-7 p.m., Fri 7:30 a.m.-5 p.m., Sat 8 a.m.-1 p.m.</div>
                <div><i class="fa-solid fa-clock"></i> Fiterman Cafe: Mon-Thu 8 a.m.-5 p.m.</div>
                <div><i class="fa-solid fa-user-group"></i> Seller and buyer meet at the selected location only.</div>
            </div>
        </div>
    </section>
</main>

</body>
</html>
