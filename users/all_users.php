<?php
require_once '../core/auth.php';
requireRole('superadmin');

$user = getCurrentUser();

// fetch all users
require_once '../core/dbConfig.php';
$stmt = $pdo->query("SELECT u.*, added.full_name as added_by_name 
                     FROM users u 
                     LEFT JOIN users added ON u.added_by = added.user_id 
                     ORDER BY u.date_added DESC");
$users = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Manage Users - Sugarpop Diner POS</title>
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
      <h1 class="text-3xl font-header">👥 Manage Users</h1>
      <p class="text-pink-600">Welcome, <strong><?= htmlspecialchars($user['full_name']) ?></strong></p>
    </div>
    <div class="flex gap-3">
      <a href="../superadmin/dashboard.php" class="bg-purple-500 hover:bg-purple-600 text-white py-2 px-4 rounded-full">
        Dashboard
      </a>
      <a href="../users/logout.php" class="bg-red-500 hover:bg-red-600 text-white py-2 px-4 rounded-full">
        Logout
      </a>
    </div>
  </div>

  <div class="max-w-7xl mx-auto">
    <div class="bubble-box">
      <div class="flex justify-between items-center mb-4">
        <h2 class="text-2xl font-header">All Users</h2>
        <a href="register_admin.php" class="bg-green-500 hover:bg-green-600 text-white py-2 px-6 rounded-full font-header">
          + Register New Admin
        </a>
      </div>

      <div class="overflow-x-auto">
        <table class="w-full bg-white rounded-lg overflow-hidden">
          <thead class="bg-pink-400 text-white">
            <tr>
              <th class="p-3 text-left">Username</th>
              <th class="p-3 text-left">Full Name</th>
              <th class="p-3 text-left">Role</th>
              <th class="p-3 text-left">Status</th>
              <th class="p-3 text-left">Added By</th>
              <th class="p-3 text-left">Date Added</th>
              <th class="p-3 text-center">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($users as $u): ?>
            <tr class="border-b border-pink-100 hover:bg-pink-50">
              <td class="p-3 font-semibold"><?= htmlspecialchars($u['username']) ?></td>
              <td class="p-3"><?= htmlspecialchars($u['full_name']) ?></td>
              <td class="p-3">
                <span class="<?= $u['role'] === 'superadmin' ? 'bg-purple-200 text-purple-800' : 'bg-blue-200 text-blue-800' ?> px-2 py-1 rounded-full text-xs font-semibold">
                  <?= ucfirst($u['role']) ?>
                </span>
              </td>
              <td class="p-3">
                <span class="<?= $u['status'] === 'active' ? 'bg-green-200 text-green-800' : 'bg-red-200 text-red-800' ?> px-2 py-1 rounded-full text-xs font-semibold">
                  <?= ucfirst($u['status']) ?>
                </span>
              </td>
              <td class="p-3"><?= htmlspecialchars($u['added_by_name'] ?? 'System') ?></td>
              <td class="p-3"><?= date('M d, Y', strtotime($u['date_added'])) ?></td>
              <td class="p-3 text-center">
                <?php if ($u['role'] === 'admin'): ?>
                  <?php if ($u['status'] === 'active'): ?>
                    <button onclick="suspendUser(<?= $u['user_id'] ?>, '<?= htmlspecialchars($u['username']) ?>')"
                            class="bg-red-500 hover:bg-red-600 text-white py-1 px-3 rounded-full text-sm">
                      Suspend
                    </button>
                  <?php else: ?>
                    <button onclick="activateUser(<?= $u['user_id'] ?>, '<?= htmlspecialchars($u['username']) ?>')"
                            class="bg-green-500 hover:bg-green-600 text-white py-1 px-3 rounded-full text-sm">
                      Activate
                    </button>
                  <?php endif; ?>
                <?php else: ?>
                  <span class="text-gray-400 text-sm">Superadmin</span>
                <?php endif; ?>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <script>
    async function suspendUser(userId, username) {
      const result = await Swal.fire({
        title: 'Suspend User?',
        html: `Are you sure you want to suspend <strong>${username}</strong>?<br><br>They will not be able to login until reactivated.`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Yes, suspend',
        cancelButtonText: 'Cancel'
      });

      if (result.isConfirmed) {
        try {
          const response = await fetch('../core/api.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
              action: 'suspend_user',
              user_id: userId
            })
          });

          const data = await response.json();

          if (data.success) {
            Swal.fire({
              icon: 'success',
              title: 'Suspended!',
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
          Swal.fire('Error', 'Failed to suspend user. Please try again.', 'error');
        }
      }
    }

    async function activateUser(userId, username) {
      const result = await Swal.fire({
        title: 'Activate User?',
        html: `Are you sure you want to activate <strong>${username}</strong>?`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#10b981',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Yes, activate',
        cancelButtonText: 'Cancel'
      });

      if (result.isConfirmed) {
        try {
          const response = await fetch('../core/api.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
              action: 'activate_user',
              user_id: userId
            })
          });

          const data = await response.json();

          if (data.success) {
            Swal.fire({
              icon: 'success',
              title: 'Activated!',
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
          Swal.fire('Error', 'Failed to activate user. Please try again.', 'error');
        }
      }
    }
  </script>
</body>
</html>