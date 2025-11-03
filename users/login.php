<?php
require_once '../core/auth.php';

// redirect if already logged in
if (isLoggedIn()) {
    if (hasRole('superadmin')) {
        header('Location: ../superadmin/dashboard.php');
    } else {
        header('Location: ../pos/index.php');
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Login - Sugarpop Diner POS</title>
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
<body class="flex items-center justify-center min-h-screen">
    <div class="bubble-box shadow-2xl max-w-md w-full">
        <div class="text-center mb-6">
            <h1 class="text-4xl font-header mb-2">🧁 Sugarpop Diner</h1>
            <p class="text-pink-600 text-lg">POS System Login</p>
        </div>

        <form id="loginForm" class="space-y-4">
            <div>
                <label for="username" class="block text-sm font-semibold text-pink-700 mb-1">Username</label>
                <input 
                    type="text" 
                    id="username" 
                    name="username" 
                    class="w-full p-3 border-2 border-pink-300 rounded-lg focus:outline-none focus:border-pink-500"
                    required
                />
            </div>

            <div>
                <label for="password" class="block text-sm font-semibold text-pink-700 mb-1">Password</label>
                <input 
                    type="password" 
                    id="password" 
                    name="password" 
                    class="w-full p-3 border-2 border-pink-300 rounded-lg focus:outline-none focus:border-pink-500"
                    required
                />
            </div>

            <button 
                type="submit" 
                class="w-full bg-pink-500 hover:bg-pink-600 text-white font-header text-lg py-3 rounded-full transition duration-200"
            >
                Login
            </button>
        </form>
    </div>

    <script>
        document.getElementById('loginForm').addEventListener('submit', async (e) => {
            e.preventDefault();

            const username = document.getElementById('username').value.trim();
            const password = document.getElementById('password').value;

            if (!username || !password) {
                Swal.fire({
                    icon: 'error',
                    title: 'Oops...',
                    text: 'Please fill in all fields!'
                });
                return;
            }

            try {
                const response = await fetch('../core/api.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        action: 'login',
                        username: username,
                        password: password
                    })
                });

                const result = await response.json();

                if (result.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Welcome!',
                        text: result.message,
                        showConfirmButton: false,
                        timer: 1500
                    }).then(() => {
                        window.location.href = result.redirect;
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Login Failed',
                        text: result.message
                    });
                }
            } catch (error) {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Something went wrong. Please try again.'
                });
            }
        });
    </script>
</body>
</html>