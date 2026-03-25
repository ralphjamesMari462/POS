<?php
require_role('admin');

// Handle Stock Transfer (Warehouse → Inventory)
if (is_post() && isset($_POST['transfer_stock'])) {
    $userId = current_user()['user_id'];
    $transferNumber = 'TR-' . date('Ymd-His');

    $conn->begin_transaction();
    try {
        // 1. Create transfer record with automatic remarks
        $transferStmt = $conn->prepare("
            INSERT INTO stock_transfers (transfer_number, transferred_by, remarks)
            VALUES (?, ?, ?)
        ");

        // Setting a default remark automatically
        $autoRemarks = "Transferred to sales inventory via Warehouse Manager";
        $transferStmt->bind_param('sis', $transferNumber, $userId, $autoRemarks);
        $transferStmt->execute();
        $transferId = $transferStmt->insert_id;

        $totalItems = 0;

        // 2. Process each selected warehouse stock item
        if (!empty($_POST['transfer_items'])) {
            foreach ($_POST['transfer_items'] as $item) {
                $warehouseStockId = (int)$item['warehouse_stock_id'];
                $transferQty = (int)$item['quantity'];

                if ($transferQty <= 0) continue;

                // Get warehouse stock details safely
                $stockStmt = $conn->prepare("SELECT * FROM warehouse_stock WHERE warehouse_stock_id = ?");
                $stockStmt->bind_param('i', $warehouseStockId);
                $stockStmt->execute();
                $stockInfo = $stockStmt->get_result()->fetch_assoc();

                if (!$stockInfo || $stockInfo['quantity'] < $transferQty) {
                    throw new Exception("Insufficient stock for item ID: $warehouseStockId");
                }

                // 3. Add transfer item record
                $itemStmt = $conn->prepare("
                    INSERT INTO transfer_items (transfer_id, warehouse_stock_id, product_id, quantity, batch_number)
                    VALUES (?, ?, ?, ?, ?)
                ");
                $itemStmt->bind_param('iiiss', $transferId, $warehouseStockId, $stockInfo['product_id'], $transferQty, $stockInfo['batch_number']);
                $itemStmt->execute();

                // 4. Update warehouse stock
                $newWarehouseQty = $stockInfo['quantity'] - $transferQty;
                $newStatus = ($newWarehouseQty <= 0) ? 'fully_transferred' : 'partially_transferred';

                $updateWarehouse = $conn->prepare("
                    UPDATE warehouse_stock
                    SET quantity = ?, status = ?
                    WHERE warehouse_stock_id = ?
                ");
                $updateWarehouse->bind_param('isi', $newWarehouseQty, $newStatus, $warehouseStockId);
                $updateWarehouse->execute();

                // 5. Update main product inventory
                $updateProduct = $conn->prepare("
                    UPDATE products
                    SET stock = stock + ?
                    WHERE product_id = ?
                ");
                $updateProduct->bind_param('ii', $transferQty, $stockInfo['product_id']);
                $updateProduct->execute();

                if ($updateProduct->affected_rows === 0) {
                    throw new Exception("Failed to update product stock for product_id {$stockInfo['product_id']}");
                }

                // 6. Record stock movement history
                $movementStmt = $conn->prepare("
                    INSERT INTO stock_movements
                    (product_id, from_location, to_location, quantity, reference_type, reference_id, batch_number, performed_by, remarks)
                    VALUES (?, 'warehouse', 'inventory', ?, 'stock_transfer', ?, ?, ?, 'Stock moved to sales floor')
                ");
                $movementStmt->bind_param('iiiss', $stockInfo['product_id'], $transferQty, $transferId, $stockInfo['batch_number'], $userId);
                $movementStmt->execute();

                $totalItems += $transferQty;
            }
        } else {
            throw new Exception("No items were selected for transfer.");
        }

        $conn->commit();
        flash('success', "Stock transfer #$transferNumber completed. $totalItems items moved.");
        header('Location: index.php?page=stock_transfer');
        exit;

    } catch (Exception $e) {
        $conn->rollback();
        flash('error', 'Transfer failed: ' . $e->getMessage());
        header('Location: index.php?page=stock_transfer');
        exit;
    }
}

// Fetch available warehouse stock
$warehouseStock = $conn->query("
    SELECT ws.*, p.product_name, p.product_id,
           pr.receiving_date, po.po_number, s.supplier_name
    FROM warehouse_stock ws
    JOIN products p ON p.product_id = ws.product_id
    LEFT JOIN po_receiving pr ON pr.receiving_id = ws.po_receiving_id
    LEFT JOIN purchase_orders po ON po.purchase_order_id = pr.purchase_order_id
    LEFT JOIN suppliers s ON s.supplier_id = po.supplier_id
    WHERE ws.quantity > 0 AND ws.status IN ('available', 'partially_transferred')
    ORDER BY ws.expiry_date ASC, ws.received_date ASC
")->fetch_all(MYSQLI_ASSOC);

// Fetch transfer history
$transfers = $conn->query("
    SELECT st.*, u.username,
           (SELECT COUNT(*) FROM transfer_items WHERE transfer_id = st.transfer_id) as item_count,
           (SELECT SUM(quantity) FROM transfer_items WHERE transfer_id = st.transfer_id) as total_quantity
    FROM stock_transfers st
    JOIN users u ON u.user_id = st.transferred_by
    ORDER BY st.transfer_date DESC
    LIMIT 50
")->fetch_all(MYSQLI_ASSOC);
?>

<main class="container-fluid py-4">
    <div class="page-header mb-4">
        <h1 class="page-title">Stock Transfer (Warehouse → Inventory)</h1>
        <p class="text-muted">Move items from warehouse stock to sales inventory</p>
    </div>

    <div class="row mb-4">
        <div class="col-md-12">
            <div class="card shadow-sm">
                <div class="card-header bg-info text-white">
                    <i class="bi bi-house-door"></i> Available Warehouse Stock
                </div>
                <div class="card-body p-0">
                    <form method="POST" id="transferForm" onsubmit="return validateTransfer();">
                        <input type="hidden" name="transfer_stock" value="1">





                        <div style="display: none;">




                        <div class="alert alert-light border-bottom mb-0 d-flex justify-content-between align-items-center p-3">
                            <div>
                                <strong>Items Selected: </strong> <span id="selectedCount" class="badge bg-dark">0</span>
                                <strong class="ms-3">Total Qty: </strong> <span id="totalQty" class="badge bg-primary">0</span>
                            </div>
                            <div class="text-muted small">
                                <i class="bi bi-info-circle"></i> Remarks will be logged automatically.
                            </div>
                        </div>
                        </div>

                        <div id="selectedItemsContainer"></div>

                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Select</th>
                                        <th>Product</th>
                                        <th>Batch #</th>
                                        <th>Expiry Date</th>
                                        <th>Available Qty</th>
                                        <th>Transfer Qty</th>
                                        <th>Source</th>
                                    </tr>
                                </thead>
                                <tbody id="warehouseStockBody">
                                    <?php foreach ($warehouseStock as $stock): ?>
                                    <tr>
                                        <td>
                                            <input type="checkbox" class="stock-selector"
                                                   data-id="<?= $stock['warehouse_stock_id'] ?>"
                                                   data-max="<?= $stock['quantity'] ?>"
                                                   data-product="<?= htmlspecialchars($stock['product_name']) ?>">
                                        </td>
                                        <td><strong><?= htmlspecialchars($stock['product_name']) ?></strong></td>
                                        <td><span class="badge bg-secondary"><?= $stock['batch_number'] ?: 'N/A' ?></span></td>
                                        <td>
                                            <?php if ($stock['expiry_date']): ?>
                                                <span class="<?= strtotime($stock['expiry_date']) < time() ? 'text-danger' : '' ?>">
                                                    <?= date('M d, Y', strtotime($stock['expiry_date'])) ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="text-muted">No expiry</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><span class="badge bg-info"><?= $stock['quantity'] ?></span></td>
                                        <td>
                                            <input type="number" class="form-control form-control-sm transfer-qty"
                                                   style="width: 100px;" min="0" max="<?= $stock['quantity'] ?>" value="0" disabled>
                                        </td>
                                        <td><small class="text-muted">PO: <?= $stock['po_number'] ?></small></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <div class="p-3 bg-light">
                            <button type="submit" class="btn btn-success btn-lg w-100" id="transferBtn" disabled>
                                <i class="bi bi-check-circle"></i> Complete Transfer
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-header"><i class="bi bi-clock-history"></i> Recent Transfers</div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Transfer #</th>
                            <th>Date</th>
                            <th>Items</th>
                            <th>Total Qty</th>
                            <th>By</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($transfers as $t): ?>
                        <tr>
                            <td><span class="fw-bold text-primary"><?= $t['transfer_number'] ?></span></td>
                            <td><?= date('M d, Y H:i', strtotime($t['transfer_date'])) ?></td>
                            <td><?= $t['item_count'] ?> products</td>
                            <td><span class="badge bg-success"><?= $t['total_quantity'] ?> units</span></td>
                            <td><?= htmlspecialchars($t['username']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>

<script>
let selectedItems = [];

// Handle checkbox changes
document.querySelectorAll('.stock-selector').forEach(checkbox => {
    checkbox.addEventListener('change', function() {
        const row = this.closest('tr');
        const qtyInput = row.querySelector('.transfer-qty');
        const stockId = this.dataset.id;

        if (this.checked) {
            qtyInput.disabled = false;
            qtyInput.value = 1;
            selectedItems.push({
                id: stockId,
                max: parseInt(this.dataset.max),
                qty: 1
            });
        } else {
            qtyInput.disabled = true;
            qtyInput.value = 0;
            selectedItems = selectedItems.filter(item => item.id !== stockId);
        }
        updateTransferSummary();
    });
});

// Handle manual quantity inputs
document.querySelectorAll('.transfer-qty').forEach(input => {
    input.addEventListener('input', function() {
        const row = this.closest('tr');
        const checkbox = row.querySelector('.stock-selector');
        const stockId = checkbox.dataset.id;
        const max = parseInt(checkbox.dataset.max);
        let value = parseInt(this.value) || 0;

        // Validation for min/max
        if (value > max) value = max;
        if (value < 0) value = 0;
        this.value = value;

        const item = selectedItems.find(i => i.id === stockId);
        if (item) item.qty = value;

        updateTransferSummary();
    });
});

function updateTransferSummary() {
    const validItems = selectedItems.filter(item => item.qty > 0);
    const totalQty = validItems.reduce((sum, item) => sum + item.qty, 0);

    // Update UI labels
    document.getElementById('selectedCount').textContent = validItems.length;
    document.getElementById('totalQty').textContent = totalQty;
    document.getElementById('transferBtn').disabled = (validItems.length === 0);

    // Populate hidden inputs for form submission
    const container = document.getElementById('selectedItemsContainer');
    container.innerHTML = '';
    validItems.forEach((item, index) => {
        container.innerHTML += `
            <input type="hidden" name="transfer_items[${index}][warehouse_stock_id]" value="${item.id}">
            <input type="hidden" name="transfer_items[${index}][quantity]" value="${item.qty}">
        `;
    });
}

function validateTransfer() {
    const validItems = selectedItems.filter(item => item.qty > 0);
    if (validItems.length === 0) {
        alert('Please select at least one item with a quantity.');
        return false;
    }
    const total = validItems.reduce((sum, item) => sum + item.qty, 0);
    return confirm(`Are you sure you want to transfer ${total} units to sales inventory?`);
}
</script>
