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
$selected_date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');

// Get all sales for this user grouped by date
$sales_by_date = mysqli_query($conn, 
    "SELECT 
        DATE(s.sale_date) as sale_date,
        COUNT(*) as total_sales,
        SUM(s.total) as daily_total,
        SUM(s.quantity) as total_items
     FROM sales s
     WHERE s.user_id = $user_id
     GROUP BY DATE(s.sale_date)
     ORDER BY sale_date DESC"
);

// Get sales for selected date
$selected_date_sales = mysqli_query($conn, 
    "SELECT s.*, p.name as product_name, p.price as product_price
     FROM sales s
     JOIN products p ON s.product_id = p.id
     WHERE s.user_id = $user_id AND DATE(s.sale_date) = '$selected_date'
     ORDER BY s.sale_date DESC"
);

// Calculate totals
$total_all_sales = mysqli_fetch_assoc(mysqli_query($conn, 
    "SELECT COUNT(*) as count, COALESCE(SUM(total), 0) as total 
     FROM sales WHERE user_id = $user_id"
));

// Get today's sales
$today = date('Y-m-d');
$today_sales = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COUNT(*) as count, COALESCE(SUM(total), 0) as total 
     FROM sales WHERE user_id = $user_id AND DATE(sale_date) = '$today'"
));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Historia ya Mauzo - Muhudumu</title>
    
    <!-- Bootstrap -->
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

        .add-btn {
            background: #22c55e;
            color: white;
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
        }

        .add-btn:hover {
            background: #16a34a;
            transform: translateY(-2px);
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
        }

        .back-btn:hover {
            background: #4b5563;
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

        /* Main Grid */
        .history-grid {
            display: grid;
            grid-template-columns: 300px 1fr;
            gap: 25px;
            margin-bottom: 30px;
        }

        /* Dates Sidebar */
        .dates-sidebar {
            background: #1e293b;
            border-radius: 16px;
            padding: 20px;
            border: 1px solid #334155;
            height: fit-content;
        }

        .dates-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid #334155;
        }

        .dates-header h5 {
            color: white;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .dates-header h5 i {
            color: #22c55e;
        }

        .date-list {
            list-style: none;
            padding: 0;
            margin: 0;
            max-height: 500px;
            overflow-y: auto;
        }

        .date-item {
            margin-bottom: 8px;
        }

        .date-link {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 15px;
            background: #334155;
            border: 1px solid #475569;
            border-radius: 10px;
            color: #e5e7eb;
            text-decoration: none;
            transition: 0.3s;
        }

        .date-link:hover {
            background: #22c55e;
            border-color: #22c55e;
            transform: translateX(5px);
        }

        .date-link:hover .date-weekday,
        .date-link:hover .date-total,
        .date-link:hover .date-count {
            color: white;
        }

        .date-link.active {
            background: #22c55e;
            border-color: #22c55e;
        }

        .date-link.active .date-weekday,
        .date-link.active .date-total,
        .date-link.active .date-count {
            color: white;
        }

        .date-info {
            display: flex;
            flex-direction: column;
        }

        .date-day {
            font-weight: 600;
            font-size: 16px;
        }

        .date-weekday {
            font-size: 12px;
            color: #94a3b8;
        }

        .date-stats {
            text-align: right;
        }

        .date-total {
            font-weight: 600;
            color: #22c55e;
        }

        .date-count {
            font-size: 11px;
            color: #94a3b8;
        }

        /* Sales Card */
        .sales-card {
            background: #1e293b;
            border-radius: 16px;
            padding: 25px;
            border: 1px solid #334155;
        }

        .sales-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid #334155;
        }

        .sales-header h4 {
            color: white;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .sales-header h4 i {
            color: #22c55e;
        }

        .date-display {
            background: #334155;
            padding: 8px 15px;
            border-radius: 50px;
            color: #22c55e;
            font-weight: 600;
        }

        /* Table */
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
            padding: 12px;
            border-bottom: 1px solid #334155;
        }

        tr:hover {
            background: #2d3b4f;
        }

        /* Badges */
        .badge {
            padding: 4px 10px;
            border-radius: 50px;
            font-size: 12px;
            font-weight: 500;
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

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 50px;
            color: #94a3b8;
        }

        .empty-state i {
            font-size: 60px;
            color: #334155;
            margin-bottom: 15px;
        }

        /* Recent Sales Preview */
        .recent-preview {
            background: #1e293b;
            border-radius: 12px;
            padding: 20px;
            border: 1px solid #334155;
        }

        .preview-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }

        .preview-header span {
            color: white;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .preview-header i {
            color: #22c55e;
        }

        .preview-items {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }

        .preview-item {
            background: #334155;
            padding: 10px 15px;
            border-radius: 8px;
            border: 1px solid #475569;
            font-size: 13px;
        }

        .preview-item .text-success {
            color: #22c55e !important;
            font-weight: 600;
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
            .history-grid {
                grid-template-columns: 1fr;
            }

            .preview-items {
                flex-direction: column;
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
                <a href="view_sales.php" class="sidebar-link active">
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
                <a href="my_reports.php" class="sidebar-link">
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
                <i class="fas fa-clock"></i>
                Historia ya Mauzo
            </h2>
            <div>
                <a href="add_sales.php" class="add-btn">
                    <i class="fas fa-plus-circle"></i> Ongeza Mauzo
                </a>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-shopping-cart"></i>
                </div>
                <div class="stat-info">
                    <h3><?= $total_all_sales['count'] ?></h3>
                    <p>Jumla ya Mauzo</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-coins"></i>
                </div>
                <div class="stat-info">
                    <h3>TSh <?= number_format($total_all_sales['total'], 0) ?></h3>
                    <p>Mapato Yote</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-calendar-day"></i>
                </div>
                <div class="stat-info">
                    <h3><?= $today_sales['count'] ?></h3>
                    <p>Mauzo ya Leo</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-cash-register"></i>
                </div>
                <div class="stat-info">
                    <h3>TSh <?= number_format($today_sales['total'], 0) ?></h3>
                    <p>Mapato ya Leo</p>
                </div>
            </div>
        </div>

        <!-- History Grid -->
        <div class="history-grid">
            <!-- Dates Sidebar -->
            <div class="dates-sidebar">
                <div class="dates-header">
                    <h5>
                        <i class="fas fa-calendar-alt"></i> Siku
                    </h5>
                    <span class="text-muted"><?= mysqli_num_rows($sales_by_date) ?></span>
                </div>
                
                <ul class="date-list">
                    <?php 
                    if (mysqli_num_rows($sales_by_date) > 0) {
                        while ($date_group = mysqli_fetch_assoc($sales_by_date)): 
                            $is_active = ($date_group['sale_date'] == $selected_date) ? 'active' : '';
                            $weekday = date('l', strtotime($date_group['sale_date']));
                            $day = date('d', strtotime($date_group['sale_date']));
                            $month = date('M', strtotime($date_group['sale_date']));
                    ?>
                    <li class="date-item">
                        <a href="?date=<?= $date_group['sale_date'] ?>" 
                           class="date-link <?= $is_active ?>">
                            <div class="date-info">
                                <span class="date-day"><?= $day ?> <?= $month ?></span>
                                <span class="date-weekday"><?= $weekday ?></span>
                            </div>
                            <div class="date-stats">
                                <div class="date-total">TSh <?= number_format($date_group['daily_total'], 0) ?></div>
                                <div class="date-count">Mauzo: <?= $date_group['total_sales'] ?></div>
                            </div>
                        </a>
                    </li>
                    <?php 
                        endwhile; 
                    } else { 
                    ?>
                    <li class="text-center text-muted py-4">Hakuna mauzo bado</li>
                    <?php } ?>
                </ul>
            </div>

            <!-- Sales for Selected Date -->
            <div class="sales-card">
                <div class="sales-header">
                    <h4>
                        <i class="fas fa-list"></i>
                        Mauzo ya Tarehe
                    </h4>
                    <span class="date-display">
                        <i class="fas fa-calendar"></i>
                        <?= date('d/m/Y', strtotime($selected_date)) ?>
                    </span>
                </div>

                <?php if (mysqli_num_rows($selected_date_sales) > 0): ?>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Bidhaa</th>
                                <th>Idadi</th>
                                <th>Bei</th>
                                <th>Jumla</th>
                                <th>Malipo</th>
                                <th>Muda</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $daily_total = 0;
                            while ($sale = mysqli_fetch_assoc($selected_date_sales)): 
                                $daily_total += $sale['total'];
                            ?>
                            <tr>
                                <td>#<?= $sale['id'] ?></td>
                                <td><?= htmlspecialchars($sale['product_name']) ?></td>
                                <td><?= $sale['quantity'] ?></td>
                                <td>TSh <?= number_format($sale['product_price'], 0) ?></td>
                                <td class="amount">TSh <?= number_format($sale['total'], 0) ?></td>
                                <td>
                                    <?php 
                                    $badge_class = 'badge-cash';
                                    $icon = 'cash';
                                    if ($sale['payment_method'] == 'Card') {
                                        $badge_class = 'badge-card';
                                        $icon = 'credit-card';
                                    }
                                    if ($sale['payment_method'] == 'M-Pesa') {
                                        $badge_class = 'badge-mpesa';
                                        $icon = 'phone';
                                    }
                                    ?>
                                    <span class="badge <?= $badge_class ?>">
                                        <i class="bi bi-<?= $icon ?>"></i>
                                        <?= $sale['payment_method'] ?>
                                    </span>
                                </td>
                                <td><?= date('H:i', strtotime($sale['sale_date'])) ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                        <tfoot>
                            <tr style="background: #334155;">
                                <td colspan="4" style="text-align: right; font-weight: 600;">Jumla ya Siku:</td>
                                <td colspan="3" style="font-weight: 700; color: #22c55e;">
                                    TSh <?= number_format($daily_total, 0) ?>
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-calendar-times"></i>
                    <h5>Hakuna Mauzo</h5>
                    <p class="text-muted">Hakuna mauzo yaliyorekodiwa kwa tarehe <?= date('d/m/Y', strtotime($selected_date)) ?></p>
                    <a href="add_sales.php" class="btn btn-success mt-3">
                        <i class="fas fa-plus-circle"></i> Ongeza Mauzo
                    </a>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Recent Sales Preview -->
        <?php
        $recent_any = mysqli_query($conn, 
            "SELECT s.*, p.name as product_name 
             FROM sales s
             JOIN products p ON s.product_id = p.id
             WHERE s.user_id = $user_id
             ORDER BY s.sale_date DESC
             LIMIT 5"
        );
        ?>
        
        <?php if (mysqli_num_rows($recent_any) > 0): ?>
        <div class="recent-preview">
            <div class="preview-header">
                <span>
                    <i class="fas fa-bolt"></i>
                    Mauzo ya Karibuni
                </span>
                <small class="text-muted">Mauzo 5 ya mwisho</small>
            </div>
            <div class="preview-items">
                <?php while ($recent = mysqli_fetch_assoc($recent_any)): ?>
                <div class="preview-item">
                    <small>
                        <?= date('d/m H:i', strtotime($recent['sale_date'])) ?> - 
                        <?= htmlspecialchars($recent['product_name']) ?> 
                        (<?= $recent['quantity'] ?>) - 
                        <span class="text-success">TSh <?= number_format($recent['total'], 0) ?></span>
                    </small>
                </div>
                <?php endwhile; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- JavaScript -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Active link highlighting
        document.querySelectorAll('.sidebar-link').forEach(link => {
            link.addEventListener('click', function() {
                document.querySelectorAll('.sidebar-link').forEach(l => l.classList.remove('active'));
                this.classList.add('active');
            });
        });

        // Auto-hide success message
        <?php if (isset($_GET['success']) && $_GET['success'] == 'added'): ?>
        setTimeout(function() {
            alert('✅ Mauzo yameongezwa kikamilifu!');
        }, 500);
        <?php endif; ?>
    </script>

</body>
</html>