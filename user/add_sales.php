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

$message = "";
$message_type = "";

// Get all products with stock > 0
$products = mysqli_query($conn, "SELECT * FROM products WHERE stock > 0 ORDER BY name ASC");

// Handle sale submission
if (isset($_POST['add_sale'])) {
    $product_id = (int)$_POST['product_id'];
    $quantity = (int)$_POST['quantity'];
    $payment_method = mysqli_real_escape_string($conn, $_POST['payment_method']);
    
    // Get product details
    $product_query = mysqli_query($conn, "SELECT * FROM products WHERE id = $product_id");
    $product = mysqli_fetch_assoc($product_query);
    
    if (!$product) {
        $message = "❌ Bidhaa haipatikani";
        $message_type = "error";
    } elseif ($quantity <= 0) {
        $message = "❌ Idadi lazima iwe zaidi ya 0";
        $message_type = "error";
    } elseif ($quantity > $product['stock']) {
        $message = "❌ Samahani, bidhaa haitoshi. Ipo: " . $product['stock'];
        $message_type = "error";
    } else {
        // Calculate total
        $total = $product['price'] * $quantity;
        
        // Start transaction
        mysqli_begin_transaction($conn);
        
        try {
            // Insert into sales table
            $sale_sql = "INSERT INTO sales (user_id, product_id, quantity, total, payment_method, sale_date) 
                         VALUES ($user_id, $product_id, $quantity, $total, '$payment_method', NOW())";
            mysqli_query($conn, $sale_sql);
            
            // Update product stock
            $new_stock = $product['stock'] - $quantity;
            $update_sql = "UPDATE products SET stock = $new_stock WHERE id = $product_id";
            mysqli_query($conn, $update_sql);
            
            // Commit transaction
            mysqli_commit($conn);
            
            $message = "✅ Mauzo yamehifadhiwa kikamilifu!";
            $message_type = "success";
            
        } catch (Exception $e) {
            mysqli_rollback($conn);
            $message = "❌ Kuna tatizo: " . $e->getMessage();
            $message_type = "error";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ongeza Mauzo - Muhudumu</title>
    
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

        /* Form Card */
        .form-card {
            background: #1e293b;
            border-radius: 16px;
            padding: 30px;
            border: 1px solid #334155;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
            max-width: 700px;
            margin: 0 auto;
        }

        .form-card h4 {
            color: white;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 1px solid #334155;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 20px;
        }

        .form-card h4 i {
            color: #22c55e;
        }

        /* Alert */
        .alert {
            padding: 12px 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            animation: slideIn 0.5s ease;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .alert-success {
            background: rgba(34,197,94,0.1);
            border: 1px solid #22c55e;
            color: #22c55e;
        }

        .alert-error {
            background: rgba(239,68,68,0.1);
            border: 1px solid #ef4444;
            color: #ef4444;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #e5e7eb;
            font-weight: 500;
        }

        .form-group label i {
            color: #22c55e;
            margin-right: 8px;
        }

        .form-control, .form-select {
            width: 100%;
            padding: 12px 15px;
            background: #334155;
            border: 1px solid #475569;
            border-radius: 8px;
            color: white;
            font-size: 15px;
            transition: 0.3s;
        }

        .form-control:focus, .form-select:focus {
            outline: none;
            border-color: #22c55e;
            box-shadow: 0 0 0 2px rgba(34,197,94,0.2);
        }

        /* Product Info Box */
        .product-info {
            background: #0f172a;
            border-radius: 10px;
            padding: 15px;
            margin: 15px 0;
            border: 1px solid #334155;
        }

        .info-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
            padding-bottom: 8px;
            border-bottom: 1px solid #334155;
        }

        .info-row:last-child {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 0;
        }

        .info-label {
            color: #94a3b8;
        }

        .info-value {
            color: white;
            font-weight: 600;
        }

        .price-value {
            color: #f59e0b;
            font-size: 18px;
            font-weight: 700;
        }

        /* Payment Methods */
        .payment-methods {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
            margin: 15px 0;
        }

        .payment-option {
            position: relative;
        }

        .payment-option input[type="radio"] {
            display: none;
        }

        .payment-option label {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 5px;
            padding: 12px;
            background: #334155;
            border: 1px solid #475569;
            border-radius: 8px;
            color: #94a3b8;
            cursor: pointer;
            transition: 0.3s;
        }

        .payment-option input[type="radio"]:checked + label {
            background: #22c55e;
            color: white;
            border-color: #22c55e;
        }

        .payment-option label i {
            font-size: 20px;
        }

        /* Total Box */
        .total-box {
            background: #0f172a;
            border-radius: 12px;
            padding: 20px;
            text-align: center;
            margin: 20px 0;
            border: 2px dashed #22c55e;
        }

        .total-label {
            color: #94a3b8;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .total-amount {
            color: #22c55e;
            font-size: 36px;
            font-weight: 700;
            line-height: 1.2;
        }

        /* Submit Button */
        .btn-save {
            width: 100%;
            background: #22c55e;
            color: white;
            border: none;
            padding: 15px;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            cursor: pointer;
            transition: 0.3s;
        }

        .btn-save:hover {
            background: #16a34a;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(34,197,94,0.3);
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

            .payment-methods {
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
                <a href="add_sales.php" class="sidebar-link active">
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
                <i class="fas fa-cart-plus"></i>
                Ongeza Mauzo
            </h2>
            <a href="view_sales.php" class="back-btn">
                <i class="fas fa-arrow-left"></i> Nyumbani
            </a>
        </div>

        <!-- Message -->
        <?php if ($message): ?>
            <div class="alert alert-<?= $message_type ?>">
                <i class="fas fa-<?= $message_type == 'success' ? 'check-circle' : 'exclamation-circle' ?>"></i>
                <?= $message ?>
            </div>
        <?php endif; ?>

        <!-- Form Card -->
        <div class="form-card">
            <h4>
                <i class="fas fa-cash-register"></i>
                Fomu ya Mauzo
            </h4>

            <form method="POST" id="saleForm">
                <!-- Product Selection -->
                <div class="form-group">
                    <label>
                        <i class="fas fa-box"></i>
                        Chagua Bidhaa
                    </label>
                    <select name="product_id" id="product_id" class="form-select" required onchange="loadProductDetails()">
                        <option value="">-- Chagua bidhaa --</option>
                        <?php 
                        mysqli_data_seek($products, 0);
                        while ($product = mysqli_fetch_assoc($products)): 
                        ?>
                            <option value="<?= $product['id'] ?>" 
                                    data-price="<?= $product['price'] ?>"
                                    data-stock="<?= $product['stock'] ?>"
                                    data-name="<?= htmlspecialchars($product['name']) ?>">
                                <?= htmlspecialchars($product['name']) ?> - 
                                Stock: <?= $product['stock'] ?> - 
                                TSh <?= number_format($product['price'], 0) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <!-- Product Details (Auto-filled) -->
                <div id="productDetails" style="display: none;">
                    <div class="product-info">
                        <div class="info-row">
                            <span class="info-label">Bidhaa:</span>
                            <span class="info-value" id="display_name">-</span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Bei:</span>
                            <span class="price-value" id="display_price">-</span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Stock iliyopo:</span>
                            <span class="info-value" id="display_stock">-</span>
                        </div>
                    </div>
                </div>

                <!-- Quantity -->
                <div class="form-group">
                    <label>
                        <i class="fas fa-sort-numeric-up"></i>
                        Idadi
                    </label>
                    <input type="number" 
                           name="quantity" 
                           id="quantity" 
                           class="form-control" 
                           placeholder="Ingiza idadi"
                           min="1"
                           value="1"
                           required
                           oninput="calculateTotal()">
                </div>

                <!-- Payment Method -->
                <div class="form-group">
                    <label>
                        <i class="fas fa-credit-card"></i>
                        Njia ya Malipo
                    </label>
                    <div class="payment-methods">
                        <div class="payment-option">
                            <input type="radio" name="payment_method" id="cash" value="Cash" checked>
                            <label for="cash">
                                <i class="fas fa-money-bill-wave"></i>
                                Cash
                            </label>
                        </div>
                        <div class="payment-option">
                            <input type="radio" name="payment_method" id="card" value="Card">
                            <label for="card">
                                <i class="fas fa-credit-card"></i>
                                Card
                            </label>
                        </div>
                        <div class="payment-option">
                            <input type="radio" name="payment_method" id="mpesa" value="M-Pesa">
                            <label for="mpesa">
                                <i class="fas fa-mobile-alt"></i>
                                M-Pesa
                            </label>
                        </div>
                    </div>
                </div>

                <!-- Total Amount -->
                <div class="total-box">
                    <div class="total-label">Jumla ya Kuuza</div>
                    <div class="total-amount" id="total_amount">TSh 0</div>
                </div>

                <!-- Submit Button -->
                <button type="submit" name="add_sale" class="btn-save">
                    <i class="fas fa-check-circle"></i>
                    Hifadhi Mauzo
                </button>
            </form>
        </div>
    </div>

    <!-- JavaScript -->
    <script>
        function loadProductDetails() {
            const select = document.getElementById('product_id');
            const selected = select.options[select.selectedIndex];
            
            if (select.value) {
                const price = selected.dataset.price;
                const stock = selected.dataset.stock;
                const name = selected.dataset.name;
                
                document.getElementById('productDetails').style.display = 'block';
                document.getElementById('display_name').textContent = name;
                document.getElementById('display_price').textContent = 'TSh ' + Number(price).toLocaleString();
                document.getElementById('display_stock').textContent = stock + ' units';
                
                // Set max quantity
                document.getElementById('quantity').max = stock;
                
                calculateTotal();
            } else {
                document.getElementById('productDetails').style.display = 'none';
                document.getElementById('total_amount').textContent = 'TSh 0';
            }
        }

        function calculateTotal() {
            const select = document.getElementById('product_id');
            const quantity = document.getElementById('quantity').value;
            
            if (select.value && quantity > 0) {
                const selected = select.options[select.selectedIndex];
                const price = selected.dataset.price;
                const total = price * quantity;
                
                document.getElementById('total_amount').textContent = 'TSh ' + total.toLocaleString();
            }
        }

        // Form validation before submit
        document.getElementById('saleForm').addEventListener('submit', function(e) {
            const product = document.getElementById('product_id').value;
            const quantity = parseInt(document.getElementById('quantity').value);
            
            if (!product) {
                e.preventDefault();
                alert('❌ Tafadhali chagua bidhaa');
                return;
            }
            
            if (quantity < 1) {
                e.preventDefault();
                alert('❌ Idadi lazima iwe zaidi ya 0');
                return;
            }
            
            // Check stock
            const select = document.getElementById('product_id');
            const selected = select.options[select.selectedIndex];
            const stock = parseInt(selected.dataset.stock);
            
            if (quantity > stock) {
                e.preventDefault();
                alert('❌ Samahani, bidhaa haitoshi. Ipo: ' + stock);
                return;
            }
        });

        // Auto-hide message after 4 seconds
        <?php if ($message): ?>
        setTimeout(function() {
            document.querySelector('.alert')?.remove();
        }, 4000);
        <?php endif; ?>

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