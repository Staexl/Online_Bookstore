<?php
require_once __DIR__ . '/../config/db.php';



function downloadCoverImage($url, $title)
{
    if (empty($url) || strpos($url, 'http') !== 0) {
        return $url; // Not a remote URL
    }

    $saveDir = __DIR__ . '/../public/images/covers/';
    if (!is_dir($saveDir)) {
        mkdir($saveDir, 0777, true);
    }

    // Sanitize title for filename
    $filename = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '_', $title)));
    $ext = pathinfo($url, PATHINFO_EXTENSION);
    if (!$ext || strlen($ext) > 4)
        $ext = 'jpg'; // Default to jpg if extension is missing/weird

    // Add unique suffix to prevent overwriting if title exists
    $basename = $filename . '_' . uniqid() . '.' . $ext;
    $localPath = $saveDir . $basename;
    $dbPath = 'images/covers/' . $basename;

    $imageData = @file_get_contents($url);
    if ($imageData) {
        file_put_contents($localPath, $imageData);
        return $dbPath;
    }

    return $url; // Return original if download fails
}

function getAllBooks()
{
    global $pdo;
    $sql = "SELECT b.*, p.name as publisher_name, GROUP_CONCAT(a.name SEPARATOR ', ') as authors 
            FROM books b 
            LEFT JOIN publishers p ON b.publisher_id = p.publisher_id
            LEFT JOIN book_authors ba ON b.book_id = ba.book_id
            LEFT JOIN authors a ON ba.author_id = a.author_id
            GROUP BY b.book_id";
    $stmt = $pdo->query($sql);
    return $stmt->fetchAll();
}

function getBookById($id)
{
    global $pdo;
    $sql = "SELECT b.*, p.name as publisher_name, GROUP_CONCAT(a.name SEPARATOR ', ') as authors 
            FROM books b 
            LEFT JOIN publishers p ON b.publisher_id = p.publisher_id 
            LEFT JOIN book_authors ba ON b.book_id = ba.book_id
            LEFT JOIN authors a ON ba.author_id = a.author_id
            WHERE b.book_id = ?
            GROUP BY b.book_id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$id]);
    return $stmt->fetch();
}

function searchBooks($query, $filter = 'all')
{
    global $pdo;
    $sql = "SELECT b.*, p.name as publisher_name, GROUP_CONCAT(a.name SEPARATOR ', ') as authors 
            FROM books b 
            LEFT JOIN publishers p ON b.publisher_id = p.publisher_id
            LEFT JOIN book_authors ba ON b.book_id = ba.book_id
            LEFT JOIN authors a ON ba.author_id = a.author_id
            WHERE 1=1";

    $params = [];
    $groupBy = " GROUP BY b.book_id";

    if (!empty($query)) {
        $term = "%$query%";
        if ($filter == 'title') {
            $sql .= " AND b.title LIKE ?";
            $params[] = $term;
        } elseif ($filter == 'isbn') {
            $sql .= " AND b.isbn LIKE ?";
            $params[] = $term;
        } elseif ($filter == 'author') {
            $sql .= " AND a.name LIKE ?";
            $params[] = $term;
        } elseif ($filter == 'category') {
            $sql .= " AND b.category LIKE ?";
            $params[] = $term;
        } elseif ($filter == 'publisher') {
            $sql .= " AND p.name LIKE ?";
            $params[] = $term;
        } else {
            $sql .= " AND (b.title LIKE ? OR b.isbn LIKE ? OR a.name LIKE ? OR b.category LIKE ? OR p.name LIKE ?)";
            $params = array_merge($params, [$term, $term, $term, $term, $term]);
        }
    }

    $sql .= $groupBy;

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function addBook($title, $author_ids, $publisher_id, $year, $price, $stock, $threshold, $category, $description, $isbn, $image_url = null)
{
    global $pdo;
    try {
        $pdo->beginTransaction();

        // Download image if it's a remote URL
        $final_image_url = downloadCoverImage($image_url, $title);

        $stmt = $pdo->prepare("INSERT INTO books (title, publisher_id, year, price, stock_qty, threshold, category, description, isbn, image_url) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$title, $publisher_id, $year, $price, $stock, $threshold, $category, $description, $isbn, $final_image_url]);
        $book_id = $pdo->lastInsertId();

        if (is_array($author_ids)) {
            $insert_author = $pdo->prepare("INSERT INTO book_authors (book_id, author_id) VALUES (?, ?)");
            foreach ($author_ids as $aid) {
                $insert_author->execute([$book_id, $aid]);
            }
        }

        $pdo->commit();
        return ['success' => true, 'message' => 'Book added successfully'];
    } catch (PDOException $e) {
        $pdo->rollBack();
        return ['success' => false, 'message' => 'Error adding book: ' . $e->getMessage()];
    }
}

function updateStock($book_id, $quantity)
{
    global $pdo;
    try {
        $stmt = $pdo->prepare("UPDATE books SET stock_qty = stock_qty + ? WHERE book_id = ?");
        $stmt->execute([$quantity, $book_id]);
        return true;
    } catch (PDOException $e) {
        return false;
    }
}

function getReplenishmentOrders()
{
    global $pdo;
    $stmt = $pdo->query("SELECT r.*, b.title FROM replenishment_orders r JOIN books b ON r.book_id = b.book_id WHERE r.status = 'pending'");
    return $stmt->fetchAll();
}

function confirmReplenishment($replenishment_id)
{
    global $pdo;
    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare("SELECT * FROM replenishment_orders WHERE replenishment_id = ?");
        $stmt->execute([$replenishment_id]);
        $order = $stmt->fetch();

        if ($order && $order['status'] == 'pending') {
            $update = $pdo->prepare("UPDATE books SET stock_qty = stock_qty + ? WHERE book_id = ?");
            $update->execute([$order['quantity'], $order['book_id']]);

            $confirm = $pdo->prepare("UPDATE replenishment_orders SET status = 'confirmed' WHERE replenishment_id = ?");
            $confirm->execute([$replenishment_id]);

            $pdo->commit();
            return ['success' => true, 'message' => 'Order confirmed and stock updated'];
        }

        $pdo->rollBack();
        return ['success' => false, 'message' => 'Invalid order'];
    } catch (Exception $e) {
        $pdo->rollBack();
        return ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
    }
}

function cancelReplenishment($replenishment_id)
{
    global $pdo;
    try {
        $stmt = $pdo->prepare("DELETE FROM replenishment_orders WHERE replenishment_id = ? AND status = 'pending'");
        $stmt->execute([$replenishment_id]);

        if ($stmt->rowCount() > 0) {
            return ['success' => true, 'message' => 'Replenishment order cancelled'];
        } else {
            return ['success' => false, 'message' => 'Order not found or already confirmed'];
        }
    } catch (PDOException $e) {
        return ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
    }
}

function getAllPublishers()
{
    global $pdo;
    $stmt = $pdo->query("SELECT * FROM publishers ORDER BY name");
    return $stmt->fetchAll();
}

function getAllAuthors()
{
    global $pdo;
    $stmt = $pdo->query("SELECT * FROM authors ORDER BY name");
    return $stmt->fetchAll();
}

function addAuthor($name)
{
    global $pdo;
    try {
        $check = $pdo->prepare("SELECT author_id FROM authors WHERE LOWER(name) = LOWER(?)");
        $check->execute([$name]);
        if ($check->fetch()) {
            return ['success' => false, 'message' => 'Author already exists'];
        }

        $stmt = $pdo->prepare("INSERT INTO authors (name) VALUES (?)");
        $stmt->execute([$name]);
        return ['success' => true, 'message' => 'Author added successfully'];
    } catch (PDOException $e) {
        return ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
    }
}

function addPublisher($name, $address = null, $phone = null)
{
    global $pdo;
    try {
        $check = $pdo->prepare("SELECT publisher_id FROM publishers WHERE LOWER(name) = LOWER(?)");
        $check->execute([$name]);
        if ($check->fetch()) {
            return ['success' => false, 'message' => 'Publisher already exists'];
        }

        $stmt = $pdo->prepare("INSERT INTO publishers (name, address, phone) VALUES (?, ?, ?)");
        $stmt->execute([$name, $address, $phone]);
        return ['success' => true, 'message' => 'Publisher added successfully'];
    } catch (PDOException $e) {
        return ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
    }
}

function deleteBook($book_id)
{
    global $pdo;
    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare("DELETE FROM book_authors WHERE book_id = ?");
        $stmt->execute([$book_id]);

        $stmt = $pdo->prepare("DELETE FROM cart WHERE book_id = ?");
        $stmt->execute([$book_id]);

        $stmt = $pdo->prepare("DELETE FROM order_items WHERE book_id = ?");
        $stmt->execute([$book_id]);

        $stmt = $pdo->prepare("DELETE FROM replenishment_orders WHERE book_id = ?");
        $stmt->execute([$book_id]);

        $stmt = $pdo->prepare("DELETE FROM books WHERE book_id = ?");
        $stmt->execute([$book_id]);

        $pdo->commit();
        return ['success' => true, 'message' => 'Book and all related records deleted successfully'];
    } catch (PDOException $e) {
        $pdo->rollBack();
        return ['success' => false, 'message' => 'Error deleting book: ' . $e->getMessage()];
    }
}

function deleteAuthor($author_id)
{
    global $pdo;
    try {
        $check = $pdo->prepare("SELECT COUNT(*) as count FROM book_authors WHERE author_id = ?");
        $check->execute([$author_id]);
        $result = $check->fetch();

        if ($result['count'] > 0) {
            return ['success' => false, 'message' => 'Cannot delete author: used in ' . $result['count'] . ' book(s)'];
        }

        $stmt = $pdo->prepare("DELETE FROM authors WHERE author_id = ?");
        $stmt->execute([$author_id]);
        return ['success' => true, 'message' => 'Author deleted successfully'];
    } catch (PDOException $e) {
        return ['success' => false, 'message' => 'Error deleting author: ' . $e->getMessage()];
    }
}

function deletePublisher($publisher_id)
{
    global $pdo;
    try {
        $check = $pdo->prepare("SELECT COUNT(*) as count FROM books WHERE publisher_id = ?");
        $check->execute([$publisher_id]);
        $result = $check->fetch();

        if ($result['count'] > 0) {
            return ['success' => false, 'message' => 'Cannot delete publisher: used in ' . $result['count'] . ' book(s)'];
        }

        $stmt = $pdo->prepare("DELETE FROM publishers WHERE publisher_id = ?");
        $stmt->execute([$publisher_id]);
        return ['success' => true, 'message' => 'Publisher deleted successfully'];
    } catch (PDOException $e) {
        return ['success' => false, 'message' => 'Error deleting publisher: ' . $e->getMessage()];
    }
}
?>