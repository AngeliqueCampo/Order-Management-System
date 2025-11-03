<?php
require_once '../core/auth.php';
requireLogin();

$user = getCurrentUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Add Product - Sugarpop Diner POS</title>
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
      padding: 40px;
    }
  </style>
</head>
<body class="p-6">
  <!-- header -->
  <div class="max-w-3xl mx-auto mb-6">
    <h1 class="text-3xl font-header mb-2">🧁 Add New Product</h1>
    <p class="text-pink-600">Welcome, <strong><?= htmlspecialchars($user['full_name']) ?></strong></p>
  </div>

  <div class="max-w-3xl mx-auto">
    <div class="bubble-box">
      <form id="addProductForm" class="space-y-4">
        <div>
          <label for="product_name" class="block text-sm font-semibold text-pink-700 mb-1">
            Product Name <span class="text-red-500">*</span>
          </label>
          <input 
            type="text" 
            id="product_name" 
            name="product_name" 
            class="w-full p-3 border-2 border-pink-300 rounded-lg focus:outline-none focus:border-pink-500"
            required
          />
        </div>

        <div>
          <label for="price" class="block text-sm font-semibold text-pink-700 mb-1">
            Price (₱) <span class="text-red-500">*</span>
          </label>
          <input 
            type="number" 
            id="price" 
            name="price" 
            step="0.01"
            min="0"
            class="w-full p-3 border-2 border-pink-300 rounded-lg focus:outline-none focus:border-pink-500"
            required
          />
        </div>

        <div>
          <label for="image_path" class="block text-sm font-semibold text-pink-700 mb-1">
            Image Path
          </label>
          <input 
            type="text" 
            id="image_path" 
            name="image_path" 
            placeholder="img/product-name.png"
            value="img/default.png"
            class="w-full p-3 border-2 border-pink-300 rounded-lg focus:outline-none focus:border-pink-500"
          />
          <p class="text-xs text-pink-600 mt-1">
            Place images in <code>assets/img/</code> folder. Example: img/berry.png
          </p>
        </div>

        <div class="flex gap-3 pt-4">
          <button 
            type="submit" 
            class="flex-1 bg-green-500 hover:bg-green-600 text-white font-header text-lg py-3 rounded-full transition duration-200"
          >
            Add Product
          </button>
          <a 
            href="view_products.php" 
            class="flex-1 bg-gray-400 hover:bg-gray-500 text-white font-header text-lg py-3 rounded-full text-center transition duration-200"
          >
            Cancel
          </a>
        </div>
      </form>
    </div>
  </div>

  <script>
    document.getElementById('addProductForm').addEventListener('submit', async (e) => {
      e.preventDefault();

      const product_name = document.getElementById('product_name').value.trim();
      const price = parseFloat(document.getElementById('price').value);
      const image_path = document.getElementById('image_path').value.trim();

      // validation
      if (!product_name) {
        Swal.fire('Error', 'Product name is required.', 'error');
        return;
      }

      if (isNaN(price) || price <= 0) {
        Swal.fire('Error', 'Please enter a valid price greater than zero.', 'error');
        return;
      }

      try {
        const response = await fetch('../core/api.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            action: 'add_product',
            product_name: product_name,
            price: price,
            image_path: image_path || 'img/default.png'
          })
        });

        const result = await response.json();

        if (result.success) {
          Swal.fire({
            icon: 'success',
            title: 'Success!',
            text: result.message,
            showConfirmButton: false,
            timer: 1500
          }).then(() => {
            window.location.href = 'view_products.php';
          });
        } else {
          Swal.fire('Error', result.message, 'error');
        }
      } catch (error) {
        Swal.fire('Error', 'Failed to add product. Please try again.', 'error');
      }
    });
  </script>
</body>
</html>