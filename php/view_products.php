<?php
include "auth.php";
include "../config/db.php";

// Check if user is admin
if ($_SESSION['role'] != 'admin') {
    echo "Access denied";
    exit;
}

// Get all products
$sql = "SELECT * FROM products ORDER BY id DESC";
$result = mysqli_query($conn, $sql);

// Get statistics
$total_products = mysqli_num_rows($result);

// Total stock
$total_stock = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(stock) as total FROM products"))['total'];

// Total value
$total_value = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(price * stock) as total FROM products"))['total'];

// Average price
$avg_price = mysqli_fetch_assoc(mysqli_query($conn, "SELECT AVG(price) as avg FROM products"))['avg'];

// Low stock count (stock < 10)
$low_stock = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM products WHERE stock < 10"))['total'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Products - Admin Panel</title>

    <!-- BOOTSTRAP -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- BOOTSTRAP ICONS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">

    <!-- FONT AWESOME -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- DATA TABLES -->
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
            padding: 30px;
        }

        /* Header */
        .page-header {
            background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
            border-radius: 20px;
            padding: 25px 30px;
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border: 1px solid #334155;
            box-shadow: 0 20px 40px rgba(0,0,0,0.4);
        }

        .header-left {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .back-btn {
            background: #334155;
            color: white;
            width: 50px;
            height: 50px;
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
            color: white;
        }

        .page-header h2 {
            margin: 0;
            color: white;
            font-size: 28px;
            font-weight: 600;
        }

        .page-header h2 i {
            color: #38bdf8;
            margin-right: 10px;
            background: rgba(56,189,248,0.1);
            padding: 10px;
            border-radius: 12px;
        }

        .add-btn {
            background: #22c55e;
            color: white;
            padding: 12px 24px;
            border-radius: 12px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            transition: all 0.3s;
            font-weight: 500;
            border: 1px solid #16a34a;
        }

        .add-btn:hover {
            background: #16a34a;
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(34,197,94,0.3);
            color: white;
        }

        /* Statistics Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: #1e293b;
            border-radius: 16px;
            padding: 20px;
            border: 1px solid #334155;
            display: flex;
            align-items: center;
            gap: 15px;
            transition: all 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            border-color: #38bdf8;
            box-shadow: 0 10px 20px rgba(56,189,248,0.2);
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            background: rgba(56,189,248,0.1);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            color: #38bdf8;
        }

        .stat-info h4 {
            margin: 0;
            font-size: 28px;
            font-weight: 700;
            color: white;
        }

        .stat-info p {
            margin: 5px 0 0;
            color: #94a3b8;
            font-size: 14px;
        }

        /* Table Container */
        .table-container {
            background: #1e293b;
            border-radius: 20px;
            padding: 25px;
            border: 1px solid #334155;
            box-shadow: 0 20px 40px rgba(0,0,0,0.3);
        }

        .table-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 20px;
            border-bottom: 1px solid #334155;
        }

        .table-header h3 {
            margin: 0;
            color: white;
            font-size: 20px;
        }

        .table-header h3 i {
            color: #38bdf8;
            margin-right: 10px;
        }

        .table-info {
            color: #94a3b8;
            font-size: 14px;
        }

        /* Table Styling */
        .table {
            width: 100%;
            border-collapse: collapse;
        }

        .table thead th {
            background: #334155;
            color: white;
            padding: 15px;
            font-weight: 500;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border: none;
        }

        .table tbody td {
            padding: 15px;
            color: #0d0d0e;
            border-bottom: 1px solid #334155;
            vertical-align: middle;
        }

        .table tbody tr:hover {
            background: #2d3b4f;
        }

        /* Product Info */
        .product-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .product-icon {
            width: 40px;
            height: 40px;
            background: #334155;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #38bdf8;
            font-size: 20px;
        }

        .product-name {
            font-weight: 600;
            color: black;
        }

        /* Stock Badges */
        .stock-badge {
            padding: 6px 12px;
            border-radius: 50px;
            font-size: 12px;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .stock-high {
            background: rgba(34, 197, 94, 0.2);
            color: #22c55e;
        }

        .stock-medium {
            background: rgba(245, 158, 11, 0.2);
            color: #f59e0b;
        }

        .stock-low {
            background: rgba(239, 68, 68, 0.2);
            color: #ef4444;
        }

        /* Price Format */
        .price {
            font-weight: 600;
            color: #f59e0b;
        }

        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 8px;
            justify-content: center;
        }

        .action-btn {
            width: 36px;
            height: 36px;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            transition: all 0.3s;
            border: none;
            cursor: pointer;
        }

        .view-btn {
            background: #3b82f6;
            color: white;
        }

        .view-btn:hover {
            background: #2563eb;
            transform: translateY(-2px);
        }

        .edit-btn {
            background: #f59e0b;
            color: white;
        }

        .edit-btn:hover {
            background: #d97706;
            transform: translateY(-2px);
        }

        .delete-btn {
            background: #ef4444;
            color: white;
        }

        .delete-btn:hover {
            background: #b91c1c;
            transform: translateY(-2px);
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
        }

        .empty-state i {
            font-size: 80px;
            color: #334155;
            margin-bottom: 20px;
        }

        .empty-state h4 {
            color: white;
            margin-bottom: 10px;
        }

        .empty-state p {
            color: #94a3b8;
        }

        /* Modal Styling */
        .modal-content {
            background: #1e293b;
            border: 1px solid #334155;
            border-radius: 16px;
        }

        .modal-header {
            border-bottom: 1px solid #334155;
            padding: 20px;
        }

        .modal-header h5 {
            color: white;
        }

        .modal-header .btn-close {
            filter: invert(1);
        }

        .modal-body {
            padding: 20px;
        }

        .modal-footer {
            border-top: 1px solid #334155;
            padding: 20px;
        }

        .detail-row {
            display: flex;
            margin-bottom: 15px;
            padding-bottom: 15px;
            border-bottom: 1px solid #334155;
        }

        .detail-label {
            width: 120px;
            color: #94a3b8;
        }

        .detail-value {
            flex: 1;
            color: white;
            font-weight: 500;
        }

        /* Ripple Effect */
        @keyframes ripple {
            to {
                transform: scale(15);
                opacity: 0;
            }
        }

        .ripple {
            position: absolute;
            border-radius: 50%;
            background: rgba(255,255,255,0.4);
            transform: scale(0);
            animation: ripple 0.6s linear;
            pointer-events: none;
        }

        /* Responsive */
        @media (max-width: 768px) {
            body {
                padding: 15px;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .page-header {
                flex-direction: column;
                gap: 15px;
            }

            .header-left {
                width: 100%;
                justify-content: space-between;
            }

            .action-buttons {
                flex-wrap: wrap;
            }
        }

        /* DataTables Customization */
        .dataTables_wrapper .dataTables_length,
        .dataTables_wrapper .dataTables_filter,
        .dataTables_wrapper .dataTables_info,
        .dataTables_wrapper .dataTables_paginate {
            color: #f7efef !important;
            margin: 10px 0;
        }

        .dataTables_wrapper .dataTables_filter input {
            background: #334155;
            border: 1px solid #475569;
            color: white;
            border-radius: 8px;
            padding: 8px 12px;
            margin-left: 10px;
        }

        .dataTables_wrapper .dataTables_filter input:focus {
            outline: none;
            border-color: #38bdf8;
        }

        .dataTables_wrapper .dataTables_length select {
            background: #334155;
            border: 1px solid #475569;
            color: white;
            border-radius: 8px;
            padding: 8px 12px;
            margin: 0 5px;
        }

        .dataTables_wrapper .dataTables_paginate .paginate_button {
            color: #e5e7eb !important;
            border: 1px solid #334155 !important;
            border-radius: 8px !important;
            margin: 0 3px;
            padding: 8px 12px !important;
        }

        .dataTables_wrapper .dataTables_paginate .paginate_button:hover {
            background: #38bdf8 !important;
            color: white !important;
            border-color: #38bdf8 !important;
        }

        .dataTables_wrapper .dataTables_paginate .paginate_button.current {
            background: #38bdf8 !important;
            color: white !important;
            border-color: #38bdf8 !important;
        }
    </style>
</head>
<body>

    <!-- Header with Back Button -->
    <div class="page-header">
        <div class="header-left">
            <a href="admin_dashboard.php" class="back-btn" title="Back to Dashboard">
                <i class="fas fa-arrow-left"></i>
            </a>
            <h2>
                <i class="fas fa-boxes"></i>
                Products Management
            </h2>
        </div>
        <a href="add_products.php" class="add-btn">
            <i class="fas fa-plus-circle"></i>
            Add New Product
        </a>
    </div>

    <!-- Statistics Cards -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-boxes"></i>
            </div>
            <div class="stat-info">
                <h4><?= $total_products ?></h4>
                <p>Total Products</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-cubes"></i>
            </div>
            <div class="stat-info">
                <h4><?= number_format($total_stock) ?></h4>
                <p>Total Stock</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-chart-line"></i>
            </div>
            <div class="stat-info">
                <h4>TSh <?= number_format($avg_price, 0) ?></h4>
                <p>Average Price</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            <div class="stat-info">
                <h4 style="color: #ef4444;"><?= $low_stock ?></h4>
                <p>Low Stock Items</p>
            </div>
        </div>
    </div>

    <!-- Products Table -->
    <div class="table-container">
        <div class="table-header">
            <h3>
                <i class="fas fa-list"></i>
                All Products
            </h3>
            <div class="table-info">
                <i class="fas fa-database"></i> Total: <?= $total_products ?> products
                <?php if($total_value > 0): ?>
                · <i class="fas fa-coins"></i> Value: TSh <?= number_format($total_value) ?>
                <?php endif; ?>
            </div>
        </div>

        <?php if (mysqli_num_rows($result) > 0): ?>
        <div class="table-responsive">
            <table class="table" id="productsTable">
                <thead>
                    <tr>
                        <th>Actions</th>
                        <th>ID</th>
                        <th>Product Name</th>
                        <th>Price (TSh)</th>
                        <th>Stock</th>
                        <th>Status</th>
                        <th>Total Value</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = mysqli_fetch_assoc($result)) { 
                        // Determine stock status
                        if ($row['stock'] > 20) {
                            $stock_status = 'High';
                            $stock_class = 'stock-high';
                        } elseif ($row['stock'] >= 10) {
                            $stock_status = 'Medium';
                            $stock_class = 'stock-medium';
                        } else {
                            $stock_status = 'Low';
                            $stock_class = 'stock-low';
                        }
                        
                        $total_value_product = $row['price'] * $row['stock'];
                    ?>
                    <tr>
                        <td>
                            <div class="action-buttons">
                                <!-- View Button -->
                                <button type="button" class="action-btn view-btn" 
                                        onclick="viewProduct(<?= $row['id'] ?>, '<?= $row['name'] ?>', <?= $row['price'] ?>, <?= $row['stock'] ?>, <?= $total_value_product ?>)"
                                        title="View Details">
                                    <i class="fas fa-eye"></i>
                                </button>

                                <!-- Edit Button -->
                                <a href="update_products.php?id=<?= $row['id'] ?>" class="action-btn edit-btn" title="Edit Product">
                                    <i class="fas fa-edit"></i>
                                </a>

                                <!-- Delete Button -->
                                <a href="delete_products.php?id=<?= $row['id'] ?>" 
                                   class="action-btn delete-btn" 
                                   title="Delete Product"
                                   onclick="return confirmDelete('<?= $row['name'] ?>')">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </div>
                        </td>
                        <td><strong>#<?= $row['id'] ?></strong></td>
                        <td>
                            <div class="product-info">
                                <div class="product-icon">
                                    <i class="fas fa-box"></i>
                                </div>
                                <span class="product-name"><?= htmlspecialchars($row['name']) ?></span>
                            </div>
                        </td>
                        <td><span class="price">TSh <?= number_format($row['price'], 0) ?></span></td>
                        <td><?= $row['stock'] ?></td>
                        <td>
                            <span class="stock-badge <?= $stock_class ?>">
                                <i class="fas fa-<?= $stock_status == 'High' ? 'check-circle' : ($stock_status == 'Medium' ? 'exclamation-circle' : 'times-circle') ?>"></i>
                                <?= $stock_status ?>
                            </span>
                        </td>
                        <td><span class="price">TSh <?= number_format($total_value_product, 0) ?></span></td>
                    </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div class="empty-state">
            <i class="fas fa-box-open"></i>
            <h4>No Products Found</h4>
            <p>Click the "Add New Product" button to get started.</p>
        </div>
        <?php endif; ?>
    </div>

    <!-- View Product Modal -->
    <div class="modal fade" id="viewProductModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-box me-2" style="color: #38bdf8;"></i>
                        Product Details
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="detail-row">
                        <div class="detail-label">ID:</div>
                        <div class="detail-value" id="modal_id"></div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">Product Name:</div>
                        <div class="detail-value" id="modal_name"></div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">Price:</div>
                        <div class="detail-value" id="modal_price"></div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">Stock:</div>
                        <div class="detail-value" id="modal_stock"></div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">Total Value:</div>
                        <div class="detail-value" id="modal_value"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <a href="#" id="modal_edit_btn" class="btn btn-warning">
                        <i class="fas fa-edit"></i> Edit Product
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Required Scripts -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/dataTables.bootstrap5.min.js"></script>

    <script>
        // Initialize DataTable
        $(document).ready(function() {
            $('#productsTable').DataTable({
                pageLength: 10,
                lengthMenu: [[10, 25, 50, -1], [10, 25, 50, "All"]],
                order: [[1, 'desc']],
                language: {
                    search: "Search products:",
                    lengthMenu: "Show _MENU_ products",
                    info: "Showing _START_ to _END_ of _TOTAL_ products",
                    paginate: {
                        first: "First",
                        last: "Last",
                        next: "Next",
                        previous: "Previous"
                    }
                }
            });
        });

        // View Product Function
        function viewProduct(id, name, price, stock, totalValue) {
            document.getElementById('modal_id').innerHTML = '#' + id;
            document.getElementById('modal_name').innerHTML = name;
            document.getElementById('modal_price').innerHTML = 'TSh ' + new Intl.NumberFormat().format(price);
            document.getElementById('modal_stock').innerHTML = stock + ' units';
            document.getElementById('modal_value').innerHTML = 'TSh ' + new Intl.NumberFormat().format(totalValue);
            
            // Set edit button link
            document.getElementById('modal_edit_btn').href = 'update_products.php?id=' + id;
            
            // Show modal
            new bootstrap.Modal(document.getElementById('viewProductModal')).show();
        }

        // Confirm Delete Function
        function confirmDelete(name) {
            return confirm('⚠️ Are you sure you want to delete this product?\n\nProduct: ' + name + '\n\nThis action cannot be undone!');
        }

        // Ripple effect for buttons
        document.querySelectorAll(".back-btn, .add-btn, .action-btn").forEach(btn => {
            btn.addEventListener("click", function(e) {
                const circle = document.createElement("span");
                circle.classList.add("ripple");
                circle.style.left = e.offsetX + "px";
                circle.style.top = e.offsetY + "px";
                circle.style.width = "20px";
                circle.style.height = "20px";
                this.appendChild(circle);
                setTimeout(() => circle.remove(), 600);
            });
        });

        // Success/Error messages from URL
        const urlParams = new URLSearchParams(window.location.search);
        if(urlParams.has('success')) {
            if(urlParams.get('success') == 'added') {
                alert('✅ Product added successfully!');
            } else if(urlParams.get('success') == 'updated') {
                alert('✅ Product updated successfully!');
            } else if(urlParams.get('success') == 'deleted') {
                alert('✅ Product deleted successfully!');
            }
        }
    </script>

</body>
</html>