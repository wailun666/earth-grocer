<?php
// Expected variables from controller:
// $user, $filter, $date, $month, $year, $totalOrders, $totalCancelledOrders, 
// $totalCustomers, $totalProductTypes, $lowStockProducts, $outOfStockProducts, 
// $salesByCategory

require_once __DIR__ . '/../../helpers/Icons.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Earth Grocer</title>
    <link rel="stylesheet" href="/earth_grocer/public/css/cms.css">
</head>
<body>
    <div class="page-layout">
        <?php include __DIR__ . '/sidebar.php'; ?>
        
        <main class="page-content">
            <div class="header-controls">
                <div class="dashboard-header">
                    <h1>Dashboard</h1>
                    <p>Welcome back, <strong><?= htmlspecialchars($_SESSION['admin_username'] ?? 'Staff')?></strong>! Here's an overview of your business.</p>
                </div>
                <form method="get" action="index.php" class="filter-form">
                    <input type="hidden" name="controller" value="dashboard">
                    <input type="hidden" name="action" value="index">
                    <div class="form-group">
                        <label for="filter">Period</label>
                        <select name="filter" id="filter" onchange="this.form.submit()">
                            <option value="daily" <?= $filter === 'daily' ? 'selected' : '' ?>>Daily</option>
                            <option value="monthly" <?= $filter === 'monthly' ? 'selected' : '' ?>>Monthly</option>
                            <option value="yearly" <?= $filter === 'yearly' ? 'selected' : '' ?>>Yearly</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="date-input">Date</label>
                        <?php if ($filter === 'daily'): ?>
                            <input type="date" id="date-input" name="date" value="<?= $date ?>" onchange="this.form.submit()"/>
                        <?php elseif ($filter === 'monthly'): ?>
                            <input type="month" id="date-input" name="month" value="<?= $month ?>" onchange="this.form.submit()"/>
                        <?php elseif ($filter === 'yearly'): ?>
                            <input type="number" id="date-input" name="year" min="2000" max="2100" value="<?= $year ?>" onchange="this.form.submit()"/>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <div class="stats-grid">
                <div class="stat-card blue">
                    <a href="index.php?controller=order&action=cms_order_list&date_start=<?= $date ?>&date_end=<?= $date ?>" style="text-decoration: none;">
                    <?= Icons::get('shopping-cart') ?>
                    <h5>Total Orders</h5>
                    <h2><?= htmlspecialchars($totalOrders) ?></h2>
                    </a>
                </div>
                <div class="stat-card red">
                    <a href="index.php?controller=order&action=cms_order_list&status=Cancelled&date_start=<?= $date ?>&date_end=<?= $date ?>" style="text-decoration: none;">
                    <?= Icons::get('times-circle') ?>
                    <h5>Cancelled Orders</h5>
                    <h2><?= htmlspecialchars($totalCancelledOrders) ?></h2>
                    </a>
                </div>
                <div class="stat-card green">
                    <a href="index.php?controller=member&action=customer_list&date_start=<?= $date ?>&date_end=<?= $date ?>" style="text-decoration: none;">
                    <?= Icons::get('users') ?>
                    <h5>New Customers</h5>
                    <h2><?= htmlspecialchars($totalCustomers) ?></h2>
                    </a>
                </div>
                <div class="stat-card orange">
                    <a href="index.php?controller=product&action=list" style="text-decoration: none;">
                    <?= Icons::get('box') ?>
                    <h5>Product Types</h5>
                    <h2><?= htmlspecialchars($totalProductTypes) ?></h2>
                    </a>
                </div>
                <div class="stat-card pink">
                    <a href="index.php?controller=product&action=list&stock=low_stock" style="text-decoration: none;">
                    <?= Icons::get('exclamation-triangle') ?>
                    <h5>Low Stock (&lt; 50)</h5>
                    <h2><?= htmlspecialchars($lowStockProducts) ?></h2>
                    </a>
                </div>
                <div class="stat-card purple">
                    <a href="index.php?controller=product&action=list&stock=out_of_stock" style="text-decoration: none;">
                    <?= Icons::get('times-circle') ?>
                    <h5>Out of Stock</h5>
                    <h2><?= htmlspecialchars($outOfStockProducts) ?></h2>
                    </a>
                </div>
            </div>

            <div class="table-section">
                <h4><?= Icons::get('chart-pie') ?> Sales by Category</h4>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Category</th>
                                <th>Sales Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($salesByCategory)): ?>
                                <?php foreach ($salesByCategory as $row): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($row[0] ?? '') ?></td>
                                        <td><span class="badge badge-success">RM <?= number_format($row[1], 2) ?></span></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="2" class="empty-state">
                                        <?= Icons::get('inbox') ?>
                                        <p>No sales data for this period.</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
