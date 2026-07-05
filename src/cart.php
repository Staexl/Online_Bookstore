<?php
require_once __DIR__ . '/../config/db.php';

function addToCart($user_id, $book_id, $quantity = 1)
{
    global $pdo;

    try {
        $stmt = $pdo->prepare("SELECT * FROM cart WHERE user_id = ? AND book_id = ?");
        $stmt->execute([$user_id, $book_id]);
        $item = $stmt->fetch();

        if ($item) {
            $new_qty = $item['quantity'] + $quantity;
            $stmt = $pdo->prepare("UPDATE cart SET quantity = ? WHERE cart_id = ?");
            $stmt->execute([$new_qty, $item['cart_id']]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO cart (user_id, book_id, quantity) VALUES (?, ?, ?)");
            $stmt->execute([$user_id, $book_id, $quantity]);
        }
        return ['success' => true, 'message' => 'Added to cart'];
    } catch (PDOException $e) {
        return ['success' => false, 'message' => 'Error: Invalid session. Please logout and login again.'];
    }
}

function getCartItems($user_id)
{
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT c.*, b.title, b.price, GROUP_CONCAT(a.name SEPARATOR ', ') as authors 
        FROM cart c 
        JOIN books b ON c.book_id = b.book_id 
        LEFT JOIN book_authors ba ON b.book_id = ba.book_id
        LEFT JOIN authors a ON ba.author_id = a.author_id
        WHERE c.user_id = ?
        GROUP BY c.cart_id
    ");
    $stmt->execute([$user_id]);
    return $stmt->fetchAll();
}

function removeFromCart($cart_id, $user_id)
{
    global $pdo;
    $stmt = $pdo->prepare("DELETE FROM cart WHERE cart_id = ? AND user_id = ?");
    return $stmt->execute([$cart_id, $user_id]);
}

function clearCart($user_id)
{
    global $pdo;
    $stmt = $pdo->prepare("DELETE FROM cart WHERE user_id = ?");
    return $stmt->execute([$user_id]);
}

function getCartTotal($user_id)
{
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT SUM(c.quantity * b.price) as total 
        FROM cart c 
        JOIN books b ON c.book_id = b.book_id 
        WHERE c.user_id = ?
    ");
    $stmt->execute([$user_id]);
    $result = $stmt->fetch();
    return $result['total'] ?? 0.00;
}
function updateCartQuantity($cart_id, $quantity)
{
    global $pdo;
    if ($quantity <= 0) {
        return removeFromCart($cart_id, $_SESSION['user_id']);
    }
    $check = $pdo->prepare("SELECT user_id FROM cart WHERE cart_id = ?");
    $check->execute([$cart_id]);
    $item = $check->fetch();

    if ($item && $item['user_id'] == $_SESSION['user_id']) {
        $stmt = $pdo->prepare("UPDATE cart SET quantity = ? WHERE cart_id = ?");
        return $stmt->execute([$quantity, $cart_id]);
    }
    return false;
}

?>