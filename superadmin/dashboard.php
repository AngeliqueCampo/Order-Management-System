<?php
require_once '../core/auth.php';
requireRole('superadmin');

$user = getCurrentUser();

// get statistics
require_once '../core/dbConfig.php';

// total products
$stmt = $pdo->query("SELECT COUNT(*) as count FROM products");
$total_products = $stmt->fetch()['count'];

// total users
$stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE role = 'admin'");
$total_admins = $stmt->fetch()['count'];

// active admins
$stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE role = 'admin' AND status = 'active'");
$active_admins = $stmt->fetch()['count'];

// total orders
$stmt = $pdo->query("SELECT COUNT(*) as count FROM orders");
$total_orders = $stmt->fetch()['count'];

// total sales
$stmt = $pdo->query("SELECT COALESCE(SUM(total_amount), 0) as total FROM orders");
$total_sales = $stmt->fetch()['total'];

// recent orders (last 5)
$stmt = $pdo->query("SELECT o.*, u.full_name as cashier 
                     FROM orders o 
                     LEFT JOIN users u ON o.added_by = u.user_id 
                     ORDER BY o.date_added DESC LIMIT 5");
$recent_orders = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Superadmin Dashboard</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@400;700&display=swap" rel="stylesheet"/>
  <link rel="icon" href="../assets/img/cupcake.png" type="image/png" />
  <link rel="stylesheet" href="../assets/css/styles.css" />
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <style>
    body {
      font-family: 'Fredoka', cursive;
      background-color: #cce6f6;
      background-image: 
        repeating-linear-gradient(0deg, transparent 0, transparent 50px, rgba(0,0,0,0.05) 50px, rgba(0,0,0,0.05) 100px),
        repeating-linear-gradient(90deg, #cce6f6 0, #cce6f6 100px, #a8d8f0 100px, #a8d8f0 200px);
      background-size: 200px 100px;
    }

    .font-header {
      font-weight: 700;
      color: #d44482;
    }

    .bubble-box {
      background-color: #fddde6;
      border: 3px dashed #d44482;
      border-radius: 20px;
      padding: 24px;
    }

    .navbar {
      background-color: #d44482;
      border-bottom: 3px dashed #b83670;
      padding: 8px 0;
      box-shadow: 0 4px 6px rgba(212, 68, 130, 0.3);
    }

    .stat-card {
      background-color: white;
      border-radius: 16px;
      padding: 20px;
      box-shadow: 0 2px 8px rgba(212, 68, 130, 0.1);
      transition: transform 0.2s, box-shadow 0.2s;
      border-left: 4px solid;
    }

    .stat-card:hover {
      transform: translateY(-2px);
      box-shadow: 0 4px 12px rgba(212, 68, 130, 0.15);
    }

    .action-card {
      background: white;
      border: 2px dashed #d44482;
      border-radius: 12px;
      padding: 16px;
      text-align: center;
      transition: all 0.2s;
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 8px;
    }

    .action-card:hover {
      border-color: #d44482;
      border-style: solid;
      background: #fef5f8;
      transform: translateY(-2px);
      box-shadow: 0 4px 8px rgba(212, 68, 130, 0.15);
    }

    .action-card .icon {
      font-size: 24px;
      margin-bottom: 4px;
    }

    .action-card .label {
      font-size: 14px;
      font-weight: 600;
      color: #d44482;
    }

    .section-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 16px;
    }

    .section-title {
      font-size: 18px;
      font-weight: 700;
      color: #d44482;
    }

    .view-all-btn {
      color: #d44482;
      font-size: 14px;
      font-weight: 600;
      text-decoration: none;
      transition: color 0.2s;
    }

    .view-all-btn:hover {
      color: #b83670;
      text-decoration: underline;
    }

    .content-container {
      max-width: 1400px;
      margin: 0 auto;
      padding: 0 20px;
    }
  </style>
</head>
<body>
  <!-- navbar -->
  <nav class="navbar mb-6">
    <div class="content-container">
      <div class="flex justify-between items-center py-2">
        <div class="flex items-center gap-4">
          <div class="text-4xl">👑</div>
          <div>
            <h1 class="text-2xl font-header text-white">Superadmin Dashboard</h1>
            <p class="text-pink-100 text-sm">Welcome back, <?= htmlspecialchars($user['full_name']) ?></p>
          </div>
        </div>
        <div class="flex gap-3">
          <a href="../pos/index.php" class="bg-white text-pink-600 hover:bg-pink-50 py-2 px-6 rounded-full font-semibold transition">
            🧁 POS System
          </a>
          <a href="../users/logout.php" class="bg-pink-700 hover:bg-pink-800 text-white py-2 px-6 rounded-full font-semibold transition">
            Logout
          </a>
        </div>
      </div>
    </div>
  </nav>

  <div class="content-container">
    <!-- stats -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-6">
      <!-- products -->
      <div class="stat-card" style="border-left-color: #d44482;">
        <div class="flex items-center justify-between">
          <div>
            <div class="text-gray-600 text-sm font-semibold mb-1">Total Products</div>
            <div class="text-3xl font-header text-pink-600"><?= $total_products ?></div>
          </div>
          <div class="text-4xl">🧁</div>
        </div>
      </div>

      <!-- admins -->
      <div class="stat-card" style="border-left-color: #9333ea;">
        <div class="flex items-center justify-between">
          <div>
            <div class="text-gray-600 text-sm font-semibold mb-1">Active Admins</div>
            <div class="text-3xl font-header text-purple-600"><?= $active_admins ?> / <?= $total_admins ?></div>
          </div>
          <div class="text-4xl">👥</div>
        </div>
      </div>

      <!-- orders -->
      <div class="stat-card" style="border-left-color: #3b82f6;">
        <div class="flex items-center justify-between">
          <div>
            <div class="text-gray-600 text-sm font-semibold mb-1">Total Orders</div>
            <div class="text-3xl font-header text-blue-600"><?= $total_orders ?></div>
          </div>
          <div class="text-4xl">📦</div>
        </div>
      </div>

      <!-- sales -->
      <div class="stat-card" style="border-left-color: #10b981;">
        <div class="flex items-center justify-between">
          <div>
            <div class="text-gray-600 text-sm font-semibold mb-1">Total Sales</div>
            <div class="text-3xl font-header text-green-600">₱<?= number_format($total_sales, 2) ?></div>
          </div>
          <div class="text-4xl">💰</div>
        </div>
      </div>
    </div>

    <!-- MAIN -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
      <!-- QUICK ACTIONS -->
      <div class="lg:col-span-1">
        <div class="bubble-box">
          <div class="section-header">
            <h2 class="section-title">⚡ Quick Actions</h2>
          </div>
          <div class="grid grid-cols-1 gap-3">
            <a href="../users/register_admin.php" class="action-card">
              <div class="icon">➕</div>
              <div class="label">Register Admin</div>
            </a>
            <a href="../users/all_users.php" class="action-card">
              <div class="icon">👥</div>
              <div class="label">Manage Users</div>
            </a>
            <a href="../pos/order_history.php" class="action-card">
              <div class="icon">📊</div>
              <div class="label">View Reports</div>
            </a>
          </div>
        </div>
      </div>

      <!-- RECENT ORDERS -->
      <div class="lg:col-span-2">
        <div class="bubble-box">
          <div class="section-header">
            <h2 class="section-title">📋 Recent Orders</h2>
            <a href="../pos/order_history.php" class="view-all-btn">View All →</a>
          </div>
          <div class="overflow-x-auto">
            <table class="w-full">
              <thead>
                <tr class="border-b-2 border-pink-200">
                  <th class="p-3 text-left text-sm font-semibold text-gray-600">Order ID</th>
                  <th class="p-3 text-left text-sm font-semibold text-gray-600">Cashier</th>
                  <th class="p-3 text-left text-sm font-semibold text-gray-600">Total</th>
                  <th class="p-3 text-left text-sm font-semibold text-gray-600">Date</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($recent_orders)): ?>
                  <tr>
                    <td colspan="4" class="p-8 text-center">
                      <div class="text-4xl mb-2">🍰</div>
                      <div class="text-gray-500">No orders yet. Start selling!</div>
                    </td>
                  </tr>
                <?php else: ?>
                  <?php foreach ($recent_orders as $order): ?>
                  <tr class="border-b border-gray-100 hover:bg-pink-50 transition">
                    <td class="p-3">
                      <span class="font-bold text-pink-600">#<?= $order['order_id'] ?></span>
                    </td>
                    <td class="p-3 text-gray-700 text-sm">
                      <?= htmlspecialchars($order['cashier'] ?? 'Unknown') ?>
                    </td>
                    <td class="p-3">
                      <span class="font-bold text-green-600">₱<?= number_format($order['total_amount'], 2) ?></span>
                    </td>
                    <td class="p-3 text-gray-600 text-sm">
                      <?= date('M d, Y h:i A', strtotime($order['date_added'])) ?>
                    </td>
                  </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>
</body>
</html>