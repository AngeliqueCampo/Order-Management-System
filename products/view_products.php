<?php
require_once '../core/auth.php';
requireLogin();

$user = getCurrentUser();

// fetch all products
require_once '../core/dbConfig.php';
$stmt = $pdo->query("SELECT p.*, u.full_name as added_by_name 
                     FROM products p 
                     LEFT JOIN users u ON p.added_by = u.user_id 
                     ORDER BY p.date_added DESC");
$products = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Manage Products - Sugarpop Diner POS</title>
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
  </style>
</head>
<body class="p-6">
  <!-- header -->
  <div class="max-w-7xl mx-auto mb-6 flex justify-between items-center">
    <div>
      <h1 class="text-3xl font-header">🧁 Manage Products</h1>
      <p class="text-pink-600">Welcome, <strong><?= htmlspecialchars($user['full_name']) ?></strong></p>
    </div>
    <div class="flex gap-3">
      <a href="../pos/index.php" class="bg-pink-500 hover:bg-pink-600 text-white py-2 px-4 rounded-full">
        Back to POS
      </a>
      <?php if (hasRole('superadmin')): ?>
        <a href="../superadmin/dashboard.php" class="bg-purple-500 hover:bg-purple-600 text-white py-2 px-4 rounded-full">
          Admin Panel
        </a>
      <?php endif; ?>
      <a href="../users/logout.php" class="bg-red-500 hover:bg-red-600 text-white py-2 px-4 rounded-full">
        Logout
      </a>
    </div>
  </div>

  <div class="max-w-7xl mx-auto">
    <div class="bubble-box mb-6">
      <div class="flex justify-between items-center mb-4">
        <h2 class="text-2xl font-header">Product List</h2>
        <a href="add_product.php" class="bg-green-500 hover:bg-green-600 text-white py-2 px-6 rounded-full font-header">
          + Add New Product
        </a>
      </div>

      <div class="overflow-x-auto">
        <table class="w-full bg-white rounded-lg overflow-hidden">
          <thead class="bg-pink-400 text-white">
            <tr>
              <th class="p-3 text-left">Image</th>
              <th class="p-3 text-left">Product Name</th>
              <th class="p-3 text-left">Price</th>
              <th class="p-3 text-left">Added By</th>
              <th class="p-3 text-left">Date Added</th>
              <th class="p-3 text-center">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($products)): ?>
              <tr>
                <td colspan="6" class="p-6 text-center text-pink-600">
                  No products found. Click "Add New Product" to get started.
                </td>
              </tr>
            <?php else: ?>
              <?php foreach ($products as $product): ?>
              <tr class="border-b border-pink-100 hover:bg-pink-50">
                <td class="p-3">
                  <img src="../assets/<?= htmlspecialchars($product['image_path']) ?>" 
                       alt="<?= htmlspecialchars($product['product_name']) ?>"
                       class="w-12 h-12 rounded-full border-2 border-pink-300"
                       onerror="this.src='../assets/img/default.png'">
                </td>
                <td class="p-3 font-semibold"><?= htmlspecialchars($product['product_name']) ?></td>
                <td class="p-3">₱<?= number_format($product['price'], 2) ?></td>
                <td class="p-3"><?= htmlspecialchars($product['added_by_name'] ?? 'Unknown') ?></td>
                <td class="p-3"><?= date('M d, Y', strtotime($product['date_added'])) ?></td>
                <td class="p-3 text-center">
                  <a href="edit_product.php?id=<?= $product['product_id'] ?>" 
                     class="bg-blue-500 hover:bg-blue-600 text-white py-1 px-3 rounded-full text-sm mr-2">
                    Edit
                  </a>
                  <button onclick="deleteProduct(<?= $product['product_id'] ?>, '<?= htmlspecialchars($product['product_name']) ?>')"
                          class="bg-red-500 hover:bg-red-600 text-white py-1 px-3 rounded-full text-sm">
                    Delete
                  </button>
                </td>
              </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <script>
    async function deleteProduct(productId, productName) {
      const result = await Swal.fire({
        title: 'Delete Product?',
        html: `Are you sure you want to delete <strong>${productName}</strong>?<br><br>This action cannot be undone.`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Yes, delete it!',
        cancelButtonText: 'Cancel'
      });

      if (result.isConfirmed) {
        try {
          const response = await fetch('../core/api.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
              action: 'delete_product',
              product_id: productId
            })
          });

          const data = await response.json();

          if (data.success) {
            Swal.fire({
              icon: 'success',
              title: 'Deleted!',
              text: data.message,
              showConfirmButton: false,
              timer: 1500
            }).then(() => {
              location.reload();
            });
          } else {
            Swal.fire('Error', data.message, 'error');
          }
        } catch (error) {
          Swal.fire('Error', 'Failed to delete product. Please try again.', 'error');
        }
      }
    }
  </script>
</body>
</html>