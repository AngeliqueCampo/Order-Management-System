<?php
require_once '../core/auth.php';
requireLogin();

$user = getCurrentUser();

// date filter
$date_start = $_GET['date_start'] ?? '';
$date_end = $_GET['date_end'] ?? '';

require_once '../core/dbConfig.php';

// build query with filters
$query = "SELECT o.*, u.full_name as cashier 
          FROM orders o 
          LEFT JOIN users u ON o.added_by = u.user_id";

$params = [];
$where_clauses = [];

if ($date_start && $date_end) {
    $where_clauses[] = "DATE(o.date_added) BETWEEN ? AND ?";
    $params[] = $date_start;
    $params[] = $date_end;
}

if (!empty($where_clauses)) {
    $query .= " WHERE " . implode(" AND ", $where_clauses);
}

$query .= " ORDER BY o.date_added DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$orders = $stmt->fetchAll();

// calculate total
$total_amount = 0;
foreach ($orders as $order) {
    $total_amount += $order['total_amount'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Order History</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@400;700&display=swap" rel="stylesheet"/>
  <link rel="icon" href="../assets/img/cupcake.png" type="image/png" />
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
      padding: 20px;
    }

    @media print {
      body {
        background: white;
      }
      .no-print {
        display: none;
      }
      .bubble-box {
        border: 1px solid #d44482;
        padding: 10px;
      }
    }
  </style>
</head>
<body class="p-6">
  <!-- Header -->
  <div class="max-w-7xl mx-auto mb-6 flex justify-between items-center no-print">
    <div>
      <h1 class="text-3xl font-header">📊 Order History & Reports</h1>
      <p class="text-pink-600">Welcome, <strong><?= htmlspecialchars($user['full_name']) ?></strong></p>
    </div>
    <div class="flex gap-3">
      <a href="index.php" class="bg-pink-500 hover:bg-pink-600 text-white py-2 px-4 rounded-full">
        Back to POS
      </a>
      <?php if (hasRole('superadmin')): ?>
        <a href="../superadmin/dashboard.php" class="bg-purple-500 hover:bg-purple-600 text-white py-2 px-4 rounded-full">
          Dashboard
        </a>
      <?php endif; ?>
      <a href="../users/logout.php" class="bg-red-500 hover:bg-red-600 text-white py-2 px-4 rounded-full">
        Logout
      </a>
    </div>
  </div>

  <div class="max-w-7xl mx-auto">
    <!-- filter form -->
    <div class="bubble-box mb-6 no-print">
      <h2 class="text-xl font-header mb-4">Filter by Date Range</h2>
      <form method="GET" class="flex gap-4 items-end">
        <div class="flex-1">
          <label for="date_start" class="block text-sm font-semibold text-pink-700 mb-1">Start Date</label>
          <input 
            type="date" 
            id="date_start" 
            name="date_start" 
            value="<?= htmlspecialchars($date_start) ?>"
            class="w-full p-2 border-2 border-pink-300 rounded-lg focus:outline-none focus:border-pink-500"
          />
        </div>
        <div class="flex-1">
          <label for="date_end" class="block text-sm font-semibold text-pink-700 mb-1">End Date</label>
          <input 
            type="date" 
            id="date_end" 
            name="date_end" 
            value="<?= htmlspecialchars($date_end) ?>"
            class="w-full p-2 border-2 border-pink-300 rounded-lg focus:outline-none focus:border-pink-500"
          />
        </div>
        <button type="submit" class="bg-blue-500 hover:bg-blue-600 text-white py-2 px-6 rounded-full font-header">
          Filter
        </button>
        <a href="order_history.php" class="bg-gray-400 hover:bg-gray-500 text-white py-2 px-6 rounded-full text-center">
          Clear
        </a>
        <button type="button" onclick="window.print()" class="bg-green-500 hover:bg-green-600 text-white py-2 px-6 rounded-full font-header">
          Print PDF
        </button>
      </form>
    </div>

    <!-- orders table -->
    <div class="bubble-box">
      <h2 class="text-2xl font-header mb-4">Transaction History</h2>
      
      <?php if ($date_start && $date_end): ?>
        <p class="text-pink-700 mb-4">
          <strong>Date Range:</strong> <?= date('M d, Y', strtotime($date_start)) ?> to <?= date('M d, Y', strtotime($date_end)) ?>
        </p>
      <?php endif; ?>

      <div class="overflow-x-auto">
        <table class="w-full bg-white rounded-lg overflow-hidden">
          <thead class="bg-pink-400 text-white">
            <tr>
              <th class="p-3 text-left">Order ID</th>
              <th class="p-3 text-left">Cashier</th>
              <th class="p-3 text-left">Total Amount</th>
              <th class="p-3 text-left">Cash Received</th>
              <th class="p-3 text-left">Change</th>
              <th class="p-3 text-left">Date & Time</th>
              <th class="p-3 text-center no-print">Details</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($orders)): ?>
              <tr>
                <td colspan="7" class="p-6 text-center text-pink-600">
                  No orders found for the selected date range.
                </td>
              </tr>
            <?php else: ?>
              <?php foreach ($orders as $order): ?>
              <tr class="border-b border-pink-100 hover:bg-pink-50">
                <td class="p-3 font-semibold">#<?= $order['order_id'] ?></td>
                <td class="p-3"><?= htmlspecialchars($order['cashier'] ?? 'Unknown') ?></td>
                <td class="p-3 text-green-600 font-semibold">₱<?= number_format($order['total_amount'], 2) ?></td>
                <td class="p-3">₱<?= number_format($order['cash_received'], 2) ?></td>
                <td class="p-3">₱<?= number_format($order['change_amount'], 2) ?></td>
                <td class="p-3"><?= date('M d, Y h:i A', strtotime($order['date_added'])) ?></td>
                <td class="p-3 text-center no-print">
                  <button onclick="viewOrderDetails(<?= $order['order_id'] ?>)" 
                          class="bg-blue-500 hover:bg-blue-600 text-white py-1 px-3 rounded-full text-sm">
                    View Items
                  </button>
                </td>
              </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
          <?php if (!empty($orders)): ?>
          <tfoot class="bg-pink-200">
            <tr>
              <td colspan="2" class="p-3 font-header text-lg">TOTAL</td>
              <td class="p-3 font-header text-lg text-green-700">₱<?= number_format($total_amount, 2) ?></td>
              <td colspan="4"></td>
            </tr>
          </tfoot>
          <?php endif; ?>
        </table>
      </div>
    </div>
  </div>

  <script>
    async function viewOrderDetails(orderId) {
      try {
        const response = await fetch('../core/api.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            action: 'get_order_details',
            order_id: orderId
          })
        });

        const result = await response.json();

        if (result.success && result.items && result.items.length > 0) {
          const order = result.items[0];
          let itemsHtml = '<div class="text-left"><table class="w-full text-sm">';
          itemsHtml += '<thead><tr class="border-b"><th class="p-2 text-left">Product</th><th class="p-2 text-center">Qty</th><th class="p-2 text-right">Price</th><th class="p-2 text-right">Subtotal</th></tr></thead><tbody>';
          
          result.items.forEach(item => {
            itemsHtml += `<tr class="border-b">
              <td class="p-2">${item.product_name}</td>
              <td class="p-2 text-center">${item.quantity}</td>
              <td class="p-2 text-right">₱${parseFloat(item.price).toFixed(2)}</td>
              <td class="p-2 text-right">₱${parseFloat(item.subtotal).toFixed(2)}</td>
            </tr>`;
          });
          
          itemsHtml += '</tbody></table>';
          itemsHtml += `<div class="mt-4 p-3 bg-pink-50 rounded">
            <p class="font-semibold">Cashier: ${order.cashier || 'Unknown'}</p>
            <p class="font-semibold">Date: ${new Date(order.date_added).toLocaleString()}</p>
            <p class="font-semibold text-lg mt-2">Total: ₱${parseFloat(order.total_amount).toFixed(2)}</p>
            <p>Cash: ₱${parseFloat(order.cash_received).toFixed(2)}</p>
            <p>Change: ₱${parseFloat(order.change_amount).toFixed(2)}</p>
          </div></div>`;

          Swal.fire({
            title: `Order #${orderId} Details`,
            html: itemsHtml,
            width: '600px',
            confirmButtonText: 'Close'
          });
        } else {
          Swal.fire('Error', result.message || 'Failed to load order details.', 'error');
        }
      } catch (error) {
        Swal.fire('Error', 'Failed to load order details.', 'error');
      }
    }
  </script>
</body>
</html>