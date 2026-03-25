<?php
require_role('admin');
$role = get_current_role();

// 1. FETCH ACTIVE SUPPLIERS ONLY
$suppliers = $conn->query("SELECT supplier_id, supplier_name FROM suppliers WHERE status = 'active' ORDER BY supplier_name")->fetch_all(MYSQLI_ASSOC);
$selectedSupplierId = isset($_GET['supplier_id']) ? (int)$_GET['supplier_id'] : 0;
// Fetch active categories for product creation
$categories = $conn->query("SELECT category_id, category_name FROM categories WHERE status = 'active' ORDER BY category_name")->fetch_all(MYSQLI_ASSOC);

// ============================================
// NEW: Handle Purchase Order Receiving
// ============================================
if (is_post() && isset($_POST['receive_po'])) {
    $poId = (int)$_POST['po_id'];
    $userId = current_user()['user_id'];

    $conn->begin_transaction();
    try {
        // 1. Create receiving record
        $receivingStmt = $conn->prepare("
            INSERT INTO po_receiving (purchase_order_id, received_by, remarks)
            VALUES (?, ?, ?)
        ");
        $receivingStmt->bind_param('iis', $poId, $userId, $_POST['remarks']);
        $receivingStmt->execute();
        $receivingId = $receivingStmt->insert_id;

        $totalBoxes = 0;

        // 2. Process each product's box details
        foreach ($_POST['boxes'] as $productId => $boxData) {
            for ($i = 0; $i < count($boxData['box_numbers']); $i++) {
                $boxNumber = $boxData['box_numbers'][$i];
                $qtyPerBox = (int)$boxData['qty_per_box'][$i];
                $numBoxes = (int)$boxData['num_boxes'][$i];
                $batchNumber = !empty($boxData['batch_numbers'][$i]) ? $boxData['batch_numbers'][$i] : null;
                $expiryDate = !empty($boxData['expiry_dates'][$i]) ? $boxData['expiry_dates'][$i] : null;

                // Validate box data
                if (empty($boxNumber) || $qtyPerBox <= 0 || $numBoxes <= 0) {
                    throw new Exception("Please fill all box details correctly");
                }

                // Insert box record
                $boxStmt = $conn->prepare("
                    INSERT INTO po_receiving_boxes
                    (receiving_id, product_id, box_number, quantity_per_box, number_of_boxes, batch_number, expiry_date)
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                ");
                $boxStmt->bind_param('iisiiis', $receivingId, $productId, $boxNumber, $qtyPerBox, $numBoxes, $batchNumber, $expiryDate);
                $boxStmt->execute();
                $boxId = $boxStmt->insert_id;

                $totalQuantity = $qtyPerBox * $numBoxes;

                // 3. Add to warehouse stock
                $warehouseStmt = $conn->prepare("
                    INSERT INTO warehouse_stock
                    (product_id, batch_number, quantity, expiry_date, po_receiving_id, po_receiving_box_id, status)
                    VALUES (?, ?, ?, ?, ?, ?, 'available')
                ");
                $warehouseStmt->bind_param('isiiii', $productId, $batchNumber, $totalQuantity, $expiryDate, $receivingId, $boxId);
                $warehouseStmt->execute();

                // 4. Record stock movement (Supplier → Warehouse)
                $movementStmt = $conn->prepare("
                    INSERT INTO stock_movements
                    (product_id, from_location, to_location, quantity, reference_type, reference_id, batch_number, performed_by, remarks)
                    VALUES (?, 'supplier', 'warehouse', ?, 'purchase_order_receiving', ?, ?, ?, 'Received from PO')
                ");
                $movementStmt->bind_param('iiiis', $productId, $totalQuantity, $receivingId, $batchNumber, $userId);
                $movementStmt->execute();

                $totalBoxes += $numBoxes;
            }
        }

        // 5. Update PO status to Received
        $updatePo = $conn->prepare("UPDATE purchase_orders SET status = 'Received' WHERE purchase_order_id = ?");
        $updatePo->bind_param('i', $poId);
        $updatePo->execute();

        $conn->commit();
        flash('success', "PO #$poId received successfully. $totalBoxes boxes added to warehouse.");

    } catch (Exception $e) {
        $conn->rollback();
        flash('error', 'Failed to receive PO: ' . $e->getMessage());
    }

    header('Location: index.php?page=purchase_order');
    exit;
}

// ============================================
// MODIFIED: Update Status & Inventory (Keep original but modify Received logic)
// ============================================
if (is_post() && isset($_POST['update_status'])) {
    $poId = (int)$_POST['po_id'];
    $newStatus = $_POST['status'];

    if (in_array($newStatus, ['Pending', 'Received', 'Cancelled'])) {
        $conn->begin_transaction();
        try {
            $conn->query("UPDATE purchase_orders SET status = '$newStatus' WHERE purchase_order_id = $poId");

            // Only if status is changed to Received via dropdown (backward compatibility)
            // But we'll still allow it for existing POs that don't use the new system
            if ($newStatus === 'Received') {
                // Check if this PO has already been received via the new system
                $checkReceiving = $conn->query("SELECT COUNT(*) as count FROM po_receiving WHERE purchase_order_id = $poId")->fetch_assoc();

                if ($checkReceiving['count'] == 0) {
                    // Old-style receiving - direct to inventory (deprecated)
                        $items = $conn->query("SELECT product_id, quantity FROM purchase_order_items WHERE purchase_order_id = $poId")->fetch_all(MYSQLI_ASSOC);
                        foreach ($items as $item) {
                            // For quick receives from the Pending list we will add to warehouse_stock (no box/batch info)
                            $productId = (int)$item['product_id'];
                            $qty = (int)$item['quantity'];

                            $wStmt = $conn->prepare("INSERT INTO warehouse_stock (product_id, batch_number, quantity, expiry_date, po_receiving_id, po_receiving_box_id, status) VALUES (?, NULL, ?, NULL, ?, NULL, 'available')");
                            // receivingId may not exist here; use PO id as reference if needed — but we'll create a minimal receiving record first
                            // NOTE: this code path will be updated in subsequent commits if you want box-level details
                            // (keeps behavior safe for quick receives)
                            // Create receiving record if not already created above
                            if (!isset($receivingId)) {
                                $userId = current_user()['user_id'];
                                $recvStmt = $conn->prepare("INSERT INTO po_receiving (purchase_order_id, received_by, remarks) VALUES (?, ?, ?)");
                                $quickRemarks = 'Received via Pending Deliveries list';
                                $recvStmt->bind_param('iis', $poId, $userId, $quickRemarks);
                                $recvStmt->execute();
                                $receivingId = $recvStmt->insert_id;
                            }

                            $wStmt->bind_param('iii', $productId, $qty, $receivingId);
                            $wStmt->execute();

                            // Record stock movement (Supplier -> Warehouse)
                            $mStmt = $conn->prepare("INSERT INTO stock_movements (product_id, from_location, to_location, quantity, reference_type, reference_id, performed_by, remarks) VALUES (?, 'supplier', 'warehouse', ?, 'purchase_order_receiving', ?, ?, 'Received via list')");
                            $mStmt->bind_param('iiii', $productId, $qty, $receivingId, $userId);
                            $mStmt->execute();

                            // Ensure product is active
                            $conn->query("UPDATE products SET status = 'active' WHERE product_id = $productId");
                    }
                }
            }
            $conn->commit();
            flash('success', "Order #$poId updated.");
        } catch (Exception $e) {
            $conn->rollback();
            flash('error', 'Update failed.');
        }
    }
    header('Location: index.php?page=purchase_order');
    exit;
}

// 3. LOGIC: Create New PO
if (is_post() && isset($_POST['create_po'])) {
    $estDelivery = $_POST['estimated_delivery_date'] ?: null;
    $products = $_POST['products'] ?? [];
    // If a new product was entered to be added to this supplier and ordered at the same time
    if (!empty($_POST['new_product_name']) && trim($_POST['new_product_name']) !== '' && !empty($_POST['new_product_price'])) {
        $conn->begin_transaction();
        try {
            $npName = trim($_POST['new_product_name']);
            $npPrice = (float)$_POST['new_product_price'];
            $npQty = isset($_POST['new_product_qty']) ? (int)$_POST['new_product_qty'] : 1;

            // Determine category: prefer posted category, otherwise pick first active category
            $catId = null;
            if (!empty($_POST['new_product_category']) && (int)$_POST['new_product_category'] > 0) {
                $catId = (int)$_POST['new_product_category'];
            } else {
                $firstCat = $conn->query("SELECT category_id FROM categories WHERE status='active' ORDER BY category_name LIMIT 1")->fetch_assoc();
                $catId = $firstCat ? (int)$firstCat['category_id'] : null;
            }

            if ($catId === null) {
                throw new Exception('No category available. Please create a category first.');
            }

            // Insert into products (initial stock left at 0; PO will add incoming stock)
            $pstmt = $conn->prepare("INSERT INTO products (product_name, price, stock, status, category_id) VALUES (?,?,0,'active',?)");
            $pstmt->bind_param('sdi', $npName, $npPrice, $catId);
            $pstmt->execute();
            $newProdId = $pstmt->insert_id;

            // Link product to supplier
            $sstmt = $conn->prepare("INSERT INTO supplier_products (supplier_id, product_id, is_active) VALUES (?,?,1)");
            $sstmt->bind_param('ii', $_POST['supplier_id'], $newProdId);
            $sstmt->execute();

            // Add created product into the products array so it will be included in the PO items processing
            $products[$newProdId] = ['selected' => 1, 'qty' => $npQty, 'unit_cost' => $npPrice];

            $conn->commit();
            flash('success', "Product '$npName' added to supplier and will be included in the order.");
        } catch (Exception $e) {
            $conn->rollback();
            flash('error', 'Failed to add new product: ' . $e->getMessage());
        }
    }
    $itemsToInsert = []; $total = 0;

    foreach ($products as $pid => $row) {
        if (isset($row['selected']) && (int)$row['qty'] > 0) {
            $sub = (int)$row['qty'] * (float)$row['unit_cost'];
            $itemsToInsert[] = ['id' => $pid, 'qty' => (int)$row['qty'], 'cost' => (float)$row['unit_cost'], 'sub' => $sub];
            $total += $sub;
        }
    }

    if (!$estDelivery) {
        flash('error', 'Delivery Date is required.');
    } elseif (!empty($itemsToInsert)) {
        $poNum = 'PO-' . date('Ymd-His');
        $stmt = $conn->prepare("INSERT INTO purchase_orders (po_number, supplier_id, order_date, status, estimated_delivery_date, total_amount) VALUES (?,?,'".date('Y-m-d')."','Pending',?,?)");
        $stmt->bind_param('sisd', $poNum, $_POST['supplier_id'], $estDelivery, $total);
        $stmt->execute();
        $newId = $stmt->insert_id;

        $itemStmt = $conn->prepare("INSERT INTO purchase_order_items (purchase_order_id, product_id, quantity, unit_cost, subtotal) VALUES (?,?,?,?,?)");
        foreach ($itemsToInsert as $it) {
            $itemStmt->bind_param('iiidd', $newId, $it['id'], $it['qty'], $it['cost'], $it['sub']);
            $itemStmt->execute();
        }
        flash('success', "Order $poNum created.");
        header("Location: index.php?page=purchase_order"); exit;
    }
}

// 4. FETCH PRODUCTS FROM SUPPLIER CATALOG
$supplierProducts = [];
if ($selectedSupplierId > 0) {
    $query = "SELECT p.product_id, p.product_name, p.stock, p.price
              FROM products p
              JOIN supplier_products sp ON p.product_id = sp.product_id
              WHERE p.status != 'archived'
              AND sp.supplier_id = $selectedSupplierId
              AND sp.is_active = 1
              ORDER BY p.product_name";
    $supplierProducts = $conn->query($query)->fetch_all(MYSQLI_ASSOC);
}

// ============================================
// NEW: Fetch POs ready for receiving
// ============================================
$pendingPOs = $conn->query("
    SELECT po.*, s.supplier_name,
           (SELECT COUNT(*) FROM purchase_order_items WHERE purchase_order_id = po.purchase_order_id) as item_count
    FROM purchase_orders po
    JOIN suppliers s ON s.supplier_id = po.supplier_id
    WHERE po.status = 'Pending'
    ORDER BY po.purchase_order_id DESC
")->fetch_all(MYSQLI_ASSOC);

// ============================================
// NEW: Handle AJAX request for PO items
// ============================================
if (isset($_GET['ajax']) && $_GET['ajax'] === 'get_po_items' && isset($_GET['po_id'])) {
    $poId = (int)$_GET['po_id'];
    $items = $conn->query("
        SELECT poi.*, p.product_name, p.product_id
        FROM purchase_order_items poi
        JOIN products p ON p.product_id = poi.product_id
        WHERE poi.purchase_order_id = $poId
    ")->fetch_all(MYSQLI_ASSOC);

    header('Content-Type: application/json');
    echo json_encode($items);
    exit;
}

// 5. GET ALL ORDERS
$allOrders = $conn->query("SELECT po.*, s.supplier_name,
    (SELECT GROUP_CONCAT(CONCAT(poi.quantity, 'x ', p.product_name) SEPARATOR '<br>')
     FROM purchase_order_items poi
     JOIN products p ON poi.product_id = p.product_id
     WHERE poi.purchase_order_id = po.purchase_order_id) as items
    FROM purchase_orders po
    JOIN suppliers s ON s.supplier_id = po.supplier_id
    ORDER BY po.purchase_order_id DESC")->fetch_all(MYSQLI_ASSOC);
?>

<main class="container-fluid py-4">
    <div class="page-header mb-4">
        <h1 class="page-title">Purchase Order Management</h1>
    </div>

    <!-- ============================================ -->
    <!-- NEW: Pending POs for Receiving Section      -->
    <!-- ============================================ -->
    <div class="card mb-4 shadow-sm border-warning">
        <div class="card-header bg-warning text-dark">
            <i class="bi bi-truck"></i> Deliveries 
        </div>
        <div class="card-body">
            <?php if (empty($pendingPOs)): ?>
                <p class="text-muted mb-0">No pending deliveries.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>PO #</th>
                                <th>Supplier</th>
                                <th>Order Date</th>
                                <th>Est. Delivery</th>
                                <th>Items</th>
                                <th>Total</th>
                                <th>Action</th>
                            </tr>
                            
                        </thead>
                        <tbody>
                            <?php foreach ($pendingPOs as $po): ?>
                            <tr>
                                <td><span class="fw-bold text-primary"><?= $po['po_number'] ?></span></td>
                                <td><?= htmlspecialchars($po['supplier_name']) ?></td>
                                <td><?= date('M d, Y', strtotime($po['order_date'])) ?></td>
                                <td><?= $po['estimated_delivery_date'] ? date('M d, Y', strtotime($po['estimated_delivery_date'])) : '--' ?></td>
                                <td><span class="badge bg-secondary"><?= $po['item_count'] ?> items</span></td>
                                <td>₱<?= number_format($po['total_amount'], 2) ?></td>
                                <td>
                                    <form method="post" class="d-inline me-2">
                                        <input type="hidden" name="update_status" value="1">
                                        <input type="hidden" name="po_id" value="<?= $po['purchase_order_id'] ?>">
                                        <select name="status" class="form-select form-select-sm"
                                            style="width:120px;display:inline-block;"
                                            onchange="handleStatusChange(this, <?= $po['purchase_order_id'] ?>)">
    
                                            <option value="Pending" selected>Pending</option>
                                            <option value="Received">Received</option>
                                            <option value="Cancelled">Cancelled</option>
                                        </select>
                                        
                                    </form>

                                </td>
                                
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Create New Purchase Order Section (Original) -->
    <div class="card mb-4 shadow-sm">
        <div class="card-header bg-primary text-white">Create New Purchase Order</div>
        <div class="card-body">
            <form method="get" class="mb-4">
                <input type="hidden" name="page" value="purchase_order">
                <label class="form-label fw-bold">Step 1: Select Supplier</label>
                <select class="form-select w-auto" name="supplier_id" onchange="this.form.submit()">
                    <option value="">-- Choose Supplier --</option>
                    <?php foreach ($suppliers as $s): ?>
                        <option value="<?= $s['supplier_id'] ?>" <?= $selectedSupplierId == $s['supplier_id'] ? 'selected' : '' ?>><?= $s['supplier_name'] ?></option>
                    <?php endforeach; ?>
                </select>

            </form>

            <?php if ($selectedSupplierId > 0): ?>
            <form method="post">
                <input type="hidden" name="create_po" value="1">
                <input type="hidden" name="supplier_id" value="<?= $selectedSupplierId ?>">

                <!-- Inline: Add new product to supplier and include in this order -->
                <div class="card mb-3 shadow-sm">
                    <div class="card-body">
                        <div class="row g-2 align-items-end">
                            <div class="col-md-4">
                                <label class="form-label fw-bold">Add New Product to Supplier</label>
                                <input type="text" name="new_product_name" class="form-control" placeholder="Product name" />
                            </div>
                            <div class="col-md-2">
                                <label class="form-label fw-bold">Unit Cost</label>
                                <input type="number" step="0.01" name="new_product_price" class="form-control" placeholder="0.00" />
                            </div>
                            <div class="col-md-2">
                                <label class="form-label fw-bold">Qty to Order</label>
                                <input type="number" name="new_product_qty" class="form-control" value="1" min="1" />
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-bold">Category</label>
                                <select name="new_product_category" class="form-select">
                                    <option value="">-- Select Category --</option>
                                    <?php foreach ($categories as $c): ?>
                                        <option value="<?= $c['category_id'] ?>"><?= htmlspecialchars($c['category_name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="small text-muted mt-1">If none selected, first active category will be used.</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <label class="form-label fw-bold">Est. Delivery Date *</label>
                        <input type="date" name="estimated_delivery_date" class="form-control" required min="<?= date('Y-m-d') ?>">
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-sm align-middle border">
                        <thead class="table-light">
                            <tr>
                                <th width="40"><input type="checkbox" onclick="toggleAll(this)"></th>
                                <th>Product</th>
                                <th class="text-center" width="120">Current Stock</th>
                                <th width="150">Qty to Order</th>
                                <th width="150">Unit Cost</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($supplierProducts as $p): ?>
                            <tr>
                                <td><input type="checkbox" name="products[<?= $p['product_id'] ?>][selected]" class="prod-check"></td>
                                <td><?= htmlspecialchars($p['product_name']) ?></td>
                                <td class="text-center">
                                    <span class="badge <?= $p['stock'] <= 5 ? 'bg-danger' : 'bg-secondary' ?>">
                                        <?= $p['stock'] ?>
                                    </span>
                                </td>
                                <td><input type="number" name="products[<?= $p['product_id'] ?>][qty]" class="form-control form-control-sm" value="0" min="0"></td>
                                <td><input type="number" step="0.01" name="products[<?= $p['product_id'] ?>][unit_cost]" class="form-control form-control-sm" value="<?= $p['price'] ?>"></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <button type="submit" class="btn btn-primary mt-3">Create Purchase Order</button>
            </form>
            <?php endif; ?>
        </div>

    </div>

    <!-- History & Records Section (Original with slight modification) -->
    <div class="d-flex justify-content-between align-items-end mb-3">
        <h4 class="mb-0 text-secondary">History & Records</h4>
        <div class="btn-group shadow-sm">
            <button onclick="quickFilter('all')" class="btn btn-sm btn-outline-secondary">All Records</button>
            <button onclick="quickFilter('Pending')" class="btn btn-sm btn-outline-warning">Pending</button>
            <button onclick="quickFilter('Received')" class="btn btn-sm btn-outline-success">Received</button>
            <button onclick="quickFilter('Cancelled')" class="btn btn-sm btn-outline-danger">Cancelled</button>
        </div>
    </div>

    <div class="card shadow-sm border-secondary">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h5 class="mb-0 fw-bold">Purchase Order Records</h5>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" id="ordersTable">
                <thead class="table-light">
                    <tr>
                        <th>Order Info</th>
                        <th>Items</th>
                        <th>Delivery Date</th>
                        <th width="220">
                            <select id="statusFilter" class="form-select form-select-sm fw-bold border-primary" onchange="filterTable()">
                                <option value="all">Status (All)</option>
                                <option value="Pending">Pending</option>
                                <option value="Received">Received</option>
                                <option value="Cancelled">Cancelled</option>
                            </select>
                        </th>
                        <th>Total Amount</th>

                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($allOrders as $po):
                        $bg = ($po['status'] == 'Pending') ? '#fef9c3' : (($po['status'] == 'Received') ? '#dcfce7' : '#fee2e2');

                        // Check if this PO has been received via new system
                        $receivingCheck = $conn->query("SELECT COUNT(*) as count FROM po_receiving WHERE purchase_order_id = {$po['purchase_order_id']}")->fetch_assoc();
                        $hasReceiving = $receivingCheck['count'] > 0;
                    ?>
                    <tr class="order-row" data-status="<?= $po['status'] ?>">
                        <td><span class="fw-bold text-primary"><?= $po['po_number'] ?></span><br><small class="text-muted"><?= $po['supplier_name'] ?></small></td>
                        <td><div style="max-height: 80px; overflow-y: auto;"><small><?= $po['items'] ?></small></div></td>
                        <td><?= $po['estimated_delivery_date'] ? date('M d, Y', strtotime($po['estimated_delivery_date'])) : '--' ?></td>
                        <td>
                            <form method="post" class="m-0">
                                <input type="hidden" name="update_status" value="1">
                                <input type="hidden" name="po_id" value="<?= $po['purchase_order_id'] ?>">
                                <select name="status" onchange="if(confirm('Change status to '+this.value+'?')) this.form.submit()" class="form-select form-select-sm fw-bold" style="background-color: <?= $bg ?>;">
                                    <option value="Pending" <?= $po['status']=='Pending'?'selected':'' ?>>Pending</option>
                                    <option value="Received" <?= $po['status']=='Received'?'selected':'' ?>>Received</option>
                                    <option value="Cancelled" <?= $po['status']=='Cancelled'?'selected':'' ?>>Cancelled</option>
                                </select>
                            </form>
                        </td>
                        <td><span class="fw-bold">₱<?= number_format($po['total_amount'], 2) ?></span></td>

                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

    </div>
</main>

<!-- ============================================ -->
<!-- NEW: Receive Modal for Box Entry             -->
<!-- ============================================ -->
<div class="modal fade" id="receiveModal" tabindex="-1" aria-labelledby="receiveModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header bg-warning">
                <h5 class="modal-title" id="receiveModalLabel">
                    <i class="bi bi-box-seam"></i> Receive Purchase Order Items
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="post" id="receiveForm">
                <div class="modal-body">
                    <input type="hidden" name="receive_po" value="1">
                    <input type="hidden" name="po_id" id="receive_po_id">

                    <div class="alert alert-info">
                        <i class="bi bi-info-circle"></i>
                        Enter box details for each product. You can add multiple boxes per product.
                    </div>

                    <div id="poItemsContainer">
                        <!-- Items will be loaded here via AJAX -->
                        <div class="text-center py-5">
                            <div class="spinner-border text-primary" role="status">
                                <span class="visually-hidden">Loading...</span>
                            </div>
                            <p class="mt-2">Loading PO items...</p>
                        </div>
                    </div>

                    <div class="mb-3 mt-3">
                        <label class="form-label fw-bold">Receiving Remarks</label>
                        <textarea class="form-control" name="remarks" rows="2" placeholder="Any notes about this delivery..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning" onclick="return validateReceiveForm()">
                        <i class="bi bi-check-circle"></i> Confirm Receiving
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
.box-entry {
    background-color: #f8f9fa;
    padding: 10px;
    border-radius: 6px;
    margin-bottom: 10px;
    border-left: 3px solid #ffc107;
}

.box-entry:hover {
    background-color: #f1f3f5;
}
</style>

<script>
function toggleAll(master) {
    document.querySelectorAll('.prod-check').forEach(checkbox => checkbox.checked = master.checked);
}

// Function triggered by the Dropdown
function filterTable() {
    const statusValue = document.getElementById('statusFilter').value.toLowerCase();
    const rows = document.querySelectorAll('.order-row');

    rows.forEach(row => {
        const rowStatus = row.getAttribute('data-status').toLowerCase();
        if (statusValue === 'all' || rowStatus === statusValue) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
}

// Helper function for quick filter buttons
function quickFilter(status) {
    const filterDropdown = document.getElementById('statusFilter');
    filterDropdown.value = status;
    filterTable();

    // Smooth scroll to the table
    document.getElementById('ordersTable').scrollIntoView({ behavior: 'smooth', block: 'center' });
}

// ============================================
// NEW: Functions for Receiving Modal
// ============================================
function showReceiveModal(poId) {
    document.getElementById('receive_po_id').value = poId;

    // Load PO items via AJAX
    fetch(`index.php?page=purchase_order&ajax=get_po_items&po_id=${poId}`)
        .then(response => {
            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            return response.json();
        })
        .then(items => {
            if (items.length === 0) {
                document.getElementById('poItemsContainer').innerHTML = `
                    <div class="alert alert-warning">
                        <i class="bi bi-exclamation-triangle"></i>
                        No items found for this Purchase Order.
                    </div>
                `;
            } else {
                let html = '<div class="table-responsive"><table class="table table-bordered"><thead class="table-light"><tr><th>Product</th><th>Ordered Qty</th><th>Box Details</th></tr></thead><tbody>';

                items.forEach(item => {
                    html += `
                        <tr>
                            <td>
                                <strong>${escapeHtml(item.product_name)}</strong>
                                <input type="hidden" name="boxes[${item.product_id}][product_id]" value="${item.product_id}">
                            </td>
                            <td class="align-middle">
                                <span class="badge bg-primary fs-6">${item.quantity}</span>
                            </td>
                            <td>
                                <div class="box-entry">
                                    <div class="row g-2 mb-2">
                                        <div class="col-md-3">
                                            <label class="form-label fw-bold">Box Number</label>
                                            <input type="text" class="form-control form-control-sm"
                                                   name="boxes[${item.product_id}][box_numbers][]"
                                                   placeholder="e.g., BX-001" required>
                                        </div>
                                        <div class="col-md-2">
                                            <label class="form-label fw-bold">Qty/Box</label>
                                            <input type="number" class="form-control form-control-sm"
                                                   name="boxes[${item.product_id}][qty_per_box][]"
                                                   placeholder="Qty" min="1" required>
                                        </div>
                                        <div class="col-md-2">
                                            <label class="form-label fw-bold"># of Boxes</label>
                                            <input type="number" class="form-control form-control-sm"
                                                   name="boxes[${item.product_id}][num_boxes][]"
                                                   placeholder="Boxes" min="1" required>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label fw-bold">Batch #</label>
                                            <input type="text" class="form-control form-control-sm"
                                                   name="boxes[${item.product_id}][batch_numbers][]"
                                                   placeholder="Batch/Lot">
                                        </div>
                                        <div class="col-md-2">
                                            <label class="form-label fw-bold">Expiry Date</label>
                                            <input type="date" class="form-control form-control-sm"
                                                   name="boxes[${item.product_id}][expiry_dates][]"
                                                   min="<?= date('Y-m-d') ?>">
                                        </div>
                                    </div>
                                </div>
                                <button type="button" class="btn btn-sm btn-outline-primary mt-2" onclick="addBoxRow(this, ${item.product_id})">
                                    <i class="bi bi-plus-circle"></i> Add Another Box for this Product
                                </button>
                            </td>
                        </tr>
                    `;
                });

                html += '</tbody></table></div>';
                document.getElementById('poItemsContainer').innerHTML = html;
            }

            // Show modal
            new bootstrap.Modal(document.getElementById('receiveModal')).show();
        })
        .catch(error => {
            console.error('Error loading PO items:', error);
            document.getElementById('poItemsContainer').innerHTML = `
                <div class="alert alert-danger">
                    <i class="bi bi-exclamation-triangle"></i>
                    Error loading PO items. Please try again.
                </div>
            `;
            new bootstrap.Modal(document.getElementById('receiveModal')).show();
        });
}

function addBoxRow(button, productId) {
    const container = button.closest('td');
    const newEntry = document.createElement('div');
    newEntry.className = 'box-entry mt-2';
    newEntry.innerHTML = `
        <div class="row g-2">
            <div class="col-md-3">
                <input type="text" class="form-control form-control-sm"
                       name="boxes[${productId}][box_numbers][]"
                       placeholder="e.g., BX-001" required>
            </div>
            <div class="col-md-2">
                <input type="number" class="form-control form-control-sm"
                       name="boxes[${productId}][qty_per_box][]"
                       placeholder="Qty" min="1" required>
            </div>
            <div class="col-md-2">
                <input type="number" class="form-control form-control-sm"
                       name="boxes[${productId}][num_boxes][]"
                       placeholder="Boxes" min="1" required>
            </div>
            <div class="col-md-3">
                <input type="text" class="form-control form-control-sm"
                       name="boxes[${productId}][batch_numbers][]"
                       placeholder="Batch/Lot">
            </div>
            <div class="col-md-2">
                <input type="date" class="form-control form-control-sm"
                       name="boxes[${productId}][expiry_dates][]"
                       min="<?= date('Y-m-d') ?>">
            </div>
        </div>
    `;

    // Insert before the button's parent container
    container.insertBefore(newEntry, button.closest('div').querySelector('.box-entry:last-child').nextSibling);
}

function validateReceiveForm() {
    // Check if at least one box entry has data
    const boxNumbers = document.querySelectorAll('input[name*="[box_numbers][]"]');
    let hasData = false;

    boxNumbers.forEach(input => {
        if (input.value.trim() !== '') {
            hasData = true;
        }
    });

    if (!hasData) {
        alert('Please enter at least one box details');
        return false;
    }

    return confirm('Are you sure you want to receive these items? This will add them to warehouse stock.');
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}
</script>
