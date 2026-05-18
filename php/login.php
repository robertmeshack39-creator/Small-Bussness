<?php
session_start();
include "../config/db.php";

$error = "";

if (isset($_POST['login'])) {

    $username = mysqli_real_escape_string($conn, $_POST['username']);
    
    $password = $_POST['password']; // plain password

    $sql = "SELECT * FROM users WHERE username='$username' AND password='$password' LIMIT 1";
    $result = mysqli_query($conn, $sql);

    if ($result && mysqli_num_rows($result) === 1) {

        $row = mysqli_fetch_assoc($result);

        $_SESSION['user_id'] = $row['id'];
        $_SESSION['username'] = $row['username'];
        $_SESSION['role']     = $row['role'];

        // ROLE BASED REDIRECT
        if ($row['role'] === 'admin') {
            header("Location: admin_dashboard.php");
            exit;
        } elseif ($row['role'] === 'user') {
            header("Location: ../user/user_dashboard.php");
            exit;
        }

    } else {
        $error = "❌ Invalid username or password";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Login</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    
    <style>
        body {
            background: linear-gradient(135deg, #0f172a, #1e293b);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', sans-serif;
        }
        
        .login-box {
            width: 100%;
            max-width: 400px;
            background: #1e293b;
            border-radius: 16px;
            padding: 30px;
            border: 1px solid #334155;
            box-shadow: 0 10px 30px rgba(0,0,0,0.5);
        }
        
        h4 {
            color: white;
            text-align: center;
            margin-bottom: 25px;
        }
        
        h4 i {
            color: #38bdf8;
            margin-right: 8px;
        }
        
        .alert-danger {
            background: rgba(239,68,68,0.1);
            border: 1px solid #ef4444;
            color: #ef4444;
            border-radius: 8px;
            padding: 10px;
            margin-bottom: 20px;
        }
        
        .form-label {
            color: #e5e7eb;
            margin-bottom: 5px;
            font-weight: 500;
        }
        
        .form-control {
            background: #334155;
            border: 1px solid #475569;
            color: white;
            padding: 10px 12px;
            border-radius: 8px;
        }
        
        .form-control:focus {
            background: #2d3b4f;
            border-color: #38bdf8;
            box-shadow: none;
        }
        
        .form-check-label {
            color: #94a3b8;
        }
        
        .btn-login {
            width: 100%;
            background: #38bdf8;
            color: white;
            border: none;
            padding: 12px;
            border-radius: 8px;
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: 0.3s;
        }
        
        .btn-login:hover {
            background: #0284c7;
        }
        
        .demo-info {
            margin-top: 20px;
            padding-top: 15px;
            border-top: 1px solid #334155;
            text-align: center;
        }
        
        .demo-info small {
            color: #94a3b8;
            display: block;
            margin-bottom: 5px;
        }
        
        .demo-info span {
            color: #38bdf8;
            font-weight: 600;
        }
    </style>
</head>
<body>

    <div class="login-box">
        <h4>
            <i class="bi bi-shield-lock"></i>
            System Login
        </h4>

        <?php if($error): ?>
            <div class="alert-danger">
                <i class="bi bi-exclamation-triangle"></i> <?= $error ?>
            </div>
        <?php endif; ?>

        <form method="POST" id="loginForm">
            <div class="mb-3">
                <label class="form-label">
                    <i class="bi bi-person"></i> Username
                </label>
                <input type="text" name="username" id="username" class="form-control" 
                       value="<?= isset($_POST['username']) ? htmlspecialchars($_POST['username']) : '' ?>"
                       required>
            </div>

            <div class="mb-3">
                <label class="form-label">
                    <i class="bi bi-lock"></i> Password
                </label>
                <input type="password" name="password" id="password" class="form-control" required>
            </div>

            <div class="form-check mb-3">
                <input class="form-check-input" type="checkbox" id="showPass">
                <label class="form-check-label">Show Password</label>
            </div>

            <button type="submit" name="login" class="btn-login" id="loginBtn">
                <span id="btnText">Login</span>
                <span id="loader" class="spinner-border spinner-border-sm d-none"></span>
            </button>
        </form>

        <div class="demo-info">
            <small>KARIBU TENA</small>
        </div>
    </div>

    <script>
        // Show/Hide Password
        document.getElementById("showPass").addEventListener("change", function(){
            const pass = document.getElementById("password");
            pass.type = this.checked ? "text" : "password";
        });

        // Form Validation
        document.getElementById("loginForm").addEventListener("submit", function(e){
            const user = document.getElementById("username").value.trim();
            const pass = document.getElementById("password").value.trim();

            if(user === "" || pass === ""){
                e.preventDefault();
                alert("⚠️ Tafadhali jaza username na password");
                return;
            }

            // Show loading
            document.getElementById("btnText").classList.add("d-none");
            document.getElementById("loader").classList.remove("d-none");
        });
    </script>

</body>
</html>