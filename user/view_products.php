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

// Get all products
$products = mysqli_query($conn, "SELECT * FROM products ORDER BY id DESC");

// Get statistics
$total_products = mysqli_num_rows($products);
$total_stock = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(stock) as total FROM products"))['total'];
$low_stock = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM products WHERE stock < 10"))['total'];

// Check for success message from add_product.php or edit_product.php
$success = isset($_GET['success']) ? $_GET['success'] : '';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Products - Muhudumu</title>
    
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

        /* Alert Message */
        .alert-custom {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            animation: slideDown 0.5s ease;
        }

        .alert-success {
            background: rgba(34, 197, 94, 0.1);
            border: 1px solid #22c55e;
            color: #22c55e;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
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

        /* Header */
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
        }

        .page-header h2 {
            color: white;
            margin: 0;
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

        /* Table */
        .table-container {
            background: #1e293b;
            border-radius: 12px;
            padding: 20px;
            border: 1px solid #334155;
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
        }

        td {
            padding: 12px;
            border-bottom: 1px solid #334155;
        }

        tr:hover {
            background: #2d3b4f;
        }

        /* Stock Status */
        .stock-high { color: #22c55e; }
        .stock-low { color: #ef4444; }
        .stock-medium { color: #f59e0b; }

        /* Action Buttons */
        .action-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 32px;
            height: 32px;
            border-radius: 6px;
            color: white;
            text-decoration: none;
            margin: 0 3px;
            transition: all 0.3s;
            border: none;
            cursor: pointer;
        }

        .view-btn {
            background: #3b82f6;
        }

        .edit-btn {
            background: #f59e0b;
        }

        .action-btn:hover {
            transform: translateY(-2px);
        }

        /* View Modal */
        .modal-content {
            background: #1e293b;
            border: 1px solid #334155;
            color: white;
        }

        .modal-header {
            border-bottom: 1px solid #334155;
        }

        .modal-footer {
            border-top: 1px solid #334155;
        }

        .btn-close {
            filter: invert(1);
        }

        .detail-item {
            display: flex;
            margin-bottom: 15px;
            padding-bottom: 15px;
            border-bottom: 1px solid #334155;
        }

        .detail-label {
            width: 100px;
            color: #94a3b8;
        }

        .detail-value {
            flex: 1;
            color: white;
            font-weight: 600;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 40px;
            color: #94a3b8;
        }

        .empty-state i {
            font-size: 50px;
            margin-bottom: 15px;
            color: #334155;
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

            .stats-grid {
                grid-template-columns: 1fr;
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
                <a href="view_products.php" class="sidebar-link active">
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
        <!-- Success Message -->
        <?php if ($success == 'added'): ?>
            <div class="alert-custom alert-success">
                <i class="bi bi-check-circle-fill"></i>
                Bidhaa imeongezwa kikamilifu!
            </div>
        <?php endif; ?>
        
        <?php if ($success == 'updated'): ?>
            <div class="alert-custom alert-success">
                <i class="bi bi-check-circle-fill"></i>
                Bidhaa imebadilishwa kikamilifu!
            </div>
        <?php endif; ?>

        <!-- Statistics Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-boxes"></i>
                </div>
                <div class="stat-info">
                    <h3><?= $total_products ?></h3>
                    <p>Jumla Bidhaa</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-cubes"></i>
                </div>
                <div class="stat-info">
                    <h3><?= number_format($total_stock) ?></h3>
                    <p>Jumla Stock</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
                <div class="stat-info">
                    <h3 style="color: #ef4444;"><?= $low_stock ?></h3>
                    <p>Stock Chache</p>
                </div>
            </div>
        </div>

        <!-- Header with Buttons -->
        <div class="page-header">
            <h2>
                <i class="fas fa-boxes"></i>
                Bidhaa Zote
            </h2>
            <a href="add_product.php" class="add-btn">
                <i class="fas fa-plus-circle"></i> Ongeza
            </a>
        </div>

        <!-- Products Table -->
        <div class="table-container">
            <?php if (mysqli_num_rows($products) > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Bidhaa</th>
                        <th>Bei (TSh)</th>
                        <th>Stock</th>
                        <th>Hali</th>
                        <th>Vitendo</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = mysqli_fetch_assoc($products)): 
                        // Determine stock status
                        if ($row['stock'] > 20) {
                            $status = "Nzuri";
                            $status_class = "stock-high";
                            $icon = "bi-check-circle-fill";
                        } elseif ($row['stock'] > 5) {
                            $status = "Wastani";
                            $status_class = "stock-medium";
                            $icon = "bi-exclamation-circle-fill";
                        } else {
                            $status = "Chache";
                            $status_class = "stock-low";
                            $icon = "bi-exclamation-triangle-fill";
                        }
                    ?>
                    <tr>
                        <td>#<?= $row['id'] ?></td>
                        <td><strong><?= htmlspecialchars($row['name']) ?></strong></td>
                        <td>TSh <?= number_format($row['price'], 0) ?></td>
                        <td><?= $row['stock'] ?></td>
                        <td class="<?= $status_class ?>">
                            <i class="bi <?= $icon ?>"></i> <?= $status ?>
                        </td>
                        <td>
                            <!-- View Button (Modal) -->
                            <button class="action-btn view-btn" 
                                    onclick="viewProduct(<?= $row['id'] ?>, '<?= $row['name'] ?>', <?= $row['price'] ?>, <?= $row['stock'] ?>)"
                                    title="Angalia">
                                <i class="bi bi-eye"></i>
                            </button>
                            
                            <!-- Edit Button (Link to edit_product.php) -->
                            <a href="edit_products.php?id=<?= $row['id'] ?>" class="action-btn edit-btn" title="Hariri">
                                <i class="bi bi-pencil"></i>
                            </a>
                            
                            <!-- NO DELETE BUTTON -->
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
            <?php else: ?>
            <div class="empty-state">
                <i class="bi bi-box-seam"></i>
                <p>Hakuna bidhaa zilizopo</p>
                <a href="add_product.php" class="btn btn-success mt-3">
                    <i class="bi bi-plus-lg"></i> Ongeza Bidhaa ya Kwanza
                </a>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- VIEW MODAL -->
    <div class="modal fade" id="viewModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="bi bi-info-circle text-primary"></i> Maelezo ya Bidhaa
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="detail-item">
                        <div class="detail-label">ID:</div>
                        <div class="detail-value" id="view_id"></div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label">Jina:</div>
                        <div class="detail-value" id="view_name"></div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label">Bei:</div>
                        <div class="detail-value" id="view_price"></div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label">Stock:</div>
                        <div class="detail-value" id="view_stock"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Funga</button>
                </div>
            </div>
        </div>
    </div>

    <!-- JavaScript -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // View Product (Modal)
        function viewProduct(id, name, price, stock) {
            document.getElementById('view_id').innerText = '#' + id;
            document.getElementById('view_name').innerText = name;
            document.getElementById('view_price').innerText = 'TSh ' + new Intl.NumberFormat().format(price);
            document.getElementById('view_stock').innerText = stock + ' units';
            
            new bootstrap.Modal(document.getElementById('viewModal')).show();
        }

        // Auto-hide success message after 3 seconds
        setTimeout(function() {
            document.querySelector('.alert-custom')?.remove();
        }, 3000);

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