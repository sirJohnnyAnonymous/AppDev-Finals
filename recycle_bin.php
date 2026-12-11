<?php
require_once 'core/dbconfig.php';
require_once 'core/models(functions).php';
require_once 'core/validate.php';

requireRole([1, 2]); // System Admin (1) and Bakery Owner (2)
// Load deleted inventory items for display and possible restoration.
$deletedItems = getDeletedInventory($pdo);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Recycle Bin</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">
    <div class="topbar">
        <h1>🗑️ Inventory Recycle Bin</h1>
        <a href="homepage.php" class="btn btn-secondary">Back to Home</a>
    </div>

    <?php if (isset($_SESSION['message'])): ?>
        <div class="alert"><?php echo $_SESSION['message']; unset($_SESSION['message']); ?></div>
    <?php endif; ?>

    <div class="table-scroll">
        <table>
            <thead>
                <tr>
                    <th>Product Name</th>
                    <th>Quantity</th>
                    <th>Price</th>
                    <th>Deleted By</th>
                    <th>Date Deleted</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($deletedItems) > 0): ?>
                    <?php foreach ($deletedItems as $item): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($item['product_name']); ?></strong></td>
                            <td><?php echo htmlspecialchars($item['quantity']); ?></td>
                            <td>₱<?php echo number_format((float)$item['price'], 2); ?></td>
                            <td><?php echo htmlspecialchars($item['deleted_by']); ?></td>
                            <td><?php echo htmlspecialchars($item['date_deleted']); ?></td>
                            <td>
                                <a href="core/formhandler.php?restoreItem=<?php echo $item['inventory_id']; ?>" class="btn btn-success">Restore</a>
                                <?php if ((int)$_SESSION['role_id'] === 1): ?>
                                    <a href="core/formhandler.php?permDeleteItem=<?php echo $item['inventory_id']; ?>" class="btn btn-danger" onclick="return confirm('Permanently delete this item? This cannot be undone.');">Delete Forever</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="6">The recycle bin is empty.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
</body>
</html>
