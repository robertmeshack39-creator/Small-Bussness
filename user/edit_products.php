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
$message = "";
$message_type = "";

// Check if product ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: view_products.php");
    exit;
}

$product_id = (int)$_GET['id'];

// Get product details
$product_query = mysqli_query($conn, "SELECT * FROM products WHERE id = $product_id");
$product = mysqli_fetch_assoc($product_query);

// Check if product exists
if (!$product) {
    header("Location: view_products.php");
    exit;
}

// Handle form submission
if (isset($_POST['edit_product'])) {
    $name = mysqli_real_escape_string($conn, trim($_POST['name']));
    $price = (float)$_POST['price'];
    $stock = (int)$_POST['stock'];
    
    // Validation
    $errors = [];
    
    if (empty($name)) {
        $errors[] = "Jina la bidhaa linahitajika";
    } elseif (strlen($name) < 3) {
        $errors[] = "Jina la bidhaa liwe angalau herufi 3";
    }
    
    if ($price <= 0) {
        $errors[] = "Bei lazima iwe kubwa kuliko 0";
    }
    
    if ($stock < 0) {
        $errors[] = "Stock haiwezi kuwa chini ya 0";
    }
    
    // If no errors, update database
    if (empty($errors)) {
        $update_sql = "UPDATE products SET name = '$name', price = $price, stock = $stock WHERE id = $product_id";
        
        if (mysqli_query($conn, $update_sql)) {
            header("Location: view_products.php?success=updated");
            exit;
        } else {
            $message = "❌ Kuna tatizo: " . mysqli_error($conn);
            $message_type = "error";
        }
    } else {
        $message = implode("<br>", $errors);
        $message_type = "error";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hariri Bidhaa - Muhudumu</title>
    
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            color: #e5e7eb;
            font-family: 'Inter', 'Segoe UI', sans-serif;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
            position: relative;
            overflow-x: hidden;
        }

        /* Animated Background */
        .bg-animation {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: -1;
            overflow: hidden;
        }

        .bg-animation::before {
            content: '';
            position: absolute;
            width: 200%;
            height: 200%;
            top: -50%;
            left: -50%;
            background: radial-gradient(circle, rgba(245, 158, 11, 0.03) 0%, transparent 50%);
            animation: rotate 40s linear infinite;
        }

        @keyframes rotate {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        /* Floating Shapes */
        .shape {
            position: absolute;
            background: rgba(245, 158, 11, 0.02);
            border-radius: 50%;
            animation: float 15s ease-in-out infinite;
        }

        .shape-1 {
            width: 300px;
            height: 300px;
            top: -150px;
            right: -150px;
        }

        .shape-2 {
            width: 200px;
            height: 200px;
            bottom: -100px;
            left: -100px;
            animation-delay: -5s;
        }

        .shape-3 {
            width: 150px;
            height: 150px;
            bottom: 30%;
            right: 10%;
            animation-delay: -8s;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0) rotate(0deg); }
            50% { transform: translateY(-30px) rotate(180deg); }
        }

        /* Main Container */
        .container {
            width: 100%;
            max-width: 650px;
            position: relative;
            z-index: 10;
            animation: fadeInUp 0.8s ease;
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Navbar */
        .navbar {
            background: rgba(30, 41, 59, 0.8);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            padding: 15px 25px;
            border-radius: 16px;
            margin-bottom: 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border: 1px solid rgba(245, 158, 11, 0.2);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2);
        }

        .navbar-brand {
            color: #38bdf8;
            font-size: 24px;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 12px;
        }

    .navbar-brand i {
    background: linear-gradient(135deg, #38bdf8, #22c55e);
    -webkit-background-clip: text;
    background-clip: text;
    -webkit-text-fill-color: transparent;
    color: transparent;
    font-size: 28px;
}
        

        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .username {
            background: rgba(51, 65, 85, 0.6);
            backdrop-filter: blur(5px);
            -webkit-backdrop-filter: blur(5px);
            padding: 8px 18px;
            border-radius: 50px;
            color: white;
            display: flex;
            align-items: center;
            gap: 8px;
            border: 1px solid rgba(245, 158, 11, 0.3);
            font-weight: 500;
        }

        .username i {
            color: #f59e0b;
        }

        .logout-btn {
            background: linear-gradient(135deg, #ef4444, #b91c1c);
            color: white;
            padding: 8px 18px;
            border-radius: 10px;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
            border: 1px solid rgba(239, 68, 68, 0.3);
            font-weight: 500;
        }

        .logout-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(239, 68, 68, 0.3);
        }

        /* Edit Card */
        .edit-card {
            background: rgba(30, 41, 59, 0.7);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border-radius: 24px;
            padding: 35px;
            border: 1px solid rgba(245, 158, 11, 0.3);
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
            position: relative;
            overflow: hidden;
        }

        .edit-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #f59e0b, #d97706, #f59e0b);
        }

        /* Header */
        .card-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid rgba(245, 158, 11, 0.2);
        }

        .card-header h3 {
            color: white;
            margin: 0;
            font-size: 28px;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .card-header h3 i {
            color: #f59e0b;
            background: rgba(245, 158, 11, 0.1);
            padding: 12px;
            border-radius: 16px;
            font-size: 24px;
        }

        .back-btn {
            background: rgba(51, 65, 85, 0.6);
            backdrop-filter: blur(5px);
            -webkit-backdrop-filter: blur(5px);
            color: white;
            padding: 10px 20px;
            border-radius: 12px;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
            border: 1px solid rgba(245, 158, 11, 0.3);
            font-weight: 500;
        }

        .back-btn:hover {
            background: #f59e0b;
            transform: translateX(-5px);
            border-color: #f59e0b;
        }

        .back-btn i {
            font-size: 18px;
        }

        /* Alert Messages */
        .alert {
            padding: 16px 20px;
            border-radius: 14px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 12px;
            animation: slideIn 0.5s ease;
            backdrop-filter: blur(5px);
            -webkit-backdrop-filter: blur(5px);
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateX(-20px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        .alert-success {
            background: rgba(34, 197, 94, 0.1);
            border: 1px solid #22c55e;
            color: #22c55e;
        }

        .alert-error {
            background: rgba(239, 68, 68, 0.1);
            border: 1px solid #ef4444;
            color: #ef4444;
        }

        .alert i {
            font-size: 24px;
        }

        /* Product Info Card */
        .product-info-card {
            background: rgba(15, 23, 42, 0.6);
            backdrop-filter: blur(5px);
            -webkit-backdrop-filter: blur(5px);
            border-radius: 18px;
            padding: 25px;
            margin-bottom: 30px;
            border: 1px solid rgba(245, 158, 11, 0.2);
            animation: pulseIn 0.6s ease;
        }

        @keyframes pulseIn {
            from {
                opacity: 0;
                transform: scale(0.98);
            }
            to {
                opacity: 1;
                transform: scale(1);
            }
        }

        .info-title {
            color: #f59e0b;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .info-title i {
            font-size: 18px;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
        }

        .info-item {
            background: rgba(30, 41, 59, 0.5);
            padding: 15px;
            border-radius: 14px;
            text-align: center;
            border: 1px solid rgba(245, 158, 11, 0.2);
        }

        .info-label {
            color: #94a3b8;
            font-size: 12px;
            margin-bottom: 8px;
            text-transform: uppercase;
        }

        .info-value {
            color: white;
            font-size: 20px;
            font-weight: 700;
        }

        .info-value.id {
            color: #f59e0b;
        }

        .info-value.price {
            color: #f59e0b;
        }

        .info-value.stock {
            color: #22c55e;
        }

        /* Form */
        .form-group {
            margin-bottom: 25px;
        }

        .form-group label {
            display: block;
            margin-bottom: 10px;
            color: #e5e7eb;
            font-weight: 500;
            font-size: 15px;
        }

        .form-group label i {
            color: #f59e0b;
            margin-right: 10px;
            font-size: 16px;
        }

        .input-group {
            position: relative;
        }

        .input-icon {
            position: absolute;
            left: 18px;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
            font-size: 18px;
            z-index: 10;
            transition: all 0.3s;
        }

        .form-control {
            width: 100%;
            padding: 16px 18px 16px 52px;
            background: rgba(51, 65, 85, 0.6);
            backdrop-filter: blur(5px);
            -webkit-backdrop-filter: blur(5px);
            border: 2px solid rgba(71, 85, 105, 0.5);
            border-radius: 16px;
            color: white;
            font-size: 16px;
            transition: all 0.3s;
        }

        .form-control:focus {
            outline: none;
            border-color: #f59e0b;
            background: rgba(45, 55, 72, 0.7);
            box-shadow: 0 0 0 4px rgba(245, 158, 11, 0.15);
        }

        .form-control:focus + .input-icon {
            color: #f59e0b;
        }

        .form-control::placeholder {
            color: #64748b;
            font-size: 14px;
        }

        /* Button */
        .btn-update {
            width: 100%;
            background: linear-gradient(135deg, #f59e0b, #d97706);
            color: white;
            border: none;
            padding: 18px;
            border-radius: 16px;
            font-size: 18px;
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            cursor: pointer;
            transition: all 0.3s;
            margin-top: 20px;
            border: 1px solid rgba(245, 158, 11, 0.3);
            position: relative;
            overflow: hidden;
        }

        .btn-update:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 30px rgba(245, 158, 11, 0.4);
        }

        .btn-update:active {
            transform: translateY(0);
        }

        .btn-update i {
            font-size: 20px;
        }

        /* Loading Effect */
        .btn-update.loading {
            pointer-events: none;
            opacity: 0.7;
        }

        .btn-update.loading i {
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        /* Quick Tips */
        .quick-tips {
            margin-top: 25px;
            background: rgba(15, 23, 42, 0.5);
            backdrop-filter: blur(5px);
            -webkit-backdrop-filter: blur(5px);
            border-radius: 16px;
            padding: 15px 20px;
            display: flex;
            align-items: center;
            gap: 15px;
            border: 1px solid rgba(245, 158, 11, 0.2);
            animation: fadeIn 1s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        .quick-tips i {
            color: #f59e0b;
            font-size: 24px;
        }

        .quick-tips p {
            margin: 0;
            color: #94a3b8;
            font-size: 14px;
        }

        .quick-tips span {
            color: #f59e0b;
            font-weight: 600;
        }

        /* Responsive */
        @media (max-width: 576px) {
            .edit-card {
                padding: 25px;
            }

            .info-grid {
                grid-template-columns: 1fr;
            }

            .card-header {
                flex-direction: column;
                gap: 15px;
                align-items: flex-start;
            }

            .card-header h3 {
                font-size: 24px;
            }

            .back-btn {
                width: 100%;
                justify-content: center;
            }

            .navbar {
                flex-direction: column;
                gap: 15px;
            }

            .user-info {
                width: 100%;
                justify-content: space-between;
            }
        }
    </style>
</head>
<body>

    <!-- Animated Background -->
    <div class="bg-animation"></div>
    
    <!-- Floating Shapes -->
    <div class="shape shape-1"></div>
    <div class="shape shape-2"></div>
    <div class="shape shape-3"></div>

    <!-- Main Container -->
    <div class="container">
        <!-- Navbar -->
        <div class="navbar">
            <div class="navbar-brand">
                <i class="bi bi-shop"></i>
                Muhudumu Panel
            </div>
            <div class="user-info">
                <span class="username">
                    <i class="bi bi-person-circle"></i>
                    <?= htmlspecialchars($username) ?>
                </span>
                <a href="../php/logout.php" class="logout-btn">
                    <i class="bi bi-box-arrow-right"></i> Toka
                </a>
            </div>
        </div>

        <!-- Edit Card -->
        <div class="edit-card">
            <!-- Header -->
            <div class="card-header">
                <h3>
                    <i class="bi bi-pencil-square"></i>
                    Hariri Bidhaa
                </h3>
                <a href="view_products.php" class="back-btn">
                    <i class="bi bi-arrow-left"></i> Rudi
                </a>
            </div>

            <!-- Message -->
            <?php if ($message): ?>
                <div class="alert alert-<?= $message_type ?>">
                    <i class="bi bi-<?= $message_type == 'success' ? 'check-circle-fill' : 'exclamation-triangle-fill' ?>"></i>
                    <?= $message ?>
                </div>
            <?php endif; ?>

            <!-- Product Info -->
            <div class="product-info-card">
                <div class="info-title">
                    <i class="bi bi-info-circle"></i>
                    TAARIFA ZA SASA
                </div>
                <div class="info-grid">
                    <div class="info-item">
                        <div class="info-label">ID</div>
                        <div class="info-value id">#<?= $product['id'] ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">BEI</div>
                        <div class="info-value price">TSh <?= number_format($product['price'], 0) ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">STOCK</div>
                        <div class="info-value stock"><?= $product['stock'] ?></div>
                    </div>
                </div>
            </div>

            <!-- Edit Form -->
            <form method="POST" id="editForm">
                <!-- Product Name -->
                <div class="form-group">
                    <label>
                        <i class="bi bi-box"></i>
                        Jina la Bidhaa
                    </label>
                    <div class="input-group">
                        <i class="bi bi-tag input-icon"></i>
                        <input type="text" 
                               name="name" 
                               class="form-control" 
                               value="<?= htmlspecialchars($product['name']) ?>" 
                               placeholder="Weka jina la bidhaa"
                               required>
                    </div>
                </div>

                <!-- Price -->
                <div class="form-group">
                    <label>
                        <i class="bi bi-currency-dollar"></i>
                        Bei (TSh)
                    </label>
                    <div class="input-group">
                        <i class="bi bi-cash-stack input-icon"></i>
                        <input type="number" 
                               name="price" 
                               class="form-control" 
                               value="<?= $product['price'] ?>" 
                               placeholder="0.00"
                               step="0.01"
                               min="0.01"
                               required>
                    </div>
                </div>

                <!-- Stock -->
                <div class="form-group">
                    <label>
                        <i class="bi bi-boxes"></i>
                        Stock
                    </label>
                    <div class="input-group">
                        <i class="bi bi-cubes input-icon"></i>
                        <input type="number" 
                               name="stock" 
                               class="form-control" 
                               value="<?= $product['stock'] ?>" 
                               placeholder="0"
                               min="0"
                               required>
                    </div>
                </div>

                <!-- Submit Button -->
                <button type="submit" name="edit_product" class="btn-update" id="submitBtn">
                    <i class="bi bi-save"></i>
                    Badilisha Bidhaa
                </button>
            </form>

            <!-- Quick Tips -->
            <div class="quick-tips">
                <i class="bi bi-lightbulb"></i>
                <p>
                    <span>Kidokezo:</span> Hakikisha umejaza taarifa sahihi kabla ya kubadilisha.
                </p>
            </div>
        </div>
    </div>

    <!-- JavaScript -->
    <script>
        // Loading effect on form submit
        document.getElementById('editForm').addEventListener('submit', function(e) {
            const name = document.querySelector('input[name="name"]').value.trim();
            const price = parseFloat(document.querySelector('input[name="price"]').value);
            const stock = parseInt(document.querySelector('input[name="stock"]').value);
            
            let errors = [];
            
            if (name.length < 3) {
                errors.push('Jina la bidhaa liwe angalau herufi 3');
            }
            
            if (isNaN(price) || price <= 0) {
                errors.push('Bei lazima iwe kubwa kuliko 0');
            }
            
            if (isNaN(stock) || stock < 0) {
                errors.push('Stock haiwezi kuwa chini ya 0');
            }
            
            if (errors.length > 0) {
                e.preventDefault();
                alert('❌ Tafadhali sahihisha:\n\n' + errors.join('\n'));
                return false;
            }
            
            // Show loading
            document.getElementById('submitBtn').classList.add('loading');
            document.getElementById('submitBtn').innerHTML = '<i class="bi bi-arrow-repeat"></i> Inabadilisha...';
        });

        // Auto-hide message after 4 seconds
        <?php if ($message): ?>
        setTimeout(function() {
            document.querySelector('.alert')?.remove();
        }, 4000);
        <?php endif; ?>

        // Format price input
        document.querySelector('input[name="price"]').addEventListener('input', function() {
            if (this.value == '') return;
              
            if(parseFloat(this.value)< 0){
                this.value = '';
            }
        });

        // Format stock input
        document.querySelector('input[name="stock"]').addEventListener('input', function() {
            if (this.value < 0) this.value = 0;
        });
    </script>

</body>
</html>