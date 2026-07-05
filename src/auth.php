<?php
require_once __DIR__ . '/../config/db.php';

session_start();

function registerUser($username, $email, $password, $fname, $lname, $phone, $address)
{
    global $pdo;

    $stmt = $pdo->prepare("SELECT user_id FROM users WHERE username = ? OR email = ?");
    $stmt->execute([$username, $email]);
    if ($stmt->fetch()) {
        return ['success' => false, 'message' => 'Username or Email already exists'];
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);

    try {
        $stmt = $pdo->prepare("INSERT INTO users (username, email, password_hash, fname, lname, phone, address, role) VALUES (?, ?, ?, ?, ?, ?, ?, 'customer')");
        $stmt->execute([$username, $email, $hash, $fname, $lname, $phone, $address]);
        return ['success' => true, 'message' => 'Registration successful'];
    } catch (PDOException $e) {
        return ['success' => false, 'message' => 'Registration failed: ' . $e->getMessage()];
    }
}

function loginUser($username, $password)
{
    global $pdo;

    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password_hash'])) {
        $_SESSION['user_id'] = $user['user_id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        return ['success' => true, 'message' => 'Login successful'];
    } else {
        return ['success' => false, 'message' => 'Invalid credentials'];
    }
}

function updateUserProfile($user_id, $fname, $lname, $email, $phone, $address, $new_password = null)
{
    global $pdo;

    try {
        if ($new_password) {
            $hash = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET fname=?, lname=?, email=?, phone=?, address=?, password_hash=? WHERE user_id=?");
            $stmt->execute([$fname, $lname, $email, $phone, $address, $hash, $user_id]);
        } else {
            $stmt = $pdo->prepare("UPDATE users SET fname=?, lname=?, email=?, phone=?, address=? WHERE user_id=?");
            $stmt->execute([$fname, $lname, $email, $phone, $address, $user_id]);
        }
        return ['success' => true, 'message' => 'Profile updated successfully'];
    } catch (PDOException $e) {
        return ['success' => false, 'message' => 'Update failed: ' . $e->getMessage()];
    }
}

function getUserById($user_id)
{
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = ?");
    $stmt->execute([$user_id]);
    return $stmt->fetch();
}

function logoutUser()
{
    session_destroy();
    return ['success' => true, 'message' => 'Logged out'];
}

function isLoggedIn()
{
    return isset($_SESSION['user_id']);
}

function isAdmin()
{
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}
?>