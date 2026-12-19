<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: admin_login.php");
    exit();
}
require_once dirname(__DIR__, 2) . '/includes/db.php';


if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);
    $conn->query("DELETE FROM users WHERE user_id = $delete_id AND role != 'admin'");
    header("Location: manage_users.php?success=deleted");
    exit();
}


if (isset($_POST['update_role'])) {
    $user_id = intval($_POST['user_id']);
    $new_role = isset($_POST['role']) ? $_POST['role'] : '';
    if (!in_array($new_role, ['user', 'admin'], true)) {
        header("Location: manage_users.php?error=invalid_role");
        exit();
    }

    $role_query = $conn->prepare("SELECT role FROM users WHERE user_id = ?");
    $role_query->bind_param("i", $user_id);
    $role_query->execute();
    $current_user = $role_query->get_result()->fetch_assoc();
    $role_query->close();

    if (!$current_user) {
        header("Location: manage_users.php?error=user_not_found");
        exit();
    }

    if ($current_user['role'] !== 'admin' && $new_role === 'admin') {
        $booking_query = $conn->prepare("SELECT COUNT(*) AS total FROM bookings WHERE user_id = ? AND payment_status = 'success'");
        $booking_query->bind_param("i", $user_id);
        $booking_query->execute();
        $has_successful_bookings = (int) $booking_query->get_result()->fetch_assoc()['total'] > 0;
        $booking_query->close();

        if ($has_successful_bookings) {
            header("Location: manage_users.php?error=paid_booking");
            exit();
        }
    }

    $update_query = $conn->prepare("UPDATE users SET role = ? WHERE user_id = ?");
    $update_query->bind_param("si", $new_role, $user_id);
    $update_query->execute();
    header("Location: manage_users.php?success=updated");
    exit();
}


$query = "SELECT u.*,
          COUNT(DISTINCT b.booking_id) as total_bookings,
          COALESCE(SUM(b.total_price), 0) as total_spent
          FROM users u
          LEFT JOIN bookings b ON u.user_id = b.user_id AND b.payment_status = 'success'
          GROUP BY u.user_id
          ORDER BY u.created_at DESC";
$users = $conn->query($query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - Admin</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f5f5;
            display: flex;
            min-height: 100vh;
        }

        .sidebar {
            width: 250px;
            background: #2c3e50;
            color: white;
            padding: 2rem 0;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
        }

        .sidebar-header {
            padding: 0 1.5rem;
            margin-bottom: 2rem;
        }

        .sidebar-header h1 {
            font-size: 1.3rem;
            margin-bottom: 0.5rem;
        }

        .sidebar-header p {
            font-size: 0.85rem;
            color: #bdc3c7;
        }

        .sidebar-menu {
            list-style: none;
        }

        .sidebar-menu li {
            margin-bottom: 0.5rem;
        }

        .sidebar-menu a {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 1rem 1.5rem;
            color: white;
            text-decoration: none;
            transition: all 0.3s;
            border-left: 4px solid transparent;
        }

        .sidebar-menu a:hover,
        .sidebar-menu a.active {
            background: #34495e;
            border-left-color: #3498db;
        }

        .logout-btn {
            margin-top: 2rem;
            padding: 0 1.5rem;
        }

        .logout-btn a {
            display: block;
            padding: 0.75rem 1rem;
            background: #e74c3c;
            color: white;
            text-decoration: none;
            text-align: center;
            border-radius: 5px;
            transition: background 0.3s;
        }

        .logout-btn a:hover {
            background: #c0392b;
        }

        .main-content {
            margin-left: 250px;
            flex: 1;
            padding: 2rem;
        }

        .page-header {
            margin-bottom: 2rem;
        }

        .page-header h2 {
            color: #2c3e50;
            font-size: 1.8rem;
            margin-bottom: 0.5rem;
        }

        .alert {
            padding: 1rem;
            border-radius: 5px;
            margin-bottom: 1rem;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }



        .btn {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s;
            font-size: 0.95rem;
        }

        .btn-primary {
            background: #3498db;
            color: white;
        }

        .btn-danger {
            background: #e74c3c;
            color: white;
        }

        .btn-sm {
            padding: 0.4rem 0.8rem;
            font-size: 0.85rem;
        }

        .users-table {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        thead {
            background: #34495e;
            color: white;
        }

        th,
        td {
            padding: 1rem;
            text-align: left;
        }

        tbody tr {
            border-bottom: 1px solid #ecf0f1;
        }

        tbody tr:hover {
            background: #f8f9fa;
        }

        .badge {
            padding: 0.3rem 0.7rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: bold;
        }

        .badge-primary {
            background: #d6eaf8;
            color: #1f618d;
        }

        .badge-warning {
            background: #fcf3cf;
            color: #7d6608;
        }

        .actions {
            display: flex;
            gap: 0.5rem;
        }

        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
        }

        .modal-content {
            background: white;
            margin: 10% auto;
            padding: 2rem;
            border-radius: 10px;
            width: 90%;
            max-width: 500px;
        }

        .modal-header {
            margin-bottom: 1rem;
        }

        .modal-header h3 {
            color: #2c3e50;
        }

        .close {
            float: right;
            font-size: 2rem;
            cursor: pointer;
            color: #999;
        }

        .close:hover {
            color: #333;
        }

        .form-group {
            margin-bottom: 1rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: #555;
            font-weight: 600;
        }

        .form-group select {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #ddd;
            border-radius: 5px;
        }

        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
            }

            .main-content {
                margin-left: 0;
            }
        }
    </style>
</head>
<body>
    <?php $activeSidebar = 'manage_users'; include dirname(__DIR__, 2) . '/includes/admin-sidebar.php'; ?>

    <main class="main-content">
        <div class="page-header">
            <h2>Manage Users</h2>
            <p>View and manage all registered users</p>
        </div>

        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success">
                <?php
                if ($_GET['success'] == 'deleted') echo 'User deleted successfully!';
                if ($_GET['success'] == 'updated') echo 'User role updated successfully!';
                ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['error'])): ?>
            <div class="alert alert-error">
                <?php
                if ($_GET['error'] === 'paid_booking') echo 'Users with successful ticket bookings cannot be promoted to admin.';
                if ($_GET['error'] === 'invalid_role') echo 'The selected role is invalid.';
                if ($_GET['error'] === 'user_not_found') echo 'The selected user could not be found.';
                ?>
            </div>
        <?php endif; ?>

        <div class="users-table">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Role</th>
                        <th>Total Bookings</th>
                        <th>Total Spent</th>
                        <th>Joined Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($users->num_rows > 0): ?>
                        <?php while ($user = $users->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $user['user_id']; ?></td>
                                <td><?php echo htmlspecialchars($user['name']); ?></td>
                                <td><?php echo htmlspecialchars($user['email']); ?></td>
                                <td><?php echo htmlspecialchars($user['phone'] ?? 'N/A'); ?></td>
                                <td>
                                    <span class="badge <?php echo $user['role'] == 'admin' ? 'badge-warning' : 'badge-primary'; ?>">
                                        <?php echo ucfirst($user['role']); ?>
                                    </span>
                                </td>
                                <td><?php echo $user['total_bookings']; ?></td>
                                <td>Rs. <?php echo number_format($user['total_spent'], 2); ?></td>
                                <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                                <td>
                                    <div class="actions">
                                        <button onclick="openModal(<?php echo $user['user_id']; ?>, '<?php echo $user['role']; ?>', <?php echo (int) $user['total_bookings'] > 0 ? 'true' : 'false'; ?>)" class="btn btn-primary btn-sm">Change Role</button>
                                        <?php if ($user['role'] != 'admin' && $user['user_id'] != $_SESSION['user_id']): ?>
                                            <a href="?delete_id=<?php echo $user['user_id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure you want to delete this user?')">Delete</a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" style="text-align: center; padding: 2rem;">No users found</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>


    <div id="roleModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <span class="close" onclick="closeModal()">&times;</span>
                <h3>Update User Role</h3>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="user_id" id="user_id">
                <div class="form-group">
                    <label for="role">User Role</label>
                    <select name="role" id="role" required>
                        <option value="user">User</option>
                        <option value="admin">Admin</option>
                    </select>
                    <small id="roleRestriction" style="display: none; color: #b45309; margin-top: 8px;">Users with successful ticket bookings cannot be promoted to admin.</small>
                </div>
                <button type="submit" name="update_role" class="btn btn-primary">Update Role</button>
            </form>
        </div>
    </div>

    <script>
        function openModal(userId, currentRole, hasSuccessfulBookings) {
            document.getElementById('user_id').value = userId;
            const roleSelect = document.getElementById('role');
            const adminOption = roleSelect.querySelector('option[value="admin"]');
            const roleRestriction = document.getElementById('roleRestriction');
            adminOption.disabled = hasSuccessfulBookings && currentRole !== 'admin';
            roleRestriction.style.display = adminOption.disabled ? 'block' : 'none';
            roleSelect.value = currentRole;
            document.getElementById('roleModal').style.display = 'block';
        }

        function closeModal() {
            document.getElementById('roleModal').style.display = 'none';
        }

        window.onclick = function(event) {
            const modal = document.getElementById('roleModal');
            if (event.target == modal) {
                modal.style.display = 'none';
            }
        }
    </script>
</body>
</html>