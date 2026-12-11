<?php 
require_once 'core/dbconfig.php';
require_once 'core/models(functions).php';

// Require a signed-in user before loading dashboard information.
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit;
}

$role = (int)($_SESSION['role_id'] ?? 0);
$roleLabels = [1 => 'System Admin', 2 => 'Bakery Owner', 3 => 'Bakery Employee'];
$displayRole = $_SESSION['role_name'] ?? ($roleLabels[$role] ?? 'Staff');

// Load either matching inventory items or the full active inventory list.
if (isset($_GET['search']) && !empty(trim($_GET['search']))) {
    $InventoryItems = searchInventory($pdo, sanitizeInput($_GET['search']));
} else {
    $InventoryItems = getInventory($pdo);
}
$recentLogs = getRecentLogs($pdo, 12);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bakery Inventory System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">
    <div class="topbar">
        <h1>🥐 Bakery Inventory System</h1>
        <div>
            Welcome, <strong><?php echo htmlspecialchars($_SESSION['username']); ?></strong> 
            <span class="badge"><?php echo htmlspecialchars($displayRole); ?></span>
        </div>
    </div>

    <?php if (isset($_SESSION['message'])): ?>
        <div class="alert"><?php echo $_SESSION['message']; unset($_SESSION['message']); ?></div>
    <?php endif; ?>

    <div class="nav">
        <a href="EditInventory.php">Update Inventory</a>
        <?php if (in_array($role, [1, 3])): ?>
            <a href="create_report.php">Create Report</a>
        <?php endif; ?>
        <?php if (in_array($role, [1, 2])): ?>
            <a href="read_reports.php">Read Reports</a>
            <a href="recycle_bin.php">Recycle Bin</a>
        <?php endif; ?>
        <?php if ($role === 1): ?>
            <a href="users.php">Manage System</a>
        <?php endif; ?>
        <a href="profile.php">My Profile</a>
        <a href="core/formhandler.php?logout=1" class="btn-danger">Logout</a>
    </div>

    <div class="dashboard-grid">
        <!-- Left Side: Search + Scrollable Inventory Table -->
        <div>
            <form method="GET" action="homepage.php" style="display:flex; gap:8px; margin-bottom:12px;">
                <input type="text" name="search" placeholder="Search product name..." value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>" style="padding:8px; flex:1; border:1px solid #ccc; border-radius:6px;">
                <button type="submit" class="btn">Search</button>
                <a href="homepage.php" class="btn btn-secondary">Reset</a>
            </form>

            <div class="table-scroll">
                <table>
                    <thead>
                        <tr>
                            <th>Image</th>
                            <th>Product Name</th>
                            <th>Quantity</th>
                            <th>Price</th>
                            <th>Updated By</th>
                            <th>Last Updated</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($InventoryItems) > 0): ?>
                            <?php foreach ($InventoryItems as $item): ?>
                                <tr>
                                    <td>
                                        <?php if (!empty($item['product_image']) && file_exists($item['product_image'])): ?>
                                            <img src="<?php echo htmlspecialchars($item['product_image']); ?>" class="thumb" alt="Product">
                                        <?php else: ?>
                                            <div class="no-img">No Image</div>
                                        <?php endif; ?>
                                    </td>
                                    <td><strong><?php echo htmlspecialchars($item['product_name']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($item['quantity']); ?></td>
                                    <td>₱<?php echo number_format((float)$item['price'], 2); ?></td>
                                    <td><?php echo htmlspecialchars($item['updated_by'] ?? $item['added_by']); ?></td>
                                    <td><?php echo htmlspecialchars($item['last_updated']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="6">No inventory items found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Right Side: Recent Activity / Notifications Feed -->
        <div class="notif-box">
            <h3>🔔 Recent Activity</h3>
            <?php if (count($recentLogs) > 0): ?>
                <?php foreach ($recentLogs as $log): ?>
                    <div class="notif-item">
                        <?php echo htmlspecialchars($log['action_text']); ?>
                        <span class="notif-time"><?php echo htmlspecialchars($log['created_at']); ?></span>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p style="font-size:13px; color:#777;">No activity recorded yet.</p>
            <?php endif; ?>
        </div>
    </div>
</div>
</body>
</html>
