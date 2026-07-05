<?php
require_once __DIR__ . '/../config/db.php';

function getID($pdo, $table, $col, $val)
{
    $id_col = rtrim($table, 's') . '_id';
    $stmt = $pdo->prepare("SELECT {$id_col} FROM {$table} WHERE {$col} = ?");
    $stmt->execute([$val]);
    return $stmt->fetchColumn();
}

echo "<h2>Seeding Test Data...</h2>";

try {
    $pdo->beginTransaction();

    echo "<p>Inserting Users...</p>";
    $password = password_hash('password123', PASSWORD_DEFAULT);
    $users = [
        ['john_doe', 'john@example.com', 'John', 'Doe', '555-0101', '123 Maple St, Springfield'],
        ['jane_read', 'jane@example.com', 'Jane', 'Reader', '555-0102', '456 Oak Ln, Booktown'],
        ['biblio_bob', 'bob@example.com', 'Bob', 'Smith', '555-0103', '789 Pine Rd, Readington'],
        ['admin_test', 'admin@example.com', 'Admin', 'User', '555-9999', 'Admin HQ', 'admin']
    ];

    $stmtUser = $pdo->prepare("INSERT IGNORE INTO users (username, email, password_hash, fname, lname, phone, address, role) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    foreach ($users as $u) {
        $role = $u[6] ?? 'customer';
        $stmtUser->execute([$u[0], $u[1], $password, $u[2], $u[3], $u[4], $u[5], $role]);
    }

    echo "<p>Inserting Publishers...</p>";
    $publishers = [
        'Tor Books' => ['175 Fifth Ave, NY', '212-388-0100'],
        'HarperCollins' => ['195 Broadway, NY', '212-207-7000'],
        'Penguin' => ['375 Hudson St, NY', '212-366-2000'],
        'Random House' => ['1745 Broadway, NY', '212-782-9000']
    ];
    $stmtPub = $pdo->prepare("INSERT IGNORE INTO publishers (name, address, phone) VALUES (?, ?, ?)");
    foreach ($publishers as $name => $info) {
        $stmtPub->execute([$name, $info[0], $info[1]]);
    }

    echo "<p>Inserting Authors...</p>";
    $authors = ['Hannu Rajaniemi', 'Neil Gaiman', 'Terry Pratchett', 'Yuval Noah Harari', 'Sun Tzu', 'Carl Sagan'];
    $books = [
        [
            'title' => 'The Quantum Thief',
            'isbn' => '978-0765329493',
            'pub' => 'Tor Books',
            'year' => 2010,
            'price' => 15.99,
            'stock' => 50,
            'cat' => 'Science',
            'desc' => 'Hard sci-fi post-human thief.',
            'authors' => ['Hannu Rajaniemi']
        ],
        [
            'title' => 'Good Omens',
            'isbn' => '978-0060853983',
            'pub' => 'HarperCollins',
            'year' => 1990,
            'price' => 12.50,
            'stock' => 30,
            'cat' => 'Religion',
            'desc' => 'The nice and accurate prophecies of Agnes Nutter.',
            'authors' => ['Neil Gaiman', 'Terry Pratchett']
        ],
        [
            'title' => 'Sapiens',
            'isbn' => '978-0062316097',
            'pub' => 'HarperCollins',
            'year' => 2011,
            'price' => 22.00,
            'stock' => 100,
            'cat' => 'History',
            'desc' => 'A brief history of humankind.',
            'authors' => ['Yuval Noah Harari']
        ],
        [
            'title' => 'The Art of War',
            'isbn' => '978-1590302255',
            'pub' => 'Penguin',
            'year' => -500,
            'price' => 8.99,
            'stock' => 200,
            'cat' => 'History',
            'desc' => 'Ancient Chinese military treatise.',
            'authors' => ['Sun Tzu']
        ],
        [
            'title' => 'Cosmos',
            'isbn' => '978-0345331359',
            'pub' => 'Random House',
            'year' => 1980,
            'price' => 18.00,
            'stock' => 40,
            'cat' => 'Science',
            'desc' => 'The story of cosmic evolution.',
            'authors' => ['Carl Sagan']
        ]
    ];

    $stmtBook = $pdo->prepare("INSERT IGNORE INTO books (title, isbn, publisher_id, year, price, stock_qty, threshold, category, description) VALUES (?, ?, ?, ?, ?, ?, 5, ?, ?)");
    $stmtBookAuth = $pdo->prepare("INSERT IGNORE INTO book_authors (book_id, author_id) VALUES (?, ?)");

    foreach ($books as $b) {
        $pubId = getID($pdo, 'publishers', 'name', $b['pub']);

        $stmtBook->execute([$b['title'], $b['isbn'], $pubId, $b['year'], $b['price'], $b['stock'], $b['cat'], $b['desc']]);
        $bookId = $pdo->lastInsertId();

        if ($bookId == 0) {
            $bookId = getID($pdo, 'books', 'isbn', $b['isbn']);
        }

        foreach ($b['authors'] as $authName) {
            $authId = getID($pdo, 'authors', 'name', $authName);
            $stmtBookAuth->execute([$bookId, $authId]);
        }
    }

    $pdo->commit();
    echo "<h3 style='color:green'>Success! Test data inserted.</h3>";
    echo "<p><a href='index.php'>Go to Home</a></p>";

} catch (Exception $e) {
    $pdo->rollBack();
    echo "<h3 style='color:red'>Error: " . $e->getMessage() . "</h3>";
}
?>