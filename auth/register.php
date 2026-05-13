<?php
session_start();
require_once '../config/database.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = trim($_POST['name']);
    $email    = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm  = $_POST['confirm_password'];
    $role     = $_POST['role'];

    if (empty($name) || empty($email) || empty($password) || empty($role)) {
        $error = "All fields are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format.";
    } elseif (strlen($password) < 8) {
        $error = "Password must be at least 8 characters.";
    } elseif ($password !== $confirm) {
        $error = "Passwords do not match.";
    } else {
        $stmt = $conn->prepare("SELECT student_id FROM Student WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $error = "Email already registered.";
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $insert = $conn->prepare("INSERT INTO Student (name, email, password, role) VALUES (?, ?, ?, ?)");
            $insert->bind_param("ssss", $name, $email, $hashed, $role);

            if ($insert->execute()) {
                $success = "Account created! You can now log in.";
            } else {
                $error = "Registration failed. Please try again.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register — BMCC Food Market</title>
    <link rel="stylesheet" href="register.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>

<div class="wrapper">
    <header>BMCC Food Market</header>
    <p class="subheader">Campus food sharing platform</p>

    <?php if ($error): ?>
        <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <form method="POST">

        <div class="field">
            <div class="input-area">
                <input type="text" name="name" placeholder="Full Name" required>
                <i class="fa-solid fa-user icon"></i>
                <i class="fa-solid fa-circle-exclamation error-icon"></i>
            </div>
        </div>

        <div class="field">
            <div class="input-area">
                <input type="email" name="email" placeholder="Email Address" required>
                <i class="fa-solid fa-envelope icon"></i>
                <i class="fa-solid fa-circle-exclamation error-icon"></i>
            </div>
        </div>

        <div class="field">
            <div class="input-area">
                <input type="password" name="password" placeholder="Password (min 8 chars)" required>
                <i class="fa-solid fa-lock icon"></i>
                <i class="fa-solid fa-circle-exclamation error-icon"></i>
            </div>
        </div>

        <div class="field">
            <div class="input-area">
                <input type="password" name="confirm_password" placeholder="Confirm Password" required>
                <i class="fa-solid fa-lock icon"></i>
                <i class="fa-solid fa-circle-exclamation error-icon"></i>
            </div>
        </div>

        <div class="field">
            <div class="input-area">
                <select name="role" required>
                    <option value="">-- Select Role --</option>
                    <option value="buyer">Buyer</option>
                    <option value="seller">Seller</option>
                    <option value="both">Both</option>
                </select>
                <i class="fa-solid fa-user-tag icon"></i>
            </div>
        </div>

        <div class="field">
            <input type="submit" value="Create Account">
        </div>

    </form>

    <div class="login-link">
        Already have an account? <a href="login.php">Login here</a>
        <br>
        <a href="../index.php">Back to main page</a>
    </div>
</div>

</body>
</html>
