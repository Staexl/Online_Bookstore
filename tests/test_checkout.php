<?php
require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/books.php';
require_once __DIR__ . '/../src/cart.php';
require_once __DIR__ . '/../src/checkout.php';

// Setup Test Data
echo "Setting up test data...\n";
$test_user = 'test_checkout_user';
$test_pass = 'password';
$test_email = 'test_checkout@example.com';

// 1. Register User (or login if exists)
$pdo->query("DELETE FROM users WHERE username = '$test_user'");
registerUser($test_user, $test_email, $test_pass);
$login = loginUser($test_user, $test_pass);
if (!$login['success']) {
    die("Login failed: " . $login['message'] . "\n");
}
$user_id = $_SESSION['user_id'];
echo "User logged in (ID: $user_id)\n";

// 2. Get a book and its stock
$books = getAllBooks();
if (empty($books)) {
    die("No books available to test.\n");
}
$book = $books[0];
$book_id = $book['book_id'];
$initial_stock = $book['stock_qty'];
echo "Selected Book: {$book['title']} (ID: $book_id, Stock: $initial_stock)\n";

// 3. Add to Cart
echo "Adding to cart...\n";
addToCart($user_id, $book_id, 2);
$cart = getCartItems($user_id);
if (count($cart) !== 1 || $cart[0]['quantity'] != 2) {
    die("Cart setup failed.\n");
}
echo "Cart populated.\n";

// 4. Place Order
echo "Placing order...\n";
$result = placeOrder($user_id);
if ($result['success']) {
    echo "Order placed successfully! Order ID: " . $result['order_id'] . "\n";
} else {
    die("Order placement failed: " . $result['message'] . "\n");
}

// 5. Verify Stock
$updated_book = getBookById($book_id);
$new_stock = $updated_book['stock_qty'];
echo "New Stock: $new_stock\n";

if ($new_stock == $initial_stock - 2) {
    echo "PASS: Stock reduced correctly.\n";
} else {
    echo "FAIL: Stock mismatch. Expected " . ($initial_stock - 2) . ", got $new_stock\n";
}

// 6. Verify Cart Empty
$cart = getCartItems($user_id);
if (empty($cart)) {
    echo "PASS: Cart is empty.\n";
} else {
    echo "FAIL: Cart not empty.\n";
}
?>