<?php
require_role('admin');

// --- PHP LOGIC: USER ACTIONS ---
if (is_post() && isset($_POST['user_action'])) {
    $username = trim($_POST['username'] ?? '');
    $role = $_POST['role'] === 'cashier' ? 'cashier' : 'admin';
    $status = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';
    $password = $_POST['password'] ?? '';

    if ($username === '' || ($password === '' && empty($_POST['user_id']))) {
        flash('error', 'Username and password are required.');
    } else {
        $id = isset($_POST['user_id']) ? (int)$_POST['user_id'] : 0;
        if ($id > 0) {
            // prevent admins from deactivating themselves
            $currentUser = current_user();
            $currentUserId = $currentUser ? (int)($currentUser['user_id'] ?? $currentUser['id'] ?? 0) : 0;
            if ($id === $currentUserId && $status !== 'active') {
                flash('error', 'Cannot deactivate your own account.');
                header('Location: index.php?page=users');
                exit;
            }

            if ($password !== '') {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("UPDATE users SET username=?, role=?, status=?, password=? WHERE user_id=?");
                $stmt->bind_param('ssssi', $username, $role, $status, $hash, $id);
            } else {
                $stmt = $conn->prepare("UPDATE users SET username=?, role=?, status=? WHERE user_id=?");
                $stmt->bind_param('sssi', $username, $role, $status, $id);
            }
            $stmt->execute();
            flash('success', 'User updated.');
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users (username, password, role, status) VALUES (?,?,?,?)");
            $stmt->bind_param('ssss', $username, $hash, $role, $status);
            $stmt->execute();
            flash('success', 'User added.');
        }
    }
    header('Location: index.php?page=users');
    exit;
}

// --- PHP LOGIC: TOGGLE USER STATUS ---
if (isset($_GET['toggle_user_status'])) {
    $id = (int)$_GET['toggle_user_status'];
    $currentUser = current_user();
    $currentUserId = $currentUser ? (int)($currentUser['user_id'] ?? $currentUser['id'] ?? 0) : 0;
    if ($id === $currentUserId) {
        flash('error', 'Cannot deactivate your own account.');
    } else {
        $stmt = $conn->prepare("UPDATE users SET status = IF(status='active','inactive','active') WHERE user_id=?");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        flash('success', 'User status updated.');
    }
    header('Location: index.php?page=users');
    exit;
}

// --- DATA FETCHING ---
$editItem = null;
if (isset($_GET['edit_user'])) {
    $id = (int)$_GET['edit_user'];
    $stmt = $conn->prepare('SELECT * FROM users WHERE user_id=?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $editItem = $stmt->get_result()->fetch_assoc();
}

$users = $conn->query('SELECT * FROM users ORDER BY user_id DESC')->fetch_all(MYSQLI_ASSOC);
// Updated to match your screenshot columns
$customers = $conn->query('SELECT * FROM customers ORDER BY customer_id DESC')->fetch_all(MYSQLI_ASSOC);
?>

<main>
    <div class="page-header">
        <h1 class="page-title">Management Dashboard</h1>
        <p class="page-subtitle">Configure system users and view customer records</p>
    </div>

    <div class="card mb-4">
        <div class="card-header">
            <i class="bi bi-person-plus"></i> <?php echo $editItem ? 'Edit User' : 'Add New User'; ?>
        </div>
        <div class="card-body">
            <form method="post" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: var(--spacing-lg); align-items: flex-end;">
                <input type="hidden" name="user_action" value="1">
                <input type="hidden" name="user_id" value="<?php echo $editItem['user_id'] ?? ''; ?>">

                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label">Username</label>
                    <input class="form-control" type="text" name="username" required value="<?php echo sanitize($editItem['username'] ?? ''); ?>" placeholder="Enter username">
                </div>

                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label">Role</label>
                    <select class="form-select" name="role">
                        <option value="admin" <?php echo (($editItem['role'] ?? '') === 'admin') ? 'selected' : ''; ?>>Administrator</option>
                        <option value="cashier" <?php echo (($editItem['role'] ?? '') === 'cashier') ? 'selected' : ''; ?>>Cashier</option>
                    </select>
                </div>

                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label">Status</label>
                    <select class="form-select" name="status">
                        <option value="active" <?php echo (($editItem['status'] ?? 'active') === 'active') ? 'selected' : ''; ?>>Active</option>
                        <option value="inactive" <?php echo (($editItem['status'] ?? 'active') === 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                    </select>
                </div>

                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label">Password <?php echo $editItem ? '<span style="font-weight: 400; color: var(--text-muted);">(blank to keep)</span>' : ''; ?></label>
                    <input class="form-control" type="password" name="password" <?php echo $editItem ? '' : 'required'; ?> placeholder="Enter password">
                </div>

                <div class="form-group" style="display: flex; gap: var(--spacing-md); align-items: flex-end; margin-bottom: 0;">
                    <button class="btn btn-primary" type="submit">
                        <i class="bi bi-<?php echo $editItem ? 'check-circle' : 'plus-circle'; ?>"></i>
                        <?php echo $editItem ? 'Update User' : 'Add User'; ?>
                    </button>
                    <?php if ($editItem): ?>
                        <a class="btn btn-secondary" href="index.php?page=users">Cancel</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <div class="card mb-5">
        <div class="card-header">
            <i class="bi bi-shield-lock"></i> Staff Accounts
        </div>
        <div class="card-body" style="padding: 0;">
            <div class="table-container">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Username</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Created</th>
                            <th class="text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $u): ?>
                            <tr>
                                <td><?php echo $u['user_id']; ?></td>
                                <td><strong><?php echo sanitize($u['username']); ?></strong></td>
                                <td>
                                    <span style="padding: 4px 10px; border-radius: var(--radius-sm); font-weight: 600; font-size: var(--font-size-xs); text-transform: uppercase; background: <?php echo $u['role'] === 'admin' ? 'var(--danger-light)' : 'var(--info-light)'; ?>; color: <?php echo $u['role'] === 'admin' ? '#991b1b' : '#1e40af'; ?>;">
                                        <?php echo $u['role']; ?>
                                    </span>
                                </td>
                                <td>
                                    <?php $isActive = (($u['status'] ?? 'active') === 'active'); ?>
                                    <span style="padding: 4px 10px; border-radius: var(--radius-sm); font-weight: 700; font-size: var(--font-size-xs); text-transform: uppercase; background: <?php echo $isActive ? 'var(--success-light)' : 'var(--warning-light)'; ?>; color: <?php echo $isActive ? '#065f46' : '#92400e'; ?>;">
                                        <?php echo $isActive ? 'active' : 'inactive'; ?>
                                    </span>
                                </td>
                                <td><?php echo date('M d, Y', strtotime($u['created_at'])); ?></td>
                                <td class="text-center">
                                    <a class="btn btn-sm btn-outline-secondary" href="index.php?page=users&edit_user=<?php echo $u['user_id']; ?>">
                                        <i class="bi bi-pencil"></i>Edit Info
                                    </a>
                                    <?php
                                    $currentUser = current_user();
                                    $currentUserId = $currentUser ? (int)($currentUser['user_id'] ?? $currentUser['id'] ?? 0) : 0;
                                    if ($u['user_id'] !== $currentUserId): ?>
                                        <a class="btn btn-sm <?php echo (($u['status'] ?? 'active') === 'active') ? 'btn-outline-warning' : 'btn-outline-success'; ?>" href="index.php?page=users&toggle_user_status=<?php echo $u['user_id']; ?>" onclick="return confirm('Change status for this user?');">
                                            <i class="bi bi-<?php echo (($u['status'] ?? 'active') === 'active') ? 'person-slash' : 'person-check'; ?>"></i>Deactivate
                                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <br>

    <div class="card">
        <div class="card-header">
            <i class="bi bi-people"></i> Customer Table
        </div>
        <div class="card-body" style="padding: 0;">
            <div class="table-container">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Customer ID</th>
                            <th>Customer Name</th>
                            <th>Contact Number</th>
                            <th>Created At</th>
                            <!-- <th class="text-end">Actions</th> -->
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($customers)): ?>
                            <tr>
                                <td colspan="5" class="text-center text-muted" style="padding: 3rem;">No customers found.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($customers as $c): ?>
                                <tr>
                                    <td><?php echo $c['customer_id']; ?></td>
                                    <td><strong><?php echo sanitize($c['customer_name']); ?></strong></td>
                                    <td><?php echo sanitize($c['contact_number'] ?? 'No Contact'); ?></td>
                                    <td><?php echo date('M d, Y H:i', strtotime($c['created_at'])); ?></td>
                                    <!-- <td class="text-end">
                                        <a class="btn btn-sm btn-outline-info" href="index.php?page=customers&view=<?php echo $c['customer_id']; ?>">
                                            <i class="bi bi-eye"></i> View -->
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
