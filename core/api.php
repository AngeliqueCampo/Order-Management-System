<?php
session_start();
require_once __DIR__ . '/dbConfig.php';

// set JSON header
header('Content-Type: application/json');

// get JSON input
$input = json_decode(file_get_contents('php://input'), true);
$action = $input['action'] ?? '';

// response helper
function sendResponse($success, $message, $data = []) {
    echo json_encode(array_merge([
        'success' => $success,
        'message' => $message
    ], $data));
    exit;
}

// ============================================
// LOGIN
// ============================================
if ($action === 'login') {
    $username = trim($input['username'] ?? '');
    $password = $input['password'] ?? '';

    if (empty($username) || empty($password)) {
        sendResponse(false, 'Username and password are required.');
    }

    try {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? LIMIT 1");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if (!$user) {
            sendResponse(false, 'Invalid username or password.');
        }

        if ($user['status'] === 'suspended') {
            sendResponse(false, 'Your account has been suspended. Please contact the administrator.');
        }

        if (password_verify($password, $user['password'])) {
            // set session variables
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['status'] = $user['status'];

            // redirect based on role
            $redirect = ($user['role'] === 'superadmin') 
                ? '../superadmin/dashboard.php' 
                : '../pos/index.php';

            sendResponse(true, 'Login successful!', ['redirect' => $redirect]);
        } else {
            sendResponse(false, 'Invalid username or password.');
        }
    } catch (PDOException $e) {
        sendResponse(false, 'Database error: ' . $e->getMessage());
    }
}

// ============================================
// LOGOUT
// ============================================
if ($action === 'logout') {
    session_destroy();
    sendResponse(true, 'Logged out successfully.');
}

// ============================================
// PROCESS ORDER
// ============================================
if ($action === 'process_order') {
    if (!isset($_SESSION['user_id'])) {
        sendResponse(false, 'Unauthorized. Please login.');
    }

    $items = $input['items'] ?? [];
    $total = floatval($input['total'] ?? 0);
    $cash = floatval($input['cash'] ?? 0);

    if (empty($items)) {
        sendResponse(false, 'No items in order.');
    }

    if ($cash < $total) {
        sendResponse(false, 'Insufficient payment.');
    }

    $change = $cash - $total;

    try {
        $pdo->beginTransaction();

        // insert order
        $stmt = $pdo->prepare("INSERT INTO orders (total_amount, cash_received, change_amount, added_by) VALUES (?, ?, ?, ?)");
        $stmt->execute([$total, $cash, $change, $_SESSION['user_id']]);
        $order_id = $pdo->lastInsertId();

        // insert order items
        $stmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, product_name, quantity, price, subtotal) VALUES (?, ?, ?, ?, ?, ?)");
        
        foreach ($items as $item) {
            $subtotal = $item['qty'] * $item['price'];
            $stmt->execute([
                $order_id,
                $item['product_id'],
                $item['name'],
                $item['qty'],
                $item['price'],
                $subtotal
            ]);
        }

        $pdo->commit();
        sendResponse(true, 'Order processed successfully!', [
            'order_id' => $order_id,
            'change' => $change
        ]);
    } catch (PDOException $e) {
        $pdo->rollBack();
        sendResponse(false, 'Error processing order: ' . $e->getMessage());
    }
}

// ============================================
// ADD PRODUCT
// ============================================
if ($action === 'add_product') {
    if (!isset($_SESSION['user_id'])) {
        sendResponse(false, 'Unauthorized. Please login.');
    }

    $name = trim($input['product_name'] ?? '');
    $price = floatval($input['price'] ?? 0);
    $image = $input['image_path'] ?? 'img/default.png';

    if (empty($name)) {
        sendResponse(false, 'Product name is required.');
    }

    if ($price <= 0) {
        sendResponse(false, 'Price must be greater than zero.');
    }

    try {
        $stmt = $pdo->prepare("INSERT INTO products (product_name, price, image_path, added_by) VALUES (?, ?, ?, ?)");
        $stmt->execute([$name, $price, $image, $_SESSION['user_id']]);
        sendResponse(true, 'Product added successfully!');
    } catch (PDOException $e) {
        sendResponse(false, 'Error adding product: ' . $e->getMessage());
    }
}

// ============================================
// EDIT PRODUCT
// ============================================
if ($action === 'edit_product') {
    if (!isset($_SESSION['user_id'])) {
        sendResponse(false, 'Unauthorized. Please login.');
    }

    $product_id = intval($input['product_id'] ?? 0);
    $name = trim($input['product_name'] ?? '');
    $price = floatval($input['price'] ?? 0);
    $image = $input['image_path'] ?? '';

    if ($product_id <= 0) {
        sendResponse(false, 'Invalid product ID.');
    }

    if (empty($name)) {
        sendResponse(false, 'Product name is required.');
    }

    if ($price <= 0) {
        sendResponse(false, 'Price must be greater than zero.');
    }

    try {
        $stmt = $pdo->prepare("UPDATE products SET product_name = ?, price = ?, image_path = ? WHERE product_id = ?");
        $stmt->execute([$name, $price, $image, $product_id]);
        sendResponse(true, 'Product updated successfully!');
    } catch (PDOException $e) {
        sendResponse(false, 'Error updating product: ' . $e->getMessage());
    }
}

// ============================================
// DELETE PRODUCT
// ============================================
if ($action === 'delete_product') {
    if (!isset($_SESSION['user_id'])) {
        sendResponse(false, 'Unauthorized. Please login.');
    }

    $product_id = intval($input['product_id'] ?? 0);

    if ($product_id <= 0) {
        sendResponse(false, 'Invalid product ID.');
    }

    try {
        $stmt = $pdo->prepare("DELETE FROM products WHERE product_id = ?");
        $stmt->execute([$product_id]);
        sendResponse(true, 'Product deleted successfully!');
    } catch (PDOException $e) {
        sendResponse(false, 'Error deleting product: ' . $e->getMessage());
    }
}

// ============================================
// REGISTER ADMIN
// ============================================
if ($action === 'register_admin') {
    if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'superadmin') {
        sendResponse(false, 'Unauthorized. Only superadmin can register new admins.');
    }

    $username = trim($input['username'] ?? '');
    $password = $input['password'] ?? '';
    $confirm_password = $input['confirm_password'] ?? '';
    $full_name = trim($input['full_name'] ?? '');

    if (empty($username) || empty($password) || empty($full_name)) {
        sendResponse(false, 'All fields are required.');
    }

    if (strlen($password) < 8) {
        sendResponse(false, 'Password must be at least 8 characters long.');
    }

    if ($password !== $confirm_password) {
        sendResponse(false, 'Passwords do not match.');
    }

    try {
        // check if username exists
        $stmt = $pdo->prepare("SELECT user_id FROM users WHERE username = ?");
        $stmt->execute([$username]);
        if ($stmt->fetch()) {
            sendResponse(false, 'Username already exists.');
        }

        // insert new admin
        $hashed = password_hash($password, PASSWORD_BCRYPT);
        $stmt = $pdo->prepare("INSERT INTO users (username, password, full_name, role, added_by) VALUES (?, ?, ?, 'admin', ?)");
        $stmt->execute([$username, $hashed, $full_name, $_SESSION['user_id']]);
        sendResponse(true, 'Admin registered successfully!');
    } catch (PDOException $e) {
        sendResponse(false, 'Error registering admin: ' . $e->getMessage());
    }
}

// ============================================
// SUSPEND USER
// ============================================
if ($action === 'suspend_user') {
    if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'superadmin') {
        sendResponse(false, 'Unauthorized. Only superadmin can suspend users.');
    }

    $user_id = intval($input['user_id'] ?? 0);

    if ($user_id <= 0) {
        sendResponse(false, 'Invalid user ID.');
    }

    try {
        $stmt = $pdo->prepare("UPDATE users SET status = 'suspended' WHERE user_id = ? AND role = 'admin'");
        $stmt->execute([$user_id]);
        sendResponse(true, 'User suspended successfully!');
    } catch (PDOException $e) {
        sendResponse(false, 'Error suspending user: ' . $e->getMessage());
    }
}

// ============================================
// ACTIVATE USER
// ============================================
if ($action === 'activate_user') {
    if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'superadmin') {
        sendResponse(false, 'Unauthorized. Only superadmin can activate users.');
    }

    $user_id = intval($input['user_id'] ?? 0);

    if ($user_id <= 0) {
        sendResponse(false, 'Invalid user ID.');
    }

    try {
        $stmt = $pdo->prepare("UPDATE users SET status = 'active' WHERE user_id = ? AND role = 'admin'");
        $stmt->execute([$user_id]);
        sendResponse(true, 'User activated successfully!');
    } catch (PDOException $e) {
        sendResponse(false, 'Error activating user: ' . $e->getMessage());
    }
}

// ============================================
// GET ORDER DETAILS
// ============================================
if ($action === 'get_order_details') {
    $order_id = intval($input['order_id'] ?? 0);

    if ($order_id <= 0) {
        sendResponse(false, 'Invalid order ID.');
    }

    try {
        $stmt = $pdo->prepare("SELECT oi.*, o.total_amount, o.cash_received, o.change_amount, o.date_added, u.full_name as cashier
                               FROM order_items oi
                               JOIN orders o ON oi.order_id = o.order_id
                               LEFT JOIN users u ON o.added_by = u.user_id
                               WHERE oi.order_id = ?");
        $stmt->execute([$order_id]);
        $items = $stmt->fetchAll();

        if (empty($items)) {
            sendResponse(false, 'Order not found.');
        }

        sendResponse(true, 'Order details retrieved.', ['items' => $items]);
    } catch (PDOException $e) {
        sendResponse(false, 'Error fetching order details: ' . $e->getMessage());
    }
}

// invalid action
sendResponse(false, 'Invalid action.');
?>