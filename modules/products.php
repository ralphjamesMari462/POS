<?php
require_role('admin');
$role = get_current_role();

// 1. DATA PREPARATION
$categories_list = $conn->query("SELECT category_id, category_name FROM categories WHERE status = 'active' ORDER BY category_name")->fetch_all(MYSQLI_ASSOC);
$viewStatus = $_GET['view'] ?? 'active';

// 2. CRUD OPERATIONS
// --- HANDLE ARCHIVING/RESTORING (GET Logic) ---
if (isset($_GET['toggle_status'])) {
    $pId = (int)$_GET['toggle_status'];

    // Fetch current status to toggle it
    $stmt = $conn->prepare("SELECT status FROM products WHERE product_id = ?");
    $stmt->bind_param("i", $pId);
    $stmt->execute();
    $result = $stmt->get_result();
    $current = $result->fetch_assoc();

    if ($current) {
        $newStatus = ($current['status'] === 'active') ? 'archived' : 'active';

        $updateStmt = $conn->prepare("UPDATE products SET status = ? WHERE product_id = ?");
        $updateStmt->bind_param("si", $newStatus, $pId);

        if ($updateStmt->execute()) {
            // Flash message helper (assuming this exists in your framework)
            flash('success', "Product " . ($newStatus === 'archived' ? 'archived' : 'restored') . " successfully.");
        } else {
            flash('error', "Failed to update status.");
        }
    }

    // Ensure we redirect back to the correct view state
    header("Location: index.php?page=products&view=" . $viewStatus);
    exit(); // Always exit after a header redirect
}


// 3. FETCH DATA (This MUST come before array_column)
$viewStatus = $_GET['view'] ?? 'active';

if ($viewStatus === 'active') {
    $query = "SELECT p.*, c.category_name, c.status as cat_status FROM products p
              JOIN categories c ON c.category_id = p.category_id
              WHERE p.status = 'active' AND c.status = 'active'
              ORDER BY p.product_id DESC";
} else {
    $query = "SELECT p.*, c.category_name, c.status as cat_status FROM products p
              JOIN categories c ON c.category_id = p.category_id
              WHERE p.status = 'archived' OR c.status = 'archived'
              ORDER BY p.product_id DESC";
}

// Now we define $products
$products = $conn->query($query)->fetch_all(MYSQLI_ASSOC);

// 4. NOW it is safe to use array_column
$unique_cats = array_unique(array_column($products, 'category_name'));
sort($unique_cats);
?>

<main>
    <div class="page-header">
        <h1 class="page-title">Products</h1>
        <p class="page-subtitle">Manage your product catalog</p>
    </div>

    <div class="mb-3">
        <div class="btn-group">
            <a href="index.php?page=products&view=active" class="btn <?php echo $viewStatus === 'active' ? 'btn-primary' : 'btn-outline-primary'; ?>">Active Products</a>
            <a href="index.php?page=products&view=archived" class="btn <?php echo $viewStatus === 'archived' ? 'btn-primary' : 'btn-outline-primary'; ?>">Archived/Hidden Products</a>
        </div>
    </div>

    <div class="card">
        <div class="card-header bg-white">
            <i class="bi bi-list-ul"></i> <?php echo ucfirst($viewStatus); ?> Products
        </div>
        <div class="card-body" style="padding: 0;">
            <div class="table-container">
                <table class="table table-hover align-middle" id="productsTable">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th width="200">
                                <select id="catFilter" class="form-select form-select-sm fw-bold border-primary" onchange="filterProducts()">
                                    <option value="all">Category (All)</option>
                                    <?php foreach ($unique_cats as $cat): ?>
                                        <option value="<?php echo sanitize($cat); ?>"><?php echo sanitize($cat); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </th>
                            <th>Price</th>
                            <th>Stock</th>
                            <th>Status</th>
                            <th class="text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($products)): ?>
                            <tr>
                                <td colspan="6" class="text-center text-muted" style="padding: 3rem;">
                                    <i class="bi bi-inbox d-block mb-2" style="font-size: 2rem;"></i>
                                    No <?php echo $viewStatus; ?> products found.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($products as $p):
                                $catIsArchived = ($p['cat_status'] === 'archived');
                                $prodIsArchived = ($p['status'] === 'archived');
                            ?>
                                <tr class="product-row"
                                    data-category="<?php echo sanitize($p['category_name']); ?>"
                                    style="<?php echo ($catIsArchived || $prodIsArchived) ? 'opacity: 0.7; background-color: #fcfcfc;' : ''; ?>">
                                    <td>
                                        <strong><?php echo sanitize($p['product_name']); ?></strong>
                                        <?php if ($catIsArchived): ?>
                                            <br><small class="text-danger" style="font-size: 0.75rem;">
                                                <i class="bi bi-lock-fill"></i> Category Archived
                                            </small>
                                        <?php endif; ?>
                                    </td>
                                    <td><span class="badge bg-light text-dark border"><?php echo sanitize($p['category_name']); ?></span></td>
                                    <td>$<?php echo number_format($p['price'], 2); ?></td>
                                    <td>
                                        <span class="badge <?php echo ($p['stock'] < $p['low_stock_threshold']) ? 'bg-danger' : 'bg-success'; ?>">
                                            <?php echo $p['stock']; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge <?php echo $prodIsArchived ? 'bg-warning' : 'bg-info'; ?>">
                                            <?php echo $p['status']; ?>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <a class="btn btn-sm btn-outline-secondary" href="index.php?page=products&edit=<?php echo $p['product_id']; ?>">
                                            <i class="bi bi-pencil"></i> Edit Info
                                        </a>

                                        <?php if ($catIsArchived): ?>
                                            <button class="btn btn-sm btn-secondary" style="cursor: not-allowed;" onclick="alert('Restore the category first.');">
                                                <i class="bi bi-slash-circle"></i>
                                            </button>
                                        <?php else: ?>
                                            <a class="btn btn-sm <?php echo $prodIsArchived ? 'btn-success' : 'btn-outline-warning'; ?>"
                                               href="index.php?page=products&toggle_status=<?php echo $p['product_id']; ?>"
                                               onclick="return confirm('Change status?');">
                                                <i class="bi bi-<?php echo $prodIsArchived ? 'arrow-counterclockwise' : 'archive'; ?>"></i>
                                                <?php echo $prodIsArchived ? 'Restore' : 'Archive'; ?>
                                            </a>
                                        <?php endif; ?>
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

<script>
function filterProducts() {
    // Get the selected category value
    const catValue = document.getElementById('catFilter').value.toLowerCase();
    const rows = document.querySelectorAll('.product-row');

    rows.forEach(row => {
        // Read the category from the data-category attribute we added to the <tr>
        const rowCat = row.getAttribute('data-category').toLowerCase();

        // Show row if "All" is selected OR if the category matches exactly
        if (catValue === 'all' || rowCat === catValue) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
}
</script>
