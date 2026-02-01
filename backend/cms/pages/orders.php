<?php
/**
 * W Farming CMS - Orders Management Page
 * Displays and manages all product orders
 */

if (!defined('WFARMING')) {
    die('Direct access not permitted');
}

$db = db();

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $orderId = (int)$_POST['order_id'];
    $newStatus = $_POST['status'];
    $notes = trim($_POST['notes'] ?? '');

    $validStatuses = ['pending', 'confirmed', 'processing', 'ready', 'delivered', 'cancelled'];

    if (in_array($newStatus, $validStatuses)) {
        $updateData = ['status' => $newStatus];

        if ($newStatus === 'confirmed') {
            $updateData['confirmed_at'] = date('Y-m-d H:i:s');
            $updateData['confirmed_by'] = $_SESSION['user_id'];
        } elseif ($newStatus === 'delivered') {
            $updateData['delivered_at'] = date('Y-m-d H:i:s');
        } elseif ($newStatus === 'cancelled') {
            $updateData['cancelled_at'] = date('Y-m-d H:i:s');
            $updateData['cancellation_reason'] = $notes;
        }

        if ($notes && $newStatus !== 'cancelled') {
            $updateData['internal_notes'] = $notes;
        }

        $db->update('orders', $updateData, 'id = :id', ['id' => $orderId]);

        // Log status change
        $db->insert('order_status_history', [
            'order_id' => $orderId,
            'new_status' => $newStatus,
            'changed_by' => $_SESSION['user_id'],
            'notes' => $notes
        ]);

        $successMessage = "Order status updated to " . ucfirst($newStatus);
    }
}

// Handle payment status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_payment'])) {
    $orderId = (int)$_POST['order_id'];
    $paymentStatus = $_POST['payment_status'];

    $validPaymentStatuses = ['pending', 'paid', 'refunded'];

    if (in_array($paymentStatus, $validPaymentStatuses)) {
        $db->update('orders', ['payment_status' => $paymentStatus], 'id = :id', ['id' => $orderId]);
        $successMessage = "Payment status updated to " . ucfirst($paymentStatus);
    }
}

// Get filters
$statusFilter = $_GET['status'] ?? '';
$typeFilter = $_GET['type'] ?? '';
$dateFrom = $_GET['date_from'] ?? '';
$dateTo = $_GET['date_to'] ?? '';
$search = $_GET['search'] ?? '';
$page = max(1, (int)($_GET['p'] ?? 1));
$limit = 15;
$offset = ($page - 1) * $limit;

// Build query
$where = ['1=1'];
$params = [];

if ($statusFilter) {
    $where[] = 'o.status = ?';
    $params[] = $statusFilter;
}

if ($typeFilter) {
    $where[] = 'o.order_type = ?';
    $params[] = $typeFilter;
}

if ($dateFrom) {
    $where[] = 'DATE(o.created_at) >= ?';
    $params[] = $dateFrom;
}

if ($dateTo) {
    $where[] = 'DATE(o.created_at) <= ?';
    $params[] = $dateTo;
}

if ($search) {
    $where[] = '(o.order_number LIKE ? OR c.full_name LIKE ? OR c.phone LIKE ?)';
    $searchTerm = '%' . $search . '%';
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}

$whereClause = implode(' AND ', $where);

// Get total count
$countSql = "SELECT COUNT(*) as total FROM orders o JOIN customers c ON o.customer_id = c.id WHERE {$whereClause}";
$total = $db->fetchOne($countSql, $params)['total'];
$totalPages = ceil($total / $limit);

// Get orders
$sql = "SELECT o.*, c.full_name, c.phone, c.email
        FROM orders o
        JOIN customers c ON o.customer_id = c.id
        WHERE {$whereClause}
        ORDER BY o.created_at DESC
        LIMIT {$limit} OFFSET {$offset}";
$orders = $db->fetchAll($sql, $params);

// Get order details if viewing single order
$viewOrder = null;
$viewOrderItems = [];
if (isset($_GET['view'])) {
    $viewOrder = $db->fetchOne(
        "SELECT o.*, c.full_name, c.phone, c.email, c.address as customer_address
         FROM orders o
         JOIN customers c ON o.customer_id = c.id
         WHERE o.id = ?",
        [(int)$_GET['view']]
    );

    if ($viewOrder) {
        $viewOrderItems = $db->fetchAll(
            "SELECT * FROM order_items WHERE order_id = ?",
            [$viewOrder['id']]
        );

        $statusHistory = $db->fetchAll(
            "SELECT osh.*, u.full_name as changed_by_name
             FROM order_status_history osh
             LEFT JOIN users u ON osh.changed_by = u.id
             WHERE osh.order_id = ?
             ORDER BY osh.created_at DESC",
            [$viewOrder['id']]
        );
    }
}
?>

<style>
.filters {
    display: flex;
    flex-wrap: wrap;
    gap: 15px;
    margin-bottom: 20px;
    padding: 20px;
    background: var(--white);
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
}

.filters .form-group {
    margin: 0;
}

.filters input, .filters select {
    padding: 10px 14px;
    border: 2px solid var(--border);
    border-radius: 8px;
    font-size: 14px;
    min-width: 150px;
}

.filters input:focus, .filters select:focus {
    outline: none;
    border-color: var(--primary);
}

.pagination {
    display: flex;
    justify-content: center;
    gap: 5px;
    margin-top: 20px;
}

.pagination a, .pagination span {
    padding: 8px 14px;
    border-radius: 6px;
    text-decoration: none;
    color: var(--text);
    background: var(--white);
    border: 1px solid var(--border);
}

.pagination a:hover {
    background: var(--primary);
    color: var(--white);
    border-color: var(--primary);
}

.pagination .active {
    background: var(--primary);
    color: var(--white);
    border-color: var(--primary);
}

.order-detail {
    display: grid;
    grid-template-columns: 2fr 1fr;
    gap: 20px;
}

.detail-section {
    background: #f9f9f9;
    padding: 20px;
    border-radius: 8px;
    margin-bottom: 20px;
}

.detail-section h4 {
    margin-bottom: 15px;
    color: var(--primary);
    font-size: 16px;
}

.detail-row {
    display: flex;
    justify-content: space-between;
    padding: 8px 0;
    border-bottom: 1px solid var(--border);
}

.detail-row:last-child {
    border-bottom: none;
}

.detail-label {
    color: var(--text-light);
    font-size: 14px;
}

.detail-value {
    font-weight: 500;
}

.items-table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 10px;
}

.items-table th, .items-table td {
    padding: 12px;
    text-align: left;
    border-bottom: 1px solid var(--border);
}

.items-table th {
    background: #f0f0f0;
    font-weight: 600;
    font-size: 13px;
}

.status-form {
    display: flex;
    gap: 10px;
    align-items: flex-end;
    flex-wrap: wrap;
}

.status-form select, .status-form input {
    padding: 10px;
    border: 2px solid var(--border);
    border-radius: 6px;
}

.status-form select:focus, .status-form input:focus {
    outline: none;
    border-color: var(--primary);
}

.history-item {
    padding: 12px;
    border-left: 3px solid var(--primary);
    background: #f9f9f9;
    margin-bottom: 10px;
    border-radius: 0 8px 8px 0;
}

.history-item .time {
    font-size: 12px;
    color: var(--text-light);
}

.modal-overlay {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0,0,0,0.5);
    z-index: 1000;
    align-items: center;
    justify-content: center;
}

.modal-overlay.active {
    display: flex;
}

.modal {
    background: var(--white);
    padding: 30px;
    border-radius: 12px;
    max-width: 500px;
    width: 90%;
}

.modal h3 {
    margin-bottom: 20px;
}

.text-right {
    text-align: right;
}

.mb-10 {
    margin-bottom: 10px;
}

.mt-20 {
    margin-top: 20px;
}
</style>

<?php if (isset($successMessage)): ?>
<div class="alert" style="background: #d4edda; color: #155724; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
    <?= htmlspecialchars($successMessage) ?>
</div>
<?php endif; ?>

<?php if ($viewOrder): ?>
<!-- Single Order View -->
<div style="margin-bottom: 20px;">
    <a href="?page=orders" class="btn btn-sm" style="background: var(--text-light);">← Back to Orders</a>
</div>

<div class="order-detail">
    <div>
        <!-- Order Info -->
        <div class="card">
            <div class="card-header">
                <h2>Order <?= htmlspecialchars($viewOrder['order_number']) ?></h2>
                <span class="badge badge-<?= $viewOrder['status'] ?>"><?= ucfirst($viewOrder['status']) ?></span>
            </div>
            <div class="card-body">
                <div class="detail-section">
                    <h4>📦 Order Items</h4>
                    <table class="items-table">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Quantity</th>
                                <th>Unit Price</th>
                                <th>Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($viewOrderItems as $item): ?>
                            <tr>
                                <td>
                                    <?= htmlspecialchars($item['product_name']) ?>
                                    <?php if ($item['special_requests']): ?>
                                    <br><small style="color: var(--text-light);"><?= htmlspecialchars($item['special_requests']) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td><?= $item['quantity'] ?> <?= $item['unit'] ?></td>
                                <td>RM <?= number_format($item['unit_price'], 2) ?></td>
                                <td>RM <?= number_format($item['total_price'], 2) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="3" class="text-right"><strong>Subtotal:</strong></td>
                                <td>RM <?= number_format($viewOrder['subtotal'], 2) ?></td>
                            </tr>
                            <tr>
                                <td colspan="3" class="text-right">Delivery Fee:</td>
                                <td>RM <?= number_format($viewOrder['delivery_fee'], 2) ?></td>
                            </tr>
                            <?php if ($viewOrder['discount'] > 0): ?>
                            <tr>
                                <td colspan="3" class="text-right">Discount:</td>
                                <td>-RM <?= number_format($viewOrder['discount'], 2) ?></td>
                            </tr>
                            <?php endif; ?>
                            <tr style="font-size: 18px;">
                                <td colspan="3" class="text-right"><strong>Total:</strong></td>
                                <td><strong>RM <?= number_format($viewOrder['total_amount'], 2) ?></strong></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <div class="detail-section">
                    <h4>🚚 Delivery Details</h4>
                    <div class="detail-row">
                        <span class="detail-label">Delivery Date</span>
                        <span class="detail-value"><?= $viewOrder['delivery_date'] ? date('M d, Y', strtotime($viewOrder['delivery_date'])) : 'Not specified' ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Time Slot</span>
                        <span class="detail-value"><?= $viewOrder['delivery_time_slot'] ?: 'Not specified' ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Address</span>
                        <span class="detail-value"><?= htmlspecialchars($viewOrder['delivery_address']) ?></span>
                    </div>
                    <?php if ($viewOrder['special_instructions']): ?>
                    <div class="detail-row">
                        <span class="detail-label">Special Instructions</span>
                        <span class="detail-value"><?= htmlspecialchars($viewOrder['special_instructions']) ?></span>
                    </div>
                    <?php endif; ?>
                </div>

                <?php if ($viewOrder['internal_notes']): ?>
                <div class="detail-section">
                    <h4>📝 Internal Notes</h4>
                    <p><?= nl2br(htmlspecialchars($viewOrder['internal_notes'])) ?></p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div>
        <!-- Customer Info -->
        <div class="card">
            <div class="card-header">
                <h2>Customer</h2>
            </div>
            <div class="card-body">
                <div class="detail-row">
                    <span class="detail-label">Name</span>
                    <span class="detail-value"><?= htmlspecialchars($viewOrder['full_name']) ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Phone</span>
                    <span class="detail-value">
                        <a href="tel:<?= htmlspecialchars($viewOrder['phone']) ?>"><?= htmlspecialchars($viewOrder['phone']) ?></a>
                    </span>
                </div>
                <?php if ($viewOrder['email']): ?>
                <div class="detail-row">
                    <span class="detail-label">Email</span>
                    <span class="detail-value">
                        <a href="mailto:<?= htmlspecialchars($viewOrder['email']) ?>"><?= htmlspecialchars($viewOrder['email']) ?></a>
                    </span>
                </div>
                <?php endif; ?>
                <div class="mt-20">
                    <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', $viewOrder['phone']) ?>" target="_blank" class="btn btn-sm" style="background: #25D366;">
                        💬 WhatsApp
                    </a>
                </div>
            </div>
        </div>

        <!-- Update Status -->
        <div class="card">
            <div class="card-header">
                <h2>Update Status</h2>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <input type="hidden" name="order_id" value="<?= $viewOrder['id'] ?>">
                    <div class="form-group">
                        <label>Order Status</label>
                        <select name="status" style="width: 100%; padding: 10px; border: 2px solid var(--border); border-radius: 6px;">
                            <option value="pending" <?= $viewOrder['status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                            <option value="confirmed" <?= $viewOrder['status'] === 'confirmed' ? 'selected' : '' ?>>Confirmed</option>
                            <option value="processing" <?= $viewOrder['status'] === 'processing' ? 'selected' : '' ?>>Processing</option>
                            <option value="ready" <?= $viewOrder['status'] === 'ready' ? 'selected' : '' ?>>Ready</option>
                            <option value="delivered" <?= $viewOrder['status'] === 'delivered' ? 'selected' : '' ?>>Delivered</option>
                            <option value="cancelled" <?= $viewOrder['status'] === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Notes (optional)</label>
                        <textarea name="notes" style="width: 100%; padding: 10px; border: 2px solid var(--border); border-radius: 6px; min-height: 80px;"></textarea>
                    </div>
                    <button type="submit" name="update_status" class="btn btn-block">Update Status</button>
                </form>

                <hr style="margin: 20px 0; border: none; border-top: 1px solid var(--border);">

                <form method="POST" action="">
                    <input type="hidden" name="order_id" value="<?= $viewOrder['id'] ?>">
                    <div class="form-group">
                        <label>Payment Status</label>
                        <select name="payment_status" style="width: 100%; padding: 10px; border: 2px solid var(--border); border-radius: 6px;">
                            <option value="pending" <?= $viewOrder['payment_status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                            <option value="paid" <?= $viewOrder['payment_status'] === 'paid' ? 'selected' : '' ?>>Paid</option>
                            <option value="refunded" <?= $viewOrder['payment_status'] === 'refunded' ? 'selected' : '' ?>>Refunded</option>
                        </select>
                    </div>
                    <button type="submit" name="update_payment" class="btn btn-block btn-accent">Update Payment</button>
                </form>
            </div>
        </div>

        <!-- Status History -->
        <div class="card">
            <div class="card-header">
                <h2>Status History</h2>
            </div>
            <div class="card-body">
                <?php if (!empty($statusHistory)): ?>
                    <?php foreach ($statusHistory as $history): ?>
                    <div class="history-item">
                        <strong class="badge badge-<?= $history['new_status'] ?>"><?= ucfirst($history['new_status']) ?></strong>
                        <?php if ($history['changed_by_name']): ?>
                        <span> by <?= htmlspecialchars($history['changed_by_name']) ?></span>
                        <?php endif; ?>
                        <div class="time"><?= date('M d, Y H:i', strtotime($history['created_at'])) ?></div>
                        <?php if ($history['notes']): ?>
                        <div style="margin-top: 5px; font-size: 14px; color: var(--text-light);"><?= htmlspecialchars($history['notes']) ?></div>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p style="color: var(--text-light);">No status history available.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php else: ?>
<!-- Orders List -->
<form method="GET" action="">
    <input type="hidden" name="page" value="orders">
    <div class="filters">
        <div class="form-group">
            <input type="text" name="search" placeholder="Search orders..." value="<?= htmlspecialchars($search) ?>">
        </div>
        <div class="form-group">
            <select name="status">
                <option value="">All Statuses</option>
                <option value="pending" <?= $statusFilter === 'pending' ? 'selected' : '' ?>>Pending</option>
                <option value="confirmed" <?= $statusFilter === 'confirmed' ? 'selected' : '' ?>>Confirmed</option>
                <option value="processing" <?= $statusFilter === 'processing' ? 'selected' : '' ?>>Processing</option>
                <option value="ready" <?= $statusFilter === 'ready' ? 'selected' : '' ?>>Ready</option>
                <option value="delivered" <?= $statusFilter === 'delivered' ? 'selected' : '' ?>>Delivered</option>
                <option value="cancelled" <?= $statusFilter === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
            </select>
        </div>
        <div class="form-group">
            <select name="type">
                <option value="">All Types</option>
                <option value="fish" <?= $typeFilter === 'fish' ? 'selected' : '' ?>>Fish</option>
                <option value="chicken" <?= $typeFilter === 'chicken' ? 'selected' : '' ?>>Chicken</option>
                <option value="meat" <?= $typeFilter === 'meat' ? 'selected' : '' ?>>Meat</option>
                <option value="mixed" <?= $typeFilter === 'mixed' ? 'selected' : '' ?>>Mixed</option>
            </select>
        </div>
        <div class="form-group">
            <input type="date" name="date_from" placeholder="From Date" value="<?= htmlspecialchars($dateFrom) ?>">
        </div>
        <div class="form-group">
            <input type="date" name="date_to" placeholder="To Date" value="<?= htmlspecialchars($dateTo) ?>">
        </div>
        <button type="submit" class="btn btn-sm">Filter</button>
        <a href="?page=orders" class="btn btn-sm" style="background: var(--text-light);">Clear</a>
    </div>
</form>

<div class="card">
    <div class="card-header">
        <h2>All Orders (<?= $total ?>)</h2>
    </div>
    <div class="card-body">
        <table class="table">
            <thead>
                <tr>
                    <th>Order #</th>
                    <th>Customer</th>
                    <th>Type</th>
                    <th>Amount</th>
                    <th>Payment</th>
                    <th>Status</th>
                    <th>Date</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($orders as $order): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($order['order_number']) ?></strong></td>
                    <td>
                        <?= htmlspecialchars($order['full_name']) ?>
                        <br><small style="color: var(--text-light);"><?= htmlspecialchars($order['phone']) ?></small>
                    </td>
                    <td>
                        <?php
                        $typeIcons = ['fish' => '🐟', 'chicken' => '🐔', 'meat' => '🥩', 'mixed' => '📦'];
                        echo ($typeIcons[$order['order_type']] ?? '📦') . ' ' . ucfirst($order['order_type']);
                        ?>
                    </td>
                    <td>RM <?= number_format($order['total_amount'], 2) ?></td>
                    <td><span class="badge badge-<?= $order['payment_status'] ?>"><?= ucfirst($order['payment_status']) ?></span></td>
                    <td><span class="badge badge-<?= $order['status'] ?>"><?= ucfirst($order['status']) ?></span></td>
                    <td><?= date('M d, Y', strtotime($order['created_at'])) ?><br><small><?= date('H:i', strtotime($order['created_at'])) ?></small></td>
                    <td>
                        <a href="?page=orders&view=<?= $order['id'] ?>" class="btn btn-sm">View</a>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($orders)): ?>
                <tr>
                    <td colspan="8" style="text-align: center; padding: 40px; color: var(--text-light);">
                        No orders found matching your criteria.
                    </td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>

        <?php if ($totalPages > 1): ?>
        <div class="pagination">
            <?php if ($page > 1): ?>
            <a href="?page=orders&p=<?= $page - 1 ?>&status=<?= $statusFilter ?>&type=<?= $typeFilter ?>&search=<?= urlencode($search) ?>">« Prev</a>
            <?php endif; ?>

            <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
            <a href="?page=orders&p=<?= $i ?>&status=<?= $statusFilter ?>&type=<?= $typeFilter ?>&search=<?= urlencode($search) ?>" class="<?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
            <?php endfor; ?>

            <?php if ($page < $totalPages): ?>
            <a href="?page=orders&p=<?= $page + 1 ?>&status=<?= $statusFilter ?>&type=<?= $typeFilter ?>&search=<?= urlencode($search) ?>">Next »</a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>
