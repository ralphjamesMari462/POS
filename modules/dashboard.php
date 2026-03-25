<?php
// Basic overview counts.
$counts = [];
$tables = ['products', 'categories', 'suppliers', 'customers', 'sales'];
foreach ($tables as $tbl) {
    $res = $conn->query("SELECT COUNT(*) AS total FROM {$tbl}");
    $counts[$tbl] = $res ? (int)$res->fetch_assoc()['total'] : 0;
}

// Calculate total revenue
$resRevenue = $conn->query("SELECT SUM(total_amount) AS revenue FROM sales");
$totalRevenue = $resRevenue ? (float)$resRevenue->fetch_assoc()['revenue'] : 0;


$startDate = $_GET['start_date'] ?? date('Y-m-d', strtotime('-365 days'));
$endDate   = $_GET['end_date'] ?? date('Y-m-d');

// Ensure end date is not before start date
if (strtotime($endDate) < strtotime($startDate)) {
    $endDate = $startDate;
}



// Fetch Top Categories based on total sales volume
$topCatsStmt = $conn->prepare("
    SELECT c.category_name, SUM(sd.quantity) AS total_qty
    FROM categories c
    JOIN products p ON c.category_id = p.category_id
    JOIN sale_details sd ON p.product_id = sd.product_id
    JOIN sales s ON s.sale_id = sd.sale_id
    WHERE DATE(s.sale_date) BETWEEN ? AND ?
    GROUP BY c.category_id, c.category_name
    ORDER BY total_qty DESC
    LIMIT 5
");
$topCatsStmt->bind_param("ss", $startDate, $endDate);
$topCatsStmt->execute();
$topCategories = $topCatsStmt->get_result()->fetch_all(MYSQLI_ASSOC);





// Fetch top 5 products
$topProductsStmt = $conn->prepare("
    SELECT p.product_name, SUM(sd.quantity) AS qty
    FROM sale_details sd
    JOIN products p ON p.product_id = sd.product_id
    JOIN sales s ON s.sale_id = sd.sale_id
    WHERE DATE(s.sale_date) BETWEEN ? AND ?
    GROUP BY p.product_id, p.product_name
    ORDER BY qty DESC
    LIMIT 5
");



$topProductsStmt->bind_param("ss", $startDate, $endDate);
$topProductsStmt->execute();
$topProductsResult = $topProductsStmt->get_result();

$topProducts = [];
while ($row = $topProductsResult->fetch_assoc()) {
    $topProducts[] = $row;
}




// Fetch products with low stock (e.g., less than 10)
$lowStockLimit = 30;
$lowStockStmt = $conn->prepare("
    SELECT product_name, stock
    FROM products
    WHERE stock < ?
    AND status = 'active'
    ORDER BY stock ASC
    LIMIT 10
");
$lowStockStmt->bind_param("i", $lowStockLimit);
$lowStockStmt->execute();
$lowStockResult = $lowStockStmt->get_result();

$lowStockProducts = [];
while ($row = $lowStockResult->fetch_assoc()) {
    $lowStockProducts[] = $row;
}
?>


<main>
    <div class="page-header">
        <h1 class="page-title">Dashboard</h1>
        <p class="page-subtitle">Overview of your inventory system</p>
    </div>

    <div class="dashboard-cards">
        <div class="metric-card">
            <div>
                <p class="text-muted mb-1" style="font-size: var(--font-size-sm); font-weight: 500;">Products</p>
                <h4 class="mb-0 fw-bold" style="font-size: var(--font-size-2xl);"><?php echo number_format($counts['products']); ?></h4>
            </div>
            <span class="metric-indicator bg-primary-subtle text-primary">
                <i class="bi bi-box-seam"></i>
            </span>
        </div>

        <div class="metric-card">
            <div>
                <p class="text-muted mb-1" style="font-size: var(--font-size-sm); font-weight: 500;">Categories</p>
                <h4 class="mb-0 fw-bold" style="font-size: var(--font-size-2xl);"><?php echo number_format($counts['categories']); ?></h4>
            </div>
            <span class="metric-indicator bg-secondary-subtle text-secondary">
                <i class="bi bi-tags"></i>
            </span>
        </div>

        <div class="metric-card">
            <div>
                <p class="text-muted mb-1" style="font-size: var(--font-size-sm); font-weight: 500;">Suppliers</p>
                <h4 class="mb-0 fw-bold" style="font-size: var(--font-size-2xl);"><?php echo number_format($counts['suppliers']); ?></h4>
            </div>
            <span class="metric-indicator bg-info-subtle text-info">
                <i class="bi bi-truck"></i>
            </span>
        </div>

        <div class="metric-card">
            <div>
                <p class="text-muted mb-1" style="font-size: var(--font-size-sm); font-weight: 500;">Customers</p>
                <h4 class="mb-0 fw-bold" style="font-size: var(--font-size-2xl);"><?php echo number_format($counts['customers']); ?></h4>
            </div>
            <span class="metric-indicator bg-success-subtle text-success">
                <i class="bi bi-people"></i>
            </span>
        </div>

        <div class="metric-card">
            <div>
                <p class="text-muted mb-1" style="font-size: var(--font-size-sm); font-weight: 500;">Sales</p>
                <h4 class="mb-0 fw-bold" style="font-size: var(--font-size-2xl);"><?php echo number_format($counts['sales']); ?></h4>
            </div>
            <span class="metric-indicator bg-warning-subtle text-warning">
                <i class="bi bi-cart-check"></i>
            </span>
        </div>

        <!-- Total Revenue Card -->
        <div class="metric-card">
            <div>
                <p class="text-muted mb-1" style="font-size: var(--font-size-sm); font-weight: 500;">Total Revenue</p>
                <h4 class="mb-0 fw-bold" style="font-size: var(--font-size-2xl);">₱<?php echo number_format($totalRevenue, 2); ?></h4>
            </div>
            <span class="metric-indicator bg-danger-subtle text-danger">
                <h4>₱</h4>
            </span>
        </div>
    </div>


    <div class="card mb-4">
        <div class="card-header">
            <i class="bi bi-grid-3x3-gap"></i> Top Categories by Sales
        </div>
        <div class="card-body" style="padding: 0;">
            <div class="table-container">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Category Name</th>
                            <th class="text-end">Total Units Sold</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($topCategories)): ?>
                            <?php foreach ($topCategories as $cat): ?>
                                <tr>
                                    <td><strong><?php echo sanitize($cat['category_name']); ?></strong></td>
                                    <td class="text-end">
                                        <span class="badge bg-secondary-subtle text-secondary">
                                            <?php echo number_format($cat['total_qty']); ?> Items
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="2" class="text-center text-muted" style="padding: 2rem;">No category data found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

       <div class="card">
            <div class="card-header">
                <i class="bi bi-star"></i> Top 5 Products
            </div>
            <div class="card-body" style="padding: 0;">
                <?php if (!empty($topProducts)): ?>
                    <div class="table-container">
                        <table class="table table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Product</th>
                                    <th class="text-end">Qty Sold</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($topProducts as $index => $product): ?>
                                    <tr>
                                        <td><?php echo $index + 1; ?></td>
                                        <td><strong><?php echo sanitize($product['product_name']); ?></strong></td>
                                        <td class="text-end">
                                            <span style="padding: 4px 10px; border-radius: var(--radius-sm); font-weight: 600; font-size: var(--font-size-xs); background: var(--primary-100); color: var(--primary-700);">
                                                <?php echo $product['qty']; ?> units
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="text-center text-muted" style="padding: var(--spacing-2xl);">
                        <i class="bi bi-inbox" style="font-size: var(--font-size-3xl); display: block; margin-bottom: var(--spacing-md); opacity: 0.5;"></i>
                        No product data in this period
                    </div>
                <?php endif; ?>
            </div>
        </div>



        <div class="card mt-4">
            <div class="card-header" style="color: var(--danger-700);">
                <i class="bi bi-exclamation-triangle"></i> Low Stock Alerts
                <span class="badge bg-danger-subtle text-danger ms-2" style="font-size: 0.7rem;">Action Required</span>
            </div>
            <div class="card-body" style="padding: 0;">
                <?php if (!empty($lowStockProducts)): ?>
                    <div class="table-container">
                        <table class="table table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>Product Name</th>
                                    <th class="text-end">Current Stock</th>
                                    <th class="text-end">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($lowStockProducts as $product): ?>
                                    <tr>
                                        <td><strong><?php echo sanitize($product['product_name']); ?></strong></td>
                                        <td class="text-end">
                                            <span class="fw-bold <?php echo $product['stock'] <= 5 ? 'text-danger' : 'text-warning'; ?>">
                                                <?php echo $product['stock']; ?>
                                            </span>
                                        </td>
                                        <td class="text-end">
                                            <?php if ($product['stock'] <= 0): ?>
                                                <span class="badge bg-danger">Out of Stock</span>
                                            <?php elseif ($product['stock'] <= 5): ?>
                                                <span class="badge bg-warning text-dark">Critical</span>
                                            <?php else: ?>
                                                <span class="badge bg-info-subtle text-info">Low</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="text-center text-muted" style="padding: var(--spacing-2xl);">
                        <i class="bi bi-check-circle text-success" style="font-size: var(--font-size-3xl); display: block; margin-bottom: var(--spacing-md); opacity: 0.5;"></i>
                        All products are well-stocked!
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>
