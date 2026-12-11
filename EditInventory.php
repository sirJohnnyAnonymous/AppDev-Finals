<?php
require_once 'core/dbconfig.php';
require_once 'core/models(functions).php';

// Require a signed-in user before displaying inventory controls.
if (!isset($_SESSION['username'])) {
    $_SESSION['message'] = "Please log in to access the inventory editing page.";
    header("Location: login.php");
    exit;
}
$editItem = isset($_GET['edit']) && $_GET['edit'] === 'true';
$addItem = isset($_GET['add']) && $_GET['add'] === 'true';
// Load active inventory for the table and edit actions.
$InventoryItems = getInventory($pdo);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Update Inventory</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">
    <div class="topbar">
        <h1>Update Inventory</h1>
        <div>
            <a href="?add=true" class="btn btn-success">+ Add New Item</a>
            <a href="homepage.php" class="btn btn-secondary">Back to Home</a>
        </div>
    </div>

    <?php if (isset($_SESSION['message'])): ?>
        <div class="alert"><?php echo $_SESSION['message']; unset($_SESSION['message']); ?></div>
    <?php endif; ?>

    <div class="table-scroll">
        <table>
            <thead>
                <tr>
                    <th>Image</th>
                    <th>Product Name</th>
                    <th>Quantity</th>
                    <th>Price</th>
                    <th>Added By</th>
                    <th>Last Updated</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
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
                        <td><?php echo htmlspecialchars($item['added_by']); ?></td>
                        <td><?php echo htmlspecialchars($item['last_updated']); ?></td>
                        <td>
                            <a href="?edit=true&inventory_id=<?php echo urlencode($item['inventory_id']); ?>" class="btn">Edit</a>
                            <a href="core/formhandler.php?deleteItem=<?php echo $item['inventory_id']; ?>" class="btn btn-danger" onclick="return confirm('Move this item to Recycle Bin?');">Delete</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if ($addItem): ?>
        <div class="form-card">
            <h2>Add New Item</h2>
            <form action="core/formhandler.php" method="POST" enctype="multipart/form-data">
                <label>Product Name:</label>
                <input type="text" name="product_name" required>
                <label>Quantity:</label>
                <input type="number" name="quantity" required>
                <label>Price (PHP):</label>
                <input type="number" step="0.01" name="price" required>
                <label>Product Picture (Optional):</label>
                <input type="file" name="product_image" accept="image/*">
                <button type="submit" name="addItem" class="btn btn-success">Save Item</button>
                <a href="EditInventory.php" class="btn btn-secondary">Cancel</a>
            </form>
        </div>
    <?php endif; ?>

    <?php if ($editItem && isset($_GET['inventory_id'])): 
        $itemToEdit = getInventoryItem($pdo, $_GET['inventory_id']);
    ?>
        <div class="form-card">
            <h2>Edit Item</h2>
            <form action="core/formhandler.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="inventory_id" value="<?php echo htmlspecialchars($itemToEdit['inventory_id']); ?>">
                <label>Product Name:</label>
                <input type="text" name="product_name" value="<?php echo htmlspecialchars($itemToEdit['product_name']); ?>" required>
                <label>Quantity:</label>
                <input type="number" name="quantity" value="<?php echo htmlspecialchars($itemToEdit['quantity']); ?>" required>
                <label>Price (PHP):</label>
                <input type="number" step="0.01" name="price" value="<?php echo htmlspecialchars($itemToEdit['price']); ?>" required>
                <label>Replace Picture (Optional):</label>
                <input type="file" name="product_image" accept="image/*">
                <button type="submit" name="updateItem" class="btn">Update Item</button>
                <a href="EditInventory.php" class="btn btn-secondary">Cancel</a>
            </form>
        </div>
    <?php endif; ?>
</div>
</body>
</html>
