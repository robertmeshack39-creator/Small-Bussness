<?php
include "auth.php";
include "../config/db.php";

// Check if user is admin
if ($_SESSION['role'] != 'admin') {
    echo "Access denied";
    exit;
}

$message = "";
$message_type = "";

if (isset($_POST['add_product'])) {
    // Get form data with validation
    $name  = mysqli_real_escape_string($conn, trim($_POST['name']));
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

    // If no errors, insert into database
    if (empty($errors)) {
        $sql = "INSERT INTO products (name, price, stock)
                VALUES ('$name', $price, $stock)";

        if (mysqli_query($conn, $sql)) {
            // Redirect with success message
            header("Location: view_products.php?success=added");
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
    <title>Add Product - Admin Panel</title>

    <!-- BOOTSTRAP -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- BOOTSTRAP ICONS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">

    <!-- FONT AWESOME -->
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
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }

        /* Main Container */
        .form-container {
            width: 100%;
            max-width: 600px;
            background: #1e293b;
            border-radius: 24px;
            padding: 40px;
            border: 1px solid #334155;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
            position: relative;
            overflow: hidden;
        }

        /* Decorative top bar */
        .form-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #38bdf8, #22c55e, #f59e0b);
        }

        /* Header */
        .form-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid #334155;
        }

        .form-header h2 {
            color: white;
            font-size: 28px;
            font-weight: 600;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .form-header h2 i {
            color: #38bdf8;
            background: rgba(56,189,248,0.1);
            padding: 12px;
            border-radius: 14px;
            font-size: 24px;
        }

        .back-btn {
            background: #334155;
            color: white;
            padding: 12px 24px;
            border-radius: 12px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            transition: all 0.3s;
            border: 1px solid #475569;
            font-weight: 500;
        }

        .back-btn:hover {
            background: #38bdf8;
            transform: translateX(-3px);
            color: white;
            border-color: #38bdf8;
        }

        /* Message Alert */
        .alert {
            padding: 16px 20px;
            border-radius: 12px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 12px;
            animation: slideDown 0.5s ease;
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
            font-size: 20px;
        }

        /* Form */
        .form-group {
            margin-bottom: 20px;
        }

        .form-label {
            display: block;
            margin-bottom: 8px;
            color: #e5e7eb;
            font-weight: 500;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .form-label i {
            color: #38bdf8;
            margin-right: 8px;
            width: 20px;
        }

        .form-control {
            width: 100%;
            padding: 14px 16px;
            background: #334155;
            border: 2px solid #475569;
            border-radius: 12px;
            color: white;
            font-size: 16px;
            transition: all 0.3s;
        }

        .form-control:focus {
            outline: none;
            border-color: #38bdf8;
            box-shadow: 0 0 0 3px rgba(56,189,248,0.2);
            background: #2d3b4f;
        }

        .form-control::placeholder {
            color: #94a3b8;
            opacity: 0.7;
        }

        /* Input with icon */
        .input-icon {
            position: relative;
        }

        .input-icon i {
            position: absolute;
            left: 16px;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
            font-size: 18px;
        }

        .input-icon input {
            padding-left: 45px;
        }

        /* Form Row for two columns */
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        /* Submit Button */
        .submit-btn {
            width: 100%;
            padding: 16px;
            background: linear-gradient(135deg, #22c55e, #16a34a);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 18px;
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            cursor: pointer;
            transition: all 0.3s;
            margin-top: 30px;
            border: 1px solid #22c55e;
        }

        .submit-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(34,197,94,0.3);
        }

        .submit-btn i {
            font-size: 20px;
        }

        /* Preview Card */
        .preview-card {
            background: #0f172a;
            border-radius: 16px;
            padding: 20px;
            margin-top: 30px;
            border: 1px dashed #38bdf8;
        }

        .preview-title {
            color: #94a3b8;
            font-size: 14px;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .preview-title i {
            color: #38bdf8;
        }

        .preview-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
        }

        .preview-item {
            display: flex;
            flex-direction: column;
        }

        .preview-label {
            color: #94a3b8;
            font-size: 12px;
            margin-bottom: 4px;
        }

        .preview-value {
            color: white;
            font-weight: 600;
            font-size: 16px;
        }

        /* Loading Spinner */
        .loading-spinner {
            display: none;
            text-align: center;
            margin-top: 20px;
        }

        .loading-spinner.active {
            display: block;
        }

        .spinner {
            width: 40px;
            height: 40px;
            border: 3px solid #334155;
            border-top-color: #38bdf8;
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin: 0 auto;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        /* Animations */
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
            .form-container {
                padding: 25px;
            }

            .form-header {
                flex-direction: column;
                gap: 15px;
            }

            .form-header h2 {
                font-size: 24px;
            }

            .back-btn {
                width: 100%;
                justify-content: center;
            }

            .form-row {
                grid-template-columns: 1fr;
            }

            .preview-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>

<div class="form-container">
    <!-- Header with Back Button -->
    <div class="form-header">
        <h2>
            <i class="fas fa-box"></i>
            Add New Product
        </h2>
        <a href="view_products.php" class="back-btn">
            <i class="fas fa-arrow-left"></i>
            <span>Back to Products</span>
        </a>
    </div>

    <!-- Message Display -->
    <?php if ($message): ?>
        <div class="alert alert-<?= $message_type ?>">
            <i class="fas fa-<?= $message_type == 'success' ? 'check-circle' : 'exclamation-circle' ?>"></i>
            <?= $message ?>
        </div>
    <?php endif; ?>

    <!-- Loading Spinner -->
    <div class="loading-spinner" id="loadingSpinner">
        <div class="spinner"></div>
        <p style="color: #94a3b8; margin-top: 10px;">Adding product...</p>
    </div>

    <!-- Form -->
    <form method="POST" id="productForm" onsubmit="showLoading()">
        <!-- Product Name -->
        <div class="form-group">
            <label class="form-label">
                <i class="fas fa-tag"></i>
                Product Name
            </label>
            <div class="input-icon">
                <i class="fas fa-box"></i>
                <input type="text" 
                       class="form-control" 
                       name="name" 
                       placeholder="Enter product name"
                       value="<?= isset($_POST['name']) ? htmlspecialchars($_POST['name']) : '' ?>"
                       required
                       minlength="3"
                       maxlength="100">
            </div>
        </div>

        <!-- Two Column Row: Price and Stock -->
        <div class="form-row">
            <!-- Price -->
            <div class="form-group">
                <label class="form-label">
                    <i class="fas fa-money-bill"></i>
                    Price (TSh)
                </label>
                <div class="input-icon">
                    <i class="fas fa-coins"></i>
                    <input type="number" 
                           class="form-control" 
                           name="price" 
                           placeholder="0.00"
                           value="<?= isset($_POST['price']) ? htmlspecialchars($_POST['price']) : '' ?>"
                           required
                           min="0.01"
                           step="0.01">
                </div>
            </div>

            <!-- Stock -->
            <div class="form-group">
                <label class="form-label">
                    <i class="fas fa-cubes"></i>
                    Stock Quantity
                </label>
                <div class="input-icon">
                    <i class="fas fa-boxes"></i>
                    <input type="number" 
                           class="form-control" 
                           name="stock" 
                           placeholder="0"
                           value="<?= isset($_POST['stock']) ? htmlspecialchars($_POST['stock']) : '' ?>"
                           required
                           min="0"
                           step="1">
                </div>
            </div>
        </div>

        <!-- Submit Button -->
        <button type="submit" name="add_product" class="submit-btn">
            <i class="fas fa-save"></i>
            Save Product
            <i class="fas fa-arrow-right"></i>
        </button>
    </form>

    <!-- Live Preview -->
    <div class="preview-card" id="previewCard" style="display: none;">
        <div class="preview-title">
            <i class="fas fa-eye"></i>
            Live Preview
        </div>
        <div class="preview-grid">
            <div class="preview-item">
                <span class="preview-label">Product Name</span>
                <span class="preview-value" id="preview_name">-</span>
            </div>
            <div class="preview-item">
                <span class="preview-label">Price</span>
                <span class="preview-value" id="preview_price">-</span>
            </div>
            <div class="preview-item">
                <span class="preview-label">Stock</span>
                <span class="preview-value" id="preview_stock">-</span>
            </div>
        </div>
    </div>
</div>

<!-- JavaScript -->
<script>
    // Show loading spinner on form submit
    function showLoading() {
        document.getElementById('loadingSpinner').classList.add('active');
    }

    // Ripple effect for buttons
    document.querySelectorAll("button, .back-btn").forEach(btn => {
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

    // Live Preview
    const form = document.getElementById('productForm');
    const previewCard = document.getElementById('previewCard');
    const previewName = document.getElementById('preview_name');
    const previewPrice = document.getElementById('preview_price');
    const previewStock = document.getElementById('preview_stock');

    function updatePreview() {
        const name = document.querySelector('input[name="name"]').value;
        const price = document.querySelector('input[name="price"]').value;
        const stock = document.querySelector('input[name="stock"]').value;

        if (name || price || stock) {
            previewCard.style.display = 'block';
            
            previewName.textContent = name || '-';
            previewPrice.textContent = price ? 'TSh ' + new Intl.NumberFormat().format(price) : '-';
            previewStock.textContent = stock ? stock + ' units' : '-';
        } else {
            previewCard.style.display = 'none';
        }
    }

    // Add event listeners for live preview
    document.querySelectorAll('input').forEach(input => {
        input.addEventListener('input', updatePreview);
    });

    // Form validation before submit
    document.getElementById('productForm').addEventListener('submit', function(e) {
        const name = document.querySelector('input[name="name"]').value.trim();
        const price = parseFloat(document.querySelector('input[name="price"]').value);
        const stock = parseInt(document.querySelector('input[name="stock"]').value);
        
        let errors = [];

        if (name.length < 3) {
            errors.push('Product name must be at least 3 characters');
        }

        if (isNaN(price) || price <= 0) {
            errors.push('Price must be greater than 0');
        }

        if (isNaN(stock) || stock < 0) {
            errors.push('Stock cannot be negative');
        }

        if (errors.length > 0) {
            e.preventDefault();
            alert('❌ Please fix the following:\n\n' + errors.join('\n'));
            return false;
        }

        // Show loading
        showLoading();
    });

    // Auto-hide message after 5 seconds
    <?php if ($message): ?>
    setTimeout(function() {
        document.querySelector('.alert')?.remove();
    }, 5000);
    <?php endif; ?>

    // Add confirmation if user tries to leave with unsaved data
    let formChanged = false;
    
    document.querySelectorAll('input').forEach(input => {
        input.addEventListener('change', () => formChanged = true);
        input.addEventListener('input', () => formChanged = true);
    });

    window.addEventListener('beforeunload', function(e) {
        if (formChanged && !<?= isset($_POST['add_product']) ? 'true' : 'false' ?>) {
            e.preventDefault();
            e.returnValue = 'You have unsaved changes. Are you sure you want to leave?';
        }
    });

    // Trigger preview on page load if there are old values
    window.addEventListener('load', updatePreview);
</script>

</body>
</html>