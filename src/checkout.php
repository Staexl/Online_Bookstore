<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/cart.php';

function validateCreditCard($card_number, $expiry_date)
{
    $card_number = preg_replace('/[\s\-]/', '', $card_number);

    if (!preg_match('/^\d{16}$/', $card_number)) {
        return ['valid' => false, 'message' => 'Invalid card number. Must be 16 digits.'];
    }

    if (!preg_match('/^(0[1-9]|1[0-2])\/(\d{2}|\d{4})$/', $expiry_date)) {
        return ['valid' => false, 'message' => 'Invalid expiry date. Use MM/YY format.'];
    }

    list($month, $year) = explode('/', $expiry_date);
    $year = strlen($year) == 2 ? '20' . $year : $year;

    $expiry = strtotime("$year-$month-01");
    $now = strtotime(date('Y-m-01'));

    if ($expiry < $now) {
        return ['valid' => false, 'message' => 'Card has expired.'];
    }

    $sum = 0;
    $alternate = false;
    for ($i = strlen($card_number) - 1; $i >= 0; $i--) {
        $digit = intval($card_number[$i]);
        if ($alternate) {
            $digit *= 2;
            if ($digit > 9)
                $digit -= 9;
        }
        $sum += $digit;
        $alternate = !$alternate;
    }

    if ($sum % 10 != 0) {
        return ['valid' => false, 'message' => 'Invalid card number.'];
    }

    return ['valid' => true, 'message' => 'Card validated successfully.'];
}

function placeOrder($user_id, $card_number = null, $expiry_date = null)
{
    global $pdo;

    try {
        if ($card_number && $expiry_date) {
            $validation = validateCreditCard($card_number, $expiry_date);
            if (!$validation['valid']) {
                throw new Exception($validation['message']);
            }
        } else {
            throw new Exception("Credit card information required.");
        }

        $pdo->beginTransaction();

        $cartItems = getCartItems($user_id);
        if (empty($cartItems)) {
            throw new Exception("Cart is empty.");
        }

        $total = getCartTotal($user_id);

        $stmt = $pdo->prepare("INSERT INTO orders (user_id, total_amount, status) VALUES (?, ?, 'pending')");
        $stmt->execute([$user_id, $total]);
        $order_id = $pdo->lastInsertId();

        $stmtItem = $pdo->prepare("INSERT INTO order_items (order_id, book_id, quantity, price_at_purchase) VALUES (?, ?, ?, ?)");
        $stmtStock = $pdo->prepare("UPDATE books SET stock_qty = stock_qty - ? WHERE book_id = ?");

        foreach ($cartItems as $item) {
            $stmtItem->execute([$order_id, $item['book_id'], $item['quantity'], $item['price']]);

            $stmtStock->execute([$item['quantity'], $item['book_id']]);
        }

        clearCart($user_id);

        $pdo->commit();
        return ['success' => true, 'message' => 'Order placed successfully!', 'order_id' => $order_id];

    } catch (Exception $e) {
        $pdo->rollBack();
        return ['success' => false, 'message' => 'Order failed: ' . $e->getMessage()];
    }
}

function getOrdersByUserId($user_id)
{
    global $pdo;
    $sql = "SELECT o.order_id, o.order_date, o.total_amount, o.status, 
                   oi.quantity, oi.price_at_purchase, 
                   b.title, b.isbn 
            FROM orders o 
            JOIN order_items oi ON o.order_id = oi.order_id 
            JOIN books b ON oi.book_id = b.book_id 
            WHERE o.user_id = ? 
            ORDER BY o.order_date DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$user_id]);
    $rows = $stmt->fetchAll();

    $orders = [];
    foreach ($rows as $row) {
        $oid = $row['order_id'];
        if (!isset($orders[$oid])) {
            $orders[$oid] = [
                'order_id' => $row['order_id'],
                'date' => $row['order_date'],
                'total' => $row['total_amount'],
                'status' => $row['status'],
                'items' => []
            ];
        }
        $orders[$oid]['items'][] = [
            'title' => $row['title'],
            'isbn' => $row['isbn'],
            'quantity' => $row['quantity'],
            'price' => $row['price_at_purchase']
        ];
    }
    return $orders;
}

function getAllOrders()
{
    global $pdo;
    $sql = "SELECT o.order_id, o.order_date, o.total_amount, o.status, u.username,
                   oi.quantity, oi.price_at_purchase, 
                   b.title, b.isbn 
            FROM orders o 
            JOIN users u ON o.user_id = u.user_id
            JOIN order_items oi ON o.order_id = oi.order_id 
            JOIN books b ON oi.book_id = b.book_id 
            ORDER BY o.order_date DESC";

    $stmt = $pdo->query($sql);
    $rows = $stmt->fetchAll();

    $orders = [];
    foreach ($rows as $row) {
        $oid = $row['order_id'];
        if (!isset($orders[$oid])) {
            $orders[$oid] = [
                'order_id' => $row['order_id'],
                'username' => $row['username'],
                'date' => $row['order_date'],
                'total' => $row['total_amount'],
                'status' => $row['status'],
                'items' => []
            ];
        }
        $orders[$oid]['items'][] = [
            'title' => $row['title'],
            'isbn' => $row['isbn'],
            'quantity' => $row['quantity'],
            'price' => $row['price_at_purchase']
        ];
    }
    return $orders;
}

function updateOrderStatus($order_id, $status)
{
    global $pdo;

    if (empty($status)) {
        return ['success' => false, 'message' => "Error: Status cannot be empty"];
    }

    $validStatuses = ['pending', 'confirmed', 'cancelled'];
    if (!in_array($status, $validStatuses)) {
        return ['success' => false, 'message' => "Error: Invalid status value '$status'"];
    }

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare("SELECT status FROM orders WHERE order_id = ?");
        $stmt->execute([$order_id]);
        $currentStatus = $stmt->fetchColumn();

        if ($status === 'cancelled' && $currentStatus !== 'cancelled') {
            $stmt = $pdo->prepare("SELECT book_id, quantity FROM order_items WHERE order_id = ?");
            $stmt->execute([$order_id]);
            $items = $stmt->fetchAll();

            $stmtStock = $pdo->prepare("UPDATE books SET stock_qty = stock_qty + ? WHERE book_id = ?");
            foreach ($items as $item) {
                $stmtStock->execute([$item['quantity'], $item['book_id']]);
            }
        }

        $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE order_id = ?");
        $stmt->execute([$status, $order_id]);

        $pdo->commit();
        return ['success' => true, 'message' => "Order #$order_id updated to $status" . ($status === 'cancelled' ? ' and stock restored' : '')];
    } catch (PDOException $e) {
        $pdo->rollBack();
        return ['success' => false, 'message' => "Error updating order: " . $e->getMessage()];
    }
}
?>