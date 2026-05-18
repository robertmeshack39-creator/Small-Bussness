<?php
// Turn on error reporting (remove after fixing)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Start session
session_start();

// Include database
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

// PROCESS FORM SUBMISSION
if (isset($_POST['add_product'])) {
    
    // Get form data
    $name = trim($_POST['name']);
    $price = $_POST['price'];
    $stock = $_POST['stock'];
    
    // Validate
    if (empty($name)) {
        $message = "❌ Jina la bidhaa linahitajika";
        $message_type = "error";
    } elseif (!is_numeric($price) || $price <= 0) {
        $message = "❌ Bei lazima iwe namba na iwe kubwa kuliko 0";
        $message_type = "error";
    } elseif (!is_numeric($stock) || $stock < 0) {
        $message = "❌ Stock lazima iwe namba na isiwe chini ya 0";
        $message_type = "error";
    } else {
        // Escape strings for security
        $name = mysqli_real_escape_string($conn, $name);
        $price = (float)$price;
        $stock = (int)$stock;
        
        // Insert query
        $sql = "INSERT INTO products (name, price, stock) VALUES ('$name', $price, $stock)";
        
        if (mysqli_query($conn, $sql)) {
            // REDIRECT to view_products.php with success message
            header("Location: view_products.php?success=added");
            exit(); // IMPORTANT: Stop script after redirect
        } else {
            $message = "❌ Database error: " . mysqli_error($conn);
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
    <title>Ongeza Bidhaa - Muhudumu</title>
    
    <!-- Bootstrap CSS -->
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
            max-width: 500px;
        }
        
        .card {
            background: #1e293b;
            border-radius: 16px;
            padding: 30px;
            border: 1px solid #334155;
            box-shadow: 0 20px 40px rgba(0,0,0,0.4);
        }
        
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 1px solid #334155;
        }
        
        .header h3 {
            color: white;
            margin: 0;
            font-size: 24px;
        }
        
        .header h3 i {
            color: #22c55e;
            margin-right: 10px;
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
        }
        
        .back-btn:hover {
            background: #22c55e;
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
            border-color: #22c55e;
            box-shadow: 0 0 0 2px rgba(34,197,94,0.2);
        }
        
        .btn-save {
            width: 100%;
            background: #22c55e;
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
        
        .btn-save:hover {
            background: #16a34a;
            transform: translateY(-2px);
        }
        
        .alert {
            padding: 12px 15px;
            border-radius: 8px;
            margin-bottom: 20px;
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
    </style>
</head>
<body>

    <div class="container">
        <div class="card">
            <!-- Header -->
            <div class="header">
                <a href="view_products.php" class="back-btn">
                    <i class="bi bi-arrow-left"></i>
                </a>
                <h3>
                    <i class="bi bi-plus-circle"></i>
                    Ongeza Bidhaa
                </h3>
                <div style="width:40px;"></div>
            </div>
            
            <!-- Message -->
            <?php if ($message): ?>
                <div class="alert alert-<?= $message_type ?>">
                    <i class="bi bi-<?= $message_type == 'success' ? 'check-circle-fill' : 'exclamation-triangle-fill' ?>"></i>
                    <?= $message ?>
                </div>
            <?php endif; ?>
            
            <!-- Form -->
            <form method="POST" action="">
                <div class="form-group">
                    <label>
                        <i class="bi bi-box"></i>
                        Jina la Bidhaa
                    </label>
                    <input type="text" 
                           name="name" 
                           class="form-control" 
                           placeholder="Mf: Mchele, Sukari, Mafuta"
                           value="<?= isset($_POST['name']) ? htmlspecialchars($_POST['name']) : '' ?>"
                           required>
                </div>
                
                <div class="form-group">
                    <label>
                        <i class="bi bi-currency-dollar"></i>
                        Bei (TSh)
                    </label>
                    <input type="number" 
                           name="price" 
                           class="form-control" 
                           placeholder="0.00"
                           value="<?= isset($_POST['price']) ? htmlspecialchars($_POST['price']) : '' ?>"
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
                           placeholder="0"
                           value="<?= isset($_POST['stock']) ? htmlspecialchars($_POST['stock']) : '' ?>"
                           min="0"
                           required>
                </div>
                
                <button type="submit" name="add_product" class="btn-save">
                    <i class="bi bi-save"></i>
                    Hifadhi Bidhaa
                </button>
            </form>
        </div>
    </div>

</body>
</html>