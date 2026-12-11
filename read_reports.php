<?php
require_once 'core/dbconfig.php';
require_once 'core/models(functions).php';
require_once 'core/validate.php';

requireRole([1, 2]); // Admin (1) and Owner (2) only
// Load reports, then filter the displayed list by the selected period.
$allReports = getAllReports($pdo);
$filterPeriod = $_GET['period'] ?? 'All';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Read Reports</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .report-card { border: 1px solid #dcd2be; background: #faf6f0; border-radius: 8px; padding: 18px; margin-bottom: 20px; }
        .report-header { display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #e6dcc8; padding-bottom: 10px; margin-bottom: 12px; flex-wrap: wrap; gap: 8px; }
        .report-header h3 { margin: 0; color: #6f4e37; }
        .report-meta { font-size: 13px; color: #666; }
        .report-body { display: flex; gap: 20px; align-items: flex-start; margin-top: 12px; flex-wrap: wrap; }
        .report-img { max-width: 180px; max-height: 150px; border-radius: 6px; border: 1px solid #ccc; object-fit: cover; }
        .reports-feed { max-height: 550px; overflow-y: auto; padding-right: 5px; }
    </style>
</head>
<body>
<div class="container">
    <div class="topbar">
        <h1>📊 Submitted Bakery Reports</h1>
        <a href="homepage.php" class="btn btn-secondary">Back to Home</a>
    </div>

    <!-- Filter by Period -->
    <div style="margin-bottom: 15px;">
        <strong>Filter by Period: </strong>
        <a href="?period=All" class="btn <?php echo $filterPeriod === 'All' ? 'btn-success' : 'btn-secondary'; ?>">All</a>
        <a href="?period=Daily" class="btn <?php echo $filterPeriod === 'Daily' ? 'btn-success' : 'btn-secondary'; ?>">Daily</a>
        <a href="?period=Weekly" class="btn <?php echo $filterPeriod === 'Weekly' ? 'btn-success' : 'btn-secondary'; ?>">Weekly</a>
        <a href="?period=Yearly" class="btn <?php echo $filterPeriod === 'Yearly' ? 'btn-success' : 'btn-secondary'; ?>">Yearly</a>
    </div>

    <div class="reports-feed">
        <?php 
        $shownCount = 0;
        foreach ($allReports as $report): 
            if ($filterPeriod !== 'All' && $report['period_type'] !== $filterPeriod) continue;
            $shownCount++;
        ?>
            <div class="report-card">
                <div class="report-header">
                    <div>
                        <h3><?php echo htmlspecialchars($report['title']); ?> <span class="badge"><?php echo htmlspecialchars($report['period_type']); ?></span></h3>
                        <span class="report-meta">
                            Category: <strong><?php echo htmlspecialchars($report['report_type']); ?></strong> | 
                            Created by: <strong><?php echo htmlspecialchars($report['created_by']); ?></strong> | 
                            Date: <?php echo htmlspecialchars($report['created_at']); ?>
                        </span>
                    </div>
                </div>

                <!-- Dedicated Report Breakdown Table -->
                <table>
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Report Period</th>
                            <th>Unit Price</th>
                            <th>Total Sold</th>
                            <th>Total Unsold</th>
                            <th>Total Sales (Revenue)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($report['product_name']); ?></strong></td>
                            <td><?php echo htmlspecialchars($report['period_type']); ?></td>
                            <td>₱<?php echo number_format((float)$report['unit_price'], 2); ?></td>
                            <td style="color: #27ae60; font-weight: bold;"><?php echo (int)$report['qty_sold']; ?> pcs</td>
                            <td style="color: #c0392b; font-weight: bold;"><?php echo (int)$report['qty_unsold']; ?> pcs</td>
                            <td><strong>₱<?php echo number_format((float)$report['total_sales'], 2); ?></strong></td>
                        </tr>
                    </tbody>
                </table>

                <div class="report-body">
                    <?php if (!empty($report['report_image']) && file_exists($report['report_image'])): ?>
                        <a href="<?php echo htmlspecialchars($report['report_image']); ?>" target="_blank">
                            <img src="<?php echo htmlspecialchars($report['report_image']); ?>" class="report-img" alt="Report Attachment">
                        </a>
                    <?php endif; ?>
                    <div>
                        <strong>Description / Notes:</strong>
                        <p style="margin-top: 5px;"><?php echo nl2br(htmlspecialchars($report['details'])); ?></p>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>

        <?php if ($shownCount === 0): ?>
            <p>No reports found for this filter.</p>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
