<?php
require_role('admin');

$movements = $conn->query("
    SELECT sm.*, p.product_name, u.username,
           CASE
               WHEN sm.from_location = 'supplier' AND sm.to_location = 'warehouse' THEN 'PO Receiving'
               WHEN sm.from_location = 'warehouse' AND sm.to_location = 'inventory' THEN 'Stock Transfer'
               WHEN sm.from_location = 'inventory' AND sm.to_location = 'customer' THEN 'Sale'
               ELSE 'Other'
           END as movement_type
    FROM stock_movements sm
    JOIN products p ON p.product_id = sm.product_id
    JOIN users u ON u.user_id = sm.performed_by
    ORDER BY sm.movement_date DESC
    LIMIT 100
")->fetch_all(MYSQLI_ASSOC);
?>
