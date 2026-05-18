<?php
include "auth.php";
include "../config/db.php";

if ($_SESSION['role'] != 'admin') {
    echo "Access denied";
    exit;
}

/* ===============================
   DASHBOARD DATA - REAL STAFF COUNT
================================ */

// FIXED: Staff count from staff table (not users)
$staff = mysqli_fetch_assoc(
    mysqli_query($conn, "SELECT COUNT(*) AS total FROM staff")  // ← Imebadilishwa!
);

// Products count
$products = mysqli_fetch_assoc(
    mysqli_query($conn, "SELECT COUNT(*) AS total FROM products")
);

// Low stock products (stock < 5)
$lowStock = mysqli_fetch_assoc(
    mysqli_query($conn, "SELECT COUNT(*) AS total FROM products WHERE stock < 5")
);

// Today's sales
$todaySales = mysqli_fetch_assoc(
    mysqli_query($conn,
        "SELECT IFNULL(SUM(total),0) AS total 
         FROM sales WHERE DATE(sale_date)=CURDATE()")
);

// Total revenue all time
$totalRevenue = mysqli_fetch_assoc(
    mysqli_query($conn, "SELECT IFNULL(SUM(total),0) AS total FROM sales")
);

// Total transactions
$totalTransactions = mysqli_fetch_assoc(
    mysqli_query($conn, "SELECT COUNT(*) AS total FROM sales")
);

// FIXED: Recent staff from staff table
$recentStaff = mysqli_query($conn, 
    "SELECT * FROM staff ORDER BY id DESC LIMIT 5"  // ← Imebadilishwa!
);

// Recent products (last 5)
$recentProducts = mysqli_query($conn,
    "SELECT * FROM products ORDER BY id DESC LIMIT 5"
);

// Recent sales (last 5)
$recentSales = mysqli_query($conn,
    "SELECT s.*, p.name as product_name 
     FROM sales s 
     JOIN products p ON s.product_id = p.id 
     ORDER BY s.sale_date DESC LIMIT 5"
);

// Weekly sales for chart
$weeklySales = mysqli_query($conn,
    "SELECT DATE(sale_date) as date, SUM(total) as total 
     FROM sales 
     WHERE sale_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
     GROUP BY DATE(sale_date)
     ORDER BY date"
);

$chartLabels = [];
$chartData = [];
while($row = mysqli_fetch_assoc($weeklySales)) {
    $chartLabels[] = date('D', strtotime($row['date']));
    $chartData[] = $row['total'];
}

// If no data for today, add placeholder
if(empty($chartLabels)) {
    $chartLabels = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
    $chartData = [0, 0, 0, 0, 0, 0, 0];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>

    <!-- BOOTSTRAP -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- BOOTSTRAP ICONS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        /* ==================================================
           GLOBAL
        ================================================== */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background: #020617;
            color: #e5e7eb;
            font-family: 'Inter', 'Segoe UI', system-ui, sans-serif;
            overflow-x: hidden;
        }

        /* ==================================================
           SIDEBAR
        ================================================== */
        .sidebar {
            width: 280px;
            height: 100vh;
            position: fixed;
            background: linear-gradient(180deg, #0f172a 0%, #020617 100%);
            padding: 25px 20px;
            box-shadow: 4px 0 25px rgba(0,0,0,0.6);
            border-right: 1px solid #1e293b;
            z-index: 1000;
        }

        .sidebar h3 {
            color: #38bdf8;
            margin-bottom: 40px;
            text-align: center;
            font-weight: 700;
            font-size: 24px;
            letter-spacing: 1px;
        }

        .sidebar a {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 14px 18px;
            margin-bottom: 8px;
            color: #94a3b8;
            text-decoration: none;
            border-radius: 12px;
            position: relative;
            overflow: hidden;
            transition: all 0.3s ease;
            font-weight: 500;
        }

        .sidebar a i {
            font-size: 20px;
            width: 25px;
        }

        .sidebar a:hover {
            background: #1e293b;
            transform: translateX(5px);
            color: #38bdf8;
        }

        .sidebar a.active {
            background: #1e293b;
            color: #38bdf8;
            box-shadow: 0 8px 20px rgba(56,189,248,0.2);
            border-left: 3px solid #38bdf8;
        }

        /* ==================================================
           MAIN CONTENT
        ================================================== */
        .main {
            margin-left: 300px;
            padding: 30px;
        }

        /* Header */
        .dashboard-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            background: #0f172a;
            padding: 20px 25px;
            border-radius: 16px;
            border: 1px solid #1e293b;
        }

       .dashboard-header h2 {
    margin: 0;
    font-size: 28px;
    font-weight: 600;
    background: linear-gradient(135deg, #fff, #94a3b8);

    background-clip: text;            /* standard */
    -webkit-background-clip: text;    /* webkit */

    color: transparent;
    -webkit-text-fill-color: transparent;
}

        .date-badge {
            background: #1e293b;
            padding: 10px 20px;
            border-radius: 50px;
            color: #94a3b8;
            border: 1px solid #334155;
        }

        .date-badge i {
            color: #38bdf8;
            margin-right: 8px;
        }

        /* ==================================================
           STAT CARDS
        ================================================== */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: #0f172a;
            border-radius: 20px;
            padding: 25px;
            border: 1px solid #1e293b;
            transition: all 0.3s ease;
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
            background: linear-gradient(90deg, #38bdf8, #22c55e);
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 30px -10px rgba(56,189,248,0.2);
            border-color: #38bdf8;
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            background: rgba(56,189,248,0.1);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 15px;
        }

        .stat-icon i {
            font-size: 24px;
            color: #38bdf8;
        }

        .stat-label {
            font-size: 14px;
            color: #94a3b8;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 5px;
        }

        .stat-value {
            font-size: 32px;
            font-weight: 700;
            color: white;
            margin-bottom: 5px;
        }

        .stat-trend {
            font-size: 13px;
            color: #22c55e;
        }

        .stat-trend i {
            margin-right: 4px;
        }

        /* ==================================================
           CHARTS SECTION
        ================================================== */
        .chart-card {
            background: #0f172a;
            border-radius: 20px;
            padding: 25px;
            border: 1px solid #1e293b;
            margin-bottom: 30px;
        }

        .chart-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .chart-header h4 {
            margin: 0;
            color: white;
        }

        .chart-header h4 i {
            color: #38bdf8;
            margin-right: 10px;
        }

        .chart-container {
            height: 300px;
            position: relative;
        }

        /* ==================================================
           RECENT ACTIVITY SECTION
        ================================================== */
        .activity-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }

        .activity-card {
            background: #0f172a;
            border-radius: 20px;
            padding: 25px;
            border: 1px solid #1e293b;
        }

        .activity-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid #1e293b;
        }

        .activity-header h5 {
            margin: 0;
            color: white;
        }

        .activity-header h5 i {
            color: #38bdf8;
            margin-right: 8px;
        }

        .activity-list {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .activity-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 0;
            border-bottom: 1px solid #1e293b;
        }

        .activity-item:last-child {
            border-bottom: none;
        }

        .activity-avatar {
            width: 40px;
            height: 40px;
            background: #1e293b;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #38bdf8;
        }

        .activity-info {
            flex: 1;
        }

        .activity-info h6 {
            margin: 0 0 4px 0;
            color: white;
            font-size: 14px;
        }

        .activity-info p {
            margin: 0;
            color: #94a3b8;
            font-size: 12px;
        }

        .view-all {
            color: #38bdf8;
            text-decoration: none;
            font-size: 13px;
        }

        .view-all:hover {
            text-decoration: underline;
        }

        /* ==================================================
           QUICK ACTIONS
        ================================================== */
        .quick-actions {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            margin-top: 20px;
        }

        .action-btn {
            background: #1e293b;
            color: white;
            padding: 12px 24px;
            border-radius: 12px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            transition: all 0.3s;
            border: 1px solid #334155;
        }

        .action-btn:hover {
            background: #38bdf8;
            transform: translateY(-2px);
            color: white;
        }

        .action-btn i {
            font-size: 18px;
        }

        /* ==================================================
           RIPPLE EFFECT
        ================================================== */
        @keyframes ripple {
            to {
                transform: scale(15);
                opacity: 0;
            }
        }

        .ripple-effect {
            position: absolute;
            border-radius: 50%;
            background: rgba(255,255,255,0.4);
            transform: scale(0);
            animation: ripple 0.6s linear;
            pointer-events: none;
        }

        /* ==================================================
           RESPONSIVE
        ================================================== */
        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
            }
            
            .main {
                margin-left: 0;
            }
            
            .activity-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>

    <!-- SIDEBAR -->
    <div class="sidebar">
        <h3>⚡ ADMIN</h3>

        <a href="admin_dashboard.php" class="active">
            <i class="bi bi-speedometer2"></i> Dashboard
        </a>

        <a href="view_staff.php">
            <i class="bi bi-people"></i> Staff Management
        </a>

        <a href="view_products.php">
            <i class="bi bi-box-seam"></i> Products
        </a>

        <a href="products_report.php">
            <i class="bi bi-bar-chart"></i> Products Report
        </a>
        
        <!-- FIXED: Sales icon changed to cart (not bar-chart) -->
        <a href="view_sales.php">
            <i class="bi bi-cart"></i> Sales Report
        </a>
        
        <a href="logout.php">
            <i class="bi bi-box-arrow-right"></i> Logout
        </a>
    </div>

    <!-- MAIN CONTENT -->
    <div class="main">
        <!-- Header -->
        <div class="dashboard-header">
            <h2><i class="bi bi-grid-3x3-gap-fill me-2" style="color: #38bdf8;"></i>Dashboard Overview</h2>
            <div class="date-badge">
                <i class="bi bi-calendar3"></i>
                <?= date('l, F j, Y') ?>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="bi bi-people"></i>
                </div>
                <div class="stat-label">Total Staff</div>
                <!-- FIXED: Now showing real staff count from staff table -->
                <div class="stat-value"><?= $staff['total'] ?></div>
                <div class="stat-trend">
                    <i class="bi bi-arrow-up"></i> From staff table
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">
                    <i class="bi bi-box-seam"></i>
                </div>
                <div class="stat-label">Total Products</div>
                <div class="stat-value"><?= $products['total'] ?></div>
                <div class="stat-trend">
                    <i class="bi bi-tag"></i> In inventory
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">
                    <i class="bi bi-exclamation-triangle"></i>
                </div>
                <div class="stat-label">Low Stock Alert</div>
                <div class="stat-value text-danger"><?= $lowStock['total'] ?></div>
                <div class="stat-trend">
                    <i class="bi bi-arrow-down"></i> Need restock
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">
                    <i class="bi bi-cash-stack"></i>
                </div>
                <div class="stat-label">Today's Sales</div>
                <div class="stat-value text-success">TSh <?= number_format($todaySales['total']) ?></div>
                <div class="stat-trend">
                    <i class="bi bi-arrow-up"></i> <?= date('M d') ?>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">
                    <i class="bi bi-graph-up"></i>
                </div>
                <div class="stat-label">Total Revenue</div>
                <div class="stat-value">TSh <?= number_format($totalRevenue['total']) ?></div>
                <div class="stat-trend">
                    <i class="bi bi-calendar"></i> All time
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">
                    <i class="bi bi-receipt"></i>
                </div>
                <div class="stat-label">Transactions</div>
                <div class="stat-value"><?= $totalTransactions['total'] ?></div>
                <div class="stat-trend">
                    <i class="bi bi-clock"></i> Total sales
                </div>
            </div>
        </div>

        <!-- Chart Section -->
        <div class="chart-card">
            <div class="chart-header">
                <h4><i class="bi bi-graph-up"></i> Weekly Sales Trend</h4>
                <span class="badge bg-primary">Last 7 days</span>
            </div>
            <div class="chart-container">
                <canvas id="salesChart"></canvas>
            </div>
        </div>

        <!-- Recent Activity Grid -->
        <div class="activity-grid">
            <!-- Recent Staff - FIXED: Now showing from staff table -->
            <div class="activity-card">
                <div class="activity-header">
                    <h5><i class="bi bi-people"></i> Recent Staff</h5>
                    <a href="view_staff.php" class="view-all">View All →</a>
                </div>
                <ul class="activity-list">
                    <?php 
                    if (mysqli_num_rows($recentStaff) > 0) {
                        while($row = mysqli_fetch_assoc($recentStaff)) { 
                    ?>
                    <li class="activity-item">
                        <div class="activity-avatar">
                            <i class="bi bi-person-circle"></i>
                        </div>
                        <div class="activity-info">
                            <h6><?= htmlspecialchars($row['full_name'] ?? 'Staff') ?></h6>
                            <p><i class="bi bi-briefcase"></i> <?= htmlspecialchars($row['position'] ?? 'Staff') ?></p>
                        </div>
                    </li>
                    <?php 
                        }
                    } else {
                        echo '<li class="activity-item"><div class="activity-info"><p class="text-muted">No staff yet</p></div></li>';
                    }
                    ?>
                </ul>
            </div>

            <!-- Recent Products -->
            <div class="activity-card">
                <div class="activity-header">
                    <h5><i class="bi bi-box-seam"></i> Recent Products</h5>
                    <a href="view_products.php" class="view-all">View All →</a>
                </div>
                <ul class="activity-list">
                    <?php while($row = mysqli_fetch_assoc($recentProducts)) { ?>
                    <li class="activity-item">
                        <div class="activity-avatar">
                            <i class="bi bi-box"></i>
                        </div>
                        <div class="activity-info">
                            <h6><?= htmlspecialchars($row['name']) ?></h6>
                            <p>Stock: <?= $row['stock'] ?> | TSh <?= number_format($row['price']) ?></p>
                        </div>
                    </li>
                    <?php } ?>
                </ul>
            </div>

            <!-- Recent Sales -->
            <div class="activity-card">
                <div class="activity-header">
                    <h5><i class="bi bi-cash"></i> Recent Sales</h5>
                    <a href="view_sales.php" class="view-all">View All →</a>
                </div>
                <ul class="activity-list">
                    <?php while($row = mysqli_fetch_assoc($recentSales)) { ?>
                    <li class="activity-item">
                        <div class="activity-avatar">
                            <i class="bi bi-cart"></i>
                        </div>
                        <div class="activity-info">
                            <h6><?= htmlspecialchars($row['product_name']) ?></h6>
                            <p><?= $row['quantity'] ?> units · TSh <?= number_format($row['total']) ?></p>
                        </div>
                    </li>
                    <?php } ?>
                </ul>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="quick-actions">
            <a href="add_staff.php" class="action-btn">
                <i class="bi bi-person-plus"></i> Add Staff
            </a>
            <a href="add_products.php" class="action-btn">
                <i class="bi bi-plus-circle"></i> Add Product
            </a>
            <a href="add_sales.php" class="action-btn">
                <i class="bi bi-cart-plus"></i> New Sale
            </a>
            <a href="products_report.php" class="action-btn">
                <i class="bi bi-file-text"></i> Generate Report
            </a>
        </div>
    </div>

    <!-- Chart.js Script -->
    <script>
        // Weekly Sales Chart
        const ctx = document.getElementById('salesChart').getContext('2d');
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: <?= json_encode($chartLabels) ?>,
                datasets: [{
                    label: 'Sales (TSh)',
                    data: <?= json_encode($chartData) ?>,
                    borderColor: '#38bdf8',
                    backgroundColor: 'rgba(56, 189, 248, 0.1)',
                    tension: 0.4,
                    fill: true,
                    pointBackgroundColor: '#38bdf8',
                    pointBorderColor: 'white',
                    pointRadius: 5,
                    pointHoverRadius: 8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        backgroundColor: '#0f172a',
                        titleColor: '#e5e7eb',
                        bodyColor: '#94a3b8',
                        borderColor: '#38bdf8',
                        borderWidth: 1,
                        callbacks: {
                            label: function(context) {
                                return 'TSh ' + context.raw.toLocaleString();
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: 'rgba(255,255,255,0.1)'
                        },
                        ticks: {
                            color: '#94a3b8',
                            callback: function(value) {
                                return 'TSh ' + value.toLocaleString();
                            }
                        }
                    },
                    x: {
                        grid: {
                            color: 'rgba(255,255,255,0.1)'
                        },
                        ticks: {
                            color: '#94a3b8'
                        }
                    }
                }
            }
        });

        // Ripple effect for sidebar links
        document.querySelectorAll('.sidebar a').forEach(link => {
            link.addEventListener('click', function(e) {
                // Remove active class from all
                document.querySelectorAll('.sidebar a').forEach(l => l.classList.remove('active'));
                this.classList.add('active');
                
                // Ripple effect
                const ripple = document.createElement('span');
                ripple.classList.add('ripple-effect');
                ripple.style.left = e.offsetX + 'px';
                ripple.style.top = e.offsetY + 'px';
                ripple.style.width = '20px';
                ripple.style.height = '20px';
                this.appendChild(ripple);
                
                setTimeout(() => ripple.remove(), 600);
            });
        });
    </script>

</body>
</html>