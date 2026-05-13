<?php
session_start();
require_once '../config/database.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email']);
    $password = $_POST['password'];

    if (empty($email) || empty($password)) {
        $error = "All fields are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format.";
    } else {
        $stmt = $conn->prepare("SELECT student_id, name, password, role FROM Student WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $student = $result->fetch_assoc();

            if (password_verify($password, $student['password'])) {
                $_SESSION['student_id'] = $student['student_id'];
                $_SESSION['name']       = $student['name'];
                $_SESSION['role']       = $student['role'];

                header("Location: ../index.php");
                exit;
            } else {
                $error = "Incorrect password.";
            }
        } else {
            $error = "No account found with that email.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — BMCC Food Market</title>
    <link rel="stylesheet" href="login.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>

<div class="wrapper">
    <header>BMCC Food Market</header>
    <p class="subheader">Campus food sharing platform</p>

    <?php if ($error): ?>
        <div class="alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST">

        <div class="field">
            <div class="input-area">
                <input type="email" name="email" placeholder="Email Address" required>
                <i class="fa-solid fa-envelope icon"></i>
                <i class="fa-solid fa-circle-exclamation error-icon"></i>
            </div>
        </div>

        <div class="field">
            <div class="input-area">
                <input type="password" name="password" placeholder="Password" required>
                <i class="fa-solid fa-lock icon"></i>
                <i class="fa-solid fa-circle-exclamation error-icon"></i>
            </div>
        </div>

        <div class="field">
            <input type="submit" value="Login">
        </div>

    </form>

    <div class="register-link">
        Don't have an account? <a href="register.php">Register here</a>
        <br>
        <a href="../index.php">Back to main page</a>
    </div>
</div>

</body>
</html>
