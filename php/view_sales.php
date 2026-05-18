<?php
session_start();
include "../config/db.php";

// Check if admin is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit;
}

// Get filter parameters
$filter_type = isset($_GET['filter']) ? $_GET['filter'] : 'today';
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-d');
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');

// Build WHERE clause based on filter
$where_clause = "";

switch($filter_type) {
    case 'today':
        $where_clause = "DATE(s.sale_date) = CURDATE()";
        break;
    case 'yesterday':
        $where_clause = "DATE(s.sale_date) = DATE_SUB(CURDATE(), INTERVAL 1 DAY)";
        break;
    case 'last7':
        $where_clause = "s.sale_date >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
        break;
    case 'last30':
        $where_clause = "s.sale_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
        break;
    case 'custom':
        $where_clause = "DATE(s.sale_date) BETWEEN '$start_date' AND '$end_date'";
        break;
    default:
        $where_clause = "DATE(s.sale_date) = CURDATE()";
}

// Get all sales with user and product details
$sales_query = "SELECT s.*, 
                       u.username, 
                       p.name as product_name,
                       p.price as product_price
                FROM sales s
                JOIN users u ON s.user_id = u.id
                JOIN products p ON s.product_id = p.id
                WHERE $where_clause
                ORDER BY s.sale_date DESC";

$sales = mysqli_query($conn, $sales_query);

// Get summary statistics
$summary_query = "SELECT 
                    COUNT(*) as total_sales,
                    COALESCE(SUM(s.total), 0) as total_amount,
                    COUNT(DISTINCT s.user_id) as total_users,
                    COUNT(DISTINCT s.product_id) as total_products
                  FROM sales s
                  WHERE $where_clause";
$summary = mysqli_fetch_assoc(mysqli_query($conn, $summary_query));

// Get sales by payment method
$payment_query = "SELECT 
                    payment_method,
                    COUNT(*) as count,
                    COALESCE(SUM(total), 0) as total
                  FROM sales s
                  WHERE $where_clause
                  GROUP BY payment_method";
$payment_methods = mysqli_query($conn, $payment_query);

// Get top products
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
                        LIMIT 5";
$top_products = mysqli_query($conn, $top_products_query);

// Get top users
$top_users_query = "SELECT 
                      u.username,
                      COUNT(*) as sales_count,
                      COALESCE(SUM(s.total), 0) as total_sales
                    FROM sales s
                    JOIN users u ON s.user_id = u.id
                    WHERE $where_clause
                    GROUP BY s.user_id
                    ORDER BY total_sales DESC
                    LIMIT 5";
$top_users = mysqli_query($conn, $top_users_query);

// Handle Excel Export
if (isset($_GET['export']) && $_GET['export'] == 'excel') {
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="sales_report_' . date('Y-m-d') . '.xls"');
    
    echo '<html><head><meta charset="UTF-8"><title>Sales Report</title></head><body>';
    
    echo '<h2>Sales Report</h2>';
    echo '<h3>Period: ' . getFilterDescription($filter_type, $start_date, $end_date) . '</h3>';
    echo '<h4>Generated on: ' . date('Y-m-d H:i:s') . '</h4>';
    
    // Summary Section
    echo '<h3>Summary</h3>';
    echo '<table border="1" cellpadding="5">';
    echo '<tr><th>Total Sales</th><td>' . $summary['total_sales'] . '</td></tr>';
    echo '<tr><th>Total Amount</th><td>TSh ' . number_format($summary['total_amount'], 0) . '</td></tr>';
    echo '<tr><th>Total Users</th><td>' . $summary['total_users'] . '</td></tr>';
    echo '<tr><th>Total Products</th><td>' . $summary['total_products'] . '</td></tr>';
    echo '</table>';
    
    // Payment Methods
    echo '<h3>Payment Methods</h3>';
    echo '<table border="1" cellpadding="5">';
    echo '<tr><th>Method</th><th>Count</th><th>Amount</th></tr>';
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
    echo '<h3>Top Products</h3>';
    echo '<table border="1" cellpadding="5">';
    echo '<tr><th>Product</th><th>Quantity</th><th>Revenue</th></tr>';
    mysqli_data_seek($top_products, 0);
    while($tp = mysqli_fetch_assoc($top_products)) {
        echo '<tr>';
        echo '<td>' . $tp['name'] . '</td>';
        echo '<td>' . $tp['total_quantity'] . '</td>';
        echo '<td>TSh ' . number_format($tp['total_revenue'], 0) . '</td>';
        echo '</tr>';
    }
    echo '</table>';
    
    // Detailed Sales Table
    echo '<h3>Detailed Sales</h3>';
    echo '<table border="1" cellpadding="5">';
    echo '<tr><th>ID</th><th>Date & Time</th><th>User</th><th>Product</th><th>Quantity</th><th>Unit Price</th><th>Total</th><th>Payment</th></tr>';
    
    mysqli_data_seek($sales, 0);
    while($row = mysqli_fetch_assoc($sales)) {
        echo '<tr>';
        echo '<td>' . $row['id'] . '</td>';
        echo '<td>' . date('Y-m-d H:i', strtotime($row['sale_date'])) . '</td>';
        echo '<td>' . $row['username'] . '</td>';
        echo '<td>' . $row['product_name'] . '</td>';
        echo '<td>' . $row['quantity'] . '</td>';
        echo '<td>TSh ' . number_format($row['product_price'], 0) . '</td>';
        echo '<td>TSh ' . number_format($row['total'], 0) . '</td>';
        echo '<td>' . $row['payment_method'] . '</td>';
        echo '</tr>';
    }
    
    echo '<tr><td colspan="6" style="text-align:right"><strong>GRAND TOTAL:</strong></td>';
    echo '<td colspan="2"><strong>TSh ' . number_format($summary['total_amount'], 0) . '</strong></td></tr>';
    echo '</table></body></html>';
    
    exit;
}

// Helper function for filter description
function getFilterDescription($filter, $start, $end) {
    switch($filter) {
        case 'today': return 'Today (' . date('Y-m-d') . ')';
        case 'yesterday': return 'Yesterday (' . date('Y-m-d', strtotime('-1 day')) . ')';
        case 'last7': return 'Last 7 Days';
        case 'last30': return 'Last 30 Days';
        case 'custom': return $start . ' to ' . $end;
        default: return 'Today';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sales Report - Admin</title>
    
    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    
    <!-- DataTables -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap5.min.css">
    
    <style>
        body {
            background: #0f172a;
            color: #e5e7eb;
            font-family: 'Segoe UI', sans-serif;
            padding: 20px;
        }
        
        .container {
            max-width: 1400px;
            margin: 0 auto;
        }
        
        /* Navbar */
        .navbar {
            background: #1e293b;
            padding: 15px 25px;
            border-radius: 12px;
            margin-bottom: 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border: 1px solid #334155;
            position: relative;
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
            transition: 0.3s;
            border: 1px solid #475569;
        }
        
        .back-btn:hover {
            background: #38bdf8;
            transform: translateX(-3px);
        }
        
        .back-btn i {
            font-size: 18px;
        }
        
        .navbar-brand {
            color: #38bdf8;
            font-size: 24px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .admin-badge {
            background: #38bdf8;
            color: white;
            padding: 5px 12px;
            border-radius: 50px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .username {
            background: #334155;
            padding: 8px 15px;
            border-radius: 50px;
            color: white;
            display: flex;
            align-items: center;
            gap: 8px;
            border: 1px solid #475569;
        }
        
        .username i {
            color: #38bdf8;
        }
        
        .logout-btn {
            background: #ef4444;
            color: white;
            padding: 8px 15px;
            border-radius: 8px;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 5px;
            transition: 0.3s;
            border: 1px solid #b91c1c;
        }
        
        .logout-btn:hover {
            background: #b91c1c;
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
        }
        
        .page-header h2 i {
            color: #38bdf8;
            background: rgba(56,189,248,0.1);
            padding: 10px;
            border-radius: 10px;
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
            color: #38bdf8;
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
            background: #38bdf8;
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
            background: #22c55e;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 6px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 25px;
        }
        
        .stat-card {
            background: #1e293b;
            border-radius: 12px;
            padding: 20px;
            border: 1px solid #334155;
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .stat-icon {
            width: 50px;
            height: 50px;
            background: rgba(56,189,248,0.1);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #38bdf8;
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
            color: #38bdf8;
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
            background: #38bdf8;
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
        
        /* Responsive */
        @media (max-width: 768px) {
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
            
            .navbar {
                flex-direction: column;
                gap: 15px;
            }
            
            .navbar-left {
                width: 100%;
                justify-content: space-between;
            }
            
            .user-info {
                width: 100%;
                justify-content: space-between;
            }
        }
    </style>
</head>
<body>

    <!-- Navbar -->
    <div class="navbar">
        <div class="navbar-left">
            <!-- Back Button Iko Hapa - KABLA YA Admin Panel -->
            <a href="admin_dashboard.php" class="back-btn" title="Back to Dashboard">
                <i class="bi bi-arrow-left"></i>
            </a>
            <div class="navbar-brand">
                <i class="bi bi-shop"></i>
                Seles Report
            </div>
        </div>
        <div class="user-info">
            <span class="username">
                <i class="bi bi-person-circle"></i>
                <?= htmlspecialchars($_SESSION['username']) ?>
            </span>
        </div>
    </div>

    <!-- Main Content -->
    <div class="container"> <br>
        <!-- Filter Section -->
        <div class="filter-section">
            <div class="filter-title">
                <i class="bi bi-funnel"></i>
                Filter Sales
            </div>
            <form method="GET" class="filter-grid">
                <div class="filter-item">
                    <label>Time Period</label>
                    <select name="filter" class="filter-select" onchange="toggleCustomRange()">
                        <option value="today" <?= $filter_type == 'today' ? 'selected' : '' ?>>Today</option>
                        <option value="yesterday" <?= $filter_type == 'yesterday' ? 'selected' : '' ?>>Yesterday</option>
                        <option value="last7" <?= $filter_type == 'last7' ? 'selected' : '' ?>>Last 7 Days</option>
                        <option value="last30" <?= $filter_type == 'last30' ? 'selected' : '' ?>>Last 30 Days</option>
                        <option value="custom" <?= $filter_type == 'custom' ? 'selected' : '' ?>>Custom Range</option>
                    </select>
                </div>
                
                <div class="filter-item" id="startDateDiv" style="<?= $filter_type == 'custom' ? 'display:block' : 'display:none' ?>">
                    <label>Start Date</label>
                    <input type="date" name="start_date" class="filter-input" value="<?= $start_date ?>">
                </div>
                
                <div class="filter-item" id="endDateDiv" style="<?= $filter_type == 'custom' ? 'display:block' : 'display:none' ?>">
                    <label>End Date</label>
                    <input type="date" name="end_date" class="filter-input" value="<?= $end_date ?>">
                </div>
                
                <div class="filter-item">
                    <button type="submit" class="filter-btn">
                        <i class="bi bi-search"></i> Apply Filter
                    </button>
                </div>
                
                <div class="filter-item">
                    <a href="?export=excel&filter=<?= $filter_type ?>&start_date=<?= $start_date ?>&end_date=<?= $end_date ?>" class="export-btn">
                        <i class="bi bi-file-excel"></i> Export to Excel
                    </a>
                </div>
            </form>
        </div>

        <!-- Statistics Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="bi bi-cart"></i>
                </div>
                <div class="stat-info">
                    <h3><?= $summary['total_sales'] ?></h3>
                    <p>Total Sales</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="bi bi-currency-dollar"></i>
                </div>
                <div class="stat-info">
                    <h3>TSh <?= number_format($summary['total_amount'], 0) ?></h3>
                    <p>Total Amount</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="bi bi-people"></i>
                </div>
                <div class="stat-info">
                    <h3><?= $summary['total_users'] ?></h3>
                    <p>Active Users</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="bi bi-box"></i>
                </div>
                <div class="stat-info">
                    <h3><?= $summary['total_products'] ?></h3>
                    <p>Products Sold</p>
                </div>
            </div>
        </div>

        <!-- Charts Row -->
        <div class="charts-row">
            <!-- Payment Methods Chart -->
            <div class="chart-card">
                <h5>
                    <i class="bi bi-pie-chart"></i>
                    Payment Methods
                </h5>
                <div style="height: 200px; overflow-y: auto;">
                    <table class="table table-dark table-sm">
                        <thead>
                            <tr>
                                <th>Method</th>
                                <th>Count</th>
                                <th>Amount</th>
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
            
            <!-- Top Products -->
            <div class="chart-card">
                <h5>
                    <i class="bi bi-trophy"></i>
                    Top Products
                </h5>
                <div style="height: 200px; overflow-y: auto;">
                    <table class="table table-dark table-sm">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Qty</th>
                                <th>Revenue</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($tp = mysqli_fetch_assoc($top_products)): ?>
                            <tr>
                                <td><?= htmlspecialchars($tp['name']) ?></td>
                                <td><?= $tp['total_quantity'] ?></td>
                                <td class="amount">TSh <?= number_format($tp['total_revenue'], 0) ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Top Users -->
        <div class="table-card">
            <div class="table-header">
                <h5>
                    <i class="bi bi-people"></i>
                    Top Performing Users
                </h5>
                <span class="badge-info"><?= mysqli_num_rows($top_users) ?> Users</span>
            </div>
            <div class="table-responsive">
                <table class="table table-dark">
                    <thead>
                        <tr>
                            <th>Username</th>
                            <th>Sales Count</th>
                            <th>Total Sales</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($tu = mysqli_fetch_assoc($top_users)): ?>
                        <tr>
                            <td><?= htmlspecialchars($tu['username']) ?></td>
                            <td><?= $tu['sales_count'] ?></td>
                            <td class="amount">TSh <?= number_format($tu['total_sales'], 0) ?></td>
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
                    <i class="bi bi-list-ul"></i>
                    Detailed Sales
                </h5>
                <span class="badge-info"><?= mysqli_num_rows($sales) ?> Records</span>
            </div>
            <div class="table-responsive">
                <table class="table table-dark" id="salesTable">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Date & Time</th>
                            <th>User</th>
                            <th>Product</th>
                            <th>Quantity</th>
                            <th>Unit Price</th>
                            <th>Total</th>
                            <th>Payment</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        mysqli_data_seek($sales, 0);
                        while($row = mysqli_fetch_assoc($sales)): 
                        ?>
                        <tr>
                            <td>#<?= $row['id'] ?></td>
                            <td><?= date('Y-m-d H:i', strtotime($row['sale_date'])) ?></td>
                            <td><?= htmlspecialchars($row['username']) ?></td>
                            <td><?= htmlspecialchars($row['product_name']) ?></td>
                            <td><?= $row['quantity'] ?></td>
                            <td>TSh <?= number_format($row['product_price'], 0) ?></td>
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
                    <tfoot>
                        <tr style="background: #334155;">
                            <td colspan="6" style="text-align: right; font-weight: 600;">GRAND TOTAL:</td>
                            <td colspan="2" style="font-weight: 700; color: #22c55e;">
                                TSh <?= number_format($summary['total_amount'], 0) ?>
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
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
            $('#salesTable').DataTable({
                pageLength: 25,
                order: [[0, 'desc']],
                language: {
                    search: "Search:",
                    lengthMenu: "Show _MENU_ records",
                    info: "Showing _START_ to _END_ of _TOTAL_ records"
                }
            });
        });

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
    </script>

</body>
</html>