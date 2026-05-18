<?php
include "auth.php";
requireAdmin(); // Ensure only admin can access
include "../config/db.php";

/* ==================== FUNCTIONS ==================== */

/**
 * Get date range filter
 */
function getDateFilter($from, $to) {
    if ($from && $to) {
        return " AND DATE(s.sale_date) BETWEEN '$from' AND '$to'";
    }
    return "";
}

/**
 * Get summary statistics with date filter
 */
function getSummaryStats($conn, $dateFilter = "") {
    $query = mysqli_query($conn, "
        SELECT 
            COALESCE(SUM(s.quantity), 0) AS total_qty,
            COALESCE(SUM(s.total), 0) AS total_sales,
            COUNT(DISTINCT s.product_id) AS products_sold,
            COUNT(*) AS total_transactions,
            (SELECT COUNT(*) FROM products) AS total_products,
            COALESCE(SUM(p.price * s.quantity), 0) AS potential_revenue,
            COALESCE(AVG(s.total), 0) AS avg_transaction
        FROM sales s
        JOIN products p ON s.product_id = p.id
        WHERE 1=1 $dateFilter
    ");
    
    return mysqli_fetch_assoc($query);
}

/**
 * Get most sold products with stock info
 */
function getMostSoldProducts($conn, $dateFilter = "") {
    $result = mysqli_query($conn, "
        SELECT 
            p.id,
            p.name, 
            p.price,
            p.stock,
            COALESCE(SUM(s.quantity), 0) AS total_sold,
            COALESCE(SUM(s.total), 0) AS total_revenue,
            ROUND(AVG(s.total / s.quantity), 0) AS avg_selling_price,
            CASE 
                WHEN p.stock = 0 THEN 'Out of Stock'
                WHEN p.stock < 10 THEN 'Low Stock'
                WHEN p.stock < 20 THEN 'Moderate'
                ELSE 'Sufficient'
            END AS stock_status
        FROM products p
        LEFT JOIN sales s ON p.id = s.product_id
        WHERE 1=1 $dateFilter
        GROUP BY p.id
        ORDER BY total_sold DESC
    ");
    
    $data = [];
    while($row = mysqli_fetch_assoc($result)) {
        $data[] = $row;
    }
    return $data;
}

/**
 * Get low stock products
 */
function getLowStockProducts($conn) {
    $result = mysqli_query($conn, "
        SELECT 
            id,
            name,
            price,
            stock,
            CASE 
                WHEN stock = 0 THEN '🚫 Out of Stock'
                WHEN stock < 5 THEN '🔥 Critical'
                WHEN stock < 10 THEN '⚠️ Low'
                ELSE '📦 Moderate'
            END AS alert_level,
            CASE 
                WHEN stock = 0 THEN 'danger'
                WHEN stock < 5 THEN 'danger'
                WHEN stock < 10 THEN 'warning'
                ELSE 'info'
            END AS alert_color
        FROM products
        WHERE stock < 20
        ORDER BY stock ASC
        LIMIT 10
    ");
    
    $data = [];
    while($row = mysqli_fetch_assoc($result)) {
        $data[] = $row;
    }
    return $data;
}

/**
 * Get sales by day for chart
 */
function getSalesByDay($conn, $days = 7) {
    $result = mysqli_query($conn, "
        SELECT 
            DATE(sale_date) AS date,
            DAYNAME(sale_date) AS day_name,
            SUM(total) AS total,
            COUNT(*) AS transactions
        FROM sales
        WHERE sale_date >= DATE_SUB(CURDATE(), INTERVAL $days DAY)
        GROUP BY DATE(sale_date)
        ORDER BY date ASC
    ");
    
    $dates = [];
    $totals = [];
    $transactions = [];
    
    while($row = mysqli_fetch_assoc($result)) {
        $dates[] = date('D, M d', strtotime($row['date']));
        $totals[] = $row['total'];
        $transactions[] = $row['transactions'];
    }
    
    return [
        'labels' => $dates,
        'totals' => $totals,
        'transactions' => $transactions
    ];
}

/**
 * Get monthly sales
 */
function getMonthlySales($conn) {
    $result = mysqli_query($conn, "
        SELECT 
            DATE_FORMAT(sale_date, '%Y-%m') AS month,
            DATE_FORMAT(sale_date, '%M %Y') AS month_name,
            SUM(total) AS total,
            COUNT(*) AS transactions
        FROM sales
        WHERE sale_date >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
        GROUP BY DATE_FORMAT(sale_date, '%Y-%m')
        ORDER BY month ASC
    ");
    
    $months = [];
    $totals = [];
    
    while($row = mysqli_fetch_assoc($result)) {
        $months[] = $row['month_name'];
        $totals[] = $row['total'];
    }
    
    return [
        'labels' => $months,
        'totals' => $totals
    ];
}

/**
 * Get payment method breakdown
 */
function getPaymentBreakdown($conn, $dateFilter = "") {
    $result = mysqli_query($conn, "
        SELECT 
            payment_method,
            COUNT(*) AS count,
            SUM(total) AS total
        FROM sales
        WHERE 1=1 $dateFilter
        GROUP BY payment_method
    ");
    
    $methods = [];
    $counts = [];
    $totals = [];
    
    while($row = mysqli_fetch_assoc($result)) {
        $methods[] = $row['payment_method'] ?? 'Other';
        $counts[] = $row['count'];
        $totals[] = $row['total'];
    }
    
    return [
        'labels' => $methods,
        'counts' => $counts,
        'totals' => $totals
    ];
}

/**
 * Get top users by sales
 */
function getTopUsers($conn, $dateFilter = "", $limit = 5) {
    $result = mysqli_query($conn, "
        SELECT 
            u.username,
            COUNT(s.id) AS sales_count,
            SUM(s.total) AS total_sales,
            AVG(s.total) AS avg_sale
        FROM users u
        LEFT JOIN sales s ON u.id = s.user_id
        WHERE u.role = 'user' $dateFilter
        GROUP BY u.id
        ORDER BY total_sales DESC
        LIMIT $limit
    ");
    
    $data = [];
    while($row = mysqli_fetch_assoc($result)) {
        $data[] = $row;
    }
    return $data;
}

/* ==================== GET FILTERS ==================== */

$from = $_GET['from'] ?? '';
$to = $_GET['to'] ?? '';
$filter_type = $_GET['filter'] ?? 'all';

// Build date filter based on selection
$dateFilter = "";

if ($filter_type == 'today') {
    $dateFilter = " AND DATE(s.sale_date) = CURDATE()";
    $filter_label = "Today";
} elseif ($filter_type == 'yesterday') {
    $dateFilter = " AND DATE(s.sale_date) = DATE_SUB(CURDATE(), INTERVAL 1 DAY)";
    $filter_label = "Yesterday";
} elseif ($filter_type == 'week') {
    $dateFilter = " AND YEARWEEK(s.sale_date) = YEARWEEK(CURDATE())";
    $filter_label = "This Week";
} elseif ($filter_type == 'month') {
    $dateFilter = " AND MONTH(s.sale_date) = MONTH(CURDATE()) AND YEAR(s.sale_date) = YEAR(CURDATE())";
    $filter_label = "This Month";
} elseif ($filter_type == 'custom' && $from && $to) {
    $dateFilter = " AND DATE(s.sale_date) BETWEEN '$from' AND '$to'";
    $filter_label = date('d/m/Y', strtotime($from)) . " - " . date('d/m/Y', strtotime($to));
} else {
    $filter_type = 'all';
    $filter_label = "All Time";
}

/* ==================== GET DATA ==================== */

$summary = getSummaryStats($conn, $dateFilter);
$products = getMostSoldProducts($conn, $dateFilter);
$lowStock = getLowStockProducts($conn);
$dailySales = getSalesByDay($conn, 7);
$monthlySales = getMonthlySales($conn);
$paymentBreakdown = getPaymentBreakdown($conn, $dateFilter);
$topUsers = getTopUsers($conn, $dateFilter, 5);

// Prepare chart data
$prod_names = array_column($products, 'name');
$prod_qty = array_column($products, 'total_sold');
$prod_revenue = array_column($products, 'total_revenue');

// Calculate metrics
$total_sales = $summary['total_sales'] ?? 0;
$total_qty = $summary['total_qty'] ?? 0;
$avg_transaction = $summary['avg_transaction'] ?? 0;
$total_products = $summary['total_products'] ?? 0;
$products_sold = $summary['products_sold'] ?? 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Advanced Products Report - Admin</title>
    
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <!-- DataTables -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap5.min.css">
    
    <!-- Date Range Picker -->
    <link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.css" />
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            background: #0f172a;
            color: #e5e7eb;
            font-family: 'Inter', system-ui, sans-serif;
            padding: 20px;
        }
        
        /* Header */
        .header {
            background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
            padding: 20px 30px;
            border-radius: 20px;
            margin-bottom: 25px;
            border: 1px solid #334155;
            display: flex;
            align-items: center;
            gap: 20px;
            flex-wrap: wrap;
        }
        
        .back-btn {
            background: #334155;
            color: white;
            width: 45px;
            height: 45px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            transition: all 0.3s;
            text-decoration: none;
        }
        
        .back-btn:hover {
            background: #38bdf8;
            transform: translateX(-3px);
        }
        
        .header h1 {
            font-size: 28px;
            font-weight: 600;
            margin: 0;
            color: white;
            display: flex;
            align-items: center;
        }
        
        .header h1 i {
            background: #38bdf8;
            padding: 10px;
            border-radius: 12px;
            margin-right: 15px;
        }
        
        .date-badge {
            background: #1e293b;
            padding: 10px 20px;
            border-radius: 50px;
            border: 1px solid #334155;
            margin-left: auto;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        /* Filter Section */
        .filter-section {
            background: #1e293b;
            border-radius: 16px;
            padding: 20px;
            margin-bottom: 25px;
            border: 1px solid #334155;
        }
        
        .filter-title {
            color: #38bdf8;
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
            border-radius: 8px;
            color: white;
        }
        
        .filter-btn {
            background: #38bdf8;
            color: white;
            border: none;
            padding: 10px 25px;
            border-radius: 8px;
            cursor: pointer;
        }
        
        .export-btn {
            background: #22c55e;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            display: inline-block;
        }
        
        /* KPI Cards */
        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 25px;
        }
        
        .kpi-card {
            background: #1e293b;
            border-radius: 16px;
            padding: 20px;
            border: 1px solid #334155;
            position: relative;
            overflow: hidden;
        }
        
        .kpi-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #38bdf8, #22c55e);
        }
        
        .kpi-icon {
            width: 45px;
            height: 45px;
            background: rgba(56, 189, 248, 0.1);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 12px;
        }
        
        .kpi-icon i {
            font-size: 22px;
            color: #38bdf8;
        }
        
        .kpi-label {
            font-size: 13px;
            color: #94a3b8;
            margin-bottom: 5px;
        }
        
        .kpi-value {
            font-size: 28px;
            font-weight: 700;
            color: white;
            line-height: 1.2;
        }
        
        .kpi-sub {
            font-size: 12px;
            color: #22c55e;
            margin-top: 5px;
        }
        
        /* Charts Row */
        .charts-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
            margin-bottom: 25px;
        }
        
        .chart-card {
            background: #1e293b;
            border-radius: 16px;
            padding: 20px;
            border: 1px solid #334155;
        }
        
        .chart-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }
        
        .chart-header h4 {
            color: white;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .chart-header h4 i {
            color: #38bdf8;
        }
        
        .chart-container {
            height: 250px;
            position: relative;
        }
        
        /* Tables */
        .table-card {
            background: #1e293b;
            border-radius: 16px;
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
        
        .table-header h4 {
            color: white;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .table-header h4 i {
            color: #38bdf8;
        }
        
        .table-responsive {
            overflow-x: auto;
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
            font-size: 13px;
        }
        
        td {
            padding: 10px 12px;
            border-bottom: 1px solid #334155;
        }
        
        .badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
        }
        
        .badge-success { background: #22c55e; color: white; }
        .badge-warning { background: #f59e0b; color: white; }
        .badge-danger { background: #ef4444; color: white; }
        .badge-info { background: #3b82f6; color: white; }
        
        .amount {
            color: #22c55e;
            font-weight: 600;
        }
        
        /* Stock Cards */
        .stock-section {
            margin-bottom: 25px;
        }
        
        .stock-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 15px;
        }
        
        .stock-card {
            background: #1e293b;
            border-radius: 12px;
            padding: 15px;
            border: 1px solid #334155;
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .stock-icon {
            width: 45px;
            height: 45px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
        }
        
        .stock-icon.danger { background: rgba(239,68,68,0.1); color: #ef4444; }
        .stock-icon.warning { background: rgba(245,158,11,0.1); color: #f59e0b; }
        .stock-icon.info { background: rgba(59,130,246,0.1); color: #3b82f6; }
        
        .stock-info {
            flex: 1;
        }
        
        .stock-info h5 {
            margin: 0 0 3px 0;
            font-size: 15px;
        }
        
        .stock-info p {
            margin: 0;
            font-size: 13px;
            color: #94a3b8;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .charts-grid {
                grid-template-columns: 1fr;
            }
            
            .filter-grid {
                flex-direction: column;
            }
            
            .filter-item {
                width: 100%;
            }
            
            .header {
                flex-direction: column;
                text-align: center;
            }
            
            .date-badge {
                margin-left: 0;
                width: 100%;
                justify-content: center;
            }
        }
    </style>
</head>
<body>

    <!-- Header -->
    <div class="header">
        <a href="admin_dashboard.php" class="back-btn">
            <i class="fas fa-arrow-left"></i>
        </a>
        <h1>
            <i class="fas fa-chart-pie"></i>
            Advanced Products Report
        </h1>
        <div class="date-badge">
            <i class="far fa-calendar-alt"></i>
            <span><?= date('l, F j, Y') ?></span>
        </div>
    </div>

    <!-- Filter Section -->
    <div class="filter-section">
        <div class="filter-title">
            <i class="fas fa-filter"></i>
            Filter Reports
        </div>
        <form method="GET" class="filter-grid">
            <div class="filter-item">
                <label>Time Period</label>
                <select name="filter" class="filter-select" onchange="this.form.submit()">
                    <option value="all" <?= $filter_type == 'all' ? 'selected' : '' ?>>All Time</option>
                    <option value="today" <?= $filter_type == 'today' ? 'selected' : '' ?>>Today</option>
                    <option value="yesterday" <?= $filter_type == 'yesterday' ? 'selected' : '' ?>>Yesterday</option>
                    <option value="week" <?= $filter_type == 'week' ? 'selected' : '' ?>>This Week</option>
                    <option value="month" <?= $filter_type == 'month' ? 'selected' : '' ?>>This Month</option>
                    <option value="custom" <?= $filter_type == 'custom' ? 'selected' : '' ?>>Custom Range</option>
                </select>
            </div>
            
            <div class="filter-item" id="customRange" style="<?= $filter_type == 'custom' ? 'display:block' : 'display:none' ?>">
                <label>From</label>
                <input type="date" name="from" class="filter-input" value="<?= $from ?>">
            </div>
            
            <div class="filter-item" id="customRange2" style="<?= $filter_type == 'custom' ? 'display:block' : 'display:none' ?>">
                <label>To</label>
                <input type="date" name="to" class="filter-input" value="<?= $to ?>">
            </div>
            
            <div class="filter-item">
                <button type="submit" class="filter-btn">
                    <i class="fas fa-search"></i> Apply Filter
                </button>
            </div>
            
            <div class="filter-item">
                <a href="export_report.php?type=products&filter=<?= $filter_type ?>&from=<?= $from ?>&to=<?= $to ?>" class="export-btn">
                    <i class="fas fa-file-excel"></i> Export Excel
                </a>
            </div>
        </form>
    </div>

    <!-- KPI Cards -->
    <div class="kpi-grid">
        <div class="kpi-card">
            <div class="kpi-icon">
                <i class="fas fa-chart-line"></i>
            </div>
            <div class="kpi-label">Total Sales</div>
            <div class="kpi-value">TSh <?= number_format($total_sales, 0) ?></div>
            <div class="kpi-sub"><?= $summary['total_transactions'] ?> transactions</div>
        </div>
        
        <div class="kpi-card">
            <div class="kpi-icon">
                <i class="fas fa-boxes"></i>
            </div>
            <div class="kpi-label">Items Sold</div>
            <div class="kpi-value"><?= number_format($total_qty) ?></div>
            <div class="kpi-sub"><?= $products_sold ?> unique products</div>
        </div>
        
        <div class="kpi-card">
            <div class="kpi-icon">
                <i class="fas fa-receipt"></i>
            </div>
            <div class="kpi-label">Avg Transaction</div>
            <div class="kpi-value">TSh <?= number_format($avg_transaction, 0) ?></div>
            <div class="kpi-sub">per sale</div>
        </div>
        
        <div class="kpi-card">
            <div class="kpi-icon">
                <i class="fas fa-percent"></i>
            </div>
            <div class="kpi-label">Products Sold</div>
            <div class="kpi-value"><?= $products_sold ?>/<?= $total_products ?></div>
            <div class="kpi-sub"><?= $total_products > 0 ? round(($products_sold/$total_products)*100, 1) : 0 ?>% of inventory</div>
        </div>
    </div>

    <!-- Charts Grid -->
    <div class="charts-grid">
        <!-- Daily Sales Chart -->
        <div class="chart-card">
            <div class="chart-header">
                <h4><i class="fas fa-calendar-day"></i> Daily Sales (Last 7 Days)</h4>
                <span class="badge bg-primary">TSh <?= number_format(array_sum($dailySales['totals']), 0) ?></span>
            </div>
            <div class="chart-container">
                <canvas id="dailyChart"></canvas>
            </div>
        </div>
        
        <!-- Payment Methods Chart -->
        <div class="chart-card">
            <div class="chart-header">
                <h4><i class="fas fa-credit-card"></i> Payment Methods</h4>
                <span class="badge bg-success"><?= count($paymentBreakdown['labels']) ?> methods</span>
            </div>
            <div class="chart-container">
                <canvas id="paymentChart"></canvas>
            </div>
        </div>
        
        <!-- Top Products Chart -->
        <div class="chart-card">
            <div class="chart-header">
                <h4><i class="fas fa-crown"></i> Top 5 Products</h4>
                <span class="badge bg-warning">By Revenue</span>
            </div>
            <div class="chart-container">
                <canvas id="topProductsChart"></canvas>
            </div>
        </div>
        
        <!-- Monthly Sales Chart -->
        <div class="chart-card">
            <div class="chart-header">
                <h4><i class="fas fa-calendar-alt"></i> Monthly Sales</h4>
                <span class="badge bg-info">Last 12 Months</span>
            </div>
            <div class="chart-container">
                <canvas id="monthlyChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Low Stock Alerts -->
    <?php if (!empty($lowStock)): ?>
    <div class="stock-section">
        <h4 class="mb-3"><i class="fas fa-exclamation-triangle text-warning"></i> Stock Alerts (<?= count($lowStock) ?>)</h4>
        <div class="stock-grid">
            <?php foreach($lowStock as $stock): ?>
            <div class="stock-card">
                <div class="stock-icon <?= $stock['alert_color'] ?>">
                    <i class="fas fa-<?= $stock['stock'] == 0 ? 'times-circle' : 'exclamation' ?>"></i>
                </div>
                <div class="stock-info">
                    <h5><?= htmlspecialchars($stock['name']) ?></h5>
                    <p>Stock: <?= $stock['stock'] ?> units • Price: TSh <?= number_format($stock['price'], 0) ?></p>
                </div>
                <span class="badge badge-<?= $stock['alert_color'] ?>"><?= $stock['alert_level'] ?></span>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Top Users Table -->
    <div class="table-card">
        <div class="table-header">
            <h4><i class="fas fa-users"></i> Top Performing Staff</h4>
            <span class="badge bg-primary"><?= count($topUsers) ?> Users</span>
        </div>
        <div class="table-responsive">
            <table class="table table-dark">
                <thead>
                    <tr>
                        <th>Username</th>
                        <th>Sales Count</th>
                        <th>Average Sale</th>
                        <th>Total Sales</th>
                        <th>Contribution</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($topUsers as $user): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($user['username']) ?></strong></td>
                        <td><?= $user['sales_count'] ?></td>
                        <td>TSh <?= number_format($user['avg_sale'], 0) ?></td>
                        <td class="amount">TSh <?= number_format($user['total_sales'], 0) ?></td>
                        <td>
                            <?php $contribution = $total_sales > 0 ? round(($user['total_sales'] / $total_sales) * 100, 1) : 0; ?>
                            <div class="progress" style="height: 5px; width: 100px;">
                                <div class="progress-bar bg-success" style="width: <?= $contribution ?>%"></div>
                            </div>
                            <small><?= $contribution ?>%</small>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Products Table -->
    <div class="table-card">
        <div class="table-header">
            <h4><i class="fas fa-boxes"></i> Products Report (<?= $filter_label ?>)</h4>
            <div>
                <span class="badge bg-info me-2">Total: <?= count($products) ?></span>
                <span class="badge bg-warning">Low Stock: <?= count($lowStock) ?></span>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-dark" id="productsTable">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Price</th>
                        <th>Stock</th>
                        <th>Status</th>
                        <th>Quantity Sold</th>
                        <th>Revenue</th>
                        <th>Avg Price</th>
                        <th>Performance</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($products as $p): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($p['name']) ?></strong></td>
                        <td>TSh <?= number_format($p['price'], 0) ?></td>
                        <td><?= $p['stock'] ?></td>
                        <td>
                            <?php 
                            $status_class = 'success';
                            if($p['stock_status'] == 'Out of Stock') $status_class = 'danger';
                            elseif($p['stock_status'] == 'Low Stock') $status_class = 'warning';
                            elseif($p['stock_status'] == 'Moderate') $status_class = 'info';
                            ?>
                            <span class="badge badge-<?= $status_class ?>">
                                <?= $p['stock_status'] ?>
                            </span>
                        </td>
                        <td><?= number_format($p['total_sold']) ?></td>
                        <td class="amount">TSh <?= number_format($p['total_revenue'], 0) ?></td>
                        <td>TSh <?= number_format($p['avg_selling_price'], 0) ?></td>
                        <td>
                            <?php 
                            $performance = $total_qty > 0 ? round(($p['total_sold'] / $total_qty) * 100, 1) : 0;
                            ?>
                            <div class="progress" style="height: 5px; width: 100px;">
                                <div class="progress-bar bg-success" style="width: <?= $performance ?>%"></div>
                            </div>
                            <small><?= $performance ?>%</small>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/dataTables.bootstrap5.min.js"></script>
    
    <script>
        // Initialize DataTable
        $(document).ready(function() {
            $('#productsTable').DataTable({
                pageLength: 10,
                order: [[4, 'desc']], // Sort by quantity sold
                language: {
                    search: "Search:",
                    lengthMenu: "Show _MENU_ products",
                    info: "Showing _START_ to _END_ of _TOTAL_ products"
                }
            });
        });

        // Show/hide custom date range
        document.querySelector('select[name="filter"]').addEventListener('change', function() {
            const customRange = document.getElementById('customRange');
            const customRange2 = document.getElementById('customRange2');
            
            if (this.value === 'custom') {
                customRange.style.display = 'block';
                customRange2.style.display = 'block';
            } else {
                customRange.style.display = 'none';
                customRange2.style.display = 'none';
            }
        });

        // Daily Sales Chart
        new Chart(document.getElementById('dailyChart'), {
            type: 'line',
            data: {
                labels: <?= json_encode($dailySales['labels']) ?>,
                datasets: [{
                    label: 'Sales (TSh)',
                    data: <?= json_encode($dailySales['totals']) ?>,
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

        // Payment Methods Chart
        new Chart(document.getElementById('paymentChart'), {
            type: 'doughnut',
            data: {
                labels: <?= json_encode($paymentBreakdown['labels']) ?>,
                datasets: [{
                    data: <?= json_encode($paymentBreakdown['totals']) ?>,
                    backgroundColor: ['#22c55e', '#3b82f6', '#f59e0b', '#8b5cf6'],
                    borderColor: '#1e293b'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        labels: { color: '#e5e7eb' }
                    }
                },
                cutout: '60%'
            }
        });

        // Top Products Chart
        new Chart(document.getElementById('topProductsChart'), {
            type: 'bar',
            data: {
                labels: <?= json_encode(array_slice($prod_names, 0, 5)) ?>,
                datasets: [{
                    label: 'Revenue',
                    data: <?= json_encode(array_slice($prod_revenue, 0, 5)) ?>,
                    backgroundColor: '#f59e0b',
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

        // Monthly Sales Chart
        new Chart(document.getElementById('monthlyChart'), {
            type: 'bar',
            data: {
                labels: <?= json_encode($monthlySales['labels']) ?>,
                datasets: [{
                    label: 'Monthly Sales',
                    data: <?= json_encode($monthlySales['totals']) ?>,
                    backgroundColor: '#3b82f6',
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
    </script>

</body>
</html>