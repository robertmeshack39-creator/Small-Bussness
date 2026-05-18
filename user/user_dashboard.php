<?php
include "../php/auth.php";
include "../config/db.php";

// Check if user is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'user') {
    header("Location: ../login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];

// Get user info
$user_query = mysqli_query($conn, "SELECT * FROM users WHERE id = $user_id");
$user = mysqli_fetch_assoc($user_query);

// Get user's sales statistics
$total_sales = mysqli_fetch_assoc(mysqli_query($conn, 
    "SELECT COUNT(*) as count, COALESCE(SUM(total), 0) as total 
     FROM sales WHERE user_id = $user_id"
));

// Get today's sales
$today_sales = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COALESCE(SUM(total), 0) as total 
     FROM sales 
     WHERE user_id = $user_id AND DATE(sale_date) = CURDATE()"
));

// Get recent sales (last 5)
$recent_sales = mysqli_query($conn,
    "SELECT s.*, p.name as product_name 
     FROM sales s
     JOIN products p ON s.product_id = p.id
     WHERE s.user_id = $user_id
     ORDER BY s.sale_date DESC 
     LIMIT 5"
);

// Get total products count
$products_count = mysqli_fetch_assoc(mysqli_query($conn, 
    "SELECT COUNT(*) as total FROM products"
));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Dashboard</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background: #0f172a;
            color: #e5e7eb;
            font-family: 'Inter', 'Segoe UI', sans-serif;
            min-height: 100vh;
        }

        /* Navbar */
        .navbar {
            background: #1e293b;
            padding: 15px 30px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            border-bottom: 1px solid #334155;
            position: fixed;
            width: 100%;
            top: 0;
            z-index: 1000;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .navbar-left {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .back-btn {
            background: #334155;
            color: white;
            width: 40px;
            height: 40px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            transition: all 0.3s;
            border: 1px solid #475569;
        }

        .back-btn:hover {
            background: #22c55e;
            transform: translateX(-3px);
        }

        .back-btn i {
            font-size: 18px;
        }

        .navbar-brand {
            color: #38bdf8;
            font-weight: 700;
            font-size: 24px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .navbar-brand i {
            background: #38bdf8;
            color: white;
            padding: 8px;
            border-radius: 10px;
        }

        .user-badge {
            background: #22c55e;
            color: white;
            padding: 5px 12px;
            border-radius: 50px;
            font-size: 12px;
            font-weight: 600;
            margin-left: 10px;
        }

        .user-menu {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 10px;
            background: #334155;
            padding: 8px 16px;
            border-radius: 50px;
            border: 1px solid #475569;
        }

        .user-info i {
            color: #38bdf8;
            font-size: 18px;
        }

        .user-info span {
            color: white;
            font-weight: 500;
        }

        /* Sidebar */
        .sidebar {
            width: 280px;
            height: calc(100vh - 80px);
            background: #1e293b;
            position: fixed;
            left: 0;
            top: 80px;
            border-right: 1px solid #334155;
            padding: 20px;
            overflow-y: auto;
            z-index: 999;
        }

        .sidebar-menu {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .sidebar-item {
            margin-bottom: 5px;
        }

        .sidebar-link {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 15px;
            color: #94a3b8;
            text-decoration: none;
            border-radius: 10px;
            transition: all 0.3s;
            font-weight: 500;
        }

        .sidebar-link:hover {
            background: #334155;
            color: #22c55e;
            transform: translateX(5px);
        }

        .sidebar-link.active {
            background: #334155;
            color: #22c55e;
            border-left: 3px solid #22c55e;
        }

        .sidebar-link i {
            font-size: 18px;
            width: 25px;
        }

        /* Logout button in sidebar - at the bottom */
        .sidebar-footer {
            position: absolute;
            bottom: 20px;
            left: 20px;
            right: 20px;
        }

        .logout-sidebar {
            background: #ef4444;
            color: white;
            padding: 12px 15px;
            border-radius: 10px;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 12px;
            transition: all 0.3s;
            border: 1px solid #b91c1c;
            font-weight: 500;
        }

        .logout-sidebar:hover {
            background: #b91c1c;
            transform: translateY(-2px);
        }

        .logout-sidebar i {
            font-size: 18px;
            width: 25px;
        }

        /* Main Content */
        .main-content {
            margin-left: 300px;
            margin-top: 80px;
            padding: 30px;
        }

        /* Welcome Card */
        .welcome-card {
            background: #1e293b;
            border-radius: 16px;
            padding: 25px 30px;
            margin-bottom: 30px;
            border: 1px solid #334155;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-left: 5px solid #22c55e;
        }

        .welcome-text h3 {
            color: white;
            font-size: 24px;
            margin: 0 0 5px 0;
            font-weight: 600;
        }

        .welcome-text h3 span {
            color: #22c55e;
        }

        .welcome-text p {
            color: #94a3b8;
            margin: 0;
            font-size: 14px;
        }

        .date-badge {
            background: #334155;
            padding: 10px 20px;
            border-radius: 50px;
            color: #94a3b8;
            border: 1px solid #475569;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .date-badge i {
            color: #22c55e;
        }

        /* Statistics Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: #1e293b;
            border-radius: 16px;
            padding: 25px;
            border: 1px solid #334155;
            transition: all 0.3s;
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #22c55e, #38bdf8);
        }

        .stat-card:hover {
            transform: translateY(-5px);
            border-color: #22c55e;
            box-shadow: 0 10px 20px rgba(34,197,94,0.2);
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            background: rgba(34,197,94,0.1);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 15px;
        }

        .stat-icon i {
            font-size: 24px;
            color: #22c55e;
        }

        .stat-label {
            color: #94a3b8;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .stat-value {
            color: white;
            font-size: 28px;
            font-weight: 700;
            margin: 5px 0;
        }

        .stat-sub {
            color: #22c55e;
            font-size: 13px;
        }

        /* Quick Actions */
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
            margin-bottom: 30px;
        }

        .action-card {
            background: #1e293b;
            border-radius: 12px;
            padding: 20px;
            text-decoration: none;
            color: white;
            display: flex;
            align-items: center;
            gap: 15px;
            border: 1px solid #334155;
            transition: all 0.3s;
        }

        .action-card:hover {
            transform: translateY(-3px);
            border-color: #22c55e;
            background: #2d3b4f;
        }

        .action-icon {
            width: 50px;
            height: 50px;
            background: rgba(34,197,94,0.1);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: #22c55e;
        }

        .action-info h5 {
            margin: 0 0 5px 0;
            font-size: 16px;
            font-weight: 600;
        }

        .action-info p {
            margin: 0;
            color: #94a3b8;
            font-size: 12px;
        }

        /* Activity Card */
        .activity-card {
            background: #1e293b;
            border-radius: 16px;
            padding: 25px;
            border: 1px solid #334155;
            margin-bottom: 30px;
        }

        .activity-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid #334155;
        }

        .activity-header h5 {
            margin: 0;
            color: white;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 18px;
        }

        .activity-header h5 i {
            color: #22c55e;
        }

        .view-link {
            color: #22c55e;
            text-decoration: none;
            font-size: 14px;
        }

        .activity-list {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .activity-item {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 15px 0;
            border-bottom: 1px solid #334155;
        }

        .activity-item:last-child {
            border-bottom: none;
        }

        .activity-icon {
            width: 40px;
            height: 40px;
            background: #334155;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #22c55e;
        }

        .activity-details {
            flex: 1;
        }

        .activity-details h6 {
            margin: 0 0 5px 0;
            color: white;
            font-size: 15px;
        }

        .activity-details p {
            margin: 0;
            color: #94a3b8;
            font-size: 12px;
        }

        .activity-amount {
            font-weight: 600;
            color: #22c55e;
        }

        /* Info Card */
        .info-card {
            background: #1e293b;
            border-radius: 12px;
            padding: 20px;
            border: 1px solid #334155;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .info-item {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .info-item i {
            color: #22c55e;
        }

        .info-item span {
            color: #94a3b8;
        }

        .info-item strong {
            color: white;
            margin-left: 5px;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
                top: 0;
                padding-bottom: 80px;
            }

            .sidebar-footer {
                position: relative;
                bottom: auto;
                left: auto;
                right: auto;
                margin-top: 20px;
            }

            .main-content {
                margin-left: 0;
            }

            .stats-grid,
            .quick-actions {
                grid-template-columns: 1fr;
            }

            .welcome-card {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }

            .info-card {
                flex-direction: column;
                gap: 15px;
            }
        }
    </style>
</head>
<body>

    <!-- Navbar -->
    <div class="navbar">
        <div class="navbar-left">
            <a href="user_dashboard.php" class="back-btn" title="Refresh Dashboard">
                <i class="fas fa-sync-alt"></i>
            </a>
            <div class="navbar-brand">
                <i class="fas fa-store"></i>
                User Panel
                <span class="user-badge">Muhumudumu</span>
            </div>
        </div>
        <div class="user-menu">
            <div class="user-info">
                <i class="fas fa-user-circle"></i>
                <span><?= htmlspecialchars($user['full_name'] ?? $username) ?></span>
            </div>
            <!-- Logout button imeondolewa hapa -->
        </div>
    </div>

    <!-- Sidebar -->
    <div class="sidebar">
        <ul class="sidebar-menu">
            <li class="sidebar-item">
                <a href="user_dashboard.php" class="sidebar-link active">
                    <i class="fas fa-home"></i>
                    Dashboard
                </a>
            </li>
            <li class="sidebar-item">
                <a href="view_products.php" class="sidebar-link">
                    <i class="fas fa-boxes"></i>
                    View Products
                </a>
            </li>
            <li class="sidebar-item">
                <a href="view_sales.php" class="sidebar-link">
                    <i class="fas fa-shopping-cart"></i>
                    My Sales
                </a>
            </li>
            <li class="sidebar-item">
                <a href="add_sales.php" class="sidebar-link">
                    <i class="fas fa-plus-circle"></i>
                    Add Sale
                </a>
            </li>
            <li class="sidebar-item">
                <a href="my_report.php" class="sidebar-link">
                    <i class="fas fa-chart-bar"></i>
                    My Reports
                </a>
            </li>
    
        </ul>

        <!-- Logout Button kwenye Sidebar (chini) -->
        <div class="sidebar-footer">
            <a href="../php/logout.php" class="logout-sidebar">
                <i class="fas fa-sign-out-alt"></i>
                Logout
            </a>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Welcome Card -->
        <div class="welcome-card">
            <div class="welcome-text">
                <h3>Welcome back, <span><?= htmlspecialchars($user['full_name'] ?? $username) ?></span>! 👋</h3>
                <p>Here's what's happening with your account today.</p>
            </div>
            <div class="date-badge">
                <i class="far fa-calendar-alt"></i>
                <?= date('l, F j, Y') ?>
            </div>
        </div>

        <!-- Statistics -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-shopping-cart"></i>
                </div>
                <div class="stat-label">Total Sales</div>
                <div class="stat-value"><?= $total_sales['count'] ?></div>
                <div class="stat-sub">transactions</div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-money-bill"></i>
                </div>
                <div class="stat-label">Total Revenue</div>
                <div class="stat-value">TSh <?= number_format($total_sales['total'], 0) ?></div>
                <div class="stat-sub">all time</div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-chart-line"></i>
                </div>
                <div class="stat-label">Today's Sales</div>
                <div class="stat-value">TSh <?= number_format($today_sales['total'], 0) ?></div>
                <div class="stat-sub"><?= date('M d') ?></div>
            </div>
        </div>

        <!-- Quick Actions -->
        <h5 class="mb-3" style="color: white;">
            <i class="fas fa-bolt me-2" style="color: #22c55e;"></i>
            Quick Actions
        </h5>
        <div class="quick-actions">
            <a href="add_sales.php" class="action-card">
                <div class="action-icon">
                    <i class="fas fa-cart-plus"></i>
                </div>
                <div class="action-info">
                    <h5>New Sale</h5>
                    <p>Record a transaction</p>
                </div>
            </a>

            <a href="view_products.php" class="action-card">
                <div class="action-icon">
                    <i class="fas fa-boxes"></i>
                </div>
                <div class="action-info">
                    <h5>View Products</h5>
                    <p>Check available stock</p>
                </div>
            </a>

            <a href="view_sales.php" class="action-card">
                <div class="action-icon">
                    <i class="fas fa-history"></i>
                </div>
                <div class="action-info">
                    <h5>Sales History</h5>
                    <p>View your sales</p>
                </div>
            </a>

            <a href="my_reports.php" class="action-card">
                <div class="action-icon">
                    <i class="fas fa-file-alt"></i>
                </div>
                <div class="action-info">
                    <h5>My Reports</h5>
                    <p>View sales reports</p>
                </div>
            </a>
        </div>

        <!-- Recent Activity -->
        <div class="activity-card">
            <div class="activity-header">
                <h5>
                    <i class="fas fa-history"></i>
                    Recent Sales Activity
                </h5>
                <a href="view_sales.php" class="view-link">View All <i class="fas fa-arrow-right ms-1"></i></a>
            </div>
            
            <?php if (mysqli_num_rows($recent_sales) > 0): ?>
            <ul class="activity-list">
                <?php while($sale = mysqli_fetch_assoc($recent_sales)): ?>
                <li class="activity-item">
                    <div class="activity-icon">
                        <i class="fas fa-shopping-bag"></i>
                    </div>
                    <div class="activity-details">
                        <h6><?= htmlspecialchars($sale['product_name']) ?></h6>
                        <p>
                            <i class="far fa-clock"></i> <?= date('M d, H:i', strtotime($sale['sale_date'])) ?>
                            · Qty: <?= $sale['quantity'] ?>
                        </p>
                    </div>
                    <div class="activity-amount">
                        TSh <?= number_format($sale['total'], 0) ?>
                    </div>
                </li>
                <?php endwhile; ?>
            </ul>
            <?php else: ?>
            <p class="text-center text-muted py-4">No sales activity yet</p>
            <?php endif; ?>
        </div>

        <!-- User Info Card -->
        <div class="info-card">
            <div class="info-item">
                <i class="fas fa-id-card"></i>
                <span>User ID: <strong>#<?= $user['id'] ?></strong></span>
            </div>
            <div class="info-item">
                <i class="fas fa-user-tag"></i>
                <span>Account Type: <strong>Muhumudumu</strong></span>
            </div>
            <div class="info-item">
                <i class="fas fa-calendar-alt"></i>
                <span>Member Since: <strong><?= date('F Y', strtotime($user['created_at'] ?? 'now')) ?></strong></span>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Active link highlighting
        document.querySelectorAll('.sidebar-link').forEach(link => {
            link.addEventListener('click', function() {
                document.querySelectorAll('.sidebar-link').forEach(l => l.classList.remove('active'));
                this.classList.add('active');
            });
        });
    </script>

</body>
</html>