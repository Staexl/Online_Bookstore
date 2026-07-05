<?php
require_once __DIR__ . '/../config/db.php';

function getSalesLastMonth()
{
    global $pdo;
    $sql = "SELECT SUM(total_amount) as total 
            FROM orders 
            WHERE status = 'confirmed' 
            AND order_date >= DATE_SUB(CURDATE(), INTERVAL 1 MONTH)";
    $stmt = $pdo->query($sql);
    return $stmt->fetch()['total'] ?? 0;
}

function getSalesByDate($date)
{
    global $pdo;
    $sql = "SELECT SUM(total_amount) as total 
            FROM orders 
            WHERE status = 'confirmed' 
            AND DATE(order_date) = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$date]);
    return $stmt->fetch()['total'] ?? 0;
}

function getTopCustomers($limit = 5)
{
    global $pdo;
    $sql = "SELECT u.username, SUM(o.total_amount) as total_spent 
            FROM orders o 
            JOIN users u ON o.user_id = u.user_id 
            WHERE o.status = 'confirmed' 
            AND o.order_date >= DATE_SUB(CURDATE(), INTERVAL 3 MONTH)
            GROUP BY u.user_id 
            ORDER BY total_spent DESC 
            LIMIT :limit";
    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':limit', (int) $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

function getTopSellingBooks($limit = 10)
{
    global $pdo;
    $sql = "SELECT b.title, SUM(oi.quantity) as total_sold 
            FROM order_items oi 
            JOIN orders o ON oi.order_id = o.order_id 
            JOIN books b ON oi.book_id = b.book_id 
            WHERE o.status = 'confirmed' 
            AND o.order_date >= DATE_SUB(CURDATE(), INTERVAL 3 MONTH)
            GROUP BY b.book_id 
            ORDER BY total_sold DESC 
            LIMIT :limit";
    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':limit', (int) $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

function getReplenishmentStats()
{
    global $pdo;
    $sql = "SELECT b.title, COUNT(r.replenishment_id) as order_count 
            FROM replenishment_orders r 
            JOIN books b ON r.book_id = b.book_id 
            GROUP BY b.book_id 
            ORDER BY order_count DESC";
    $stmt = $pdo->query($sql);
    return $stmt->fetchAll();
}

function getReplenishmentCountByIsbn($isbn)
{
    global $pdo;
    $sql = "SELECT COUNT(r.replenishment_id) as count 
            FROM replenishment_orders r 
            JOIN books b ON r.book_id = b.book_id 
            WHERE b.isbn = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$isbn]);
    return $stmt->fetch()['count'] ?? 0;
}
?>