<?php
require_once 'core/dbconfig.php';
require_once 'core/models(functions).php';
require_once 'core/validate.php';

requireRole([1, 3]); // Admin (1) and Employee (3) only
// Load active products so the report form can offer current inventory items.
$inventoryItems = getInventory($pdo);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Create Report</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">
    <div class="topbar">
        <h1>📝 Create Bakery Report</h1>
        <a href="homepage.php" class="btn btn-secondary">Back to Home</a>
    </div>

    <?php if (isset($_SESSION['message'])): ?>
        <div class="alert"><?php echo $_SESSION['message']; unset($_SESSION['message']); ?></div>
    <?php endif; ?>

    <div class="form-card" style="max-width: 650px;">
        <form action="core/formhandler.php" method="POST" enctype="multipart/form-data">
            <label>Report Title:</label>
            <input type="text" name="title" placeholder="e.g., Pandesal Sales - Week 2" required>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                <div>
                    <label>Report Category:</label>
                    <select name="report_type">
                        <option value="Sales & Unsold Summary">Sales & Unsold Summary</option>
                        <option value="Spoilage / Damaged Goods">Spoilage / Damaged Goods</option>
                        <option value="Low Stock Alert">Low Stock Alert</option>
                    </select>
                </div>
                <div>
                    <label>Time Period:</label>
                    <select name="period_type">
                        <option value="Daily">Daily</option>
                        <option value="Weekly">Weekly</option>
                        <option value="Yearly">Yearly</option>
                    </select>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1.5fr 1fr; gap: 15px;">
                <div>
                    <label>Select Product:</label>
                    <select name="product_name" id="productSelect" onchange="updatePrice()" required>
                        <option value="" data-price="0">-- Choose Product --</option>
                        <?php foreach ($inventoryItems as $item): ?>
                            <option value="<?php echo htmlspecialchars($item['product_name']); ?>" data-price="<?php echo htmlspecialchars($item['price']); ?>">
                                <?php echo htmlspecialchars($item['product_name']); ?> (Current Stock: <?php echo $item['quantity']; ?>)
                            </option>
                        <?php endforeach; ?>
                        <option value="All Products (Combined)" data-price="0">All Products (Combined)</option>
                    </select>
                </div>
                <div>
                    <label>Unit Price (PHP):</label>
                    <input type="number" step="0.01" name="unit_price" id="unitPrice" value="0.00" required>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                <div>
                    <label>Total Quantity Sold:</label>
                    <input type="number" name="qty_sold" min="0" value="0" required>
                </div>
                <div>
                    <label>Total Quantity Unsold:</label>
                    <input type="number" name="qty_unsold" min="0" value="0" required>
                </div>
            </div>

            <label>Description / Shift Notes:</label>
            <textarea name="details" rows="4" placeholder="Explain sales performance, leftover bread reasons, etc..." required></textarea>

            <label>Attach Photo / Proof (Optional):</label>
            <input type="file" name="report_image" accept="image/*">

            <button type="submit" name="submitReport" class="btn btn-success">Submit Report</button>
        </form>
    </div>
</div>

<script>
// Copies the selected product's current price into the report form.
function updatePrice() {
    const select = document.getElementById('productSelect');
    const selectedOption = select.options[select.selectedIndex];
    const price = selectedOption.getAttribute('data-price') || 0;
    document.getElementById('unitPrice').value = parseFloat(price).toFixed(2);
}
</script>
</body>
</html>
