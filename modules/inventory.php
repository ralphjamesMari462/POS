<?php
// Inventory transactions in/out and stock sync.
$products = $conn->query("SELECT product_id, product_name FROM products WHERE status = 'active' ORDER BY product_name")->fetch_all(MYSQLI_ASSOC);
$suppliers = $conn->query('SELECT supplier_id, supplier_name FROM suppliers ORDER BY supplier_name')->fetch_all(MYSQLI_ASSOC);

/**
 * LOGIC: Handle Manual Inventory Adjustments
 */
if (is_post()) {
    $productId = (int)($_POST['product_id'] ?? 0);
    $supplierId = $_POST['supplier_id'] !== '' ? (int)$_POST['supplier_id'] : null;
    $qty = (int)($_POST['quantity'] ?? 0);
    $type = $_POST['transaction_type'] === 'out' ? 'out' : 'in';
    $unitPrice = !empty($_POST['unit_price']) ? (float)$_POST['unit_price'] : null;
    $expectedDelivery = !empty($_POST['expected_delivery_date']) ? $_POST['expected_delivery_date'] : null;
    $status = $_POST['status'] ?? 'Completed'; // Manual entries usually default to Completed

    if ($productId === 0 || $qty <= 0) {
        flash('error', 'Product and positive quantity required.');
    } else {
        // Insert transaction
        $stmt = $conn->prepare("INSERT INTO inventory_transactions (product_id, supplier_id, quantity, transaction_type, unit_price, expected_delivery_date, status) VALUES (?,?,?,?,?,?,?)");
        $stmt->bind_param('iiisdss', $productId, $supplierId, $qty, $type, $unitPrice, $expectedDelivery, $status);
        $stmt->execute();

        // Update stock
        $sign = $type === 'in' ? '+' : '-';
        $conn->query("UPDATE products SET stock = stock {$sign} {$qty} WHERE product_id = {$productId}");

        flash('success', 'Inventory transaction recorded.');
    }
    header('Location: index.php?page=inventory');
    exit;
}

/**
 * FETCH DATA: Manual Transactions ONLY
 * Removed the UNION ALL connection to Purchase Orders.
 */
$query = "
    SELECT
        it.transaction_id,
        p.product_name,
        s.supplier_name,
        it.quantity,
        it.transaction_type,
        it.expected_delivery_date,
        it.status,
        it.transaction_date as activity_date
    FROM inventory_transactions it
    JOIN products p ON p.product_id = it.product_id
    LEFT JOIN suppliers s ON s.supplier_id = it.supplier_id
    ORDER BY it.transaction_date DESC
    LIMIT 50
";

$transactions = $conn->query($query)->fetch_all(MYSQLI_ASSOC);
?>

<main class="container-fluid py-4">
    <div class="page-header mb-4">
        <h1 class="page-title">Inventory Transactions</h1>
        <p class="text-muted">Tracking Manual Stock Adjustments (In/Out)</p>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-header bg-white py-3 border-bottom">
            <h5 class="mb-0 fw-bold"><i class="bi bi-clock-history me-2"></i>Recent Activity Log</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Product Name</th>
                            <th>Supplier / Source</th>
                            <th>Quantity</th>
                            <th>Action Type</th>

                            <th class="pe-4 text-end">Activity Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($transactions)): ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted" style="padding: 60px;">
                                <i class="bi bi-inbox fs-1 d-block mb-2"></i>
                                No manual transactions found.
                            </td>
                        </tr>
                        <?php else: ?>
                            <?php foreach ($transactions as $t): ?>
                                <tr>
                                    <td class="ps-4">
                                        <span class="fw-bold"><?php echo sanitize($t['product_name']); ?></span>
                                    </td>
                                    <td>
                                        <span class="text-muted small">
                                            <?php echo sanitize($t['supplier_name'] ?: '-'); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge rounded-pill bg-light text-dark border">
                                            <?php echo $t['quantity']; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span style="padding: 5px 12px; border-radius: 6px; font-weight: 700; font-size: 11px; text-transform: uppercase;
                                            background: <?php echo $t['transaction_type'] === 'in' ? '#dcfce7' : '#fee2e2'; ?>;
                                            color: <?php echo $t['transaction_type'] === 'in' ? '#166534' : '#991b1b'; ?>;">
                                            <i class="bi bi-arrow-<?php echo $t['transaction_type'] === 'in' ? 'up-right' : 'down-left'; ?> me-1"></i>
                                            STOCK <?php echo $t['transaction_type']; ?>
                                        </span>
                                    </td>

                                    <td class="pe-4 text-end">
                                        <span class="text-muted small">
                                            <?php echo date('M d, Y', strtotime($t['activity_date'])); ?><br>
                                            <span class="text-opacity-50"><?php echo date('H:i A', strtotime($t['activity_date'])); ?></span>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>
