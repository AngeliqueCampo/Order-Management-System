<?php
require_once '../core/auth.php';
requireRole('superadmin');

$user = getCurrentUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Register Admin - Sugarpop Diner POS</title>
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
    <h1 class="text-3xl font-header mb-2">👤 Register New Admin</h1>
    <p class="text-pink-600">Welcome, <strong><?= htmlspecialchars($user['full_name']) ?></strong></p>
  </div>

  <div class="max-w-3xl mx-auto">
    <div class="bubble-box">
      <form id="registerForm" class="space-y-4">
        <div>
          <label for="username" class="block text-sm font-semibold text-pink-700 mb-1">
            Username <span class="text-red-500">*</span>
          </label>
          <input 
            type="text" 
            id="username" 
            name="username" 
            class="w-full p-3 border-2 border-pink-300 rounded-lg focus:outline-none focus:border-pink-500"
            required
          />
        </div>

        <div>
          <label for="full_name" class="block text-sm font-semibold text-pink-700 mb-1">
            Full Name <span class="text-red-500">*</span>
          </label>
          <input 
            type="text" 
            id="full_name" 
            name="full_name" 
            class="w-full p-3 border-2 border-pink-300 rounded-lg focus:outline-none focus:border-pink-500"
            required
          />
        </div>

        <div>
          <label for="password" class="block text-sm font-semibold text-pink-700 mb-1">
            Password <span class="text-red-500">*</span>
          </label>
          <input 
            type="password" 
            id="password" 
            name="password" 
            class="w-full p-3 border-2 border-pink-300 rounded-lg focus:outline-none focus:border-pink-500"
            required
          />
          <p class="text-xs text-pink-600 mt-1">Minimum 8 characters</p>
        </div>

        <div>
          <label for="confirm_password" class="block text-sm font-semibold text-pink-700 mb-1">
            Confirm Password <span class="text-red-500">*</span>
          </label>
          <input 
            type="password" 
            id="confirm_password" 
            name="confirm_password" 
            class="w-full p-3 border-2 border-pink-300 rounded-lg focus:outline-none focus:border-pink-500"
            required
          />
        </div>

        <div class="flex gap-3 pt-4">
          <button 
            type="submit" 
            class="flex-1 bg-green-500 hover:bg-green-600 text-white font-header text-lg py-3 rounded-full transition duration-200"
          >
            Register Admin
          </button>
          <a 
            href="../superadmin/dashboard.php" 
            class="flex-1 bg-gray-400 hover:bg-gray-500 text-white font-header text-lg py-3 rounded-full text-center transition duration-200"
          >
            Cancel
          </a>
        </div>
      </form>
    </div>
  </div>

  <script>
    document.getElementById('registerForm').addEventListener('submit', async (e) => {
      e.preventDefault();

      const username = document.getElementById('username').value.trim();
      const full_name = document.getElementById('full_name').value.trim();
      const password = document.getElementById('password').value;
      const confirm_password = document.getElementById('confirm_password').value;

      // validation
      if (!username || !full_name || !password || !confirm_password) {
        Swal.fire('Error', 'All fields are required.', 'error');
        return;
      }

      if (password.length < 8) {
        Swal.fire('Error', 'Password must be at least 8 characters long.', 'error');
        return;
      }

      if (password !== confirm_password) {
        Swal.fire('Error', 'Passwords do not match.', 'error');
        return;
      }

      try {
        const response = await fetch('../core/api.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            action: 'register_admin',
            username: username,
            full_name: full_name,
            password: password,
            confirm_password: confirm_password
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
            window.location.href = 'all_users.php';
          });
        } else {
          Swal.fire('Error', result.message, 'error');
        }
      } catch (error) {
        Swal.fire('Error', 'Failed to register admin. Please try again.', 'error');
      }
    });
  </script>
</body>
</html>