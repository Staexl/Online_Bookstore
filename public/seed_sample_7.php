<?php
require_once __DIR__ . '/../config/db.php';

function getID($pdo, $table, $col, $val)
{
    $id_col = rtrim($table, 's') . '_id';
    $stmt = $pdo->prepare("SELECT {$id_col} FROM {$table} WHERE {$col} = ?");
    $stmt->execute([$val]);
    return $stmt->fetchColumn();
}

function getOrInsertAuthor($pdo, $name)
{
    $stmt = $pdo->prepare("SELECT author_id FROM authors WHERE name = ?");
    $stmt->execute([$name]);
    $id = $stmt->fetchColumn();
    if ($id)
        return $id;

    $stmt = $pdo->prepare("INSERT INTO authors (name) VALUES (?)");
    $stmt->execute([$name]);
    return $pdo->lastInsertId();
}

function getOrInsertPublisher($pdo, $name)
{
    $stmt = $pdo->prepare("SELECT publisher_id FROM publishers WHERE name = ?");
    $stmt->execute([$name]);
    $id = $stmt->fetchColumn();
    if ($id)
        return $id;

    $stmt = $pdo->prepare("INSERT INTO publishers (name) VALUES (?)");
    $stmt->execute([$name]);
    return $pdo->lastInsertId();
}

try {
    $pdo->beginTransaction();
    echo "<h2>Seeding 7 Users and 7 Books...</h2>";

    $users = [
        ['user1', 'user1@test.com', 'User', 'One', '555-0001', '1 Street, City'],
        ['user2', 'user2@test.com', 'User', 'Two', '555-0002', '2 Street, City'],
        ['user3', 'user3@test.com', 'User', 'Three', '555-0003', '3 Street, City'],
        ['user4', 'user4@test.com', 'User', 'Four', '555-0004', '4 Street, City'],
        ['user5', 'user5@test.com', 'User', 'Five', '555-0005', '5 Street, City'],
        ['user6', 'user6@test.com', 'User', 'Six', '555-0006', '6 Street, City'],
        ['user7', 'user7@test.com', 'User', 'Seven', '555-0007', '7 Street, City'],
    ];

    $password = password_hash('password123', PASSWORD_DEFAULT);
    $stmtUser = $pdo->prepare("INSERT IGNORE INTO users (username, email, password_hash, fname, lname, phone, address, role) VALUES (?, ?, ?, ?, ?, ?, ?, 'customer')");

    foreach ($users as $u) {
        $stmtUser->execute([$u[0], $u[1], $password, $u[2], $u[3], $u[4], $u[5]]);
    }
    echo "<p>Users inserted.</p>";

    // --- 2. Books (Max 7) ---
    $books = [
        ['The Hobbit', '978-0547928227', 'Houghton Mifflin', 1937, 14.99, 100, 'Art', 'A fantasy novel regarding the adventures of Bilbo Baggins.', 'J.R.R. Tolkien', 'images/covers/hobbit.png'],
        ['1984', '978-0451524935', 'Signet Classic', 1949, 9.99, 100, 'History', 'A dystopian social science fiction novel.', 'George Orwell', 'images/covers/1984.png'],
        ['The Great Gatsby', '978-0743273565', 'Scribner', 1925, 12.00, 100, 'Art', 'A novel about the American dream.', 'F. Scott Fitzgerald', 'images/covers/gatsby.png'],
        ['Dune', '978-0441013593', 'Ace', 1965, 18.00, 100, 'Science', 'A science fiction novel set on the desert planet Arrakis.', 'Frank Herbert', 'images/covers/dune.png'],
        ['The Catcher in the Rye', '978-0316769488', 'Little, Brown', 1951, 10.50, 100, 'Art', 'A story about teenage rebellion.', 'J.D. Salinger', 'images/covers/catcher.png'],
        ['Fahrenheit 451', '978-1451673319', 'Simon & Schuster', 1953, 11.50, 100, 'Science', 'A future American society where books are outlawed.', 'Ray Bradbury', 'images/covers/fahrenheit.png'],
        ['Brave New World', '978-0060850524', 'Harper Perennial', 1932, 13.99, 100, 'Science', 'A dystopian social science fiction novel.', 'Aldous Huxley', 'https://placehold.co/400x600?text=Brave+New+World']
    ];

    $stmtBook = $pdo->prepare("INSERT IGNORE INTO books (title, isbn, publisher_id, year, price, stock_qty, threshold, category, description, image_url) VALUES (?, ?, ?, ?, ?, ?, 10, ?, ?, ?)");
    $stmtBookAuth = $pdo->prepare("INSERT IGNORE INTO book_authors (book_id, author_id) VALUES (?, ?)");

    foreach ($books as $b) {
        $pubId = getOrInsertPublisher($pdo, $b[2]);
        $authId = getOrInsertAuthor($pdo, $b[8]);

        $stmtBook->execute([$b[0], $b[1], $pubId, $b[3], $b[4], $b[5], $b[6], $b[7], $b[9]]);
        $bookId = $pdo->lastInsertId();

        if ($bookId == 0) {
            $bookId = getID($pdo, 'books', 'isbn', $b[1]);
        }

        $stmtBookAuth->execute([$bookId, $authId]);
    }
    echo "<p>Books inserted.</p>";

    $pdo->commit();
    echo "<h3 style='color:green'>Success! Sample data (7 users, 7 books) inserted.</h3>";
    echo "<p><a href='index.php'>Go to Home</a></p>";

} catch (Exception $e) {
    $pdo->rollBack();
    echo "<h3 style='color:red'>Error: " . $e->getMessage() . "</h3>";
}
