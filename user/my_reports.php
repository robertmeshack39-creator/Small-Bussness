<?php
session_start();
include "../config/db.php";

// Check if user is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'user') {
    header("Location: ../login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];

// Get user info for display
$user_query = mysqli_query($conn, "SELECT * FROM users WHERE id = $user_id");
$user = mysqli_fetch_assoc($user_query);

// Get date filter
$filter_type = isset($_GET['filter']) ? $_GET['filter'] : 'today';
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-d');
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');

// Build WHERE clause based on filter
$where_clause = "s.user_id = $user_id";

switch($filter_type) {
    case 'today':
        $where_clause .= " AND DATE(s.sale_date) = CURDATE()";
        $report_title = "Ripoti ya Leo (" . date('d/m/Y') . ")";
        break;
    case 'yesterday':
        $where_clause .= " AND DATE(s.sale_date) = DATE_SUB(CURDATE(), INTERVAL 1 DAY)";
        $report_title = "Ripoti ya Jana (" . date('d/m/Y', strtotime('-1 day')) . ")";
        break;
    case 'this_week':
        $where_clause .= " AND YEARWEEK(s.sale_date) = YEARWEEK(CURDATE())";
        $report_title = "Ripoti ya Wiki Hii";
        break;
    case 'this_month':
        $where_clause .= " AND MONTH(s.sale_date) = MONTH(CURDATE()) AND YEAR(s.sale_date) = YEAR(CURDATE())";
        $report_title = "Ripoti ya Mwezi Huu (" . date('F Y') . ")";
        break;
    case 'custom':
        $where_clause .= " AND DATE(s.sale_date) BETWEEN '$start_date' AND '$end_date'";
        $report_title = "Ripoti ya Tarehe " . date('d/m/Y', strtotime($start_date)) . " hadi " . date('d/m/Y', strtotime($end_date));
        break;
    default:
        $where_clause .= " AND DATE(s.sale_date) = CURDATE()";
        $report_title = "Ripoti ya Leo (" . date('d/m/Y') . ")";
}

// Get sales summary
$summary_query = "SELECT 
                    COUNT(*) as total_sales,
                    COALESCE(SUM(s.quantity), 0) as total_items,
                    COALESCE(SUM(s.total), 0) as total_amount,
                    COUNT(DISTINCT s.product_id) as unique_products
                  FROM sales s
                  WHERE $where_clause";
$summary = mysqli_fetch_assoc(mysqli_query($conn, $summary_query));

// Get sales by payment method
$payment_query = "SELECT 
                    s.payment_method,
                    COUNT(*) as count,
                    COALESCE(SUM(s.total), 0) as total
                  FROM sales s
                  WHERE $where_clause
                  GROUP BY s.payment_method";
$payment_methods = mysqli_query($conn, $payment_query);

// Get daily sales for the period
$daily_query = "SELECT 
                  DATE(s.sale_date) as sale_date,
                  COUNT(*) as sales_count,
                  COALESCE(SUM(s.total), 0) as daily_total
                FROM sales s
                WHERE $where_clause
                GROUP BY DATE(s.sale_date)
                ORDER BY sale_date DESC";
$daily_sales = mysqli_query($conn, $daily_query);

// Get top products for this user
$top_products_query = "SELECT 
                          p.name,
                          COUNT(*) as sales_count,
                          SUM(s.quantity) as total_quantity,
                          COALESCE(SUM(s.total), 0) as total_revenue
                        FROM sales s
                        JOIN products p ON s.product_id = p.id
                        WHERE $where_clause
                        GROUP BY s.product_id
                        ORDER BY total_revenue DESC
                        LIMIT 10";
$top_products = mysqli_query($conn, $top_products_query);

// Get all products (for general report)
$all_products = mysqli_query($conn, "SELECT * FROM products ORDER BY name ASC");

// Get all sales for detailed view
$all_sales = mysqli_query($conn, 
    "SELECT s.*, p.name as product_name 
     FROM sales s
     JOIN products p ON s.product_id = p.id
     WHERE $where_clause
     ORDER BY s.sale_date DESC"
);

// Handle Excel Export
if (isset($_GET['export']) && $_GET['export'] == 'excel') {
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="my_report_' . date('Y-m-d') . '.xls"');
    
    echo '<html><head><meta charset="UTF-8"><title>My Report</title></head><body>';
    echo '<h2>Ripoti Yangu - ' . $report_title . '</h2>';
    echo '<h4>Imetolewa: ' . date('Y-m-d H:i:s') . '</h4>';
    
    // Summary
    echo '<h3>Muhtasari</h3>';
    echo '<table border="1" cellpadding="5">';
    echo '<tr><th>Mauzo</th><td>' . $summary['total_sales'] . '</td></tr>';
    echo '<tr><th>Bidhaa</th><td>' . $summary['total_items'] . '</td></tr>';
    echo '<tr><th>Jumla</th><td>TSh ' . number_format($summary['total_amount'], 0) . '</td></tr>';
    echo '<tr><th>Bidhaa Mbalimbali</th><td>' . $summary['unique_products'] . '</td></tr>';
    echo '</table>';
    
    // Payment Methods
    echo '<h3>Njia za Malipo</h3>';
    echo '<table border="1" cellpadding="5">';
    echo '<tr><th>Njia</th><th>Idadi</th><th>Jumla</th></tr>';
    mysqli_data_seek($payment_methods, 0);
    while($pm = mysqli_fetch_assoc($payment_methods)) {
        echo '<tr>';
        echo '<td>' . $pm['payment_method'] . '</td>';
        echo '<td>' . $pm['count'] . '</td>';
        echo '<td>TSh ' . number_format($pm['total'], 0) . '</td>';
        echo '</tr>';
    }
    echo '</table>';
    
    // Top Products
    echo '<h3>Bidhaa Bora</h3>';
    echo '<table border="1" cellpadding="5">';
    echo '<tr><th>Bidhaa</th><th>Mauzo</th><th>Idadi</th><th>Mapato</th></tr>';
    mysqli_data_seek($top_products, 0);
    while($tp = mysqli_fetch_assoc($top_products)) {
        echo '<tr>';
        echo '<td>' . $tp['name'] . '</td>';
        echo '<td>' . $tp['sales_count'] . '</td>';
        echo '<td>' . $tp['total_quantity'] . '</td>';
        echo '<td>TSh ' . number_format($tp['total_revenue'], 0) . '</td>';
        echo '</tr>';
    }
    echo '</table>';
    
    // Daily Sales
    echo '<h3>Mauzo kwa Siku</h3>';
    echo '<table border="1" cellpadding="5">';
    echo '<tr><th>Tarehe</th><th>Mauzo</th><th>Jumla</th></tr>';
    mysqli_data_seek($daily_sales, 0);
    while($ds = mysqli_fetch_assoc($daily_sales)) {
        echo '<tr>';
        echo '<td>' . $ds['sale_date'] . '</td>';
        echo '<td>' . $ds['sales_count'] . '</td>';
        echo '<td>TSh ' . number_format($ds['daily_total'], 0) . '</td>';
        echo '</tr>';
    }
    echo '</table>';
    
    echo '</body></html>';
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ripoti Zangu - Muhudumu</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <!-- DataTables -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap5.min.css">
    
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

        /* Navbar - Consistent with Dashboard */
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

        .back-btn-nav {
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

        .back-btn-nav:hover {
            background: #22c55e;
            transform: translateX(-3px);
        }

        .back-btn-nav i {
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

        /* Sidebar - Consistent with Dashboard */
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

        /* Sidebar Footer for Logout */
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

        /* Page Header */
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
        }

        .page-header h2 {
            color: white;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 24px;
        }

        .page-header h2 i {
            color: #22c55e;
            background: rgba(34,197,94,0.1);
            padding: 8px;
            border-radius: 8px;
        }

        .back-btn {
            background: #334155;
            color: white;
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: 0.3s;
        }

        .back-btn:hover {
            background: #22c55e;
        }

        /* Filter Section */
        .filter-section {
            background: #1e293b;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 25px;
            border: 1px solid #334155;
        }

        .filter-title {
            color: #22c55e;
            font-size: 16px;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .filter-grid {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            align-items: flex-end;
        }

        .filter-item {
            flex: 1;
            min-width: 150px;
        }

        .filter-item label {
            display: block;
            margin-bottom: 5px;
            color: #94a3b8;
            font-size: 13px;
        }

        .filter-select, .filter-input {
            width: 100%;
            padding: 10px;
            background: #334155;
            border: 1px solid #475569;
            border-radius: 6px;
            color: white;
        }

        .filter-btn {
            background: #22c55e;
            color: white;
            border: none;
            padding: 10px 25px;
            border-radius: 6px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .export-btn {
            background: #f59e0b;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 6px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        /* Report Title */
        .report-title {
            background: #1e293b;
            border: 1px solid #22c55e;
            border-radius: 8px;
            padding: 15px 20px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .report-title i {
            color: #22c55e;
            font-size: 20px;
        }

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: #1e293b;
            border-radius: 12px;
            padding: 20px;
            border: 1px solid #334155;
            display: flex;
            align-items: center;
            gap: 15px;
            transition: all 0.3s;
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
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #22c55e;
            font-size: 24px;
        }

        .stat-info h3 {
            margin: 0;
            color: white;
            font-size: 24px;
            font-weight: 700;
        }

        .stat-info p {
            margin: 5px 0 0;
            color: #94a3b8;
            font-size: 13px;
        }

        /* Charts Row */
        .charts-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 25px;
        }

        .chart-card {
            background: #1e293b;
            border-radius: 12px;
            padding: 20px;
            border: 1px solid #334155;
        }

        .chart-card h5 {
            color: white;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .chart-card h5 i {
            color: #22c55e;
        }

        .chart-container {
            height: 250px;
        }

        /* Tables */
        .table-card {
            background: #1e293b;
            border-radius: 12px;
            padding: 20px;
            border: 1px solid #334155;
            margin-bottom: 25px;
        }

        .table-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }

        .table-header h5 {
            color: white;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .badge-info {
            background: #22c55e;
            color: white;
            padding: 3px 10px;
            border-radius: 50px;
            font-size: 12px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            background: #334155;
            color: white;
            padding: 12px;
            text-align: left;
        }

        td {
            padding: 10px 12px;
            border-bottom: 1px solid #334155;
        }

        tr:hover {
            background: #2d3b4f;
        }

        .payment-badge {
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 12px;
        }

        .badge-cash {
            background: rgba(34,197,94,0.2);
            color: #22c55e;
        }

        .badge-card {
            background: rgba(59,130,246,0.2);
            color: #3b82f6;
        }

        .badge-mpesa {
            background: rgba(245,158,11,0.2);
            color: #f59e0b;
        }

        .amount {
            color: #22c55e;
            font-weight: 600;
        }

        /* Tabs */
        .report-tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            border-bottom: 1px solid #334155;
            padding-bottom: 10px;
        }

        .tab-btn {
            background: transparent;
            border: none;
            color: #94a3b8;
            padding: 10px 20px;
            border-radius: 8px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: 0.3s;
        }

        .tab-btn:hover {
            background: #334155;
            color: white;
        }

        .tab-btn.active {
            background: #22c55e;
            color: white;
        }

        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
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
            .charts-row {
                grid-template-columns: 1fr;
            }

            .filter-grid {
                flex-direction: column;
            }

            .filter-item {
                width: 100%;
            }
        }
    </style>
</head>
<body>

    <!-- Navbar - Consistent with Dashboard -->
    <div class="navbar">
        <div class="navbar-left">
            <a href="user_dashboard.php" class="back-btn-nav" title="Back to Dashboard">
                <i class="fas fa-arrow-left"></i>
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
        </div>
    </div>

    <!-- Sidebar - Consistent with Dashboard -->
    <div class="sidebar">
        <ul class="sidebar-menu">
            <li class="sidebar-item">
                <a href="user_dashboard.php" class="sidebar-link">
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
                <a href="my_reports.php" class="sidebar-link active">
                    <i class="fas fa-chart-bar"></i>
                    My Reports
                </a>
            </li>
        </ul>

        <!-- Logout Button in Sidebar -->
        <div class="sidebar-footer">
            <a href="../php/logout.php" class="logout-sidebar">
                <i class="fas fa-sign-out-alt"></i>
                Logout
            </a>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Page Header -->
        <div class="page-header">
            <h2>
                <i class="fas fa-chart-bar"></i>
                Ripoti Zangu
            </h2>
            <a href="user_dashboard.php" class="back-btn">
                <i class="fas fa-arrow-left"></i> Nyumbani
            </a>
        </div>

        <!-- Filter Section -->
        <div class="filter-section">
            <div class="filter-title">
                <i class="fas fa-filter"></i>
                Chagua Kipindi cha Ripoti
            </div>
            <form method="GET" class="filter-grid">
                <div class="filter-item">
                    <label>Kipindi</label>
                    <select name="filter" class="filter-select" onchange="toggleCustomRange()">
                        <option value="today" <?= $filter_type == 'today' ? 'selected' : '' ?>>Leo</option>
                        <option value="yesterday" <?= $filter_type == 'yesterday' ? 'selected' : '' ?>>Jana</option>
                        <option value="this_week" <?= $filter_type == 'this_week' ? 'selected' : '' ?>>Wiki Hii</option>
                        <option value="this_month" <?= $filter_type == 'this_month' ? 'selected' : '' ?>>Mwezi Huu</option>
                        <option value="custom" <?= $filter_type == 'custom' ? 'selected' : '' ?>>Muda Maalum</option>
                    </select>
                </div>
                
                <div class="filter-item" id="startDateDiv" style="<?= $filter_type == 'custom' ? 'display:block' : 'display:none' ?>">
                    <label>Kuanzia</label>
                    <input type="date" name="start_date" class="filter-input" value="<?= $start_date ?>">
                </div>
                
                <div class="filter-item" id="endDateDiv" style="<?= $filter_type == 'custom' ? 'display:block' : 'display:none' ?>">
                    <label>Mpaka</label>
                    <input type="date" name="end_date" class="filter-input" value="<?= $end_date ?>">
                </div>
                
                <div class="filter-item">
                    <button type="submit" class="filter-btn">
                        <i class="fas fa-search"></i> Angalia
                    </button>
                </div>
                
                <div class="filter-item">
                    <a href="?export=excel&filter=<?= $filter_type ?>&start_date=<?= $start_date ?>&end_date=<?= $end_date ?>" class="export-btn">
                        <i class="fas fa-file-excel"></i> Export Excel
                    </a>
                </div>
            </form>
        </div>

        <!-- Report Title -->
        <div class="report-title">
            <i class="fas fa-info-circle"></i>
            <span><?= $report_title ?></span>
        </div>

        <!-- Statistics Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-shopping-cart"></i>
                </div>
                <div class="stat-info">
                    <h3><?= $summary['total_sales'] ?></h3>
                    <p>Jumla ya Mauzo</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-box"></i>
                </div>
                <div class="stat-info">
                    <h3><?= $summary['total_items'] ?></h3>
                    <p>Bidhaa Zilizouzwa</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-coins"></i>
                </div>
                <div class="stat-info">
                    <h3>TSh <?= number_format($summary['total_amount'], 0) ?></h3>
                    <p>Mapato Yote</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-th-large"></i>
                </div>
                <div class="stat-info">
                    <h3><?= $summary['unique_products'] ?></h3>
                    <p>Bidhaa Mbalimbali</p>
                </div>
            </div>
        </div>

        <!-- Report Tabs -->
        <div class="report-tabs">
            <button class="tab-btn active" onclick="showTab('sales')">
                <i class="fas fa-shopping-cart"></i> Mauzo
            </button>
            <button class="tab-btn" onclick="showTab('products')">
                <i class="fas fa-box"></i> Bidhaa
            </button>
            <button class="tab-btn" onclick="showTab('daily')">
                <i class="fas fa-calendar-alt"></i> Kwa Siku
            </button>
        </div>

        <!-- Sales Tab -->
        <div id="sales-tab" class="tab-content active">
            <!-- Payment Methods Chart -->
            <div class="charts-row">
                <div class="chart-card">
                    <h5>
                        <i class="fas fa-chart-pie"></i>
                        Njia za Malipo
                    </h5>
                    <div class="chart-container">
                        <canvas id="paymentChart"></canvas>
                    </div>
                </div>
                
                <div class="chart-card">
                    <h5>
                        <i class="fas fa-trophy"></i>
                        Bidhaa Bora (Kwa Mapato)
                    </h5>
                    <div class="chart-container">
                        <canvas id="topProductsChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- Payment Methods Table -->
            <div class="table-card">
                <div class="table-header">
                    <h5>
                        <i class="fas fa-credit-card"></i>
                        Njia za Malipo
                    </h5>
                </div>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Njia</th>
                                <th>Idadi</th>
                                <th>Jumla (TSh)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            mysqli_data_seek($payment_methods, 0);
                            while($pm = mysqli_fetch_assoc($payment_methods)): 
                            ?>
                            <tr>
                                <td>
                                    <span class="payment-badge badge-<?= 
                                        $pm['payment_method'] == 'Cash' ? 'cash' : 
                                        ($pm['payment_method'] == 'Card' ? 'card' : 'mpesa') 
                                    ?>">
                                        <?= $pm['payment_method'] ?>
                                    </span>
                                </td>
                                <td><?= $pm['count'] ?></td>
                                <td class="amount">TSh <?= number_format($pm['total'], 0) ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Detailed Sales Table -->
            <div class="table-card">
                <div class="table-header">
                    <h5>
                        <i class="fas fa-list-ul"></i>
                        Mauzo Kwa Undani
                    </h5>
                    <span class="badge-info"><?= mysqli_num_rows($all_sales) ?> Records</span>
                </div>
                <div class="table-responsive">
                    <table class="table table-dark" id="salesTable">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Tarehe</th>
                                <th>Bidhaa</th>
                                <th>Idadi</th>
                                <th>Bei</th>
                                <th>Jumla</th>
                                <th>Malipo</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($row = mysqli_fetch_assoc($all_sales)): ?>
                            <tr>
                                <td>#<?= $row['id'] ?></td>
                                <td><?= date('d/m/Y H:i', strtotime($row['sale_date'])) ?></td>
                                <td><?= htmlspecialchars($row['product_name']) ?></td>
                                <td><?= $row['quantity'] ?></td>
                                <td>TSh <?= number_format($row['total'] / $row['quantity'], 0) ?></td>
                                <td class="amount">TSh <?= number_format($row['total'], 0) ?></td>
                                <td>
                                    <span class="payment-badge badge-<?= 
                                        $row['payment_method'] == 'Cash' ? 'cash' : 
                                        ($row['payment_method'] == 'Card' ? 'card' : 'mpesa') 
                                    ?>">
                                        <?= $row['payment_method'] ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Products Tab -->
        <div id="products-tab" class="tab-content">
            <div class="table-card">
                <div class="table-header">
                    <h5>
                        <i class="fas fa-box"></i>
                        Bidhaa Zote
                    </h5>
                    <span class="badge-info"><?= mysqli_num_rows($all_products) ?> Products</span>
                </div>
                <div class="table-responsive">
                    <table class="table table-dark" id="productsTable">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Jina la Bidhaa</th>
                                <th>Bei (TSh)</th>
                                <th>Stock</th>
                                <th>Hali</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($row = mysqli_fetch_assoc($all_products)): 
                                $status = $row['stock'] > 10 ? 'Nzuri' : ($row['stock'] > 0 ? 'Chache' : 'Imeisha');
                                $status_class = $row['stock'] > 10 ? 'text-success' : ($row['stock'] > 0 ? 'text-warning' : 'text-danger');
                            ?>
                            <tr>
                                <td>#<?= $row['id'] ?></td>
                                <td><?= htmlspecialchars($row['name']) ?></td>
                                <td>TSh <?= number_format($row['price'], 0) ?></td>
                                <td><?= $row['stock'] ?></td>
                                <td class="<?= $status_class ?>">
                                    <i class="fas fa-<?= $row['stock'] > 10 ? 'check-circle' : ($row['stock'] > 0 ? 'exclamation-circle' : 'times-circle') ?>"></i>
                                    <?= $status ?>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Daily Tab -->
        <div id="daily-tab" class="tab-content">
            <div class="chart-card">
                <h5>
                    <i class="fas fa-chart-line"></i>
                    Mauzo kwa Siku
                </h5>
                <div class="chart-container" style="height: 300px;">
                    <canvas id="dailyChart"></canvas>
                </div>
            </div>

            <div class="table-card mt-3">
                <div class="table-header">
                    <h5>
                        <i class="fas fa-calendar-alt"></i>
                        Muhtasari wa Kila Siku
                    </h5>
                </div>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Tarehe</th>
                                <th>Mauzo</th>
                                <th>Jumla (TSh)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            mysqli_data_seek($daily_sales, 0);
                            while($ds = mysqli_fetch_assoc($daily_sales)): 
                            ?>
                            <tr>
                                <td><?= date('d/m/Y', strtotime($ds['sale_date'])) ?></td>
                                <td><?= $ds['sales_count'] ?></td>
                                <td class="amount">TSh <?= number_format($ds['daily_total'], 0) ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/dataTables.bootstrap5.min.js"></script>
    
    <script>
        // Initialize DataTables
        $(document).ready(function() {
            $('#salesTable').DataTable({
                pageLength: 10,
                order: [[0, 'desc']],
                language: {
                    search: "Tafuta:",
                    lengthMenu: "Onyesha _MENU_ records",
                    info: "Kuanzia _START_ hadi _END_ ya _TOTAL_"
                }
            });
            
            $('#productsTable').DataTable({
                pageLength: 10,
                order: [[0, 'asc']],
                language: {
                    search: "Tafuta:",
                    lengthMenu: "Onyesha _MENU_ bidhaa",
                    info: "Kuanzia _START_ hadi _END_ ya _TOTAL_"
                }
            });
        });

        // Tab functionality
        function showTab(tabName) {
            // Hide all tabs
            document.querySelectorAll('.tab-content').forEach(tab => {
                tab.classList.remove('active');
            });
            
            // Remove active class from all buttons
            document.querySelectorAll('.tab-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            
            // Show selected tab
            document.getElementById(tabName + '-tab').classList.add('active');
            
            // Add active class to clicked button
            event.target.closest('.tab-btn').classList.add('active');
        }

        // Show/hide custom date range
        function toggleCustomRange() {
            const filter = document.querySelector('select[name="filter"]').value;
            const startDiv = document.getElementById('startDateDiv');
            const endDiv = document.getElementById('endDateDiv');
            
            if (filter === 'custom') {
                startDiv.style.display = 'block';
                endDiv.style.display = 'block';
            } else {
                startDiv.style.display = 'none';
                endDiv.style.display = 'none';
            }
        }

        // Payment Methods Chart
        const paymentCtx = document.getElementById('paymentChart').getContext('2d');
        new Chart(paymentCtx, {
            type: 'doughnut',
            data: {
                labels: <?php 
                    $labels = [];
                    $values = [];
                    mysqli_data_seek($payment_methods, 0);
                    while($pm = mysqli_fetch_assoc($payment_methods)) {
                        $labels[] = $pm['payment_method'];
                        $values[] = $pm['total'];
                    }
                    echo json_encode($labels);
                ?>,
                datasets: [{
                    data: <?= json_encode($values) ?>,
                    backgroundColor: ['#22c55e', '#3b82f6', '#f59e0b'],
                    borderColor: '#1e293b',
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        labels: { color: '#e5e7eb' }
                    }
                }
            }
        });

        // Top Products Chart
        const topProductsCtx = document.getElementById('topProductsChart').getContext('2d');
        new Chart(topProductsCtx, {
            type: 'bar',
            data: {
                labels: <?php 
                    $labels = [];
                    $values = [];
                    mysqli_data_seek($top_products, 0);
                    while($tp = mysqli_fetch_assoc($top_products)) {
                        $labels[] = $tp['name'];
                        $values[] = $tp['total_revenue'];
                    }
                    echo json_encode($labels);
                ?>,
                datasets: [{
                    label: 'Mapato (TSh)',
                    data: <?= json_encode($values) ?>,
                    backgroundColor: '#22c55e',
                    borderRadius: 5
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    y: {
                        ticks: { color: '#94a3b8' },
                        grid: { color: 'rgba(255,255,255,0.1)' }
                    },
                    x: {
                        ticks: { color: '#94a3b8' }
                    }
                }
            }
        });

        // Daily Sales Chart
        const dailyCtx = document.getElementById('dailyChart').getContext('2d');
        new Chart(dailyCtx, {
            type: 'line',
            data: {
                labels: <?php 
                    $labels = [];
                    $values = [];
                    mysqli_data_seek($daily_sales, 0);
                    while($ds = mysqli_fetch_assoc($daily_sales)) {
                        $labels[] = date('d/m', strtotime($ds['sale_date']));
                        $values[] = $ds['daily_total'];
                    }
                    echo json_encode(array_reverse($labels));
                ?>,
                datasets: [{
                    label: 'Mauzo kwa Siku',
                    data: <?= json_encode(array_reverse($values)) ?>,
                    borderColor: '#22c55e',
                    backgroundColor: 'rgba(34,197,94,0.1)',
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    y: {
                        ticks: { color: '#94a3b8' },
                        grid: { color: 'rgba(255,255,255,0.1)' }
                    },
                    x: {
                        ticks: { color: '#94a3b8' }
                    }
                }
            }
        });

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