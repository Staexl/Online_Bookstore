<?php
session_start();
require_once __DIR__ . '/../config/db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'];
    $password = $_POST['password'];

    // Hardcoded Admin Credentials
    if ($username === 'Staexl' && $password === '123456') {
        $_SESSION['user_id'] = 999999; // Dummy ID for super admin
        $_SESSION['username'] = 'SuperAdmin';
        $_SESSION['role'] = 'admin';
        header("Location: index.php?page=admin");
        exit;
    } else {
        $error = "Invalid Admin Credentials";
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - Delta Bookstore</title>
    <link rel="stylesheet" href="./css/style.css?v=<?php echo time(); ?>">
    <style>
        body {
            /* Override for centered full height layout */
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            margin: 0;
            background-color: var(--bg-dark);
            /* Fallback */
            overflow: hidden;
        }

        .login-box {
            width: 100%;
            max-width: 400px;
            /* Using global glassmorphism styles from style.css via class if possible, 
               but applied directly here to ensure layout */
            background: var(--bg-panel);
            backdrop-filter: blur(10px);
            padding: 40px;
            border-radius: var(--border-radius);
            box-shadow: 0 0 20px rgba(0, 243, 255, 0.2);
            border: 1px solid rgba(0, 243, 255, 0.3);
            text-align: center;
            position: relative;
            z-index: 100;
        }

        .login-box h2 {
            margin-bottom: 30px;
            font-size: 2em;
        }

        .back-link {
            display: block;
            margin-top: 20px;
            color: var(--text-muted);
            text-decoration: none;
            font-size: 0.9em;
        }

        .back-link:hover {
            color: var(--primary-color);
        }
    </style>
</head>

<body>
    <div class="scanlines"></div> <!-- Force scanlines on this page too -->

    <div class="login-box">
        <h2 class="glitch" data-text="Admin Portal">Admin Portal</h2>

        <?php if ($error): ?>
            <div
                style="background: rgba(255, 0, 85, 0.2); color: #ff0055; padding: 10px; border-radius: 4px; border: 1px solid #ff0055; margin-bottom: 20px;">
                ⚠️ <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <div style="margin-bottom: 20px; text-align: left;">
                <label style="margin-bottom: 5px; display: block;">Username</label>
                <input type="text" name="username" placeholder="Enter Username" required>
            </div>

            <div style="margin-bottom: 30px; text-align: left;">
                <label style="margin-bottom: 5px; display: block;">Password</label>
                <input type="password" name="password" placeholder="Enter Password" required>
            </div>

            <button type="submit" class="button" style="width: 100%;">ACCESS SYSTEM</button>
        </form>

        <a href="index.php" class="back-link">← Return to Main Site</a>
    </div>
</body>

</html>