<?php
if (!isset($_SESSION)) session_start();
require 'config.php';

// Get logged-in user
$user_id = $_SESSION['user_id'];
$userRes = $conn->query("SELECT * FROM users WHERE user_id = '$user_id'");
$user = $userRes->fetch_assoc();

$role = $user['role_id'] == 2 ? 'admin' : 'staff';

// Get current page filename
$current_page = basename($_SERVER['PHP_SELF']);
?>
<nav>
    <div>
        <div class="brand">Topix Restaurant</div>
        <ul>
            <li><a href="dashboard.php" class="<?= $current_page == 'dashboard.php' ? 'active' : '' ?>">Dashboard</a></li>
            <li><a href="reservations.php" class="<?= $current_page == 'reservations.php' ? 'active' : '' ?>">Reservations</a></li>
            <li><a href="tables.php" class="<?= $current_page == 'tables.php' ? 'active' : '' ?>">Tables</a></li>

            <?php if ($role == 'admin'): ?>
                <li><a href="customers.php" class="<?= $current_page == 'customers.php' ? 'active' : '' ?>">Customers</a></li>
                <li><a href="reports.php" class="<?= $current_page == 'reports.php' ? 'active' : '' ?>">Reports</a></li>
                <li><a href="accounts.php" class="<?= $current_page == 'accounts.php' ? 'active' : '' ?>">User Management</a></li>
            <?php endif; ?>

            <li><a href="walkins.php" class="<?= $current_page == 'walkins.php' ? 'active' : '' ?>">Walk-ins</a></li>
            <li><a href="menu.php" class="<?= $current_page == 'menu.php' ? 'active' : '' ?>">Menu</a></li>
        </ul>
    </div>
    <div class="footer">
        <p>Logged in as:</p>
        <p class="user-name"><?= htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></p>
        <a href="logout.php">Log Out</a>
    </div>
</nav>
