<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../src/auth.php';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delta Bookstore</title>
    <link rel="stylesheet" href="./css/style.css?v=<?php echo time(); ?>">
</head>

<body>
    <header>
        <div class="container">
            <div id="branding">
                <h1 class="glitch" data-text="Delta Bookstore">Delta Bookstore</h1>
            </div>
            <nav>
                <ul>
                    <li><a href="index.php">Home</a></li>
                    <?php if (isLoggedIn()): ?>
                        <li><a href="index.php?page=cart">Cart</a></li>
                        <li><a href="index.php?page=profile">Profile</a></li>
                        <?php if (isAdmin()): ?>
                            <li><a href="index.php?page=admin">Admin</a></li>
                        <?php endif; ?>
                        <li><a href="index.php?action=logout">Logout
                                (<?php echo htmlspecialchars($_SESSION['username']); ?>)</a></li>
                    <?php else: ?>
                        <li><a href="index.php?page=login">Login</a></li>
                        <li><a href="index.php?page=register">Register</a></li>
                    <?php endif; ?>
                </ul>
            </nav>
        </div>
    </header>
    <div class="container">