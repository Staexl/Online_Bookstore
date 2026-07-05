<?php
require_once __DIR__ . '/../config/db.php';

session_start();
$message = '';
$message_type = '';

// Hardcoded credentials for this specific tool
$valid_user = 'Staexl';
$valid_pass = '123456';

// Handle Login to this tool
if (isset($_POST['tool_login'])) {
    if ($_POST['admin_user'] === $valid_user && $_POST['admin_pass'] === $valid_pass) {
        $_SESSION['is_super_admin'] = true;
        $message = 'Welcome, Admin ' . htmlspecialchars($_POST['admin_user']) . '!';
        $message_type = 'success';
    } else {
        $message = 'Invalid credentials. Access denied.';
        $message_type = 'error';
    }
}

// Handle Promotion
if (isset($_POST['promote_user']) && isset($_SESSION['is_super_admin'])) {
    $username = $_POST['username'];
    $stmt = $pdo->prepare("UPDATE users SET role = 'admin' WHERE username = ?");
    if ($stmt->execute([$username])) {
        if ($stmt->rowCount() > 0) {
            $message = "✓ Success! User '$username' is now an Admin.";
            $message_type = 'success';
        } else {
            $message = "✗ User '$username' not found.";
            $message_type = 'error';
        }
    } else {
        $message = '✗ Error updating user.';
        $message_type = 'error';
    }
}

// Handle Demotion (Remove Admin)
if (isset($_POST['demote_user']) && isset($_SESSION['is_super_admin'])) {
    $username = $_POST['username_demote'];
    // Don't allow demoting the super admin account
    if ($username === $valid_user) {
        $message = "✗ Cannot demote the super admin account!";
        $message_type = 'error';
    } else {
        $stmt = $pdo->prepare("UPDATE users SET role = 'customer' WHERE username = ? AND role = 'admin'");
        if ($stmt->execute([$username])) {
            if ($stmt->rowCount() > 0) {
                $message = "✓ Success! User '$username' is now a Customer.";
                $message_type = 'success';
            } else {
                $message = "✗ User '$username' not found or is not an admin.";
                $message_type = 'error';
            }
        } else {
            $message = '✗ Error updating user.';
            $message_type = 'error';
        }
    }
}

// Handle Logout
if (isset($_POST['tool_logout'])) {
    unset($_SESSION['is_super_admin']);
    $message = 'Logged out successfully.';
    $message_type = 'success';
}

// Get list of all admins
$admins = [];
if (isset($_SESSION['is_super_admin'])) {
    $stmt = $pdo->query("SELECT username, email, fname, lname, created_at FROM users WHERE role = 'admin' ORDER BY username");
    $admins = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>🔐 Super Admin Console - Delta Bookstore</title>
    <link rel="stylesheet" href="./css/style.css?v=<?php echo time(); ?>">
    <style>
        .admin-console {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .console-card {
            background: var(--bg-panel);
            backdrop-filter: blur(10px);
            padding: 40px;
            border-radius: var(--border-radius);
            box-shadow: 0 0 30px rgba(0, 0, 0, 0.5);
            border: 1px solid rgba(0, 243, 255, 0.2);
            max-width: 600px;
            width: 100%;
            animation: slideUp 0.5s ease-out;
            color: var(--text-main);
        }

        .console-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .console-header h1 {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            font-size: 2em;
            margin: 0;
        }

        .action-grid {
            display: grid;
            gap: 20px;
            margin-top: 30px;
        }

        .action-card {
            background: linear-gradient(135deg, rgba(99, 102, 241, 0.05) 0%, rgba(236, 72, 153, 0.05) 100%);
            padding: 25px;
            border-radius: var(--border-radius);
            border: 2px solid var(--light-gray);
            transition: all 0.3s ease;
        }

        .action-card:hover {
            border-color: var(--primary-color);
            transform: translateY(-3px);
            box-shadow: var(--shadow-lg);
        }

        .action-card h3 {
            margin-top: 0;
            color: var(--dark);
            font-size: 1.2em;
        }

        .admin-list {
            background: var(--light-gray);
            padding: 20px;
            border-radius: var(--border-radius-sm);
            margin-top: 20px;
        }

        .admin-item {
            background: var(--white);
            padding: 15px;
            margin-bottom: 10px;
            border-radius: var(--border-radius-sm);
            border-left: 4px solid var(--primary-color);
        }

        .admin-item:last-child {
            margin-bottom: 0;
        }

        .admin-badge {
            display: inline-block;
            padding: 4px 12px;
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: var(--white);
            border-radius: 20px;
            font-size: 0.8em;
            font-weight: 600;
            margin-left: 10px;
        }

        .back-link {
            display: inline-block;
            margin-top: 20px;
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .back-link:hover {
            color: var(--secondary-color);
            transform: translateX(-5px);
        }
    </style>
</head>

<body>
    <div class="admin-console">
        <div class="console-card">
            <div class="console-header">
                <h1>🔐 Super Admin Console</h1>
                <p style="color: var(--gray); margin-top: 10px;">Manage administrator privileges</p>
            </div>

            <?php if ($message): ?>
                <div
                    style="background: <?php echo $message_type === 'success' ? 'linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%)' : 'linear-gradient(135deg, #fee2e2 0%, #fecaca 100%)'; ?>; 
                            color: <?php echo $message_type === 'success' ? '#065f46' : '#991b1b'; ?>; 
                            padding: 15px; 
                            border-radius: 12px; 
                            margin-bottom: 20px; 
                            border-left: 5px solid <?php echo $message_type === 'success' ? '#10b981' : '#ef4444'; ?>;">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <?php if (!isset($_SESSION['is_super_admin'])): ?>
                <!-- Login Form -->
                <p style="text-align: center; color: var(--gray); margin-bottom: 20px;">
                    🔒 Please authenticate to access admin tools
                </p>
                <form method="POST">
                    <input type="hidden" name="tool_login" value="1">
                    <label>Username</label>
                    <input type="text" name="admin_user" placeholder="Enter super admin username" required autofocus>
                    <label>Password</label>
                    <input type="password" name="admin_pass" placeholder="Enter password" required>
                    <button type="submit" class="button" style="width: 100%; margin-top: 20px;">
                        🔓 Unlock Console
                    </button>
                </form>
            <?php else: ?>
                <!-- Admin Management Interface -->
                <div class="action-grid">
                    <!-- Promote User Card -->
                    <div class="action-card">
                        <h3>➕ Promote User to Admin</h3>
                        <p style="color: var(--gray); font-size: 0.9em; margin-bottom: 15px;">
                            Grant administrative privileges to a user
                        </p>
                        <form method="POST">
                            <input type="hidden" name="promote_user" value="1">
                            <label>Username</label>
                            <input type="text" name="username" required placeholder="Enter username to promote">
                            <button type="submit" class="button"
                                style="width: 100%; margin-top: 10px; background: linear-gradient(135deg, #10b981 0%, #059669 100%);">
                                👑 Make Admin
                            </button>
                        </form>
                    </div>

                    <!-- Demote User Card -->
                    <div class="action-card">
                        <h3>➖ Remove Admin Privileges</h3>
                        <p style="color: var(--gray); font-size: 0.9em; margin-bottom: 15px;">
                            Demote an admin back to customer
                        </p>
                        <form method="POST"
                            onsubmit="return confirm('Are you sure you want to remove admin privileges from this user?');">
                            <input type="hidden" name="demote_user" value="1">
                            <label>Username</label>
                            <input type="text" name="username_demote" required placeholder="Enter username to demote">
                            <button type="submit" class="button"
                                style="width: 100%; margin-top: 10px; background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);">
                                👤 Make Customer
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Current Admins List -->
                <?php if (!empty($admins)): ?>
                    <div style="margin-top: 30px;">
                        <h3 style="color: var(--dark);">👥 Current Administrators (<?php echo count($admins); ?>)</h3>
                        <div class="admin-list">
                            <?php foreach ($admins as $admin): ?>
                                <div class="admin-item">
                                    <strong><?php echo htmlspecialchars($admin['username']); ?></strong>
                                    <?php if ($admin['username'] === $valid_user): ?>
                                        <span class="admin-badge">SUPER ADMIN</span>
                                    <?php endif; ?>
                                    <br>
                                    <small style="color: var(--gray);">
                                        <?php echo htmlspecialchars($admin['fname'] . ' ' . $admin['lname']); ?> •
                                        <?php echo htmlspecialchars($admin['email']); ?>
                                    </small>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Action Buttons -->
                <div style="display: flex; gap: 10px; margin-top: 30px;">
                    <form method="POST" style="flex: 1; margin: 0;">
                        <input type="hidden" name="tool_logout" value="1">
                        <button type="submit" class="button"
                            style="background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%); width: 100%;">
                            🚪 Logout
                        </button>
                    </form>
                    <a href="index.php" class="button" style="flex: 1; text-align: center; text-decoration: none;">
                        🏠 Back to Home
                    </a>
                </div>
            <?php endif; ?>

            <?php if (!isset($_SESSION['is_super_admin'])): ?>
                <a href="index.php" class="back-link">← Back to Home</a>
            <?php endif; ?>
        </div>
    </div>
</body>

</html>