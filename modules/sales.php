<?php
// Sales flow with session cart
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Handle AJAX request for sale details
if (isset($_GET['ajax']) && $_GET['ajax'] === 'sale_details' && isset($_GET['sale_id'])) {
    $saleId = (int)$_GET['sale_id'];

    // Get sale info
    $stmt = $conn->prepare('
        SELECT s.sale_id, s.total_amount, s.sale_date,
               c.customer_name, u.username
        FROM sales s
        LEFT JOIN customers c ON c.customer_id = s.customer_id
        JOIN users u ON u.user_id = s.user_id
        WHERE s.sale_id = ?
    ');
    $stmt->bind_param('i', $saleId);
    $stmt->execute();
    $saleInfo = $stmt->get_result()->fetch_assoc();

    // Get sale details with product_name
    $detailStmt = $conn->prepare('
        SELECT sd.quantity, sd.price, sd.product_name
        FROM sale_details sd
        WHERE sd.sale_id = ?
        ORDER BY sd.product_name
    ');
    $detailStmt->bind_param('i', $saleId);
    $detailStmt->execute();
    $details = $detailStmt->get_result()->fetch_all(MYSQLI_ASSOC);

    header('Content-Type: application/json');
    echo json_encode([
        'saleInfo' => $saleInfo,
        'details' => $details
    ]);
    exit;
}

// Data for selects
$products = $conn->query('SELECT product_id, product_name, price, stock FROM products ORDER BY product_name')->fetch_all(MYSQLI_ASSOC);
$customers = $conn->query('SELECT customer_id, customer_name FROM customers ORDER BY customer_name')->fetch_all(MYSQLI_ASSOC);

// Add to cart
if (is_post() && isset($_POST['add_to_cart'])) {
    $productId = (int)($_POST['product_id'] ?? 0);
    $qty = (int)($_POST['quantity'] ?? 0);
    
    if ($productId === 0 || $qty <= 0) {
        flash('error', 'Select a product and quantity.');
    } else {
        // Find product info
        foreach ($products as $p) {
            if ((int)$p['product_id'] === $productId) {
                if ($qty > $p['stock']) {
                    flash('error', 'Not enough stock for ' . $p['product_name']);
                    header('Location: index.php?page=sales');
                    exit;
                }
                
                // Check if product already in cart
                if (isset($_SESSION['cart'][$productId])) {
                    // Update quantity if already exists
                    $newQty = $_SESSION['cart'][$productId]['quantity'] + $qty;
                    if ($newQty > $p['stock']) {
                        flash('error', 'Total quantity exceeds stock for ' . $p['product_name']);
                        header('Location: index.php?page=sales');
                        exit;
                    }
                    $_SESSION['cart'][$productId]['quantity'] = $newQty;
                } else {
                    // Add new item
                    $_SESSION['cart'][$productId] = [
                        'product_id' => $productId,
                        'product_name' => $p['product_name'],
                        'price' => (float)$p['price'],
                        'quantity' => $qty,
                    ];
                }
                flash('success', 'Added to cart.');
                break;
            }
        }
    }
    header('Location: index.php?page=sales');
    exit;
}

// Remove
if (isset($_GET['remove'])) {
    $pid = (int)$_GET['remove'];
    unset($_SESSION['cart'][$pid]);
    flash('success', 'Item removed.');
    header('Location: index.php?page=sales');
    exit;
}

// Update quantity
if (is_post() && isset($_POST['update_cart'])) {
    $productId = (int)($_POST['product_id'] ?? 0);
    $qty = (int)($_POST['quantity'] ?? 0);
    
    if ($productId === 0) {
        flash('error', 'Invalid product.');
    } elseif ($qty <= 0) {
        // Remove if quantity is 0 or negative
        unset($_SESSION['cart'][$productId]);
        flash('success', 'Item removed.');
    } else {
        // Check stock
        foreach ($products as $p) {
            if ((int)$p['product_id'] === $productId) {
                if ($qty > $p['stock']) {
                    flash('error', 'Not enough stock for ' . $p['product_name']);
                    header('Location: index.php?page=sales');
                    exit;
                }
                $_SESSION['cart'][$productId]['quantity'] = $qty;
                flash('success', 'Cart updated.');
                break;
            }
        }
    }
    header('Location: index.php?page=sales');
    exit;
}

// Clear cart
if (isset($_GET['clear_cart'])) {
    $_SESSION['cart'] = [];
    flash('success', 'Cart cleared.');
    header('Location: index.php?page=sales');
    exit;
}

// Checkout
if (is_post() && isset($_POST['checkout'])) {
    if (empty($_SESSION['cart'])) {
        flash('error', 'Cart is empty.');
        header('Location: index.php?page=sales');
        exit;
    }

    $customerName = trim($_POST['customer_name'] ?? '');
    $customerId = null;

    // If customer name is provided but not in dropdown, create new customer
    if ($customerName !== '') {
        // Check if customer exists
        $checkStmt = $conn->prepare('SELECT customer_id FROM customers WHERE customer_name = ?');
        $checkStmt->bind_param('s', $customerName);
        $checkStmt->execute();
        $result = $checkStmt->get_result();

        if ($result->num_rows > 0) {
            // Customer exists, get ID
            $customerRow = $result->fetch_assoc();
            $customerId = $customerRow['customer_id'];
        } else {
            // Create new customer
            $insertStmt = $conn->prepare('INSERT INTO customers (customer_name) VALUES (?)');
            $insertStmt->bind_param('s', $customerName);
            if ($insertStmt->execute()) {
                $customerId = $insertStmt->insert_id;
                flash('info', 'New customer created: ' . $customerName);
            }
        }
    } else {
        // Use dropdown selection
        $customerId = $_POST['customer_id'] !== '' ? (int)$_POST['customer_id'] : null;
    }

    $currentUser = current_user();
    $userId = $currentUser ? (int)($currentUser['user_id'] ?? $currentUser['id'] ?? 0) : 0;

    // Re-validate stock
    foreach ($_SESSION['cart'] as $item) {
        $pid = (int)$item['product_id'];
        $qty = (int)$item['quantity'];
        $res = $conn->query("SELECT stock FROM products WHERE product_id={$pid}")->fetch_assoc();
        if (!$res || $res['stock'] < $qty) {
            flash('error', 'Insufficient stock for ' . $item['product_name']);
            header('Location: index.php?page=sales');
            exit;
        }
    }

    $total = 0;
    foreach ($_SESSION['cart'] as $item) {
        $total += $item['price'] * $item['quantity'];
    }

    // Create sale
    $stmt = $conn->prepare('INSERT INTO sales (user_id, customer_id, total_amount) VALUES (?,?,?)');
    $stmt->bind_param('iid', $userId, $customerId, $total);
    $stmt->execute();
    $saleId = $stmt->insert_id;

    // Details + stock update + inventory transaction out
    $detailStmt = $conn->prepare('INSERT INTO sale_details (sale_id, product_name, quantity, price, product_id) VALUES (?,?,?,?,?)');
    foreach ($_SESSION['cart'] as $item) {
        $pid = (int)$item['product_id'];
        $qty = (int)$item['quantity'];
        $price = (float)$item['price'];
        $productName = $item['product_name'];

        // Insert into sale_details with product_name
        $detailStmt->bind_param('isidd', $saleId, $productName, $qty, $price, $pid);
        $detailStmt->execute();

        // Update stock
        $conn->query("UPDATE products SET stock = stock - {$qty} WHERE product_id = {$pid}");

        // Record inventory transaction
        $conn->query("INSERT INTO inventory_transactions (product_id, quantity, transaction_type) VALUES ({$pid}, {$qty}, 'out')");
    }

    $_SESSION['cart'] = [];
    flash('success', 'Sale completed. Sale ID: ' . $saleId);
    header('Location: index.php?page=sales');
    exit;
}

$recentSales = $conn->query('
    SELECT s.sale_id, s.total_amount, s.sale_date,
           c.customer_name, u.username
    FROM sales s
    LEFT JOIN customers c ON c.customer_id = s.customer_id
    JOIN users u ON u.user_id = s.user_id
    ORDER BY s.sale_id DESC
    LIMIT 10
')->fetch_all(MYSQLI_ASSOC);
?>
<main>
    <div class="page-header">
        <h1 class="page-title">Sales</h1>
        <p class="page-subtitle">Process sales and manage transactions</p>
    </div>

    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(400px, 1fr)); gap: var(--spacing-lg); margin-bottom: var(--spacing-xl);">
        <!-- Product Selection Grid -->
        <div class="card" style="display: flex; flex-direction: column;">
            <div class="card-header" style="display: flex; justify-content: space-between; align-items: center;">
                <div>
                    <i class="bi bi-grid-3x3-gap"></i> Products
                </div>
                <div style="font-size: 0.9rem; color: var(--text-muted);">
                    <?php echo count($products); ?> products available
                </div>
            </div>
            <div class="card-body" style="flex: 1; overflow-y: auto; padding: var(--spacing-md);">
                <?php if (empty($products)): ?>
                    <div class="text-center text-muted" style="padding: var(--spacing-xl);">
                        <i class="bi bi-box-seam" style="font-size: var(--font-size-3xl); display: block; margin-bottom: var(--spacing-md); opacity: 0.5;"></i>
                        <p>No products available. Add products first.</p>
                    </div>
                <?php else: ?>
                    <!-- Quantity Input Form (Fixed at top) -->
                    <div class="card" style="margin-bottom: var(--spacing-md); background: var(--bg-secondary); border: 1px solid var(--border-color);">
                        <div class="card-body" style="padding: var(--spacing-md);">
                            <form method="post" id="addToCartForm">
                                <input type="hidden" name="add_to_cart" value="1">
                                <input type="hidden" name="product_id" id="selected_product_id" value="">
                                
                                <div style="display: flex; gap: var(--spacing-md); align-items: flex-end;">
                                    <div style="flex: 1;">
                                        <label class="form-label">Selected Product</label>
                                        <div id="selectedProductName" style="padding: var(--spacing-sm) var(--spacing-md); background: white; border: 1px solid var(--border-color); border-radius: var(--radius-sm); min-height: 38px; display: flex; align-items: center;">
                                            <span style="color: var(--text-muted);">Click a product below to select</span>
                                        </div>
                                    </div>
                                    <div style="width: 120px;">
                                        <label class="form-label">Quantity</label>
                                        <input class="form-control" type="number" name="quantity" id="product_quantity" min="1" value="1" required>
                                    </div>
                                    <div>
                                        <button class="btn btn-primary" type="submit" id="addToCartBtn" disabled>
                                            <i class="bi bi-cart-plus"></i> Add
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                    
                    <!-- Products Grid -->
                    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); gap: var(--spacing-md);">
                        <?php foreach ($products as $p): 
                            $inCart = isset($_SESSION['cart'][$p['product_id']]);
                            $cartQty = $inCart ? $_SESSION['cart'][$p['product_id']]['quantity'] : 0;
                            $maxQty = $p['stock'] - $cartQty;
                        ?>
                            <div class="product-card" 
                                 data-product-id="<?php echo $p['product_id']; ?>"
                                 data-product-name="<?php echo sanitize($p['product_name']); ?>"
                                 data-price="<?php echo $p['price']; ?>"
                                 data-stock="<?php echo $p['stock']; ?>"
                                 data-max-qty="<?php echo $maxQty; ?>"
                                 style="border: 1px solid var(--border-color); border-radius: var(--radius-md); padding: var(--spacing-md); cursor: pointer; transition: all 0.2s; background: white;"
                                 onclick="selectProduct(this)">
                                <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: var(--spacing-sm);">
                                    <div>
                                        <div style="font-weight: 600; font-size: 0.95rem; margin-bottom: 2px; color: var(--text-primary);">
                                            <?php echo sanitize($p['product_name']); ?>
                                        </div>
                                        <div style="font-size: 0.85rem; color: var(--text-muted);">
                                            Stock: <?php echo $p['stock']; ?>
                                        </div>
                                    </div>
                                    <?php if ($inCart): ?>
                                        <span class="badge" style="background: var(--success-light); color: var(--success-dark); font-size: 0.75rem; padding: 2px 6px;">
                                            <?php echo $cartQty; ?> in cart
                                        </span>
                                    <?php endif; ?>
                                </div>
                                
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-top: var(--spacing-sm);">
                                    <div style="font-weight: 700; color: var(--primary-600); font-size: 1.1rem;">
                                        $<?php echo number_format($p['price'], 2); ?>
                                    </div>
                                    <div>
                                        <?php if ($p['stock'] <= 0): ?>
                                            <span style="color: var(--danger); font-size: 0.8rem;">Out of stock</span>
                                        <?php elseif ($maxQty <= 0): ?>
                                            <span style="color: var(--warning-dark); font-size: 0.8rem;">Max in cart</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Shopping Cart -->
        <div class="card" style="display: flex; flex-direction: column;">
            <div class="card-header" style="display: flex; justify-content: space-between; align-items: center;">
                <div>
                    <i class="bi bi-cart-check"></i> Shopping Cart
                </div>
                <?php if (!empty($_SESSION['cart'])): ?>
                    <a href="index.php?page=sales&clear_cart=1" class="btn btn-sm btn-outline-danger" onclick="return confirm('Clear all items from cart?')">
                        <i class="bi bi-trash"></i> Clear
                    </a>
                <?php endif; ?>
            </div>
            <div class="card-body" style="flex: 1; overflow-y: auto; padding: 0;">
                <?php
                $cartTotal = 0;
                foreach ($_SESSION['cart'] as $item):
                    $line = $item['price'] * $item['quantity'];
                    $cartTotal += $line;
                endforeach;
                ?>

                <?php if (empty($_SESSION['cart'])): ?>
                    <div class="text-center text-muted" style="padding: var(--spacing-xl);">
                        <i class="bi bi-cart-x" style="font-size: var(--font-size-3xl); display: block; margin-bottom: var(--spacing-md); opacity: 0.5;"></i>
                        <p>Your cart is empty. Select products to add them.</p>
                    </div>
                <?php else: ?>
                    <!-- Cart Items Table -->
                    <div style="overflow-y: auto; max-height: 400px;">
                        <table class="table table-hover align-middle" style="margin: 0;">
                            <thead style="position: sticky; top: 0; background: var(--bg-primary); z-index: 1;">
                                <tr>
                                    <th>Item</th>
                                    <th>Price</th>
                                    <th>Qty</th>
                                    <th>Total</th>
                                    <th class="text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($_SESSION['cart'] as $item): 
                                    $line = $item['price'] * $item['quantity'];
                                    // Find max quantity based on stock
                                    $maxQty = 0;
                                    foreach ($products as $p) {
                                        if ((int)$p['product_id'] === $item['product_id']) {
                                            $maxQty = $p['stock'];
                                            break;
                                        }
                                    }
                                ?>
                                    <tr>
                                        <td>
                                            <div>
                                                <strong><?php echo sanitize($item['product_name']); ?></strong>
                                            </div>
                                        </td>
                                        <td>$<?php echo number_format($item['price'], 2); ?></td>
                                        <td style="width: 120px;">
                                            <form method="post" style="display: flex; gap: 5px;" onsubmit="return validateQuantity(this, <?php echo $maxQty; ?>)">
                                                <input type="hidden" name="update_cart" value="1">
                                                <input type="hidden" name="product_id" value="<?php echo $item['product_id']; ?>">
                                                <input class="form-control form-control-sm" 
                                                       type="number" 
                                                       name="quantity" 
                                                       value="<?php echo $item['quantity']; ?>" 
                                                       min="1" 
                                                       max="<?php echo $maxQty; ?>"
                                                       style="width: 70px;"
                                                       onchange="this.form.submit()">
                                            </form>
                                        </td>
                                        <td><strong>$<?php echo number_format($line, 2); ?></strong></td>
                                        <td class="text-end">
                                            <a class="btn btn-sm btn-outline-danger" href="index.php?page=sales&remove=<?php echo $item['product_id']; ?>" onclick="return confirm('Remove this item?')">
                                                <i class="bi bi-trash"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Cart Summary -->
                    <div style="padding: var(--spacing-lg); background: var(--bg-secondary); border-top: 1px solid var(--border-color);">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: var(--spacing-md);">
                            <span style="font-size: var(--font-size-lg); font-weight: 600;">Total Amount:</span>
                            <span style="font-size: var(--font-size-2xl); font-weight: 700; color: var(--primary-600);">$<?php echo number_format($cartTotal, 2); ?></span>
                        </div>
                        
                        <form method="post">
                            <input type="hidden" name="checkout" value="1">

                            <!-- Customer Input Section -->
                            <div class="form-group" style="margin-bottom: var(--spacing-md);">
                                <label class="form-label">Customer Name (Optional)</label>
                                <input class="form-control" type="text" name="customer_name" placeholder="Enter new customer name" value="">
                                <small class="text-muted">Enter new customer name or select from dropdown below</small>
                            </div>

                            <div class="form-group" style="margin-bottom: var(--spacing-md);">
                                <label class="form-label">Or Select Existing Customer</label>
                                <select class="form-select" name="customer_id">
                                    <option value="">Select existing customer (optional)</option>
                                    <?php foreach ($customers as $c): ?>
                                        <option value="<?php echo $c['customer_id']; ?>"><?php echo sanitize($c['customer_name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <small class="text-muted">Leave both empty for walk-in customer</small>
                            </div>

                            <button class="btn btn-success w-100" type="submit">
                                <i class="bi bi-check-circle"></i> Complete Checkout ($<?php echo number_format($cartTotal, 2); ?>)
                            </button>
                        </form>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Recent Sales -->
    <div class="card">
        <div class="card-header">
            <i class="bi bi-receipt"></i> Recent Sales
        </div>
        <div class="card-body" style="padding: 0;">
            <div class="table-container">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Total Amount</th>
                            <th>Customer</th>
                            <th>User</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recentSales)): ?>
                            <tr>
                                <td colspan="5" class="text-center text-muted" style="padding: var(--spacing-2xl);">
                                    <i class="bi bi-inbox" style="font-size: var(--font-size-3xl); display: block; margin-bottom: var(--spacing-md); opacity: 0.5;"></i>
                                    No sales recorded yet.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($recentSales as $s): ?>
                                <tr class="clickable-row" data-sale-id="<?php echo $s['sale_id']; ?>" style="cursor: pointer;">
                                    <td><?php echo $s['sale_id']; ?></td>
                                    <td><strong style="color: var(--success);">$<?php echo number_format($s['total_amount'], 2); ?></strong></td>
                                    <td><?php echo sanitize($s['customer_name'] ?? 'Walk-in'); ?></td>
                                    <td><?php echo sanitize($s['username']); ?></td>
                                    <td><?php echo date('M d, Y H:i', strtotime($s['sale_date'])); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>

<!-- Sale Details Modal -->
<div id="saleModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 9999; align-items: center; justify-content: center; padding: 20px;">
    <div style="background: white; border-radius: 12px; max-width: 800px; width: 100%; max-height: 90vh; overflow-y: auto; box-shadow: 0 10px 40px rgba(0,0,0,0.3);">
        <!-- Modal Header -->
        <div style="background: linear-gradient(135deg, #4e54c8, #8f94fb); color: white; padding: 20px; border-radius: 12px 12px 0 0; display: flex; justify-content: space-between; align-items: center;">
            <div>
                <h3 style="margin: 0; font-size: 1.5rem;">
                    <i class="bi bi-receipt"></i> Sale Details
                </h3>
            </div>
            <button onclick="closeModal()" style="background: none; border: none; color: white; font-size: 1.5rem; cursor: pointer; padding: 5px;">&times;</button>
        </div>

        <!-- Modal Body -->
        <div style="padding: 25px; max-height: calc(90vh - 150px); overflow-y: auto;">
            <!-- Loading State -->
            <div id="modalLoading" style="text-align: center; padding: 40px 0;">
                <div style="border: 4px solid #f3f3f3; border-top: 4px solid #4e54c8; border-radius: 50%; width: 40px; height: 40px; animation: spin 1s linear infinite; margin: 0 auto 20px;"></div>
                <h4 style="color: #666;">Loading sale details...</h4>
            </div>

            <!-- Content State -->
            <div id="modalContent" style="display: none;">
                <!-- Customer Info -->
                <div style="background: #f8f9fa; border-radius: 8px; padding: 20px; margin-bottom: 25px; border: 1px solid #e9ecef;">
                    <div>
                        <div style="font-size: 0.9rem; color: #666; margin-bottom: 4px;">Customer Name</div>
                        <div style="display: flex; align-items: center; font-size: 1rem;">
                            <i class="bi bi-person-fill" style="color: #4e54c8; margin-right: 8px;"></i>
                            <span id="modalCustomer" style="font-weight: 500; color: #333;">Loading...</span>
                        </div>
                    </div>
                </div>

                <!-- Products Table -->
                <div style="margin-top: 10px;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                        <h4 style="margin: 0; font-size: 1.2rem; color: #333;">
                            <i class="bi bi-cart-check" style="margin-right: 8px;"></i>
                            Purchased Products
                        </h4>
                        <span id="productCount" style="background: #4e54c8; color: white; padding: 6px 12px; border-radius: 20px; font-size: 0.85rem;">0 items</span>
                    </div>

                    <div style="border: 1px solid #e0e0e0; border-radius: 8px; overflow: hidden;">
                        <table style="width: 100%; border-collapse: collapse;">
                            <thead style="background: #f5f5f5;">
                                <tr>
                                    <th style="padding: 16px; text-align: left; border-bottom: 1px solid #e0e0e0; font-weight: 600; color: #333;">Product Name</th>
                                    <th style="padding: 16px; text-align: center; border-bottom: 1px solid #e0e0e0; font-weight: 600; color: #333;">Quantity</th>
                                    <th style="padding: 16px; text-align: right; border-bottom: 1px solid #e0e0e0; font-weight: 600; color: #333;">Price</th>
                                    <th style="padding: 16px; text-align: right; border-bottom: 1px solid #e0e0e0; font-weight: 600; color: #333;">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody id="modalProductsBody">
                                <!-- Products will be inserted here -->
                            </tbody>
                            <tfoot style="background: #f5f5f5; border-top: 2px solid #e0e0e0;">
                                <tr>
                                    <td colspan="3" style="padding: 16px; text-align: right; font-weight: 600; color: #333;">Total Amount:</td>
                                    <td style="padding: 16px; text-align: right;">
                                        <span id="modalProductsTotal" style="font-weight: 600; color: #28a745; font-size: 1.2rem;">$0.00</span>
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

.clickable-row {
    transition: background-color 0.2s;
}

.clickable-row:hover {
    background-color: rgba(78, 84, 200, 0.1);
}

#modalProductsBody tr {
    transition: background-color 0.2s;
}

#modalProductsBody tr:hover {
    background-color: rgba(0, 0, 0, 0.02);
}

/* Custom scrollbar */
#saleModal > div {
    scrollbar-width: thin;
    scrollbar-color: #4e54c8 #f1f1f1;
}

#saleModal > div::-webkit-scrollbar {
    width: 8px;
}

#saleModal > div::-webkit-scrollbar-track {
    background: #f1f1f1;
    border-radius: 4px;
}

#saleModal > div::-webkit-scrollbar-thumb {
    background: #4e54c8;
    border-radius: 4px;
}

#saleModal > div::-webkit-scrollbar-thumb:hover {
    background: #3a3f9c;
}

/* Product card hover effect */
.product-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    border-color: var(--primary-400);
}

.product-card.selected {
    background: var(--primary-50) !important;
    border-color: var(--primary-500) !important;
    box-shadow: 0 0 0 2px var(--primary-200);
}

/* Badge styles */
.badge {
    display: inline-block;
    padding: 0.25em 0.6em;
    font-size: 75%;
    font-weight: 700;
    line-height: 1;
    text-align: center;
    white-space: nowrap;
    vertical-align: baseline;
    border-radius: 10rem;
}

/* Form validation */
.form-control:invalid {
    border-color: var(--danger);
}

/* Table improvements */
.table-container {
    overflow-x: auto;
}

.table th {
    font-weight: 600;
    background: var(--bg-secondary);
}

/* Responsive adjustments */
@media (max-width: 768px) {
    .product-card {
        grid-column: span 1;
    }
}
</style>

<script>
// Product selection
let selectedProduct = null;

function selectProduct(element) {
    // Remove selection from all products
    document.querySelectorAll('.product-card').forEach(card => {
        card.classList.remove('selected');
    });
    
    // Add selection to clicked product
    element.classList.add('selected');
    
    // Get product data
    const productId = element.getAttribute('data-product-id');
    const productName = element.getAttribute('data-product-name');
    const price = element.getAttribute('data-price');
    const stock = element.getAttribute('data-stock');
    const maxQty = element.getAttribute('data-max-qty');
    
    // Store selected product
    selectedProduct = {
        id: productId,
        name: productName,
        price: price,
        stock: stock,
        maxQty: maxQty
    };
    
    // Update form
    document.getElementById('selected_product_id').value = productId;
    document.getElementById('selectedProductName').innerHTML = 
        `<strong>${productName}</strong> <span style="color: var(--text-muted); font-size: 0.9em;">(Stock: ${stock})</span>`;
    
    // Update quantity input
    const qtyInput = document.getElementById('product_quantity');
    qtyInput.max = maxQty;
    qtyInput.value = 1;
    
    // Enable add button
    document.getElementById('addToCartBtn').disabled = false;
    
    // Show/hide warning based on stock
    const warningDiv = document.getElementById('stockWarning');
    if (parseInt(stock) <= 0) {
        if (!warningDiv) {
            const warning = document.createElement('div');
            warning.id = 'stockWarning';
            warning.style.color = 'var(--danger)';
            warning.style.fontSize = '0.85rem';
            warning.style.marginTop = '5px';
            warning.innerHTML = '<i class="bi bi-exclamation-triangle"></i> Out of stock';
            document.getElementById('selectedProductName').parentNode.appendChild(warning);
        }
        document.getElementById('addToCartBtn').disabled = true;
    } else if (parseInt(maxQty) <= 0) {
        if (!warningDiv) {
            const warning = document.createElement('div');
            warning.id = 'stockWarning';
            warning.style.color = 'var(--warning-dark)';
            warning.style.fontSize = '0.85rem';
            warning.style.marginTop = '5px';
            warning.innerHTML = '<i class="bi bi-exclamation-triangle"></i> Maximum quantity already in cart';
            document.getElementById('selectedProductName').parentNode.appendChild(warning);
        }
        document.getElementById('addToCartBtn').disabled = true;
    } else {
        // Remove warning if exists
        if (warningDiv) {
            warningDiv.remove();
        }
    }
}

// Validate quantity before form submission
function validateQuantity(form, maxStock) {
    const qtyInput = form.querySelector('input[name="quantity"]');
    const qty = parseInt(qtyInput.value);
    
    if (qty < 1) {
        alert('Quantity must be at least 1');
        return false;
    }
    
    if (qty > maxStock) {
        alert(`Maximum quantity is ${maxStock}`);
        qtyInput.value = maxStock;
        return false;
    }
    
    return true;
}

// Form submission validation
document.getElementById('addToCartForm').addEventListener('submit', function(e) {
    if (!selectedProduct) {
        e.preventDefault();
        alert('Please select a product first');
        return;
    }
    
    const qtyInput = document.getElementById('product_quantity');
    const qty = parseInt(qtyInput.value);
    const maxQty = parseInt(selectedProduct.maxQty);
    
    if (qty < 1) {
        e.preventDefault();
        alert('Quantity must be at least 1');
        qtyInput.focus();
        return;
    }
    
    if (qty > maxQty) {
        e.preventDefault();
        alert(`Maximum quantity available is ${maxQty}`);
        qtyInput.focus();
        return;
    }
    
    // Show loading state
    const btn = document.getElementById('addToCartBtn');
    btn.innerHTML = '<i class="bi bi-hourglass"></i> Adding...';
    btn.disabled = true;
});

// Simple modal functions
function showModal() {
    document.getElementById('saleModal').style.display = 'flex';
    document.body.style.overflow = 'hidden';
}

function closeModal() {
    document.getElementById('saleModal').style.display = 'none';
    document.body.style.overflow = 'auto';
    resetModal();
}

function resetModal() {
    document.getElementById('modalContent').style.display = 'none';
    document.getElementById('modalLoading').style.display = 'block';
}

document.addEventListener('DOMContentLoaded', function() {
    // Add click event to table rows
    document.querySelectorAll('.clickable-row').forEach(row => {
        row.addEventListener('click', function() {
            const saleId = this.dataset.saleId;
            loadSaleDetails(saleId);
        });

        // Add hover effect
        row.addEventListener('mouseenter', function() {
            this.style.backgroundColor = 'rgba(78, 84, 200, 0.1)';
        });

        row.addEventListener('mouseleave', function() {
            this.style.backgroundColor = '';
        });
    });

    // Close modal when clicking outside
    document.getElementById('saleModal').addEventListener('click', function(e) {
        if (e.target === this) {
            closeModal();
        }
    });

    // Close modal with Escape key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeModal();
        }
    });
});

function loadSaleDetails(saleId) {
    // Show modal with loading state
    resetModal();
    showModal();

    // Fetch sale details via AJAX
    fetch(`index.php?page=sales&ajax=sale_details&sale_id=${saleId}`)
        .then(response => {
            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            return response.json();
        })
        .then(data => {
            // Check for error response
            if (data.error) {
                throw new Error(data.message || 'Failed to load sale details');
            }

            // Validate data structure
            if (!data.saleInfo) {
                throw new Error('Invalid response data: missing saleInfo');
            }

            // Ensure details is an array (can be empty)
            if (!Array.isArray(data.details)) {
                data.details = [];
            }

            // Hide loading, show content
            document.getElementById('modalLoading').style.display = 'none';
            document.getElementById('modalContent').style.display = 'block';

            // Update customer name ONLY in customer info section (removed header line)
            const customerName = data.saleInfo.customer_name || 'Walk-in Customer';
            document.getElementById('modalCustomer').textContent = customerName;

            // Update products table
            let productsHTML = '';
            let total = 0;
            let itemCount = 0;

            if (data.details && data.details.length > 0) {
                data.details.forEach(item => {
                    const subtotal = parseFloat(item.quantity) * parseFloat(item.price);
                    total += subtotal;
                    itemCount += parseInt(item.quantity);

                    productsHTML += `
                        <tr>
                            <td style="padding: 16px; border-bottom: 1px solid #e0e0e0;">
                                <div style="font-weight: 500; color: #333;">
                                    ${escapeHtml(item.product_name || 'Unknown Product')}
                                </div>
                            </td>
                            <td style="padding: 16px; text-align: center; border-bottom: 1px solid #e0e0e0;">
                                <span style="background: #4e54c8; color: white; padding: 4px 12px; border-radius: 12px; font-size: 0.9rem;">
                                    ${item.quantity}
                                </span>
                            </td>
                            <td style="padding: 16px; text-align: right; border-bottom: 1px solid #e0e0e0; color: #333;">
                                $${parseFloat(item.price || 0).toFixed(2)}
                            </td>
                            <td style="padding: 16px; text-align: right; border-bottom: 1px solid #e0e0e0; font-weight: 500; color: #333;">
                                $${subtotal.toFixed(2)}
                            </td>
                        </tr>
                    `;
                });
            } else {
                productsHTML = `
                    <tr>
                        <td colspan="4" style="text-align: center; padding: 40px; color: #666;">
                            <i class="bi bi-exclamation-circle"></i>
                            No products found for this sale
                        </td>
                    </tr>
                `;
            }

            document.getElementById('modalProductsBody').innerHTML = productsHTML;
            document.getElementById('modalProductsTotal').textContent = '$' + total.toFixed(2);
            document.getElementById('productCount').textContent = itemCount + ' item' + (itemCount !== 1 ? 's' : '');

        })
        .catch(error => {
            console.error('Error loading sale details:', error);

            // Show error message
            document.getElementById('modalLoading').style.display = 'block';
            document.getElementById('modalLoading').innerHTML = `
                <div style="text-align: center; padding: 40px 0;">
                    <div style="background: #dc3545; color: white; width: 60px; height: 60px; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px; font-size: 1.5rem;">
                        <i class="bi bi-exclamation-triangle"></i>
                    </div>
                    <h4 style="color: #dc3545; margin-bottom: 10px;">Failed to load sale details</h4>
                    <p style="color: #666; margin-bottom: 10px;">${error.message || 'Please try again or check your connection'}</p>
                    <p style="color: #999; font-size: 0.85rem; margin-bottom: 20px;">Sale ID: ${saleId}</p>
                    <button onclick="loadSaleDetails(${saleId})" style="background: #4e54c8; color: white; border: none; padding: 8px 16px; border-radius: 6px; cursor: pointer;">
                        <i class="bi bi-arrow-clockwise"></i> Retry
                    </button>
                </div>
            `;
        });
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}
</script>