<?php
include('config.php');
include('menu.php');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Welcome - Product Management System</title>
    <style>
        /* Welcome Page Styles */
        :root {
            --primary-blue: #1e3c72;
            --secondary-blue: #2a5298;
            --light-blue: #4fc3f7;
            --white: #ffffff;
        }

        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            font-family: 'Arial', sans-serif;
        }

        .welcome-container {
            max-width: 1200px;
            margin: 40px auto;
            padding: 0 20px;
            animation: fadeIn 1s ease-out;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .hero-section {
            text-align: center;
            padding: 60px 20px;
            background: linear-gradient(135deg, var(--primary-blue) 0%, var(--secondary-blue) 100%);
            border-radius: 20px;
            color: var(--white);
            margin-bottom: 40px;
            box-shadow: 0 10px 30px rgba(30, 60, 114, 0.3);
            position: relative;
            overflow: hidden;
        }

        .hero-section::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 1px, transparent 1px);
            background-size: 50px 50px;
            animation: float 20s linear infinite;
        }

        @keyframes float {
            0% { transform: translate(0, 0) rotate(0deg); }
            100% { transform: translate(-50px, -50px) rotate(360deg); }
        }

        .hero-title {
            font-size: 48px;
            margin-bottom: 20px;
            animation: slideInUp 0.8s ease-out 0.2s both;
        }

        @keyframes slideInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .hero-subtitle {
            font-size: 20px;
            opacity: 0.9;
            max-width: 600px;
            margin: 0 auto 30px;
            animation: slideInUp 0.8s ease-out 0.4s both;
        }

        .hero-buttons {
            display: flex;
            justify-content: center;
            gap: 20px;
            flex-wrap: wrap;
            animation: slideInUp 0.8s ease-out 0.6s both;
        }

        .hero-btn {
            padding: 15px 30px;
            background: var(--light-blue);
            color: var(--white);
            text-decoration: none;
            border-radius: 50px;
            font-weight: bold;
            font-size: 18px;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            min-width: 200px;
            box-shadow: 0 5px 15px rgba(79, 195, 247, 0.4);
        }

        .hero-btn:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(79, 195, 247, 0.6);
            background: #29b6f6;
        }

        .hero-btn i {
            font-size: 20px;
        }

        /* Features Section */
        .features-section {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 30px;
            margin: 60px 0;
        }

        .feature-card {
            background: var(--white);
            padding: 30px;
            border-radius: 15px;
            text-align: center;
            transition: all 0.3s ease;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
            border: 2px solid transparent;
        }

        .feature-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.15);
            border-color: var(--light-blue);
        }

        .feature-icon {
            font-size: 48px;
            color: var(--primary-blue);
            margin-bottom: 20px;
            height: 100px;
            width: 100px;
            background: linear-gradient(135deg, #e3f2fd 0%, #bbdefb 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
        }

        .feature-title {
            font-size: 24px;
            color: var(--primary-blue);
            margin-bottom: 15px;
        }

        .feature-description {
            color: #666;
            line-height: 1.6;
        }

        /* Stats Section */
        .stats-section {
            background: var(--white);
            border-radius: 15px;
            padding: 40px;
            margin: 40px 0;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
        }

        .stats-title {
            text-align: center;
            font-size: 32px;
            color: var(--primary-blue);
            margin-bottom: 40px;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 30px;
        }

        .stat-item {
            text-align: center;
            padding: 20px;
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border-radius: 10px;
            transition: transform 0.3s ease;
        }

        .stat-item:hover {
            transform: scale(1.05);
        }

        .stat-number {
            font-size: 36px;
            font-weight: bold;
            color: var(--primary-blue);
            margin-bottom: 10px;
        }

        .stat-label {
            color: #666;
            font-size: 18px;
        }

        /* Footer */
        .footer {
            text-align: center;
            padding: 30px;
            color: var(--white);
            background: linear-gradient(135deg, var(--primary-blue) 0%, var(--secondary-blue) 100%);
            border-radius: 15px;
            margin-top: 60px;
        }

        .footer-text {
            opacity: 0.9;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .hero-title {
                font-size: 36px;
            }
            
            .hero-subtitle {
                font-size: 18px;
            }
            
            .hero-btn {
                width: 100%;
                max-width: 300px;
            }
            
            .hero-buttons {
                flex-direction: column;
                align-items: center;
            }
            
            .feature-card {
                padding: 20px;
            }
        }
    </style>
</head>
<body>
    <!-- Menu bar will be included from menu.php -->
    
    <div class="welcome-container">
        <!-- Hero Section -->
        <div class="hero-section">
            <h1 class="hero-title">Welcome to Product Management System</h1>
            <p class="hero-subtitle">
                Efficiently manage your products, track inventory, and streamline your business operations 
                with our powerful and intuitive management system.
            </p>
            <div class="hero-buttons">
                <a href="table.php" class="hero-btn">
                    <i class="fas fa-eye"></i>
                    View Products
                </a>
                <a href="add.php" class="hero-btn">
                    <i class="fas fa-plus"></i>
                    Add New Product
                </a>
            </div>
        </div>

        <!-- Features Section -->
        <div class="features-section">
            <div class="feature-card">
                <div class="feature-icon">
                    <i class="fas fa-boxes"></i>
                </div>
                <h3 class="feature-title">Product Management</h3>
                <p class="feature-description">
                    Easily add, edit, and delete products with our intuitive interface.
                    Manage all your products in one centralized location.
                </p>
            </div>
            
            <div class="feature-card">
                <div class="feature-icon">
                    <i class="fas fa-chart-line"></i>
                </div>
                <h3 class="feature-title">Inventory Tracking</h3>
                <p class="feature-description">
                    Real-time inventory tracking and stock level monitoring.
                    Get alerts when stock is running low.
                </p>
            </div>
            
            <div class="feature-card">
                <div class="feature-icon">
                    <i class="fas fa-bolt"></i>
                </div>
                <h3 class="feature-title">Fast & Efficient</h3>
                <p class="feature-description">
                    Lightning-fast operations with smooth animations and transitions.
                    Work efficiently without any lag or delays.
                </p>
            </div>
        </div>

        <!-- Statistics Section -->
        <?php
        // Fetch statistics from database
        $total_products = mysqli_query($db, "SELECT COUNT(*) as total FROM product")->fetch_assoc()['total'];
        $total_quantity = mysqli_query($db, "SELECT SUM(quantity) as total FROM product")->fetch_assoc()['total'];
        $total_value = mysqli_query($db, "SELECT SUM(price * quantity) as total FROM product")->fetch_assoc()['total'];
        ?>
        
        <div class="stats-section">
            <h2 class="stats-title">System Overview</h2>
            <div class="stats-grid">
                <div class="stat-item">
                    <div class="stat-number"><?php echo $total_products; ?></div>
                    <div class="stat-label">Total Products</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number"><?php echo $total_quantity; ?></div>
                    <div class="stat-label">Total Items in Stock</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number">$<?php echo number_format($total_value, 2); ?></div>
                    <div class="stat-label">Total Inventory Value</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number">24/7</div>
                    <div class="stat-label">System Availability</div>
                </div>
            </div>
        </div>

        <!-- Footer -->
        <div class="footer">
            <p class="footer-text">© 2024 Product Management System. All rights reserved.</p>
            <p class="footer-text">Designed with ❤️ for efficient business management</p>
        </div>
    </div>

    <script>
        // Add animations on scroll
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };

        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.animationPlayState = 'running';
                    observer.unobserve(entry.target);
                }
            });
        }, observerOptions);

        // Observe all feature cards
        document.querySelectorAll('.feature-card').forEach(card => {
            card.style.animation = 'fadeIn 0.8s ease-out forwards';
            card.style.animationPlayState = 'paused';
            observer.observe(card);
        });

        // Observe all stat items
        document.querySelectorAll('.stat-item').forEach(stat => {
            stat.style.animation = 'slideInUp 0.6s ease-out forwards';
            stat.style.animationPlayState = 'paused';
            observer.observe(stat);
        });
    </script>
</body>
</html>