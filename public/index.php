<?php
require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/books.php';
require_once __DIR__ . '/../src/cart.php';
require_once __DIR__ . '/../src/checkout.php';
require_once __DIR__ . '/../src/reports.php';

if (isset($_GET['action'])) {
    if ($_GET['action'] == 'logout') {
        if (isLoggedIn()) {
            clearCart($_SESSION['user_id']);
        }
        logoutUser();
        header("Location: index.php");
        exit;
    }
    if ($_GET['action'] == 'add_to_cart' && isLoggedIn()) {
        $stmt = $pdo->prepare("SELECT title FROM books WHERE book_id = ?");
        $stmt->execute([$_POST['book_id']]);
        $book = $stmt->fetch();
        $book_title = $book ? $book['title'] : 'Book';

        $result = addToCart($_SESSION['user_id'], $_POST['book_id'], 1);
        if ($result['success']) {
            header("Location: index.php?added=" . urlencode($book_title));
        } else {
            header("Location: index.php?error=" . urlencode($result['message']));
        }
        exit;
    }
    if ($_GET['action'] == 'remove_from_cart' && isLoggedIn()) {
        removeFromCart($_POST['cart_id'], $_SESSION['user_id']);
        header("Location: index.php?page=cart");
        exit;
    }
    if ($_GET['action'] == 'update_cart' && isLoggedIn() && $_SERVER['REQUEST_METHOD'] == 'POST') {
        updateCartQuantity($_POST['cart_id'], $_POST['quantity']);
        header("Location: index.php?page=cart&updated=" . intval($_POST['quantity']));
        exit;
    }
    if ($_GET['action'] == 'login' && $_SERVER['REQUEST_METHOD'] == 'POST') {
        $result = loginUser($_POST['username'], $_POST['password']);
        if ($result['success']) {
            header("Location: index.php");
            exit;
        } else {
            $error = $result['message'];
        }
    }
    if ($_GET['action'] == 'register' && $_SERVER['REQUEST_METHOD'] == 'POST') {
        $result = registerUser($_POST['username'], $_POST['email'], $_POST['password'], $_POST['fname'], $_POST['lname'], $_POST['phone'], $_POST['address']);
        if ($result['success']) {
            header("Location: index.php?page=login");
            exit;
        } else {
            $error = $result['message'];
        }
    }
    if ($_GET['action'] == 'add_book' && isAdmin() && $_SERVER['REQUEST_METHOD'] == 'POST') {
        if (!preg_match('/^221-\d{10}$/', $_POST['isbn'])) {
            $error = "Invalid ISBN format. Required: 221-XXXXXXXXXX (10 digits)";
            $page = 'admin';
        } else {
            $author_ids = $_POST['author_ids'] ?? [];
            $result = addBook($_POST['title'], $author_ids, $_POST['publisher_id'], $_POST['year'], $_POST['price'], $_POST['stock'], $_POST['threshold'], $_POST['category'], $_POST['description'], $_POST['isbn'], $_POST['image_url'] ?? null);
            if ($result['success']) {
                $msg = "Book added successfully";
                header("Location: index.php?page=admin&tab=add_book&success=" . urlencode($msg));
                exit;
            } else {
                $error = $result['message'];
                $page = 'admin';
            }
        }
    }
    if ($_GET['action'] == 'confirm_replenishment' && isAdmin() && $_SERVER['REQUEST_METHOD'] == 'POST') {
        $result = confirmReplenishment($_POST['replenishment_id']);
        header("Location: index.php?page=admin&tab=replenishment");
        exit;
    }
    if ($_GET['action'] == 'cancel_replenishment' && isAdmin() && $_SERVER['REQUEST_METHOD'] == 'POST') {
        $result = cancelReplenishment($_POST['replenishment_id']);
        if ($result['success']) {
            header("Location: index.php?page=admin&tab=replenishment&success=" . urlencode($result['message']));
        } else {
            header("Location: index.php?page=admin&tab=replenishment&error=" . urlencode($result['message']));
        }
        exit;
    }
    if ($_GET['action'] == 'update_order_status' && isAdmin() && $_SERVER['REQUEST_METHOD'] == 'POST') {
        $result = updateOrderStatus($_POST['order_id'], $_POST['status']);
        header("Location: index.php?page=admin&tab=orders");
        exit;
    }
    if ($_GET['action'] == 'add_stock' && isAdmin() && $_SERVER['REQUEST_METHOD'] == 'POST') {
        updateStock($_POST['book_id'], $_POST['quantity']);
        header("Location: index.php?page=admin&tab=manage_stock");
        exit;
    }
    if ($_GET['action'] == 'add_author' && isAdmin() && $_SERVER['REQUEST_METHOD'] == 'POST') {
        $result = addAuthor($_POST['author_name']);
        if ($result['success']) {
            header("Location: index.php?page=admin&tab=authors&success=" . urlencode($result['message']));
        } else {
            header("Location: index.php?page=admin&tab=authors&error=" . urlencode($result['message']));
        }
        exit;
    }
    if ($_GET['action'] == 'add_publisher' && isAdmin() && $_SERVER['REQUEST_METHOD'] == 'POST') {
        $result = addPublisher($_POST['publisher_name'], $_POST['address'] ?? null, $_POST['phone'] ?? null);
        if ($result['success']) {
            header("Location: index.php?page=admin&tab=publishers&success=" . urlencode($result['message']));
        } else {
            header("Location: index.php?page=admin&tab=publishers&error=" . urlencode($result['message']));
        }
        exit;
    }
    if ($_GET['action'] == 'delete_book' && isAdmin() && $_SERVER['REQUEST_METHOD'] == 'POST') {
        $result = deleteBook($_POST['book_id']);
        if ($result['success']) {
            header("Location: index.php?page=admin&tab=manage_stock&success=" . urlencode($result['message']));
        } else {
            header("Location: index.php?page=admin&tab=manage_stock&error=" . urlencode($result['message']));
        }
        exit;
    }
    if ($_GET['action'] == 'delete_author' && isAdmin() && $_SERVER['REQUEST_METHOD'] == 'POST') {
        $result = deleteAuthor($_POST['author_id']);
        if ($result['success']) {
            header("Location: index.php?page=admin&tab=authors&success=" . urlencode($result['message']));
        } else {
            header("Location: index.php?page=admin&tab=authors&error=" . urlencode($result['message']));
        }
        exit;
    }
    if ($_GET['action'] == 'delete_publisher' && isAdmin() && $_SERVER['REQUEST_METHOD'] == 'POST') {
        $result = deletePublisher($_POST['publisher_id']);
        if ($result['success']) {
            header("Location: index.php?page=admin&tab=publishers&success=" . urlencode($result['message']));
        } else {
            header("Location: index.php?page=admin&tab=publishers&error=" . urlencode($result['message']));
        }
        exit;
    }
    if ($_GET['action'] == 'checkout' && isLoggedIn() && $_SERVER['REQUEST_METHOD'] == 'POST') {
        $result = placeOrder($_SESSION['user_id'], $_POST['card_number'] ?? null, $_POST['expiry_date'] ?? null);
        if ($result['success']) {
            header("Location: index.php?page=checkout_success&order_id=" . $result['order_id']);
            exit;
        } else {
            $error = $result['message'];
        }
    }
    if ($_GET['action'] == 'update_profile' && isLoggedIn() && $_SERVER['REQUEST_METHOD'] == 'POST') {
        $new_password = !empty($_POST['new_password']) ? $_POST['new_password'] : null;
        $result = updateUserProfile(
            $_SESSION['user_id'],
            $_POST['fname'],
            $_POST['lname'],
            $_POST['email'],
            $_POST['phone'],
            $_POST['address'],
            $new_password
        );
        if ($result['success']) {
            header("Location: index.php?page=profile&success=" . urlencode($result['message']));
        } else {
            header("Location: index.php?page=profile&error=" . urlencode($result['message']));
        }
        exit;
    }
}

include __DIR__ . '/../templates/header.php';

$page = $_GET['page'] ?? 'home';

if (isset($error)) {
    echo "<div style='color: red; padding: 10px; background: #fee; border: 1px solid red; margin-bottom: 10px;'>$error</div>";
}

switch ($page) {
    case 'home':
        $query = $_GET['q'] ?? '';
        $filter = $_GET['filter'] ?? 'all';
        $books = searchBooks($query, $filter);

        echo "<h2 class='glitch' data-text='Available Books'>Available Books</h2>";

        if (isset($_GET['added'])) {
            $book_title = htmlspecialchars($_GET['added']);
            echo "<div style='background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%); color: #065f46; padding: 15px; border-radius: 12px; margin-bottom: 20px; border-left: 5px solid #10b981; display: flex; justify-content: space-between; align-items: center;'>";
            echo "✓ <strong>\"$book_title\"</strong> added to cart! <a href='index.php?page=cart' class='button' style='padding: 8px 15px; font-size: 0.85em; margin-left: 10px;'>View Cart</a>";
            echo "</div>";
        }

        echo "<form method='GET' action='index.php' style='background: #eee; padding: 15px; margin-bottom: 20px;'>";
        echo "<input type='hidden' name='page' value='home'>";
        echo "<input type='text' name='q' placeholder='Search books...' value='" . htmlspecialchars($query) . "' style='width: 60%; display: inline-block;'> ";
        echo "<select name='filter' style='padding: 10px; border-radius: 4px; border: 1px solid #ddd;'>";
        $filters = ['all' => 'All', 'title' => 'Title', 'isbn' => 'ISBN', 'author' => 'Author', 'category' => 'Category', 'publisher' => 'Publisher'];
        foreach ($filters as $key => $label) {
            $selected = ($filter == $key) ? 'selected' : '';
            echo "<option value='$key' $selected>$label</option>";
        }
        echo "</select> ";
        echo "<button type='submit' class='button'>Search</button>";
        echo "</form>";

        echo "<div class='book-grid'>";
        if (empty($books)) {
            echo "<p>No books found.</p>";
        }
        foreach ($books as $book) {
            echo "<div class='book-card'>";
            echo "<img src='" . htmlspecialchars($book['image_url'] ?? 'https://placehold.co/300x450?text=No+Cover') . "' alt='" . htmlspecialchars($book['title']) . "' style='width: 100%; height: 300px; object-fit: cover; border-radius: 8px; margin-bottom: 10px;'>";
            echo "<h3>" . htmlspecialchars($book['title']) . "</h3>";
            echo "<p>by " . htmlspecialchars($book['authors'] ?? 'Unknown') . "</p>";
            echo "<p>Category: " . htmlspecialchars($book['category']) . "</p>";
            echo "<p class='price'>$" . htmlspecialchars($book['price']) . "</p>";
            echo "<p>Stock: " . htmlspecialchars($book['stock_qty']) . "</p>";
            echo "<p><a href='index.php?page=book_details&book_id=" . $book['book_id'] . "' class='button' style='background: var(--light-gray); color: var(--dark); padding: 5px 10px; font-size: 0.8em; margin-bottom: 10px; display: inline-block;'>View Details</a></p>";
            if (isLoggedIn()) {
                echo "<form method='POST' action='index.php?action=add_to_cart' class='inline-form'>";
                echo "<input type='hidden' name='book_id' value='" . $book['book_id'] . "'>";
                echo "<button type='submit' class='button'>Add to Cart</button>";
                echo "</form>";
            } else {
                echo "<p><a href='index.php?page=login'>Login to Buy</a></p>";
            }
            echo "</div>";
        }
        echo "</div>";
        break;

    case 'book_details':
        $book_id = $_GET['book_id'] ?? null;
        if (!$book_id) {
            echo "<p>No book specified.</p>";
            echo "<a href='index.php' class='button'>Return Home</a>";
            break;
        }
        $book = getBookById($book_id);
        if (!$book) {
            echo "<p>Book not found.</p>";
            echo "<a href='index.php' class='button'>Return Home</a>";
            break;
        }
        ?>
        <div
            style="max-width: 800px; margin: 0 auto; background: white; padding: 30px; border-radius: 12px; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
            <a href="index.php" style="text-decoration: none; color: #666; display: inline-block; margin-bottom: 20px;">← Back
                to Books</a>

            <div style="display: flex; gap: 30px; flex-wrap: wrap;">
                <div style="flex: 1; min-width: 300px;">
                    <?php if (!empty($book['image_url'])): ?>
                        <div style="box-shadow: 0 10px 25px rgba(0,0,0,0.15); border-radius: 12px; overflow: hidden;">
                            <img src="<?php echo htmlspecialchars($book['image_url']); ?>"
                                alt="<?php echo htmlspecialchars($book['title']); ?>" style="width: 100%; display: block;">
                        </div>
                    <?php else: ?>
                        <div
                            style="background: #f3f4f6; height: 400px; display: flex; align-items: center; justify-content: center; border-radius: 8px;">
                            <span style="font-size: 5em;">📖</span>
                        </div>
                    <?php endif; ?>
                </div>

                <div style="flex: 1; min-width: 300px;">
                    <h1 style="margin-top: 0; color: #1a1a1a;"><?php echo htmlspecialchars($book['title']); ?></h1>

                    <div style="margin-bottom: 20px; color: #555;">
                        <p style="margin: 5px 0;"><strong>By:</strong>
                            <?php echo htmlspecialchars($book['authors'] ?? 'Unknown'); ?></p>
                        <p style="margin: 5px 0;"><strong>Publisher:</strong>
                            <?php echo htmlspecialchars($book['publisher_name'] ?? 'Unknown'); ?>
                            (<?php echo htmlspecialchars($book['year']); ?>)</p>
                        <p style="margin: 5px 0;"><strong>ISBN:</strong> <?php echo htmlspecialchars($book['isbn']); ?></p>
                        <p style="margin: 5px 0;"><strong>Category:</strong> <?php echo htmlspecialchars($book['category']); ?>
                        </p>
                    </div>

                    <div style="font-size: 2em; font-weight: bold; color: #2563eb; margin-bottom: 20px;">
                        $<?php echo number_format($book['price'], 2); ?>
                    </div>

                    <div style="margin-bottom: 25px; line-height: 1.6; color: #374151;">
                        <h3 style="border-bottom: 2px solid #f3f4f6; padding-bottom: 10px; margin-bottom: 15px;">Description
                        </h3>
                        <?php echo nl2br(htmlspecialchars($book['description'] ?? 'No description available.')); ?>
                    </div>

                    <div style="background: #f9fafb; padding: 20px; border-radius: 8px; border: 1px solid #e5e7eb;">
                        <p style="margin-top: 0;"><strong>Availability:</strong>
                            <?php
                            if ($book['stock_qty'] > 0) {
                                echo "<span style='color: green; font-weight: bold;'>In Stock (" . $book['stock_qty'] . " available)</span>";
                            } else {
                                echo "<span style='color: red; font-weight: bold;'>Out of Stock</span>";
                            }
                            ?>
                        </p>

                        <?php if (isLoggedIn()): ?>
                            <?php if ($book['stock_qty'] > 0): ?>
                                <form method="POST" action="index.php?action=add_to_cart">
                                    <input type="hidden" name="book_id" value="<?php echo $book['book_id']; ?>">
                                    <button type="submit" class="button" style="width: 100%; padding: 15px; font-size: 1.1em;">Add to
                                        Cart</button>
                                </form>
                            <?php else: ?>
                                <button disabled class="button"
                                    style="width: 100%; padding: 15px; font-size: 1.1em; background: #ccc; cursor: not-allowed;">Out of
                                    Stock</button>
                            <?php endif; ?>
                        <?php else: ?>
                            <a href="index.php?page=login" class="button"
                                style="display: block; text-align: center; padding: 15px; font-size: 1.1em; text-decoration: none;">Login
                                to Buy</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        <?php
        break;

    case 'cart':
        if (!isLoggedIn()) {
            echo "<p>Please login to view your cart.</p>";
            break;
        }
        $cart_items = getCartItems($_SESSION['user_id']);
        $total = getCartTotal($_SESSION['user_id']);
        ?>
        <h2><span class="glitch" data-text="Shopping Cart">Shopping Cart</span> 🛒</h2>

        <?php if (isset($_GET['updated'])): ?>
            <div
                style="background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%); color: #065f46; padding: 15px; border-radius: 12px; margin-bottom: 20px; border-left: 5px solid #10b981;">
                ✓ Cart updated! Quantity changed to <strong><?php echo intval($_GET['updated']); ?></strong>
            </div>
        <?php endif; ?>

        <?php if (empty($cart_items)): ?>
            <div class="content-section" style="text-align: center; padding: 60px 40px;">
                <div style="font-size: 4em; margin-bottom: 20px;">🛒</div>
                <h3 style="color: var(--gray); margin-bottom: 15px;">Your cart is empty</h3>
                <p style="color: var(--gray); margin-bottom: 25px;">Start adding some books!</p>
                <a href="index.php" class="button">📚 Browse Books</a>
            </div>
        <?php else: ?>
            <div style="margin-top: 20px;">
                <?php foreach ($cart_items as $item): ?>
                    <div
                        style="background: white; padding: 20px; border-radius: var(--border-radius); box-shadow: var(--shadow); margin-bottom: 15px; display: grid; grid-template-columns: 1fr auto auto auto; gap: 20px; align-items: center;">
                        <div>
                            <h4 style="margin: 0 0 8px 0;"><?php echo htmlspecialchars($item['title']); ?></h4>
                            <p style="margin: 0; color: var(--gray);">$<?php echo number_format($item['price'], 2); ?></p>
                        </div>
                        <form method="POST" action="index.php?action=update_cart" class="inline-form"
                            style="display: flex; align-items: center; gap: 8px;">
                            <input type="hidden" name="cart_id" value="<?php echo $item['cart_id']; ?>">
                            <label style="margin: 0;">Qty:</label>
                            <input type="number" name="quantity" value="<?php echo $item['quantity']; ?>" min="1"
                                style="width: 60px; padding: 8px;">
                            <button type="submit" class="button" style="padding: 8px 15px;">Update</button>
                        </form>
                        <div style="font-weight: 700; font-size: 1.1em;">
                            $<?php echo number_format($item['price'] * $item['quantity'], 2); ?></div>
                        <form method="POST" action="index.php?action=remove_from_cart" class="inline-form"
                            onsubmit="return confirm('Remove?');">
                            <input type="hidden" name="cart_id" value="<?php echo $item['cart_id']; ?>">
                            <button type="submit" class="button" style="background: var(--danger-color); padding: 8px 15px;">🗑️
                                Remove</button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>
            <div
                style="margin-top: 30px; padding: 25px; background: var(--white); border-radius: var(--border-radius); box-shadow: var(--shadow);">
                <h3>💳 Payment Information</h3>
                <form method="POST" action="index.php?action=checkout">
                    <label>Credit Card Number</label>
                    <input type="text" name="card_number" placeholder="1234 5678 9012 3456" required
                        pattern="\d{16}|\d{4}\s\d{4}\s\d{4}\s\d{4}">
                    <small style="color: var(--gray);">💡 Test: 4532015112830366</small>
                    <label style="margin-top: 15px;">Expiry Date</label>
                    <input type="text" name="expiry_date" placeholder="MM/YY" required pattern="(0[1-9]|1[0-2])\/\d{2}">
                    <small style="color: var(--gray);">💡 Test: 12/25</small>
                    <button type="submit" class="button" style="width: 100%; margin-top: 20px;">🛒 Complete Purchase -
                        $<?php echo number_format($total, 2); ?></button>
                </form>
            </div>
            <div style="margin-top: 20px;">
                <a href="index.php" class="button" style="background: var(--gray); text-decoration: none;">← Continue Shopping</a>
            </div>
        <?php endif; ?>
        <?php
        break;

    case 'profile':
        if (!isLoggedIn()) {
            echo "<p>Please login to view your profile.</p>";
            break;
        }
        $user = getUserById($_SESSION['user_id']);
        ?>
        <h2><span class="glitch" data-text="My Profile">My Profile</span> 👤</h2>

        <?php if (isset($_GET['success'])): ?>
            <div
                style="background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%); color: #065f46; padding: 15px; border-radius: 12px; margin-bottom: 20px; border-left: 5px solid #10b981;">
                ✓ <?php echo htmlspecialchars($_GET['success']); ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['error'])): ?>
            <div
                style="background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%); color: #991b1b; padding: 15px; border-radius: 12px; margin-bottom: 20px; border-left: 5px solid #ef4444;">
                ✗ <?php echo htmlspecialchars($_GET['error']); ?>
            </div>
        <?php endif; ?>

        <div class="content-section">
            <form method="POST" action="index.php?action=update_profile">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                    <div>
                        <label>First Name</label>
                        <input type="text" name="fname" value="<?php echo htmlspecialchars($user['fname'] ?? ''); ?>" required>
                    </div>
                    <div>
                        <label>Last Name</label>
                        <input type="text" name="lname" value="<?php echo htmlspecialchars($user['lname'] ?? ''); ?>" required>
                    </div>
                </div>

                <label>Email</label>
                <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>

                <label>Phone</label>
                <input type="text" name="phone" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">

                <label>Address</label>
                <textarea name="address" rows="3"><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>

                <hr style="margin: 30px 0; border: none; border-top: 2px solid var(--light-gray);">

                <h3 style="color: var(--primary-color); margin-bottom: 15px;">🔒 Change Password (Optional)</h3>
                <label>New Password</label>
                <input type="password" name="new_password" placeholder="Leave blank to keep current password">

                <button type="submit" class="button" style="margin-top: 20px; width: 100%;">
                    💾 Update Profile
                </button>
            </form>

            <div
                style="margin-top: 30px; padding: 20px; background: linear-gradient(135deg, rgba(99, 102, 241, 0.05) 0%, rgba(236, 72, 153, 0.05) 100%); border-radius: 12px; border: 2px solid var(--primary-color);">
                <h4 style="margin-top: 0; color: var(--dark);">📋 Account Information</h4>
                <p><strong>Username:</strong> <?php echo htmlspecialchars($user['username']); ?></p>
                <p><strong>Role:</strong> <?php echo ucfirst($user['role']); ?></p>
                <p><strong>Member Since:</strong> <?php echo date('F j, Y', strtotime($user['created_at'])); ?></p>
            </div>

            <hr style="margin: 40px 0; border: none; border-top: 2px solid var(--light-gray);">

            <h3>📦 My Orders</h3>
            <?php
            $my_orders = getOrdersByUserId($_SESSION['user_id']);
            if (empty($my_orders)): ?>
                <div style="text-align: center; padding: 40px; background: #f9f9f9; border-radius: 8px;">
                    <p style="color: #666; font-size: 1.1em;">You haven't placed any orders yet.</p>
                    <a href="index.php" class="button" style="margin-top: 10px;">Start Shopping</a>
                </div>
            <?php else: ?>
                <?php foreach ($my_orders as $order): ?>
                    <div class="order-card status-<?php echo $order['status']; ?>">
                        <div class="order-header"
                            style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #eee; padding-bottom: 10px; margin-bottom: 10px;">
                            <h4 style="margin: 0;">Order #<?php echo $order['order_id']; ?></h4>
                            <span class="order-status <?php echo $order['status']; ?>"
                                style="padding: 5px 10px; border-radius: 15px; font-size: 0.9em; font-weight: bold; text-transform: capitalize; background: #f0f0f0;">
                                <?php echo ucfirst($order['status']); ?>
                            </span>
                        </div>

                        <div style="font-size: 0.95em; color: #555; margin-bottom: 15px;">
                            <span style="margin-right: 20px;">📅 <?php echo date('M j, Y g:i A', strtotime($order['date'])); ?></span>
                            <span>💰 Total: <strong>$<?php echo number_format($order['total'], 2); ?></strong></span>
                        </div>

                        <div class="order-items" style="background: #f9fafb; padding: 15px; border-radius: 6px;">
                            <strong style="display: block; margin-bottom: 10px; font-size: 0.9em; color: #666;">Items in this
                                order:</strong>
                            <ul style="margin: 0; padding-left: 20px;">
                                <?php foreach ($order['items'] as $item): ?>
                                    <li style="margin-bottom: 5px;">
                                        <strong><?php echo htmlspecialchars($item['title']); ?></strong>
                                        <span style="color: #666;">(ISBN: <?php echo htmlspecialchars($item['isbn']); ?>)</span>
                                        <br>
                                        <span style="font-size: 0.9em; color: #444;">
                                            $<?php echo number_format($item['price'], 2); ?> x <?php echo $item['quantity']; ?>
                                        </span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        <?php
        break;

    case 'admin':
        if (!isAdmin()) {
            echo "<p>Access Denied.</p>";
            break;
        }
        $tab = $_GET['tab'] ?? 'add_book';
        ?>
        <h2 class="glitch" data-text="Admin Dashboard">Admin Dashboard</h2>
        <div class="tab-nav">
            <a href="index.php?page=admin&tab=add_book" class="tab-item <?php echo $tab == 'add_book' ? 'active' : ''; ?>">Add
                Book</a>
            <a href="index.php?page=admin&tab=authors"
                class="tab-item <?php echo $tab == 'authors' ? 'active' : ''; ?>">Authors</a>
            <a href="index.php?page=admin&tab=publishers"
                class="tab-item <?php echo $tab == 'publishers' ? 'active' : ''; ?>">Publishers</a>
            <a href="index.php?page=admin&tab=orders"
                class="tab-item <?php echo $tab == 'orders' ? 'active' : ''; ?>">Orders</a>
            <a href="index.php?page=admin&tab=replenishment"
                class="tab-item <?php echo $tab == 'replenishment' ? 'active' : ''; ?>">Replenishment</a>
            <a href="index.php?page=admin&tab=manage_stock"
                class="tab-item <?php echo $tab == 'manage_stock' ? 'active' : ''; ?>">Manage Stock</a>
            <a href="index.php?page=admin&tab=reports"
                class="tab-item <?php echo $tab == 'reports' ? 'active' : ''; ?>">Reports</a>
        </div>

        <?php if ($tab == 'add_book'): ?>
            <div class="admin-form-section">
                <h3>📚 Add New Book</h3>
                <?php if (isset($_GET['success'])): ?>
                    <div
                        style="background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%); color: #065f46; padding: 15px; border-radius: 12px; margin-bottom: 20px; border-left: 5px solid #10b981;">
                        ✓ <?php echo htmlspecialchars($_GET['success']); ?>
                    </div>
                <?php endif; ?>
                <?php if (isset($_GET['error'])): ?>
                    <div
                        style="background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%); color: #991b1b; padding: 15px; border-radius: 12px; margin-bottom: 20px; border-left: 5px solid #ef4444;">
                        ✗ <?php echo htmlspecialchars($_GET['error']); ?>
                    </div>
                <?php endif; ?>
                <form method="POST" action="index.php?action=add_book">
                    <label>Title</label>
                    <input type="text" name="title" required>
                    <label>ISBN</label>
                    <input type="text" name="isbn" required pattern="^221-\d{10}$" title="Format: 221-XXXXXXXXXX (10 digits)">
                    <label>Image URL (or path)</label>
                    <input type="text" name="image_url" placeholder="e.g., images/covers/mybook.jpg">
                    <label>Authors (Hold Ctrl to select multiple)</label>
                    <select name="author_ids[]" multiple required style="height: 100px;">
                        <?php
                        $authors = getAllAuthors();
                        foreach ($authors as $auth) {
                            echo "<option value='" . $auth['author_id'] . "'>" . htmlspecialchars($auth['name']) . "</option>";
                        }
                        ?>
                    </select>
                    <label>Publisher</label>
                    <select name="publisher_id" required>
                        <?php
                        $publishers = getAllPublishers();
                        foreach ($publishers as $pub) {
                            echo "<option value='" . $pub['publisher_id'] . "'>" . htmlspecialchars($pub['name']) . "</option>";
                        }
                        ?>
                    </select>
                    <label>Year</label>
                    <input type="number" name="year" required>
                    <label>Price ($)</label>
                    <input type="number" step="0.01" name="price" required>
                    <label>Stock Quantity</label>
                    <input type="number" name="stock" required>
                    <label>Threshold</label>
                    <input type="number" name="threshold" required>
                    <label>Category</label>
                    <select name="category" required>
                        <option value="Science">Science</option>
                        <option value="Art">Art</option>
                        <option value="Religion">Religion</option>
                        <option value="History">History</option>
                        <option value="Geography">Geography</option>
                    </select>
                    <label>Description</label>
                    <textarea name="description" rows="4"></textarea>
                    <button type="submit" class="button" style="margin-top: 20px; width: 100%;">Add Book</button>
                </form>
            </div>
        <?php elseif ($tab == 'authors'): ?>
            <div class="admin-form-section">
                <h3>👤 Manage Authors</h3>
                <?php if (isset($_GET['success'])): ?>
                    <p style="color: green; background: #d4edda; padding: 10px; border-radius: 5px;">✓
                        <?php echo htmlspecialchars($_GET['success']); ?>
                    </p>
                <?php endif; ?>
                <?php if (isset($_GET['error'])): ?>
                    <p style="color: red; background: #f8d7da; padding: 10px; border-radius: 5px;">✗
                        <?php echo htmlspecialchars($_GET['error']); ?>
                    </p>
                <?php endif; ?>

                <h4>Add New Author</h4>
                <form method="POST" action="index.php?action=add_author">
                    <label>Author Name</label>
                    <input type="text" name="author_name" required placeholder="Enter author name">
                    <button type="submit" class="button" style="margin-top: 10px;">Add Author</button>
                </form>

                <h4 style="margin-top: 30px;">Existing Authors (<?php echo count(getAllAuthors()); ?>)</h4>
                <div
                    style="max-height: 400px; overflow-y: auto; border: 1px solid #ddd; padding: 10px; border-radius: 5px; background: #f9f9f9;">
                    <?php
                    $authors = getAllAuthors();
                    if (empty($authors)): ?>
                        <p>No authors in database.</p>
                    <?php else: ?>
                        <ul style="list-style: none; padding: 0; margin: 0;">
                            <?php foreach ($authors as $author): ?>
                                <li
                                    style="padding: 10px; border-bottom: 1px solid #ddd; background: #fff; margin-bottom: 5px; border-radius: 3px; display: flex; justify-content: space-between; align-items: center;">
                                    <span><?php echo htmlspecialchars($author['name']); ?></span>
                                    <form method="POST" action="index.php?action=delete_author" style="display: inline;"
                                        onsubmit="return confirm('Are you sure you want to delete &quot;<?php echo htmlspecialchars($author['name'], ENT_QUOTES); ?>&quot;?');">
                                        <input type="hidden" name="author_id" value="<?php echo $author['author_id']; ?>">
                                        <button type="submit" class="button"
                                            style="padding: 5px 10px; font-size: 0.8em; background: #e74c3c;">🗑️ Delete</button>
                                    </form>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>
        <?php elseif ($tab == 'publishers'): ?>
            <div class="admin-form-section">
                <h3>🏢 Manage Publishers</h3>
                <?php if (isset($_GET['success'])): ?>
                    <p style="color: green; background: #d4edda; padding: 10px; border-radius: 5px;">✓
                        <?php echo htmlspecialchars($_GET['success']); ?>
                    </p>
                <?php endif; ?>
                <?php if (isset($_GET['error'])): ?>
                    <p style="color: red; background: #f8d7da; padding: 10px; border-radius: 5px;">✗
                        <?php echo htmlspecialchars($_GET['error']); ?>
                    </p>
                <?php endif; ?>

                <h4>Add New Publisher</h4>
                <form method="POST" action="index.php?action=add_publisher">
                    <label>Publisher Name</label>
                    <input type="text" name="publisher_name" required placeholder="Enter publisher name">
                    <label>Address (Optional)</label>
                    <input type="text" name="address" placeholder="Enter address">
                    <label>Phone (Optional)</label>
                    <input type="text" name="phone" placeholder="Enter phone number">
                    <button type="submit" class="button" style="margin-top: 10px;">Add Publisher</button>
                </form>

                <h4 style="margin-top: 30px;">Existing Publishers (<?php echo count(getAllPublishers()); ?>)</h4>
                <div
                    style="max-height: 400px; overflow-y: auto; border: 1px solid #ddd; padding: 10px; border-radius: 5px; background: #f9f9f9;">
                    <?php
                    $publishers = getAllPublishers();
                    if (empty($publishers)): ?>
                        <p>No publishers in database.</p>
                    <?php else: ?>
                        <ul style="list-style: none; padding: 0; margin: 0;">
                            <?php foreach ($publishers as $pub): ?>
                                <li
                                    style="padding: 10px; border-bottom: 1px solid #ddd; background: #fff; margin-bottom: 5px; border-radius: 3px; display: flex; justify-content: space-between; align-items: center;">
                                    <div>
                                        <strong><?php echo htmlspecialchars($pub['name']); ?></strong>
                                        <?php if ($pub['address']): ?>
                                            <br><small style="color: #666;">📍 <?php echo htmlspecialchars($pub['address']); ?></small>
                                        <?php endif; ?>
                                        <?php if ($pub['phone']): ?>
                                            <br><small style="color: #666;">📞 <?php echo htmlspecialchars($pub['phone']); ?></small>
                                        <?php endif; ?>
                                    </div>
                                    <form method="POST" action="index.php?action=delete_publisher" style="display: inline;"
                                        onsubmit="return confirm('Are you sure you want to delete &quot;<?php echo htmlspecialchars($pub['name'], ENT_QUOTES); ?>&quot;?');">
                                        <input type="hidden" name="publisher_id" value="<?php echo $pub['publisher_id']; ?>">
                                        <button type="submit" class="button"
                                            style="padding: 5px 10px; font-size: 0.8em; background: #e74c3c;">🗑️ Delete</button>
                                    </form>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>
        <?php elseif ($tab == 'orders'): ?>
            <h3>📦 Customer Orders</h3>
            <?php
            $all_orders = getAllOrders();
            if (empty($all_orders)): ?>
                <p>No orders found.</p>
            <?php else: ?>
                <?php foreach ($all_orders as $order): ?>
                    <div class="order-card status-<?php echo $order['status']; ?>">
                        <div class="order-header">
                            <h4>Order #<?php echo $order['order_id']; ?> - <?php echo htmlspecialchars($order['username']); ?></h4>
                            <span class="order-status <?php echo $order['status']; ?>">
                                <?php echo ucfirst($order['status']); ?>
                            </span>
                        </div>

                        <p style="color: #666; margin: 5px 0;">
                            <strong>Date:</strong> <?php echo $order['date']; ?> |
                            <strong>Total:</strong> $<?php echo number_format($order['total'], 2); ?>
                        </p>

                        <div class="order-items">
                            <strong>Items:</strong>
                            <ul>
                                <?php foreach ($order['items'] as $item): ?>
                                    <li><?php echo htmlspecialchars($item['title']); ?> (x<?php echo $item['quantity']; ?>)</li>
                                <?php endforeach; ?>
                            </ul>
                        </div>

                        <?php if ($order['status'] == 'pending'): ?>
                            <div class="order-actions">
                                <form method="POST" action="index.php?action=update_order_status" class="inline-form">
                                    <input type="hidden" name="order_id" value="<?php echo $order['order_id']; ?>">
                                    <input type="hidden" name="status" value="confirmed">
                                    <button type="submit" class="button">✓ Mark as Completed</button>
                                </form>
                                <form method="POST" action="index.php?action=update_order_status" class="inline-form">
                                    <input type="hidden" name="order_id" value="<?php echo $order['order_id']; ?>">
                                    <input type="hidden" name="status" value="cancelled">
                                    <button type="submit" class="button" style="background:#e74c3c;">✗ Cancel Order</button>
                                </form>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        <?php elseif ($tab == 'replenishment'): ?>
            <div class="data-table-wrapper">
                <h3>📋 Replenishment Orders</h3>
                <?php
                $orders = getReplenishmentOrders();
                if (empty($orders)): ?>
                    <p>No pending orders.</p>
                <?php else: ?>
                    <table class="modern-table">
                        <thead>
                            <tr>
                                <th style="text-align: left; padding: 10px; border-bottom: 1px solid #ddd;">Book</th>
                                <th style="text-align: left; padding: 10px; border-bottom: 1px solid #ddd;">Quantity</th>
                                <th style="text-align: left; padding: 10px; border-bottom: 1px solid #ddd;">Date</th>
                                <th style="text-align: left; padding: 10px; border-bottom: 1px solid #ddd;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orders as $order): ?>
                                <tr>
                                    <td style="padding: 10px; border-bottom: 1px solid #eee;">
                                        <?php echo htmlspecialchars($order['title']); ?>
                                    </td>
                                    <td style="padding: 10px; border-bottom: 1px solid #eee;">
                                        <?php echo htmlspecialchars($order['quantity']); ?>
                                    </td>
                                    <td style="padding: 10px; border-bottom: 1px solid #eee;">
                                        <?php echo htmlspecialchars($order['order_date']); ?>
                                    </td>
                                    <td style="padding: 10px; border-bottom: 1px solid #eee;">
                                        <form method="POST" action="index.php?action=confirm_replenishment" class="inline-form"
                                            style="display: inline; margin-right: 5px;">
                                            <input type="hidden" name="replenishment_id" value="<?php echo $order['replenishment_id']; ?>">
                                            <button type="submit" class="button">✓ Confirm</button>
                                        </form>
                                        <form method="POST" action="index.php?action=cancel_replenishment" class="inline-form"
                                            style="display: inline;" onsubmit="return confirm('Cancel this replenishment order?');">
                                            <input type="hidden" name="replenishment_id" value="<?php echo $order['replenishment_id']; ?>">
                                            <button type="submit" class="button" style="background: var(--danger-color);">✗ Cancel</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        <?php elseif ($tab == 'manage_stock'): ?>
            <div class="data-table-wrapper">
                <h3>📊 Manage Stock Levels</h3>
                <p>Add stock quantities to existing books or delete books from inventory.</p>

                <?php if (isset($_GET['success'])): ?>
                    <p style="color: green; background: #d4edda; padding: 10px; border-radius: 5px;">✓
                        <?php echo htmlspecialchars($_GET['success']); ?>
                    </p>
                <?php endif; ?>
                <?php if (isset($_GET['error'])): ?>
                    <p style="color: red; background: #f8d7da; padding: 10px; border-radius: 5px;">✗
                        <?php echo htmlspecialchars($_GET['error']); ?>
                    </p>
                <?php endif; ?>

                <?php
                $all_books = getAllBooks();
                if (empty($all_books)): ?>
                    <p>No books in database.</p>
                <?php else: ?>
                    <table class="modern-table">
                        <thead>
                            <tr>
                                <th style="text-align: left; padding: 10px; border-bottom: 1px solid #ddd;">Book</th>
                                <th style="text-align: left; padding: 10px; border-bottom: 1px solid #ddd;">ISBN</th>
                                <th style="text-align: left; padding: 10px; border-bottom: 1px solid #ddd;">Current Stock</th>
                                <th style="text-align: left; padding: 10px; border-bottom: 1px solid #ddd;">Add Stock</th>
                                <th style="text-align: left; padding: 10px; border-bottom: 1px solid #ddd;">Delete</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($all_books as $book): ?>
                                <tr>
                                    <td style="padding: 10px; border-bottom: 1px solid #eee;">
                                        <?php echo htmlspecialchars($book['title']); ?>
                                    </td>
                                    <td style="padding: 10px; border-bottom: 1px solid #eee;">
                                        <?php echo htmlspecialchars($book['isbn']); ?>
                                    </td>
                                    <td style="padding: 10px; border-bottom: 1px solid #eee;">
                                        <?php echo htmlspecialchars($book['stock_qty']); ?>
                                    </td>
                                    <td style="padding: 10px; border-bottom: 1px solid #eee;">
                                        <form method="POST" action="index.php?action=add_stock" class="inline-form">
                                            <input type="hidden" name="book_id" value="<?php echo $book['book_id']; ?>">
                                            <input type="number" name="quantity" min="1" placeholder="Qty"
                                                style="width: 60px; padding: 5px;" required>
                                            <button type="submit" class="button" style="padding: 5px 10px; font-size: 0.9em;">Add</button>
                                        </form>
                                    </td>
                                    <td style="padding: 10px; border-bottom: 1px solid #eee;">
                                        <form method="POST" action="index.php?action=delete_book" class="inline-form"
                                            onsubmit="return confirm('Are you sure you want to delete &quot;<?php echo htmlspecialchars($book['title'], ENT_QUOTES); ?>&quot;? This action cannot be undone.');">
                                            <input type="hidden" name="book_id" value="<?php echo $book['book_id']; ?>">
                                            <button type="submit" class="button"
                                                style="padding: 5px 10px; font-size: 0.9em; background: #e74c3c;">🗑️ Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        <?php elseif ($tab == 'reports'): ?>
            <h3>Sales & Analytics</h3>

            <div class="report-grid">
                <div class="report-card">
                    <h4>📊 Total Sales (Last Month)</h4>
                    <a href="index.php?page=admin&tab=reports&report=sales_month">View Report →</a>
                </div>

                <div class="report-card">
                    <h4>👥 Top 5 Customers</h4>
                    <p style="color: #666; font-size: 0.9em; margin: 5px 0;">Last 3 Months</p>
                    <a href="index.php?page=admin&tab=reports&report=top_customers">View Report →</a>
                </div>

                <div class="report-card">
                    <h4>📚 Top 10 Selling Books</h4>
                    <p style="color: #666; font-size: 0.9em; margin: 5px 0;">Last 3 Months</p>
                    <a href="index.php?page=admin&tab=reports&report=top_books">View Report →</a>
                </div>

                <div class="report-card">
                    <h4>📅 Sales by Date</h4>
                    <form action="index.php" method="GET">
                        <input type="hidden" name="page" value="admin">
                        <input type="hidden" name="tab" value="reports">
                        <input type="hidden" name="report" value="sales_day">
                        <input type="date" name="date" required style="width: 100%; margin: 10px 0;">
                        <button type="submit" class="button" style="width: 100%; padding: 10px;">View Sales</button>
                    </form>
                </div>

                <div class="report-card">
                    <h4>📦 Replenishment Count</h4>
                    <form action="index.php" method="GET">
                        <input type="hidden" name="page" value="admin">
                        <input type="hidden" name="tab" value="reports">
                        <input type="hidden" name="report" value="replenish_count">
                        <input type="text" name="isbn" placeholder="Enter ISBN" required style="width: 100%; margin: 10px 0;">
                        <button type="submit" class="button" style="width: 100%; padding: 10px;">Check Count</button>
                    </form>
                </div>
            </div>

            <?php
            $report_type = $_GET['report'] ?? '';
            if ($report_type): ?>
                <div class="report-results">
                    <?php
                    if ($report_type == 'sales_month') {
                        $amount = getSalesLastMonth();
                        echo "<h4>Total Sales Last Month</h4>";
                        echo "<p class='price' style='font-size: 2em; margin: 10px 0;'>$" . number_format($amount, 2) . "</p>";
                    } elseif ($report_type == 'sales_day') {
                        $date = $_GET['date'] ?? '';
                        if ($date) {
                            $amount = getSalesByDate($date);
                            echo "<h4>Sales for " . htmlspecialchars($date) . "</h4>";
                            echo "<p class='price' style='font-size: 2em; margin: 10px 0;'>$" . number_format($amount, 2) . "</p>";
                        }
                    } elseif ($report_type == 'top_customers') {
                        $customers = getTopCustomers(5);
                        echo "<h4>Top 5 Customers (Last 3 Months)</h4>";
                        if (empty($customers)) {
                            echo "<p>No customer data available.</p>";
                        } else {
                            echo "<ol style='font-size: 1.1em;'>";
                            foreach ($customers as $c) {
                                echo "<li style='margin: 10px 0;'><strong>" . htmlspecialchars($c['username']) . "</strong>: $" . number_format($c['total_spent'], 2) . "</li>";
                            }
                            echo "</ol>";
                        }
                    } elseif ($report_type == 'top_books') {
                        $books_sold = getTopSellingBooks(10);
                        echo "<h4>Top 10 Selling Books (Last 3 Months)</h4>";
                        if (empty($books_sold)) {
                            echo "<p>No sales data available.</p>";
                        } else {
                            echo "<ol style='font-size: 1.1em;'>";
                            foreach ($books_sold as $b) {
                                echo "<li style='margin: 10px 0;'><strong>" . htmlspecialchars($b['title']) . "</strong>: " . htmlspecialchars($b['total_sold']) . " copies</li>";
                            }
                            echo "</ol>";
                        }
                    } elseif ($report_type == 'replenish_count') {
                        $isbn = $_GET['isbn'] ?? '';
                        if ($isbn) {
                            $book_check = $pdo->prepare("SELECT title FROM books WHERE isbn = ?");
                            $book_check->execute([$isbn]);
                            $book = $book_check->fetch();

                            if (!$book) {
                                echo "<h4>❌ Book Not Found</h4>";
                                echo "<p>No book with ISBN <strong>" . htmlspecialchars($isbn) . "</strong> exists in the database.</p>";
                            } else {
                                $count = getReplenishmentCountByIsbn($isbn);
                                echo "<h4>📦 Replenishment Orders for ISBN " . htmlspecialchars($isbn) . "</h4>";
                                echo "<p style='color: #666; margin: 10px 0;'>Book: <strong>" . htmlspecialchars($book['title']) . "</strong></p>";
                                echo "<p style='font-size: 1.5em; margin: 10px 0;'>Total Orders: <strong>" . htmlspecialchars($count) . "</strong></p>";
                                if ($count == 0) {
                                    echo "<p style='color: #888;'>ℹ️ No replenishment orders have been created for this book yet.</p>";
                                }
                            }
                        }
                    }
                    ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
        <?php
        break;



    case 'orders':
        if (!isLoggedIn()) {
            header("Location: index.php?page=login");
            exit;
        }
        $orders = getOrdersByUserId($_SESSION['user_id']);
        echo "<h2>My Orders</h2>";
        if (empty($orders)) {
            echo "<p>No past orders found.</p>";
        } else {
            foreach ($orders as $order) {
                echo "<div style='border: 1px solid #ddd; padding: 15px; margin-bottom: 20px;'>";
                echo "<h3>Order #" . htmlspecialchars($order['order_id']) . " (" . htmlspecialchars($order['status']) . ")</h3>";
                echo "<p>Date: " . htmlspecialchars($order['date']) . "</p>";
                echo "<p>Total: <strong>$" . htmlspecialchars($order['total']) . "</strong></p>";
                echo "<h4>Items:</h4>";
                echo "<ul>";
                foreach ($order['items'] as $item) {
                    echo "<li>";
                    echo "<strong>" . htmlspecialchars($item['title']) . "</strong> (ISBN: " . htmlspecialchars($item['isbn']) . ") - ";
                    echo htmlspecialchars($item['quantity']) . " x $" . htmlspecialchars($item['price']);
                    echo "</li>";
                }
                echo "</ul>";
                echo "</div>";
            }
        }
        break;

    case 'login':
        ?>
        <h2>Login</h2>
        <form method="POST" action="index.php?action=login">
            <label>Username</label>
            <input type="text" name="username" required>
            <label>Password</label>
            <input type="password" name="password" required>
            <button type="submit" class='button'>Login</button>
        </form>
        <?php
        break;

    case 'register':
        ?>
        <h2>Register</h2>
        <form method="POST" action="index.php?action=register">
            <label>Username</label>
            <input type="text" name="username" required>
            <label>Email</label>
            <input type="email" name="email" required>
            <label>Password</label>
            <input type="password" name="password" required>
            <label>First Name</label>
            <input type="text" name="fname">
            <label>Last Name</label>
            <input type="text" name="lname">
            <label>Phone</label>
            <input type="text" name="phone">
            <label>Address</label>
            <textarea name="address"></textarea>
            <button type="submit" class='button'>Register</button>
        </form>
        <?php
        break;

    case 'checkout_success':
        $order_id = $_GET['order_id'] ?? 0;
        ?>
        <div style="max-width: 600px; margin: 80px auto; text-align: center;">
            <div
                style="background: rgba(255, 255, 255, 0.95); padding: 50px 40px; border-radius: 24px; box-shadow: 0 20px 50px rgba(0,0,0,0.15); border: 1px solid rgba(255,255,255,0.5); backdrop-filter: blur(10px);">
                <div
                    style="font-size: 5em; margin-bottom: 20px; background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">
                    ✓</div>
                <h2 style="color: var(--dark); margin: 0 0 20px 0; font-size: 2.2em; font-weight: 800;">Order Placed! 🚀</h2>
                <p style="color: var(--gray); font-size: 1.1em; margin-bottom: 30px; line-height: 1.6;">
                    Thank you for shopping with Delta Bookstore.<br>
                    Your order ID is <strong
                        style="color: var(--primary-color); font-size: 1.3em;">#<?php echo htmlspecialchars($order_id); ?></strong>
                </p>
                <div style="display: flex; gap: 15px; justify-content: center;">
                    <a href="index.php" class="button"
                        style="background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%); font-size: 1.1em; padding: 15px 30px; border-radius: 50px; text-decoration: none; display: inline-block; box-shadow: 0 10px 20px -10px var(--primary-color);">
                        Browse More Books
                    </a>
                </div>
            </div>
        </div>
        <?php
        break;
}
include __DIR__ . '/../templates/footer.php';
?>