<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>Small Business System | Home</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;14..32,400;14..32,500;14..32,600;14..32,700;14..32,800&display=swap" rel="stylesheet">
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            overflow-x: hidden;
        }

        /* Animated background shapes */
        .bg-shape {
            position: fixed;
            width: 100%;
            height: 100%;
            top: 0;
            left: 0;
            z-index: 0;
            overflow: hidden;
        }
        
        .shape {
            position: absolute;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.1);
            animation: float 20s infinite ease-in-out;
        }
        
        .shape-1 {
            width: 300px;
            height: 300px;
            top: -100px;
            right: -100px;
            animation-delay: 0s;
        }
        
        .shape-2 {
            width: 400px;
            height: 400px;
            bottom: -150px;
            left: -150px;
            animation-delay: 5s;
            animation-duration: 25s;
        }
        
        .shape-3 {
            width: 200px;
            height: 200px;
            top: 50%;
            left: 40%;
            animation-delay: 10s;
            animation-duration: 18s;
        }
        
        @keyframes float {
            0%, 100% { transform: translate(0, 0) scale(1); }
            50% { transform: translate(30px, 30px) scale(1.1); }
        }

        /* Main container */
        .hero-wrapper {
            position: relative;
            z-index: 10;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
        }

        /* Glassmorphism card */
        .glass-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 2rem;
            padding: 3rem 2rem;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
            border: 1px solid rgba(255, 255, 255, 0.3);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            max-width: 1200px;
            width: 100%;
        }
        
        .glass-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 35px 60px -15px rgba(0, 0, 0, 0.3);
        }

        /* Navigation bar */
        .navbar-custom {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-bottom: 2rem;
            margin-bottom: 2rem;
            border-bottom: 2px solid #e5e7eb;
            flex-wrap: wrap;
            gap: 1rem;
        }
        
        .logo h1 {
            font-size: 1.8rem;
            font-weight: 800;
            background: linear-gradient(135deg, #667eea, #764ba2);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            margin: 0;
        }
        
        .logo p {
            font-size: 0.8rem;
            color: #6b7280;
            margin: 0;
        }

        /* Login Button - IMPORTANT */
        .btn-login-main {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border: none;
            padding: 0.8rem 2rem;
            border-radius: 50px;
            font-weight: 600;
            font-size: 1rem;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
        }
        
        .btn-login-main:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.5);
            color: white;
        }
        
        .btn-login-main i {
            font-size: 1.1rem;
        }

        /* Hero section */
        .hero-content {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 3rem;
            align-items: center;
        }
        
        @media (max-width: 768px) {
            .hero-content {
                grid-template-columns: 1fr;
                gap: 2rem;
            }
        }
        
        .hero-text h2 {
            font-size: clamp(2rem, 5vw, 3rem);
            font-weight: 800;
            color: #1f2937;
            margin-bottom: 1rem;
            line-height: 1.2;
        }
        
        .hero-text .highlight {
            background: linear-gradient(135deg, #667eea, #764ba2);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }
        
        .hero-text p {
            color: #4b5563;
            font-size: 1.1rem;
            line-height: 1.6;
            margin-bottom: 1.5rem;
        }
        
        /* Feature cards */
        .feature-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
        }
        
        .feature-item {
            background: #f9fafb;
            padding: 1rem;
            border-radius: 1rem;
            transition: all 0.3s ease;
            text-align: center;
        }
        
        .feature-item:hover {
            transform: translateY(-5px);
            background: #f3f4f6;
        }
        
        .feature-item i {
            font-size: 2rem;
            background: linear-gradient(135deg, #667eea, #764ba2);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            margin-bottom: 0.5rem;
        }
        
        .feature-item h4 {
            font-size: 1rem;
            font-weight: 600;
            color: #1f2937;
            margin-bottom: 0.25rem;
        }
        
        .feature-item p {
            font-size: 0.75rem;
            color: #6b7280;
            margin: 0;
        }
        
        /* Stats section */
        .stats-section {
            margin-top: 2rem;
            padding-top: 2rem;
            border-top: 2px solid #e5e7eb;
            text-align: center;
        }
        
        .stats-grid {
            display: flex;
            justify-content: space-around;
            flex-wrap: wrap;
            gap: 1.5rem;
            margin-bottom: 1.5rem;
        }
        
        .stat-item h3 {
            font-size: 1.8rem;
            font-weight: 800;
            color: #667eea;
            margin: 0;
        }
        
        .stat-item p {
            color: #6b7280;
            font-size: 0.85rem;
            margin: 0;
        }
        
        .footer-links {
            text-align: center;
            padding-top: 1rem;
            font-size: 0.8rem;
            color: #9ca3af;
        }
        
        .footer-links a {
            color: #667eea;
            text-decoration: none;
            margin: 0 0.5rem;
        }
        
        .footer-links a:hover {
            text-decoration: underline;
        }
        
        /* Login link highlight */
        .login-link-highlight {
            text-align: center;
            margin-top: 1.5rem;
            padding: 1rem;
            background: #fef3c7;
            border-radius: 1rem;
        }
        
        .login-link-highlight a {
            color: #d97706;
            font-weight: 600;
            text-decoration: none;
        }
        
        .login-link-highlight a:hover {
            text-decoration: underline;
        }

        /* Responsive adjustments */
        @media (max-width: 576px) {
            .glass-card {
                padding: 1.5rem;
            }
            
            .feature-grid {
                grid-template-columns: 1fr;
            }
            
            .stats-grid {
                flex-direction: column;
                align-items: center;
            }
        }
    </style>
</head>
<body>

<!-- Animated Background Shapes -->
<div class="bg-shape">
    <div class="shape shape-1"></div>
    <div class="shape shape-2"></div>
    <div class="shape shape-3"></div>
</div>

<div class="hero-wrapper">
    <div class="glass-card">
        
        <!-- Navigation Bar with LOGIN BUTTON -->
        <div class="navbar-custom">
            <div class="logo">
                <h1><i class="fas fa-store"></i> LaizerManager</h1>
                <p>Small Business Management System</p>
            </div>
            <div>
                <!-- MAIN LOGIN BUTTON - LINKS TO login.php -->
                <a href="../small_bussness/php/login.php" class="btn-login-main">
                    <i class="fas fa-sign-in-alt"></i> Login
                </a>
            </div>
        </div>
        
        <!-- Hero Content -->
        <div class="hero-content">
            <div class="hero-text">
                <h2>
                    Manage Your <span class="highlight">Small Business</span><br>
                    With Ease
                </h2>
                <p>
                    One complete system to manage products, track sales, handle staff, 
                    and grow your business. Simple, fast, and effective.
                </p>
                <!-- Secondary Login Button -->
                <a href="login.php" class="btn-login-main" style="background: linear-gradient(135deg, #10b981, #059669); box-shadow: 0 4px 15px rgba(16, 185, 129, 0.4);">
                    <i class="fas fa-arrow-right"></i> Get Started Now
                </a>
            </div>
            
            <div class="feature-grid">
                <div class="feature-item">
                    <i class="fas fa-boxes"></i>
                    <h4>Products</h4>
                    <p>Manage inventory & stock</p>
                </div>
                <div class="feature-item">
                    <i class="fas fa-chart-line"></i>
                    <h4>Sales</h4>
                    <p>Track daily transactions</p>
                </div>
                <div class="feature-item">
                    <i class="fas fa-users"></i>
                    <h4>Staff</h4>
                    <p>Employee management</p>
                </div>
                <div class="feature-item">
                    <i class="fas fa-file-alt"></i>
                    <h4>Reports</h4>
                    <p>Analytics & insights</p>
                </div>
            </div>
        </div>
        
        <!-- Stats Section -->
        <div class="stats-section">
            <div class="stats-grid">
                <div class="stat-item">
                    <h3>500+</h3>
                    <p>Products Managed</p>
                </div>
                <div class="stat-item">
                    <h3>1000+</h3>
                    <p>Happy Customers</p>
                </div>
                <div class="stat-item">
                    <h3>24/7</h3>
                    <p>System Access</p>
                </div>
                <div class="stat-item">
                    <h3>100%</h3>
                    <p>Secure Data</p>
                </div>
            </div>
        </div>
        
        <!-- Extra Login Link with Highlight -->
        <div class="login-link-highlight">
            <i class="fas fa-lock"></i> Already have an account? 
            <a href="../small_bussness/php/login.php"><strong>Click here to Login →</strong></a>
        </div>
        
        <!-- Footer -->
        <div class="footer-links">
            <a href="#">Privacy Policy</a> |
            <a href="#">Terms of Service</a> |
            <a href="#">Contact Us</a>
            <p class="mt-2">© 2025 BizManager - Small Business Solution</p>
        </div>
        
    </div>
</div>

<!-- Simple JavaScript for smooth interactions -->
<script>
    // Add click animation to all login buttons
    const loginBtns = document.querySelectorAll('.btn-login-main, .login-link-highlight a');
    
    loginBtns.forEach(btn => {
        btn.addEventListener('click', function(e) {
            // Optional: Add a small ripple effect
            console.log('Redirecting to login.php...');
            // The actual redirection happens via href, nothing to prevent
        });
    });
    
    // Smooth fade-in effect on load
    window.addEventListener('load', () => {
        const card = document.querySelector('.glass-card');
        card.style.opacity = '0';
        card.style.transform = 'translateY(20px)';
        setTimeout(() => {
            card.style.transition = 'all 0.6s ease';
            card.style.opacity = '1';
            card.style.transform = 'translateY(0)';
        }, 100);
    });
</script>

<!-- Bootstrap JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
```