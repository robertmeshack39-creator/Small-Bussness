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

if (isset($_POST['add_staff'])) {
    // Get form data
    $full_name = mysqli_real_escape_string($conn, $_POST['full_name']);
    $gender    = mysqli_real_escape_string($conn, $_POST['gender']);
    $age       = (int)$_POST['age'];
    $position  = mysqli_real_escape_string($conn, $_POST['position']);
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

    // If no errors, insert into database
    if (empty($errors)) {
        // FIXED: Removed created_at column since it doesn't exist
        $sql = "INSERT INTO staff (full_name, gender, age, position, salary)
                VALUES ('$full_name', '$gender', $age, '$position', $salary)";

        if (mysqli_query($conn, $sql)) {
            $message = "✅ Staff added successfully!";
            $message_type = "success";
            
            // Redirect to view_staff.php after 2 seconds
            header("refresh:2; url=view_staff.php");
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
    <title>Add Staff - Admin Panel</title>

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
            max-width: 700px;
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

        select.form-control {
            cursor: pointer;
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='%2394a3b8' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 16px center;
            padding-right: 40px;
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

        /* Gender selection styling */
        .gender-options {
            display: flex;
            gap: 15px;
            margin-top: 8px;
        }

        .gender-option {
            flex: 1;
            position: relative;
        }

        .gender-option input[type="radio"] {
            display: none;
        }

        .gender-option label {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            padding: 12px;
            background: #334155;
            border: 2px solid #475569;
            border-radius: 12px;
            color: #94a3b8;
            cursor: pointer;
            transition: all 0.3s;
            font-weight: 500;
        }

        .gender-option input[type="radio"]:checked + label {
            background: #38bdf8;
            border-color: #38bdf8;
            color: white;
        }

        .gender-option label i {
            font-size: 18px;
        }

        .gender-option.male label:hover {
            border-color: #3b82f6;
        }

        .gender-option.female label:hover {
            border-color: #ec4899;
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
        }

        .input-icon input {
            padding-left: 45px;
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

            .gender-options {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>

<div class="form-container">
    <!-- Header with Back Button -->
    <div class="form-header">
        <h2>
            <i class="fas fa-user-plus"></i>
            Add New Staff
        </h2>
        <a href="view_staff.php" class="back-btn">
            <i class="fas fa-arrow-left"></i>
            <span>Back to Staff</span>
        </a>
    </div>

    <!-- Message Display -->
    <?php if ($message): ?>
        <div class="alert alert-<?= $message_type ?>">
            <i class="fas fa-<?= $message_type == 'success' ? 'check-circle' : 'exclamation-circle' ?>"></i>
            <?= $message ?>
            <?php if ($message_type == 'success'): ?>
                <small style="margin-left: auto;">Redirecting...</small>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <!-- Loading Spinner -->
    <div class="loading-spinner" id="loadingSpinner">
        <div class="spinner"></div>
        <p style="color: #94a3b8; margin-top: 10px;">Processing...</p>
    </div>

    <!-- Form -->
    <form method="POST" id="staffForm" onsubmit="showLoading()">
        <!-- Full Name -->
        <div class="form-group">
            <label class="form-label">
                <i class="fas fa-user"></i>
                Full Name
            </label>
            <div class="input-icon">
                <i class="fas fa-user-circle"></i>
                <input type="text" 
                       class="form-control" 
                       name="full_name" 
                       placeholder="Enter staff full name"
                       value="<?= isset($_POST['full_name']) ? htmlspecialchars($_POST['full_name']) : '' ?>"
                       required
                       minlength="3"
                       maxlength="100">
            </div>
        </div>

        <!-- Gender (Custom Radio) -->
        <div class="form-group">
            <label class="form-label">
                <i class="fas fa-venus-mars"></i>
                Gender
            </label>
            <div class="gender-options">
                <div class="gender-option male">
                    <input type="radio" 
                           name="gender" 
                           id="gender_male" 
                           value="M"
                           <?= (isset($_POST['gender']) && $_POST['gender'] == 'M') ? 'checked' : '' ?>
                           required>
                    <label for="gender_male">
                        <i class="fas fa-mars"></i>
                        Male
                    </label>
                </div>
                <div class="gender-option female">
                    <input type="radio" 
                           name="gender" 
                           id="gender_female" 
                           value="F"
                           <?= (isset($_POST['gender']) && $_POST['gender'] == 'F') ? 'checked' : '' ?>
                           required>
                    <label for="gender_female">
                        <i class="fas fa-venus"></i>
                        Female
                    </label>
                </div>
            </div>
        </div>

        <!-- Two Column Row: Age and Salary -->
        <div class="form-row">
            <!-- Age -->
            <div class="form-group">
                <label class="form-label">
                    <i class="fas fa-calendar-alt"></i>
                    Age
                </label>
                <div class="input-icon">
                    <i class="fas fa-birthday-cake"></i>
                    <input type="number" 
                           class="form-control" 
                           name="age" 
                           placeholder="Years"
                           value="<?= isset($_POST['age']) ? htmlspecialchars($_POST['age']) : '' ?>"
                           required
                           min="18"
                           max="100">
                </div>
            </div>

            <!-- Salary -->
            <div class="form-group">
                <label class="form-label">
                    <i class="fas fa-money-bill"></i>
                    Salary (TSh)
                </label>
                <div class="input-icon">
                    <i class="fas fa-coins"></i>
                    <input type="number" 
                           class="form-control" 
                           name="salary" 
                           placeholder="0.00"
                           value="<?= isset($_POST['salary']) ? htmlspecialchars($_POST['salary']) : '' ?>"
                           required
                           min="0.01"
                           step="0.01">
                </div>
            </div>
        </div>

        <!-- Position -->
        <div class="form-group">
            <label class="form-label">
                <i class="fas fa-briefcase"></i>
                Position
            </label>
            <div class="input-icon">
                <i class="fas fa-id-badge"></i>
                <input type="text" 
                       class="form-control" 
                       name="position" 
                       placeholder="e.g., Manager, Cashier, Sales"
                       value="<?= isset($_POST['position']) ? htmlspecialchars($_POST['position']) : '' ?>"
                       required>
            </div>
        </div>

        <!-- Submit Button -->
        <button type="submit" name="add_staff" class="submit-btn">
            <i class="fas fa-save"></i>
            Save Staff Member
            <i class="fas fa-arrow-right"></i>
        </button>
    </form>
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

    // Form validation before submit
    document.getElementById('staffForm').addEventListener('submit', function(e) {
        const age = parseInt(document.querySelector('input[name="age"]').value);
        const salary = parseFloat(document.querySelector('input[name="salary"]').value);
        const gender = document.querySelector('input[name="gender"]:checked');
        const fullName = document.querySelector('input[name="full_name"]').value.trim();
        
        let errors = [];

        if (fullName.length < 3) {
            errors.push('Full name must be at least 3 characters');
        }

        if (!gender) {
            errors.push('Please select gender');
        }

        if (isNaN(age) || age < 18 || age > 100) {
            errors.push('Age must be between 18 and 100');
        }

        if (isNaN(salary) || salary <= 0) {
            errors.push('Salary must be greater than 0');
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
    }, 4000);
    <?php endif; ?>

    // Add confirmation if user tries to leave with unsaved data
    let formChanged = false;
    
    document.querySelectorAll('input, select').forEach(input => {
        input.addEventListener('change', () => formChanged = true);
        input.addEventListener('input', () => formChanged = true);
    });

    window.addEventListener('beforeunload', function(e) {
        if (formChanged && !<?= isset($_POST['add_staff']) ? 'true' : 'false' ?>) {
            e.preventDefault();
            e.returnValue = 'You have unsaved changes. Are you sure you want to leave?';
        }
    });
</script>

</body>
</html>