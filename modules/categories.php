<?php
// CRUD for categories
// 1. Handle POST requests (Add/Update)
if (is_post()) {
    $name = trim($_POST['category_name'] ?? '');
    $id = isset($_POST['category_id']) ? (int)$_POST['category_id'] : 0;

    if ($name === '') {
        flash('error', 'Category name is required.');
    } else {
        // --- VALIDATION: Check for duplicates ---
        // We look for the same name, but exclude the current ID if we are editing
        $checkStmt = $conn->prepare("SELECT category_id FROM categories WHERE category_name = ? AND category_id != ?");
        $checkStmt->bind_param('si', $name, $id);
        $checkStmt->execute();
        $result = $checkStmt->get_result();

        if ($result->num_rows > 0) {
            flash('error', "The category '$name' already exists.");
        } else {
            // No duplicates found, proceed with Save/Update
            if ($id > 0) {
                $stmt = $conn->prepare('UPDATE categories SET category_name=? WHERE category_id=?');
                $stmt->bind_param('si', $name, $id);
                $stmt->execute();
                flash('success', 'Category updated.');
            } else {
                $stmt = $conn->prepare("INSERT INTO categories (category_name, status) VALUES (?, 'active')");
                $stmt->bind_param('s', $name);
                $stmt->execute();
                flash('success', 'Category added.');
            }
            // Only redirect on success so the user can see the error if validation fails
            header('Location: index.php?page=categories');
            exit;
        }
    }
    // If we reached here, there was a validation error.
    // We don't exit so the user stays on the page and sees the flash message.
}

// 2. Handle Status Toggle (Archive/Restore)
if (isset($_GET['toggle_status'])) {
    $id = (int)$_GET['toggle_status'];
    // Toggle between active and archived
    $stmt = $conn->prepare("UPDATE categories SET status = IF(status='active','archived','active') WHERE category_id=?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    flash('success', 'Category status updated.');
    header('Location: index.php?page=categories');
    exit;
}

// 3. Handle Edit Fetching
$editItem = null;
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $stmt = $conn->prepare('SELECT * FROM categories WHERE category_id=?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $editItem = $stmt->get_result()->fetch_assoc();
}

// 4. Handle View Filtering (Matching your Products logic)
$viewStatus = $_GET['view'] ?? 'active';

$stmt = $conn->prepare("SELECT * FROM categories WHERE status = ? ORDER BY category_id DESC");
$stmt->bind_param('s', $viewStatus);
$stmt->execute();
$categories = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<main>
    <div class="page-header">
        <h1 class="page-title">Categories</h1>
        <p class="page-subtitle">Organize products into categories</p>
    </div>

    <div class="card mb-4">
        <div class="card-header">
            <i class="bi bi-<?php echo $editItem ? 'pencil' : 'plus-circle'; ?>"></i>
            <?php echo $editItem ? 'Edit Category' : 'Add New Category'; ?>
        </div>
        <div class="card-body">
            <form method="post" style="display: flex; gap: var(--spacing-md); align-items: flex-end; flex-wrap: wrap;">
                <?php if ($editItem): ?>
                    <input type="hidden" name="category_id" value="<?php echo $editItem['category_id']; ?>">
                <?php endif; ?>

                <div class="form-group" style="flex: 1; min-width: 250px; margin-bottom: 0;">
                    <label class="form-label">Category Name</label>
                    <input class="form-control" type="text" name="category_name" required
                           value="<?php echo sanitize($editItem['category_name'] ?? ''); ?>"
                           placeholder="Enter category name">
                </div>
                <div style="display: flex; gap: var(--spacing-md);">
                    <button class="btn btn-primary" type="submit">
                        <i class="bi bi-<?php echo $editItem ? 'check-circle' : 'plus-circle'; ?>"></i>
                        <?php echo $editItem ? 'Update' : 'Add Category'; ?>
                    </button>
                    <?php if ($editItem): ?>
                        <a class="btn btn-secondary" href="index.php?page=categories">Cancel</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <div class="mb-3">
        <div class="btn-group">
            <a href="index.php?page=categories&view=active" class="btn <?php echo $viewStatus === 'active' ? 'btn-primary' : 'btn-outline-primary'; ?>">Active Categories</a>
            <a href="index.php?page=categories&view=archived" class="btn <?php echo $viewStatus === 'archived' ? 'btn-primary' : 'btn-outline-primary'; ?>">Archived Categories</a>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <i class="bi bi-list-ul"></i> <?php echo ucfirst($viewStatus); ?> Categories
        </div>
        <div class="card-body" style="padding: 0;">
            <div class="table-container">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Status</th>
                            <th>Created</th>
                            <th class="text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($categories)): ?>
                            <tr>
                                <td colspan="4" class="text-center text-muted" style="padding: var(--spacing-2xl);">
                                    <i class="bi bi-inbox" style="font-size: var(--font-size-3xl); display: block; margin-bottom: var(--spacing-md); opacity: 0.5;"></i>
                                    No <?php echo $viewStatus; ?> categories found.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($categories as $cat): ?>
                                <tr>
                                    <td><strong><?php echo sanitize($cat['category_name']); ?></strong></td>
                                    <td>
                                        <?php $isActive = (($cat['status'] ?? 'active') === 'active'); ?>
                                        <span style="padding: 4px 10px; border-radius: var(--radius-sm); font-weight: 700; font-size: var(--font-size-xs); text-transform: uppercase; background: <?php echo $isActive ? 'var(--success-light)' : 'var(--warning-light)'; ?>; color: <?php echo $isActive ? '#065f46' : '#92400e'; ?>;">
                                            <?php echo $isActive ? 'active' : 'archived'; ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('M d, Y', strtotime($cat['created_at'])); ?></td>
                                    <td class="text-center">
                                        <a class="btn btn-sm btn-outline-secondary" href="index.php?page=categories&edit=<?php echo $cat['category_id']; ?>">
                                            <i class="bi bi-pencil"></i> Edit
                                        </a>
                                        <a class="btn btn-sm <?php echo $isActive ? 'btn-outline-warning' : 'btn-outline-success'; ?>"
                                           href="index.php?page=categories&toggle_status=<?php echo $cat['category_id']; ?>"
                                           onclick="return confirm('Change status for this category?');">
                                            <i class="bi bi-<?php echo $isActive ? 'archive' : 'arrow-counterclockwise'; ?>"></i>
                                            <?php echo $isActive ? 'Archive' : 'Restore'; ?>
                                        </a>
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
