<?php
/**
 * W Farming - CMS Dashboard
 * Main admin panel for managing orders, bookings, products, and customers
 */

session_start();
define('WFARMING', true);

// Include database configuration
require_once __DIR__ . '/../config/database.php';

// Check authentication
function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['user_role']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit();
    }
}

// Handle login
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'login') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username && $password) {
        $db = db();
        $user = $db->fetchOne(
            "SELECT * FROM users WHERE (username = ? OR email = ?) AND is_active = 1",
            [$username, $username]
        );

        if ($user && password_verify($password, $user['password_hash'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['user_name'] = $user['full_name'];

            // Update last login
            $db->update('users', ['last_login' => date('Y-m-d H:i:s')], 'id = :id', ['id' => $user['id']]);

            header('Location: index.php');
            exit();
        } else {
            $loginError = 'Invalid username or password';
        }
    } else {
        $loginError = 'Please enter username and password';
    }
}

// Handle logout
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: login.php');
    exit();
}

// If not logged in and not on login page, redirect
if (!isLoggedIn() && !isset($_GET['login'])) {
    header('Location: ?login=1');
    exit();
}

// Get dashboard data if logged in
$dashboardData = [];
if (isLoggedIn()) {
    $db = db();

    // Get order stats
    $dashboardData['orders'] = [
        'pending' => $db->fetchOne("SELECT COUNT(*) as count FROM orders WHERE status = 'pending'")['count'],
        'today' => $db->fetchOne("SELECT COUNT(*) as count FROM orders WHERE DATE(created_at) = CURDATE()")['count'],
        'total_revenue' => $db->fetchOne("SELECT COALESCE(SUM(total_amount), 0) as total FROM orders WHERE status = 'delivered'")['total'],
        'recent' => $db->fetchAll("SELECT o.*, c.full_name FROM orders o JOIN customers c ON o.customer_id = c.id ORDER BY o.created_at DESC LIMIT 5")
    ];

    // Get booking stats
    $dashboardData['bookings'] = [
        'pending' => $db->fetchOne("SELECT COUNT(*) as count FROM farm_bookings WHERE status = 'pending'")['count'],
        'upcoming' => $db->fetchOne("SELECT COUNT(*) as count FROM farm_bookings WHERE visit_date >= CURDATE() AND status = 'confirmed'")['count'],
        'recent' => $db->fetchAll("SELECT fb.*, c.full_name FROM farm_bookings fb JOIN customers c ON fb.customer_id = c.id ORDER BY fb.created_at DESC LIMIT 5")
    ];

    // Get customer stats
    $dashboardData['customers'] = [
        'total' => $db->fetchOne("SELECT COUNT(*) as count FROM customers")['count'],
        'new_this_month' => $db->fetchOne("SELECT COUNT(*) as count FROM customers WHERE MONTH(created_at) = MONTH(CURDATE())")['count']
    ];

    // Get notifications
    $dashboardData['notifications'] = $db->fetchAll(
        "SELECT * FROM notifications WHERE (user_id IS NULL OR user_id = ?) AND is_read = 0 ORDER BY created_at DESC LIMIT 10",
        [$_SESSION['user_id']]
    );
}

// Handle page routing
$page = $_GET['page'] ?? 'dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>W Farming CMS - <?= ucfirst($page) ?></title>
    <style>
        :root {
            --primary: #1a4d2e;
            --primary-light: #2d6a3e;
            --accent: #d4a86a;
            --accent-light: #e8c99f;
            --bg: #f5f5f5;
            --white: #ffffff;
            --text: #333333;
            --text-light: #666666;
            --border: #e0e0e0;
            --success: #28a745;
            --warning: #ffc107;
            --danger: #dc3545;
            --info: #17a2b8;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, sans-serif;
            background: var(--bg);
            color: var(--text);
            line-height: 1.6;
        }

        /* Login Page */
        .login-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);
        }

        .login-box {
            background: var(--white);
            padding: 40px;
            border-radius: 12px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            width: 100%;
            max-width: 400px;
        }

        .login-box h1 {
            color: var(--primary);
            margin-bottom: 10px;
            font-size: 28px;
        }

        .login-box p {
            color: var(--text-light);
            margin-bottom: 30px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--text);
        }

        .form-group input {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid var(--border);
            border-radius: 8px;
            font-size: 16px;
            transition: border-color 0.3s;
        }

        .form-group input:focus {
            outline: none;
            border-color: var(--primary);
        }

        .btn {
            display: inline-block;
            padding: 12px 24px;
            background: var(--primary);
            color: var(--white);
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 500;
            cursor: pointer;
            transition: background 0.3s;
            text-decoration: none;
        }

        .btn:hover {
            background: var(--primary-light);
        }

        .btn-block {
            display: block;
            width: 100%;
        }

        .btn-accent {
            background: var(--accent);
        }

        .btn-accent:hover {
            background: #c49558;
        }

        .btn-sm {
            padding: 8px 16px;
            font-size: 14px;
        }

        .alert {
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .alert-danger {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        /* Dashboard Layout */
        .dashboard {
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar */
        .sidebar {
            width: 260px;
            background: var(--primary);
            color: var(--white);
            padding: 20px 0;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
        }

        .sidebar-header {
            padding: 0 20px 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            margin-bottom: 20px;
        }

        .sidebar-header h2 {
            font-size: 22px;
            color: var(--accent-light);
        }

        .sidebar-header span {
            font-size: 12px;
            opacity: 0.7;
        }

        .nav-menu {
            list-style: none;
        }

        .nav-item {
            margin-bottom: 5px;
        }

        .nav-link {
            display: flex;
            align-items: center;
            padding: 12px 20px;
            color: rgba(255,255,255,0.8);
            text-decoration: none;
            transition: all 0.3s;
        }

        .nav-link:hover, .nav-link.active {
            background: rgba(255,255,255,0.1);
            color: var(--white);
        }

        .nav-link.active {
            border-left: 3px solid var(--accent);
        }

        .nav-icon {
            margin-right: 12px;
            font-size: 18px;
            width: 24px;
            text-align: center;
        }

        .nav-badge {
            margin-left: auto;
            background: var(--danger);
            color: var(--white);
            padding: 2px 8px;
            border-radius: 10px;
            font-size: 12px;
        }

        /* Main Content */
        .main-content {
            flex: 1;
            margin-left: 260px;
            padding: 20px 30px;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid var(--border);
        }

        .header h1 {
            font-size: 28px;
            color: var(--primary);
        }

        .header-actions {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            background: var(--primary);
            color: var(--white);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
        }

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: var(--white);
            padding: 24px;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }

        .stat-card h3 {
            font-size: 14px;
            color: var(--text-light);
            margin-bottom: 10px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .stat-card .value {
            font-size: 32px;
            font-weight: bold;
            color: var(--primary);
        }

        .stat-card .label {
            font-size: 14px;
            color: var(--text-light);
            margin-top: 5px;
        }

        .stat-card.accent .value {
            color: var(--accent);
        }

        .stat-card.success .value {
            color: var(--success);
        }

        .stat-card.warning .value {
            color: var(--warning);
        }

        /* Cards */
        .card {
            background: var(--white);
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            margin-bottom: 20px;
        }

        .card-header {
            padding: 20px 24px;
            border-bottom: 1px solid var(--border);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .card-header h2 {
            font-size: 18px;
            color: var(--text);
        }

        .card-body {
            padding: 24px;
        }

        /* Tables */
        .table {
            width: 100%;
            border-collapse: collapse;
        }

        .table th, .table td {
            padding: 12px 16px;
            text-align: left;
            border-bottom: 1px solid var(--border);
        }

        .table th {
            font-weight: 600;
            color: var(--text-light);
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .table tr:hover {
            background: #f9f9f9;
        }

        /* Status Badges */
        .badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
        }

        .badge-pending {
            background: #fff3cd;
            color: #856404;
        }

        .badge-confirmed {
            background: #d1ecf1;
            color: #0c5460;
        }

        .badge-processing {
            background: #e2e3f3;
            color: #383d7c;
        }

        .badge-ready {
            background: #d4edda;
            color: #155724;
        }

        .badge-delivered, .badge-completed {
            background: #c3e6cb;
            color: #155724;
        }

        .badge-cancelled {
            background: #f8d7da;
            color: #721c24;
        }

        /* Grid Layout */
        .grid-2 {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
        }

        /* Responsive */
        @media (max-width: 1024px) {
            .sidebar {
                width: 80px;
            }

            .sidebar-header h2, .sidebar-header span, .nav-link span {
                display: none;
            }

            .nav-link {
                justify-content: center;
            }

            .nav-icon {
                margin: 0;
            }

            .main-content {
                margin-left: 80px;
            }

            .grid-2 {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>

<?php if (!isLoggedIn()): ?>
<!-- Login Page -->
<div class="login-container">
    <div class="login-box">
        <h1>🌾 W Farming</h1>
        <p>Content Management System</p>

        <?php if (isset($loginError)): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($loginError) ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <input type="hidden" name="action" value="login">

            <div class="form-group">
                <label for="username">Username or Email</label>
                <input type="text" id="username" name="username" required placeholder="Enter username">
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required placeholder="Enter password">
            </div>

            <button type="submit" class="btn btn-block">Login</button>
        </form>

        <p style="margin-top: 20px; text-align: center; font-size: 14px; color: var(--text-light);">
            Default: admin / admin123
        </p>
    </div>
</div>

<?php else: ?>
<!-- Dashboard -->
<div class="dashboard">
    <!-- Sidebar -->
    <aside class="sidebar">
        <div class="sidebar-header">
            <h2>🌾 W Farming</h2>
            <span>CMS Dashboard</span>
        </div>

        <nav>
            <ul class="nav-menu">
                <li class="nav-item">
                    <a href="?page=dashboard" class="nav-link <?= $page === 'dashboard' ? 'active' : '' ?>">
                        <span class="nav-icon">📊</span>
                        <span>Dashboard</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="?page=orders" class="nav-link <?= $page === 'orders' ? 'active' : '' ?>">
                        <span class="nav-icon">📦</span>
                        <span>Orders</span>
                        <?php if ($dashboardData['orders']['pending'] > 0): ?>
                        <span class="nav-badge"><?= $dashboardData['orders']['pending'] ?></span>
                        <?php endif; ?>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="?page=bookings" class="nav-link <?= $page === 'bookings' ? 'active' : '' ?>">
                        <span class="nav-icon">🎫</span>
                        <span>Bookings</span>
                        <?php if ($dashboardData['bookings']['pending'] > 0): ?>
                        <span class="nav-badge"><?= $dashboardData['bookings']['pending'] ?></span>
                        <?php endif; ?>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="?page=products" class="nav-link <?= $page === 'products' ? 'active' : '' ?>">
                        <span class="nav-icon">🛒</span>
                        <span>Products</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="?page=customers" class="nav-link <?= $page === 'customers' ? 'active' : '' ?>">
                        <span class="nav-icon">👥</span>
                        <span>Customers</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="?page=reports" class="nav-link <?= $page === 'reports' ? 'active' : '' ?>">
                        <span class="nav-icon">📈</span>
                        <span>Reports</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="?page=settings" class="nav-link <?= $page === 'settings' ? 'active' : '' ?>">
                        <span class="nav-icon">⚙️</span>
                        <span>Settings</span>
                    </a>
                </li>
                <li class="nav-item" style="margin-top: 30px; border-top: 1px solid rgba(255,255,255,0.1); padding-top: 20px;">
                    <a href="?logout=1" class="nav-link">
                        <span class="nav-icon">🚪</span>
                        <span>Logout</span>
                    </a>
                </li>
            </ul>
        </nav>
    </aside>

    <!-- Main Content -->
    <main class="main-content">
        <header class="header">
            <h1><?= ucfirst($page) ?></h1>
            <div class="header-actions">
                <div class="user-info">
                    <div class="user-avatar"><?= strtoupper(substr($_SESSION['user_name'], 0, 1)) ?></div>
                    <span><?= htmlspecialchars($_SESSION['user_name']) ?></span>
                </div>
            </div>
        </header>

        <?php if ($page === 'dashboard'): ?>
        <!-- Dashboard Page -->
        <div class="stats-grid">
            <div class="stat-card">
                <h3>Pending Orders</h3>
                <div class="value"><?= $dashboardData['orders']['pending'] ?></div>
                <div class="label">Awaiting confirmation</div>
            </div>
            <div class="stat-card">
                <h3>Today's Orders</h3>
                <div class="value"><?= $dashboardData['orders']['today'] ?></div>
                <div class="label">New orders today</div>
            </div>
            <div class="stat-card accent">
                <h3>Pending Bookings</h3>
                <div class="value"><?= $dashboardData['bookings']['pending'] ?></div>
                <div class="label">Awaiting confirmation</div>
            </div>
            <div class="stat-card success">
                <h3>Total Revenue</h3>
                <div class="value">RM <?= number_format($dashboardData['orders']['total_revenue'], 2) ?></div>
                <div class="label">From delivered orders</div>
            </div>
        </div>

        <div class="grid-2">
            <div class="card">
                <div class="card-header">
                    <h2>Recent Orders</h2>
                    <a href="?page=orders" class="btn btn-sm">View All</a>
                </div>
                <div class="card-body">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Order #</th>
                                <th>Customer</th>
                                <th>Amount</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($dashboardData['orders']['recent'] as $order): ?>
                            <tr>
                                <td><?= htmlspecialchars($order['order_number']) ?></td>
                                <td><?= htmlspecialchars($order['full_name']) ?></td>
                                <td>RM <?= number_format($order['total_amount'], 2) ?></td>
                                <td><span class="badge badge-<?= $order['status'] ?>"><?= ucfirst($order['status']) ?></span></td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (empty($dashboardData['orders']['recent'])): ?>
                            <tr><td colspan="4" style="text-align: center; color: var(--text-light);">No orders yet</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2>Recent Bookings</h2>
                    <a href="?page=bookings" class="btn btn-sm">View All</a>
                </div>
                <div class="card-body">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Booking #</th>
                                <th>Customer</th>
                                <th>Date</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($dashboardData['bookings']['recent'] as $booking): ?>
                            <tr>
                                <td><?= htmlspecialchars($booking['booking_number']) ?></td>
                                <td><?= htmlspecialchars($booking['full_name']) ?></td>
                                <td><?= date('M d, Y', strtotime($booking['visit_date'])) ?></td>
                                <td><span class="badge badge-<?= $booking['status'] ?>"><?= ucfirst($booking['status']) ?></span></td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (empty($dashboardData['bookings']['recent'])): ?>
                            <tr><td colspan="4" style="text-align: center; color: var(--text-light);">No bookings yet</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="stats-grid" style="grid-template-columns: repeat(3, 1fr);">
            <div class="stat-card">
                <h3>Total Customers</h3>
                <div class="value"><?= $dashboardData['customers']['total'] ?></div>
                <div class="label">Registered customers</div>
            </div>
            <div class="stat-card">
                <h3>New This Month</h3>
                <div class="value"><?= $dashboardData['customers']['new_this_month'] ?></div>
                <div class="label">New customers</div>
            </div>
            <div class="stat-card">
                <h3>Upcoming Visits</h3>
                <div class="value"><?= $dashboardData['bookings']['upcoming'] ?></div>
                <div class="label">Confirmed bookings</div>
            </div>
        </div>

        <?php elseif ($page === 'orders'): ?>
        <!-- Orders Page -->
        <?php include __DIR__ . '/pages/orders.php'; ?>

        <?php elseif ($page === 'bookings'): ?>
        <!-- Bookings Page -->
        <?php include __DIR__ . '/pages/bookings.php'; ?>

        <?php elseif ($page === 'products'): ?>
        <!-- Products Page -->
        <?php include __DIR__ . '/pages/products.php'; ?>

        <?php elseif ($page === 'customers'): ?>
        <!-- Customers Page -->
        <?php include __DIR__ . '/pages/customers.php'; ?>

        <?php elseif ($page === 'reports'): ?>
        <!-- Reports Page -->
        <?php include __DIR__ . '/pages/reports.php'; ?>

        <?php elseif ($page === 'settings'): ?>
        <!-- Settings Page -->
        <?php include __DIR__ . '/pages/settings.php'; ?>

        <?php else: ?>
        <div class="card">
            <div class="card-body">
                <p>Page not found. <a href="?page=dashboard">Go to Dashboard</a></p>
            </div>
        </div>
        <?php endif; ?>
    </main>
</div>
<?php endif; ?>

</body>
</html>
