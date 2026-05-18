<?php
include "auth.php";
requireAdmin(); // Ensure only admin can access
include "../config/db.php";

// Check if ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: view_products.php");
    exit;
}

$product_id = (int)$_GET['id'];
$message = "";
$message_type = "";

// Fetch product
$sql = "SELECT * FROM products WHERE id = $product_id";
$result = mysqli_query($conn, $sql);

if (mysqli_num_rows($result) != 1) {
    header("Location: view_products.php");
    exit;
}

$product = mysqli_fetch_assoc($result);

// Update product
if (isset($_POST['update_product'])) {
    $name = mysqli_real_escape_string($conn, trim($_POST['name']));
    $price = (float)$_POST['price'];
    $stock = (int)$_POST['stock'];
    
    // Validation
    $errors = [];
    
    if (empty($name)) {
        $errors[] = "Product name is required";
    } elseif (strlen($name) < 3) {
        $errors[] = "Product name must be at least 3 characters";
    }
    
    if ($price <= 0) {
        $errors[] = "Price must be greater than 0";
    }
    
    if ($stock < 0) {
        $errors[] = "Stock cannot be negative";
    }
    
    // If no errors, update database
    if (empty($errors)) {
        $update_sql = "UPDATE products SET name = '$name', price = $price, stock = $stock WHERE id = $product_id";
        
        if (mysqli_query($conn, $update_sql)) {
            header("Location: view_products.php?success=updated");
            exit;
        } else {
            $message = "❌ Error: " . mysqli_error($conn);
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
    <title>Update Product - Admin</title>
    
    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    
    <style>
        body {
            background: #0f172a;
            color: #e5e7eb;
            font-family: 'Segoe UI', sans-serif;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }
        
        .container {
            width: 100%;
            max-width: 550px;
        }
        
        .update-card {
            background: #1e293b;
            border-radius: 16px;
            padding: 30px;
            border: 1px solid #334155;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
        }
        
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 1px solid #334155;
        }
        
        .header h2 {
            color: white;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .header h2 i {
            color: #f59e0b;
            background: rgba(245,158,11,0.1);
            padding: 10px;
            border-radius: 10px;
        }
        
        .back-btn {
            background: #334155;
            color: white;
            padding: 8px 16px;
            border-radius: 8px;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 5px;
            transition: 0.3s;
        }
        
        .back-btn:hover {
            background: #f59e0b;
        }
        
        .product-info {
            background: #0f172a;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 20px;
            border: 1px solid #334155;
        }
        
        .info-row {
            display: flex;
            margin-bottom: 8px;
            padding-bottom: 8px;
            border-bottom: 1px solid #334155;
        }
        
        .info-row:last-child {
            border-bottom: none;
        }
        
        .info-label {
            width: 100px;
            color: #94a3b8;
        }
        
        .info-value {
            color: white;
            font-weight: 600;
        }
        
        .info-value.id {
            color: #f59e0b;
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
            color: #f59e0b;
            margin-right: 8px;
        }
        
        .form-control {
            width: 100%;
            padding: 12px 15px;
            background: #334155;
            border: 1px solid #475569;
            border-radius: 8px;
            color: white;
            font-size: 15px;
            transition: 0.3s;
        }
        
        .form-control:focus {
            outline: none;
            border-color: #f59e0b;
            box-shadow: 0 0 0 2px rgba(245,158,11,0.2);
        }
        
        .btn-update {
            width: 100%;
            background: #f59e0b;
            color: white;
            border: none;
            padding: 14px;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            cursor: pointer;
            transition: 0.3s;
            margin-top: 10px;
        }
        
        .btn-update:hover {
            background: #d97706;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(245,158,11,0.3);
        }
        
        .alert {
            padding: 12px 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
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
        
        @media (max-width: 576px) {
            .update-card {
                padding: 20px;
            }
            
            .header {
                flex-direction: column;
                gap: 15px;
            }
            
            .back-btn {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
</head>
<body>

    <div class="container">
        <div class="update-card">
            <!-- Header -->
            <div class="header">
                <h2>
                    <i class="bi bi-pencil-square"></i>
                    Update Product
                </h2>
                <a href="view_products.php" class="back-btn">
                    <i class="bi bi-arrow-left"></i> Back
                </a>
            </div>

            <!-- Message -->
            <?php if ($message): ?>
                <div class="alert alert-<?= $message_type ?>">
                    <i class="bi bi-<?= $message_type == 'success' ? 'check-circle' : 'exclamation-triangle' ?>"></i>
                    <?= $message ?>
                </div>
            <?php endif; ?>

            <!-- Current Product Info -->
            <div class="product-info">
                <div class="info-row">
                    <span class="info-label">ID:</span>
                    <span class="info-value id">#<?= $product['id'] ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Current:</span>
                    <span class="info-value"><?= htmlspecialchars($product['name']) ?></span>
                </div>
            </div>

            <!-- Update Form -->
            <form method="POST">
                <div class="form-group">
                    <label>
                        <i class="bi bi-box"></i>
                        Product Name
                    </label>
                    <input type="text" 
                           name="name" 
                           class="form-control" 
                           value="<?= htmlspecialchars($product['name']) ?>" 
                           placeholder="Enter product name"
                           required>
                </div>

                <div class="form-group">
                    <label>
                        <i class="bi bi-currency-dollar"></i>
                        Price (TSh)
                    </label>
                    <input type="number" 
                           name="price" 
                           class="form-control" 
                           value="<?= $product['price'] ?>" 
                           placeholder="0.00"
                           step="0.01"
                           min="0.01"
                           required>
                </div>

                <div class="form-group">
                    <label>
                        <i class="bi bi-boxes"></i>
                        Stock
                    </label>
                    <input type="number" 
                           name="stock" 
                           class="form-control" 
                           value="<?= $product['stock'] ?>" 
                           placeholder="0"
                           min="0"
                           required>
                </div>

                <button type="submit" name="update_product" class="btn-update">
                    <i class="bi bi-save"></i>
                    Update Product
                </button>
            </form>
        </div>
    </div>

</body>
</html>