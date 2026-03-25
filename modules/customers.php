<?php
// 1. CRUD OPERATIONS
if (is_post()) {
    $name = trim($_POST['customer_name'] ?? '');
    $contact = trim($_POST['contact_number'] ?? '');

    if ($name === '') {
        flash('error', 'Customer name is required.');
    } else {
        $id = isset($_POST['customer_id']) ? (int)$_POST['customer_id'] : 0;
        if ($id > 0) {
            $stmt = $conn->prepare("UPDATE customers SET customer_name=?, contact_number=? WHERE customer_id=?");
            $stmt->bind_param('ssi', $name, $contact, $id);
            $stmt->execute();
            flash('success', 'Customer updated.');
        } else {
            $stmt = $conn->prepare("INSERT INTO customers (customer_name, contact_number, status) VALUES (?, ?, 'active')");
            $stmt->bind_param('ss', $name, $contact);
            $stmt->execute();
            flash('success', 'Customer added.');
        }
    }
    header('Location: index.php?page=customers');
    exit;
}

// 2. TOGGLE STATUS (Archive/Restore)
if (isset($_GET['toggle_status'])) {
    $id = (int)$_GET['toggle_status'];
    $currentView = $_GET['view'] ?? 'active';

    // Switch between 'active' and 'inactive'
    $stmt = $conn->prepare("UPDATE customers SET status = IF(status='active','inactive','active') WHERE customer_id=?");
    $stmt->bind_param('i', $id);
    $stmt->execute();

    flash('success', 'Customer status updated.');
    // Redirect back to the view they were on
    header("Location: index.php?page=customers&view=$currentView");
    exit;
}

// 3. EDIT FETCHING
$editItem = null;
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $stmt = $conn->prepare('SELECT * FROM customers WHERE customer_id=?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $editItem = $stmt->get_result()->fetch_assoc();
}

// 4. VIEW FILTERING LOGIC (Copied from Product Module style)
$viewStatus = $_GET['view'] ?? 'active';
$queryStatus = ($viewStatus === 'active') ? 'active' : 'inactive';

$stmt = $conn->prepare("SELECT * FROM customers WHERE status = ? ORDER BY customer_id DESC");
$stmt->bind_param('s', $queryStatus);
$stmt->execute();
$customers = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<main>
    <div class="page-header">
        <h1 class="page-title">Customers</h1>
        <p class="page-subtitle">Manage customer information and history</p>
    </div>

    <div class="card mb-4">
        <div class="card-header">
            <i class="bi bi-<?php echo $editItem ? 'pencil-square' : 'plus-circle'; ?>"></i>
            <?php echo $editItem ? 'Edit Customer' : 'Add New Customer'; ?>
        </div>
        <div class="card-body">
            <form method="post" style="display: flex; gap: var(--spacing-md); align-items: flex-end; flex-wrap: wrap;">
                <input type="hidden" name="customer_id" value="<?php echo $editItem['customer_id'] ?? ''; ?>">

                <div class="form-group" style="flex: 2; min-width: 250px; margin-bottom: 0;">
                    <label class="form-label">Customer Name</label>
                    <input class="form-control" type="text" name="customer_name" required
                           value="<?php echo sanitize($editItem['customer_name'] ?? ''); ?>" placeholder="Enter full name">
                </div>

                <div class="form-group" style="flex: 1; min-width: 200px; margin-bottom: 0;">
                    <label class="form-label">Contact Number</label>
                    <input class="form-control" type="text" name="contact_number"
                           value="<?php echo sanitize($editItem['contact_number'] ?? ''); ?>" placeholder="Phone or Email">
                </div>

                <div style="display: flex; gap: var(--spacing-md);">
                    <button class="btn btn-primary" type="submit">
                        <i class="bi bi-check-circle"></i> <?php echo $editItem ? 'Update' : 'Save'; ?>
                    </button>
                    <?php if ($editItem): ?>
                        <a class="btn btn-secondary" href="index.php?page=customers">Cancel</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <div class="mb-3">
        <div class="btn-group">
            <a href="index.php?page=customers&view=active"
               class="btn <?php echo $viewStatus === 'active' ? 'btn-primary' : 'btn-outline-primary'; ?>">
                <i class="bi bi-person-check"></i> Active Customers
            </a>
            <a href="index.php?page=customers&view=archived"
               class="btn <?php echo $viewStatus === 'archived' ? 'btn-primary' : 'btn-outline-primary'; ?>">
                <i class="bi bi-archive"></i> Archived Customers
            </a>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <i class="bi bi-list-ul"></i> <?php echo ucfirst($viewStatus); ?> Customers
        </div>
        <div class="card-body" style="padding: 0;">
            <div class="table-container">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Contact</th>
                            <th>Status</th>
                            <th>Joined</th>
                            <th class="text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($customers)): ?>
                            <tr>
                                <td colspan="6" class="text-center text-muted" style="padding: 3rem;">
                                    <i class="bi bi-inbox d-block mb-2" style="font-size: 2rem; opacity: 0.5;"></i>
                                    No <?php echo $viewStatus; ?> customers found.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($customers as $c):
                                $isArchived = ($c['status'] === 'inactive');
                            ?>
                                <tr <?php echo $isArchived ? 'style="opacity: 0.75; background-color: #f8f9fa;"' : ''; ?>>
                                    <td><?php echo $c['customer_id']; ?></td>
                                    <td><strong><?php echo sanitize($c['customer_name']); ?></strong></td>
                                    <td><?php echo sanitize($c['contact_number'] ?: '—'); ?></td>
                                    <td>
                                        <span class="badge <?php echo !$isArchived ? 'bg-success' : 'bg-secondary'; ?>">
                                            <?php echo ucfirst($c['status'] === 'inactive' ? 'archived' : 'active'); ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('M d, Y', strtotime($c['created_at'])); ?></td>
                                    <td class="text-center">
                                        <a class="btn btn-sm btn-outline-secondary" href="index.php?page=customers&edit=<?php echo $c['customer_id']; ?>">
                                            <i class="bi bi-pencil"></i>Edit Info
                                        </a>

                                        <a class="btn btn-sm <?php echo $isArchived ? 'btn-success' : 'btn-outline-warning'; ?>"
                                           href="index.php?page=customers&toggle_status=<?php echo $c['customer_id']; ?>&view=<?php echo $viewStatus; ?>"
                                           onclick="return confirm('Change status for this customer?');">
                                            <i class="bi bi-<?php echo $isArchived ? 'arrow-counterclockwise' : 'archive'; ?>"></i>Archive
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
