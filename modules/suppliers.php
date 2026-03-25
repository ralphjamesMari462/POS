<?php

// 1. Handle Quick Product Addition & Assignment
if (is_post() && isset($_POST['quick_add_product'])) {
    $targetSupplierId = (int)($_POST['target_supplier_id'] ?? 0);
    $pName = trim($_POST['new_product_name'] ?? '');
    $catId = (int)($_POST['category_id'] ?? 0);
    $price = (float)($_POST['price'] ?? 0);

    if ($targetSupplierId > 0 && $pName !== '' && $catId > 0) {
        // We set status to 'pending' so it stays hidden from main inventory
        $stmt = $conn->prepare("INSERT INTO products (product_name, category_id, price, status) VALUES (?, ?, ?, 'pending')");
        $stmt->bind_param('sid', $pName, $catId, $price);

        if ($stmt->execute()) {
            $newProductId = $stmt->insert_id;
            $stmt->close();

            // Still map it to the supplier so they "own" the offering
            $map = $conn->prepare("INSERT INTO supplier_products (supplier_id, product_id, is_active) VALUES (?, ?, 1)");
            $map->bind_param('ii', $targetSupplierId, $newProductId);
            $map->execute();
            $map->close();

            flash('success', "Product '$pName' added to supplier offerings as Pending.");
        } else {
            flash('error', 'Failed to create product.');
        }
    }
    header('Location: index.php?page=suppliers');
    exit;
}

// 2. Handle existing supplier-product mapping save
if (is_post() && isset($_POST['supplier_products_action'])) {
    $supplierId = (int)($_POST['supplier_id'] ?? 0);
    $selectedProducts = isset($_POST['product_ids']) ? array_map('intval', (array)$_POST['product_ids']) : [];

    if ($supplierId > 0) {
        $stmt = $conn->prepare("DELETE FROM supplier_products WHERE supplier_id=?");
        $stmt->bind_param('i', $supplierId);
        $stmt->execute();
        $stmt->close();

        if (!empty($selectedProducts)) {
            $insert = $conn->prepare("INSERT INTO supplier_products (supplier_id, product_id, is_active) VALUES (?,?,1)");
            foreach ($selectedProducts as $pid) {
                $insert->bind_param('ii', $supplierId, $pid);
                $insert->execute();
            }
            $insert->close();
        }
        flash('success', 'Supplier product catalog updated.');
    }

    header('Location: index.php?page=suppliers');
    exit;
}

// 3. CRUD suppliers (Add/Update Information)
if (is_post() && !isset($_POST['quick_add_product']) && !isset($_POST['supplier_products_action'])) {
    $name = trim($_POST['supplier_name'] ?? '');
    $contact = trim($_POST['contact_info'] ?? '');

    // UPDATE: Check both name and contact
    if ($name === '' || $contact === '') {
        flash('error', 'Both Supplier Name and Contact Information are required.');
    } else {
        $id = isset($_POST['supplier_id']) ? (int)$_POST['supplier_id'] : 0;
        // ... rest of your existing prepare/execute logic ...
        if ($id > 0) {
            $stmt = $conn->prepare('UPDATE suppliers SET supplier_name=?, contact_info=? WHERE supplier_id=?');
            $stmt->bind_param('ssi', $name, $contact, $id);
            $stmt->execute();
            flash('success', 'Supplier information updated.');
        } else {
            $stmt = $conn->prepare('INSERT INTO suppliers (supplier_name, contact_info, status) VALUES (?,?, "active")');
            $stmt->bind_param('ss', $name, $contact);
            $stmt->execute();
            flash('success', 'Supplier added.');
        }
    }
    header('Location: index.php?page=suppliers');
    exit;
}

// 4. Toggle Supplier Status
if (isset($_GET['toggle_status'])) {
    $id = (int)$_GET['toggle_status'];
    $current = $_GET['current'] ?? 'active';
    $currentView = $_GET['view'] ?? 'active';
    $newStatus = ($current === 'active') ? 'inactive' : 'active';

    $stmt = $conn->prepare("UPDATE suppliers SET status = ? WHERE supplier_id = ?");
    $stmt->bind_param('si', $newStatus, $id);

    if ($stmt->execute()) {
        flash('success', "Supplier marked as " . ucfirst($newStatus));
    }
    header("Location: index.php?page=suppliers&view=$currentView");
    exit;
}

// --- Data Loading ---

$viewStatus = $_GET['view'] ?? 'active';
$editInfoId = (int)($_GET['edit_info'] ?? 0);
$editCatalogId = (int)($_GET['edit_catalog'] ?? 0);

$editItem = null;
$catalogItem = null;

if ($editInfoId > 0) {
    $stmt = $conn->prepare('SELECT * FROM suppliers WHERE supplier_id=?');
    $stmt->bind_param('i', $editInfoId);
    $stmt->execute();
    $editItem = $stmt->get_result()->fetch_assoc();
}

if ($editCatalogId > 0) {
    $stmt = $conn->prepare('SELECT * FROM suppliers WHERE supplier_id=?');
    $stmt->bind_param('i', $editCatalogId);
    $stmt->execute();
    $catalogItem = $stmt->get_result()->fetch_assoc();
}

$queryStatus = ($viewStatus === 'active') ? 'active' : 'inactive';

$stmt = $conn->prepare("
    SELECT s.*,
    (SELECT COUNT(*) FROM supplier_products sp WHERE sp.supplier_id = s.supplier_id AND sp.is_active = 1) AS product_count
    FROM suppliers s
    WHERE s.status = ?
    ORDER BY s.supplier_id DESC
");
$stmt->bind_param('s', $queryStatus);
$stmt->execute();
$suppliers = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$activeSuppliers = $conn->query("SELECT * FROM suppliers WHERE status = 'active'")->fetch_all(MYSQLI_ASSOC);
$categories = $conn->query("SELECT category_id, category_name FROM categories WHERE status = 'active' ORDER BY category_name")->fetch_all(MYSQLI_ASSOC);

$currentMappings = [];
$allProducts = [];
if ($catalogItem) {
    $sid = (int)$catalogItem['supplier_id'];
    $allProducts = $conn->query("
        SELECT p.product_id, p.product_name
        FROM products p
        LEFT JOIN supplier_products sp ON p.product_id = sp.product_id
        WHERE p.status = 'active'
        AND (sp.supplier_id IS NULL OR sp.supplier_id = $sid)
        ORDER BY p.product_name
    ")->fetch_all(MYSQLI_ASSOC);

    $stmt = $conn->prepare("SELECT product_id FROM supplier_products WHERE supplier_id=? AND is_active=1");
    $stmt->bind_param('i', $sid);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    foreach ($res as $row) { $currentMappings[] = (int)$row['product_id']; }
}
?>

<main>
    <div class="page-header">
        <h1 class="page-title">Suppliers</h1>
        <p class="page-subtitle">Manage partners and inventory links</p>
    </div>

    <div class="card mb-4 <?php echo $editItem ? 'border-warning' : ''; ?>">
        <div class="card-header <?php echo $editItem ? 'bg-warning text-dark' : ''; ?>">
            <i class="bi bi-<?php echo $editItem ? 'pencil-square' : 'person-plus'; ?>"></i>
            <?php echo $editItem ? 'Edit Supplier Details' : 'Add New Supplier'; ?>
        </div>
        <div class="card-body">
            <form method="post" id="supplierForm" style="display: flex; gap: var(--spacing-md); align-items: flex-end; flex-wrap: wrap;">
                <input type="hidden" name="supplier_id" value="<?php echo $editItem['supplier_id'] ?? ''; ?>">
                <div class="form-group" style="flex: 1; min-width: 250px; margin-bottom: 0;">
                    <label class="form-label">Supplier Name</label>
                    <input class="form-control" type="text" name="supplier_name" id="confirm_name" required value="<?php echo sanitize($editItem['supplier_name'] ?? ''); ?>">
                </div>
                <div class="form-group" style="flex: 1; min-width: 250px; margin-bottom: 0;">
    <label class="form-label">Contact Information <span class="text-danger">*</span></label>
    <input
        class="form-control"
        type="text"
        name="contact_info"
        required
        value="<?php echo sanitize($editItem['contact_info'] ?? ''); ?>"
    >
</div>

                <button class="btn <?php echo $editItem ? 'btn-warning' : 'btn-primary'; ?>"
        type="submit"
        onclick="return confirm('Are you sure you want to save these changes?');">
    <?php echo $editItem ? 'Update Info' : 'Save Supplier'; ?>
</button>
                <?php if ($editItem): ?>
                    <a class="btn btn-secondary" href="index.php?page=suppliers&view=<?php echo $viewStatus; ?>">Cancel</a>
                <?php endif; ?>
            </form>
        </div>
    </div>

    


    <?php if ($catalogItem): ?>
    <div class="card mb-4 border-info shadow">
        <div class="card-header bg-info text-white">
            <i class="bi bi-box-seam"></i> Manage Catalog for: <strong><?php echo sanitize($catalogItem['supplier_name']); ?></strong>
        </div>
        <div class="card-body">
            <form method="post">
                <input type="hidden" name="supplier_products_action" value="1">
                <input type="hidden" name="supplier_id" value="<?php echo $catalogItem['supplier_id']; ?>">
                <div class="table-container" style="max-height: 250px; overflow-y: auto; border: 1px solid #dee2e6;">
                    <table class="table table-sm table-striped mb-0">
                        <thead class="table-light" style="position: sticky; top: 0; z-index: 1;">
                            <tr><th width="50"></th><th>Available Products</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($allProducts as $p): ?>
                            <tr>
                                <td class="text-center">
                                    <input type="checkbox" name="product_ids[]" value="<?php echo $p['product_id']; ?>"
                                           <?php echo in_array((int)$p['product_id'], $currentMappings, true) ? 'checked' : ''; ?>>
                                </td>
                                <td><?php echo sanitize($p['product_name']); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div class="mt-3">
                    <br>
                    <button class="btn btn-info" type="submit">Save Catalog</button>
                    <a class="btn btn-secondary" href="index.php?page=suppliers&view=<?php echo $viewStatus; ?>">Close</a>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <div class="mb-3">
        <div class="btn-group">
            <a href="index.php?page=suppliers&view=active" class="btn <?php echo $viewStatus === 'active' ? 'btn-primary' : 'btn-outline-primary'; ?>">
                Active Suppliers
            </a>
            <a href="index.php?page=suppliers&view=archived" class="btn <?php echo $viewStatus === 'archived' ? 'btn-primary' : 'btn-outline-primary'; ?>">
                Deactivated
            </a>
        </div>
    </div>

    <div class="card">
        <div class="card-body p-0">
            <div class="table-container">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Supplier</th>
                            <th>Contact</th>
                            <th>Products</th>
                            <th>Status</th>
                            <th class="text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($suppliers)): ?>
                            <tr><td colspan="6" class="text-center py-4">No <?php echo $viewStatus; ?> suppliers found.</td></tr>
                        <?php else: ?>
                            <?php foreach ($suppliers as $s):
                                $isActive = ($s['status'] === 'active');
                            ?>
                            <tr class="<?php echo !$isActive ? 'table-light text-muted' : ''; ?>">
                                <td><?php echo $s['supplier_id']; ?></td>
                                <td><strong><?php echo sanitize($s['supplier_name']); ?></strong></td>
                                <td><?php echo sanitize($s['contact_info'] ?: '—'); ?></td>
                                <td><span class="badge bg-secondary"><?php echo $s['product_count']; ?></span></td>
                                <td>
                                    <span class="badge <?php echo $isActive ? 'bg-success' : 'bg-danger'; ?>">
                                        <?php echo ucfirst($s['status']); ?>
                                    </span>
                                </td>
                                <td class="text-center">
                                    <div class="btn-group">
                                        <a class="btn btn-sm btn-outline-warning"
                                           href="index.php?page=suppliers&edit_info=<?php echo $s['supplier_id']; ?>&view=<?php echo $viewStatus; ?>"
                                           title="Edit Information">
                                             <i class="bi bi-pencil"></i>Edit Info
                                        </a>
                                        <a class="btn btn-sm btn-outline-info"
                                           href="index.php?page=suppliers&edit_catalog=<?php echo $s['supplier_id']; ?>&view=<?php echo $viewStatus; ?>"
                                           title="Manage Products">
                                             <i class="bi bi-box"></i>Edit Catalog
                                        </a>
                                        <a class="btn btn-sm <?php echo $isActive ? 'btn-outline-danger' : 'btn-outline-success'; ?>"
                                           href="index.php?page=suppliers&toggle_status=<?php echo $s['supplier_id']; ?>&current=<?php echo $s['status']; ?>&view=<?php echo $viewStatus; ?>"
                                           onclick="return confirm('Change status?');">
                                             <i class="bi bi-<?php echo $isActive ? 'archive' : 'arrow-counterclockwise'; ?>"></i> activate
                                        </a>
                                    </div>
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

<div class="modal fade" id="confirmModal" tabindex="-1" aria-labelledby="confirmModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content shadow-lg border-0">

    </div>
  </div>
</div>
