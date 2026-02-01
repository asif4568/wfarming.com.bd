<?php
/**
 * W Farming - Orders API
 *
 * Handles all order-related API endpoints:
 * - POST /orders - Create new order
 * - GET /orders - List all orders (admin)
 * - GET /orders/{id} - Get single order
 * - PUT /orders/{id} - Update order
 * - DELETE /orders/{id} - Cancel order
 */

// Define app constant
define('WFARMING', true);

// Headers
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Include required files
require_once __DIR__ . '/../config/database.php';

/**
 * Order API Class
 */
class OrderAPI {
    private $db;

    public function __construct() {
        $this->db = db();
    }

    /**
     * Handle API request
     */
    public function handleRequest() {
        $method = $_SERVER['REQUEST_METHOD'];
        $uri = $_SERVER['REQUEST_URI'];

        // Parse order ID from URL if present
        $orderId = null;
        if (preg_match('/\/orders\/(\d+)/', $uri, $matches)) {
            $orderId = (int)$matches[1];
        }

        try {
            switch ($method) {
                case 'GET':
                    if ($orderId) {
                        return $this->getOrder($orderId);
                    }
                    return $this->listOrders();

                case 'POST':
                    return $this->createOrder();

                case 'PUT':
                    if (!$orderId) {
                        return $this->errorResponse('Order ID required', 400);
                    }
                    return $this->updateOrder($orderId);

                case 'DELETE':
                    if (!$orderId) {
                        return $this->errorResponse('Order ID required', 400);
                    }
                    return $this->cancelOrder($orderId);

                default:
                    return $this->errorResponse('Method not allowed', 405);
            }
        } catch (Exception $e) {
            error_log("Order API Error: " . $e->getMessage());
            return $this->errorResponse('Internal server error', 500);
        }
    }

    /**
     * Create new order
     */
    private function createOrder() {
        $input = json_decode(file_get_contents('php://input'), true);

        // Validate required fields
        $required = ['full_name', 'phone', 'delivery_address', 'items'];
        foreach ($required as $field) {
            if (empty($input[$field])) {
                return $this->errorResponse("Field '{$field}' is required", 400);
            }
        }

        // Validate items array
        if (!is_array($input['items']) || count($input['items']) === 0) {
            return $this->errorResponse('At least one item is required', 400);
        }

        $this->db->beginTransaction();

        try {
            // Create or find customer
            $customerId = $this->findOrCreateCustomer([
                'full_name' => $this->sanitize($input['full_name']),
                'phone' => $this->sanitize($input['phone']),
                'email' => $this->sanitize($input['email'] ?? ''),
                'address' => $this->sanitize($input['delivery_address']),
                'city' => $this->sanitize($input['delivery_city'] ?? ''),
                'postcode' => $this->sanitize($input['delivery_postcode'] ?? '')
            ]);

            // Generate order number
            $orderNumber = $this->generateOrderNumber();

            // Calculate totals
            $orderItems = [];
            $subtotal = 0;
            $orderType = 'mixed';

            foreach ($input['items'] as $item) {
                // Get product details
                $product = $this->db->fetchOne(
                    "SELECT * FROM products WHERE id = ? AND is_active = 1",
                    [$item['product_id']]
                );

                if (!$product) {
                    throw new Exception("Product not found: " . $item['product_id']);
                }

                $quantity = (float)$item['quantity'];
                if ($quantity < $product['min_order_qty']) {
                    throw new Exception("Minimum order quantity for {$product['name']} is {$product['min_order_qty']} {$product['unit']}");
                }

                $itemTotal = $quantity * $product['price'];
                $subtotal += $itemTotal;

                $orderItems[] = [
                    'product_id' => $product['id'],
                    'product_name' => $product['name'],
                    'quantity' => $quantity,
                    'unit' => $product['unit'],
                    'unit_price' => $product['price'],
                    'total_price' => $itemTotal,
                    'special_requests' => $this->sanitize($item['special_requests'] ?? '')
                ];
            }

            // Determine order type from first item's category
            $firstProduct = $this->db->fetchOne(
                "SELECT pc.slug FROM products p
                 JOIN product_categories pc ON p.category_id = pc.id
                 WHERE p.id = ?",
                [$input['items'][0]['product_id']]
            );
            if ($firstProduct) {
                $orderType = $firstProduct['slug'];
            }

            // Get delivery fee from settings
            $deliveryFee = (float)$this->getSetting('delivery_fee', 10.00);
            $totalAmount = $subtotal + $deliveryFee;

            // Create order
            $orderId = $this->db->insert('orders', [
                'order_number' => $orderNumber,
                'customer_id' => $customerId,
                'order_type' => $orderType,
                'status' => 'pending',
                'payment_status' => 'pending',
                'payment_method' => $this->sanitize($input['payment_method'] ?? 'cod'),
                'subtotal' => $subtotal,
                'delivery_fee' => $deliveryFee,
                'total_amount' => $totalAmount,
                'delivery_date' => $this->sanitize($input['delivery_date'] ?? null),
                'delivery_time_slot' => $this->sanitize($input['delivery_time_slot'] ?? null),
                'delivery_address' => $this->sanitize($input['delivery_address']),
                'delivery_city' => $this->sanitize($input['delivery_city'] ?? ''),
                'delivery_postcode' => $this->sanitize($input['delivery_postcode'] ?? ''),
                'special_instructions' => $this->sanitize($input['special_instructions'] ?? '')
            ]);

            // Create order items
            foreach ($orderItems as $item) {
                $item['order_id'] = $orderId;
                $this->db->insert('order_items', $item);
            }

            // Log status
            $this->db->insert('order_status_history', [
                'order_id' => $orderId,
                'old_status' => null,
                'new_status' => 'pending',
                'notes' => 'Order created'
            ]);

            $this->db->commit();

            // Return success response
            return $this->successResponse([
                'order_id' => $orderId,
                'order_number' => $orderNumber,
                'total_amount' => $totalAmount,
                'status' => 'pending',
                'message' => 'Order created successfully. We will contact you shortly to confirm.'
            ], 201);

        } catch (Exception $e) {
            $this->db->rollback();
            return $this->errorResponse($e->getMessage(), 400);
        }
    }

    /**
     * Get single order
     */
    private function getOrder($orderId) {
        $order = $this->db->fetchOne(
            "SELECT o.*, c.full_name, c.phone, c.email
             FROM orders o
             JOIN customers c ON o.customer_id = c.id
             WHERE o.id = ?",
            [$orderId]
        );

        if (!$order) {
            return $this->errorResponse('Order not found', 404);
        }

        // Get order items
        $items = $this->db->fetchAll(
            "SELECT * FROM order_items WHERE order_id = ?",
            [$orderId]
        );

        $order['items'] = $items;

        // Get status history
        $history = $this->db->fetchAll(
            "SELECT osh.*, u.full_name as changed_by_name
             FROM order_status_history osh
             LEFT JOIN users u ON osh.changed_by = u.id
             WHERE osh.order_id = ?
             ORDER BY osh.created_at DESC",
            [$orderId]
        );

        $order['status_history'] = $history;

        return $this->successResponse($order);
    }

    /**
     * List orders with filters
     */
    private function listOrders() {
        // Get query parameters
        $status = $_GET['status'] ?? null;
        $orderType = $_GET['type'] ?? null;
        $dateFrom = $_GET['date_from'] ?? null;
        $dateTo = $_GET['date_to'] ?? null;
        $search = $_GET['search'] ?? null;
        $page = max(1, (int)($_GET['page'] ?? 1));
        $limit = min(100, max(10, (int)($_GET['limit'] ?? 20)));
        $offset = ($page - 1) * $limit;

        // Build query
        $where = ['1=1'];
        $params = [];

        if ($status) {
            $where[] = 'o.status = ?';
            $params[] = $status;
        }

        if ($orderType) {
            $where[] = 'o.order_type = ?';
            $params[] = $orderType;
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
        $countSql = "SELECT COUNT(*) as total FROM orders o
                     JOIN customers c ON o.customer_id = c.id
                     WHERE {$whereClause}";
        $total = $this->db->fetchOne($countSql, $params)['total'];

        // Get orders
        $sql = "SELECT o.*, c.full_name, c.phone, c.email
                FROM orders o
                JOIN customers c ON o.customer_id = c.id
                WHERE {$whereClause}
                ORDER BY o.created_at DESC
                LIMIT {$limit} OFFSET {$offset}";

        $orders = $this->db->fetchAll($sql, $params);

        return $this->successResponse([
            'orders' => $orders,
            'pagination' => [
                'total' => (int)$total,
                'page' => $page,
                'limit' => $limit,
                'total_pages' => ceil($total / $limit)
            ]
        ]);
    }

    /**
     * Update order
     */
    private function updateOrder($orderId) {
        $input = json_decode(file_get_contents('php://input'), true);

        // Get existing order
        $order = $this->db->fetchOne("SELECT * FROM orders WHERE id = ?", [$orderId]);
        if (!$order) {
            return $this->errorResponse('Order not found', 404);
        }

        // Prepare update data
        $updateData = [];
        $allowedFields = [
            'status', 'payment_status', 'delivery_date', 'delivery_time_slot',
            'delivery_address', 'delivery_city', 'delivery_postcode',
            'special_instructions', 'internal_notes'
        ];

        foreach ($allowedFields as $field) {
            if (isset($input[$field])) {
                $updateData[$field] = $this->sanitize($input[$field]);
            }
        }

        // Handle status change
        if (isset($input['status']) && $input['status'] !== $order['status']) {
            $updateData['status'] = $input['status'];

            // Set timestamps based on status
            if ($input['status'] === 'confirmed') {
                $updateData['confirmed_at'] = date('Y-m-d H:i:s');
            } elseif ($input['status'] === 'delivered') {
                $updateData['delivered_at'] = date('Y-m-d H:i:s');
            } elseif ($input['status'] === 'cancelled') {
                $updateData['cancelled_at'] = date('Y-m-d H:i:s');
                $updateData['cancellation_reason'] = $this->sanitize($input['cancellation_reason'] ?? '');
            }
        }

        if (empty($updateData)) {
            return $this->errorResponse('No valid fields to update', 400);
        }

        $this->db->update('orders', $updateData, 'id = :id', ['id' => $orderId]);

        return $this->successResponse([
            'message' => 'Order updated successfully',
            'order_id' => $orderId
        ]);
    }

    /**
     * Cancel order
     */
    private function cancelOrder($orderId) {
        $input = json_decode(file_get_contents('php://input'), true);

        $order = $this->db->fetchOne("SELECT * FROM orders WHERE id = ?", [$orderId]);
        if (!$order) {
            return $this->errorResponse('Order not found', 404);
        }

        // Check if order can be cancelled
        if (in_array($order['status'], ['delivered', 'cancelled'])) {
            return $this->errorResponse('Order cannot be cancelled', 400);
        }

        $this->db->update('orders', [
            'status' => 'cancelled',
            'cancelled_at' => date('Y-m-d H:i:s'),
            'cancellation_reason' => $this->sanitize($input['reason'] ?? 'Cancelled by customer')
        ], 'id = :id', ['id' => $orderId]);

        return $this->successResponse([
            'message' => 'Order cancelled successfully',
            'order_id' => $orderId
        ]);
    }

    /**
     * Find or create customer
     */
    private function findOrCreateCustomer($data) {
        // Try to find existing customer by phone
        $customer = $this->db->fetchOne(
            "SELECT id FROM customers WHERE phone = ?",
            [$data['phone']]
        );

        if ($customer) {
            // Update customer info
            $this->db->update('customers', [
                'full_name' => $data['full_name'],
                'email' => $data['email'],
                'address' => $data['address'],
                'city' => $data['city'],
                'postcode' => $data['postcode']
            ], 'id = :id', ['id' => $customer['id']]);

            return $customer['id'];
        }

        // Create new customer
        return $this->db->insert('customers', $data);
    }

    /**
     * Generate order number
     */
    private function generateOrderNumber() {
        $datePrefix = date('Ymd');
        $count = $this->db->fetchOne(
            "SELECT COUNT(*) as count FROM orders WHERE DATE(created_at) = CURDATE()"
        )['count'];

        return 'ORD' . $datePrefix . str_pad($count + 1, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Get setting value
     */
    private function getSetting($key, $default = null) {
        $setting = $this->db->fetchOne(
            "SELECT setting_value FROM settings WHERE setting_key = ?",
            [$key]
        );

        return $setting ? $setting['setting_value'] : $default;
    }

    /**
     * Sanitize input
     */
    private function sanitize($value) {
        if ($value === null) return null;
        return htmlspecialchars(trim($value), ENT_QUOTES, 'UTF-8');
    }

    /**
     * Success response
     */
    private function successResponse($data, $code = 200) {
        http_response_code($code);
        echo json_encode([
            'success' => true,
            'data' => $data
        ]);
        exit();
    }

    /**
     * Error response
     */
    private function errorResponse($message, $code = 400) {
        http_response_code($code);
        echo json_encode([
            'success' => false,
            'error' => $message
        ]);
        exit();
    }
}

// Run API
$api = new OrderAPI();
$api->handleRequest();
