<?php
session_start();
include "../php/auth.php";
include "../config/db.php";

// Check if admin is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit;
}

// Check if ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: view_staff.php");
    exit;
}

$id = (int)$_GET['id'];

// Get staff details
$result = mysqli_query($conn, "SELECT * FROM staff WHERE id = $id");
$row = mysqli_fetch_assoc($result);

// Check if staff exists
if (!$row) {
    header("Location: view_staff.php");
    exit;
}

$message = "";
$message_type = "";

// Handle form submission
if (isset($_POST['update'])) {
    $full_name = mysqli_real_escape_string($conn, trim($_POST['full_name']));
    $gender    = mysqli_real_escape_string($conn, $_POST['gender']);
    $age       = (int)$_POST['age'];
    $position  = mysqli_real_escape_string($conn, trim($_POST['position']));
    $salary    = (float)$_POST['salary'];
    
    // Validation
    $errors = [];
    
    if (empty($full_name)) {
        $errors[] = "Full name is required";
    } elseif (strlen($full_name) < 3) {
        $errors[] = "Full name must be at least 3 characters";
    }
    
    if (!in_array($gender, ['M', 'F'])) {
        $errors[] = "Please select a valid gender";
    }
    
    if ($age < 18 || $age > 100) {
        $errors[] = "Age must be between 18 and 100";
    }
    
    if (empty($position)) {
        $errors[] = "Position is required";
    }
    
    if ($salary <= 0) {
        $errors[] = "Salary must be greater than 0";
    }
    
    // If no errors, update database
    if (empty($errors)) {
        $update_sql = "UPDATE staff SET 
                       full_name = '$full_name',
                       gender = '$gender',
                       age = $age,
                       position = '$position',
                       salary = $salary
                       WHERE id = $id";
        
        if (mysqli_query($conn, $update_sql)) {
            header("Location: view_staff.php?success=updated");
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
    <title>Edit Staff - Admin</title>
    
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
            max-width: 600px;
        }
        
        .edit-card {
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
        }
        
        .back-btn:hover {
            background: #4b5563;
        }
        
        .staff-info {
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
        
        .form-control, .form-select {
            width: 100%;
            padding: 12px;
            background: #334155;
            border: 1px solid #475569;
            border-radius: 8px;
            color: white;
        }
        
        .form-control:focus, .form-select:focus {
            outline: none;
            border-color: #f59e0b;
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
        }
        
        .btn-update:hover {
            background: #d97706;
        }
        
        .alert {
            padding: 12px;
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
        <div class="edit-card">
            <!-- Header -->
            <div class="header">
                <h2>
                    <i class="bi bi-pencil-square"></i>
                    Edit Staff
                </h2>
                <a href="view_staff.php" class="back-btn">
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

            <!-- Current Staff Info -->
            <div class="staff-info">
                <div class="info-row">
                    <span class="info-label">ID:</span>
                    <span class="info-value">#<?= $row['id'] ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Name:</span>
                    <span class="info-value"><?= htmlspecialchars($row['full_name']) ?></span>
                </div>
            </div>

            <!-- Edit Form -->
            <form method="POST">
                <div class="form-group">
                    <label>
                        <i class="bi bi-person"></i>
                        Full Name
                    </label>
                    <input type="text" name="full_name" class="form-control" 
                           value="<?= htmlspecialchars($row['full_name']) ?>" required>
                </div>

                <div class="form-group">
                    <label>
                        <i class="bi bi-gender-ambiguous"></i>
                        Gender
                    </label>
                    <select name="gender" class="form-select" required>
                        <option value="M" <?= $row['gender'] == 'M' ? 'selected' : '' ?>>Male</option>
                        <option value="F" <?= $row['gender'] == 'F' ? 'selected' : '' ?>>Female</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>
                        <i class="bi bi-calendar"></i>
                        Age
                    </label>
                    <input type="number" name="age" class="form-control" 
                           value="<?= $row['age'] ?>" min="18" max="100" required>
                </div>

                <div class="form-group">
                    <label>
                        <i class="bi bi-briefcase"></i>
                        Position
                    </label>
                    <input type="text" name="position" class="form-control" 
                           value="<?= htmlspecialchars($row['position']) ?>" required>
                </div>

                <div class="form-group">
                    <label>
                        <i class="bi bi-cash"></i>
                        Salary (TSh)
                    </label>
                    <input type="number" name="salary" class="form-control" 
                           value="<?= $row['salary'] ?>" step="0.01" min="0.01" required>
                </div>

                <button type="submit" name="update" class="btn-update">
                    <i class="bi bi-save"></i>
                    Update Staff
                </button>
            </form>
        </div>
    </div>

</body>
</html>