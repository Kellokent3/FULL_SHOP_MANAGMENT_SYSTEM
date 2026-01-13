<?php
include 'config.php';

// Check if user is logged in
if (!isset($_SESSION['loggedin'])) {
    header("location: login.php");
    exit();
}

// Get overall statistics (ALL TIME - no filter)
$stats_query = "SELECT 
    COUNT(*) as total_products,
    SUM(quantity) as total_quantity,
    SUM(price * quantity) as total_value,
    AVG(price) as avg_price,
    MIN(created_at) as first_product_date,
    MAX(created_at) as last_product_date
    FROM product";

$stats_result = mysqli_query($con, $stats_query);
$stats = mysqli_fetch_assoc($stats_result);

// Get products added today
$today_query = "SELECT COUNT(*) as count FROM product WHERE DATE(created_at) = CURDATE()";
$today_result = mysqli_query($con, $today_query);
$today_stats = mysqli_fetch_assoc($today_result);

// Get products added this month
$month_query = "SELECT COUNT(*) as count FROM product WHERE MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE())";
$month_result = mysqli_query($con, $month_query);
$month_stats = mysqli_fetch_assoc($month_result);

// Get products added this year
$year_query = "SELECT COUNT(*) as count FROM product WHERE YEAR(created_at) = YEAR(CURDATE())";
$year_result = mysqli_query($con, $year_query);
$year_stats = mysqli_fetch_assoc($year_result);

// Get top 5 products by value
$top_products_query = "SELECT product_name, price, quantity, (price * quantity) as total_value 
                       FROM product 
                       ORDER BY (price * quantity) DESC 
                       LIMIT 5";
$top_products_result = mysqli_query($con, $top_products_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Apple Inventory Pro</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --apple-black: #1d1d1f;
            --apple-gray: #86868b;
            --apple-light-gray: #f5f5f7;
            --apple-blue: #007AFF;
            --apple-green: #34C759;
            --apple-red: #FF3B30;
            --apple-purple: #AF52DE;
            --apple-orange: #FF9500;
            --apple-pink: #FF2D55;
            --apple-cyan: #5AC8FA;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, sans-serif;
        }

        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #e3e9f7 100%);
            color: var(--apple-black);
            min-height: 100vh;
        }

        /* Navigation */
        .navbar {
            background: var(--apple-black);
            color: white;
            padding: 0 30px;
            height: 64px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 1000;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
        }

        .nav-left {
            display: flex;
            align-items: center;
            gap: 30px;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 22px;
            font-weight: 600;
            color: white;
        }

        .logo-icon {
            font-size: 24px;
            color: var(--apple-blue);
            animation: rotate 10s linear infinite;
        }

        @keyframes rotate {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        .nav-menu {
            display: flex;
            gap: 25px;
            list-style: none;
        }

        .nav-item {
            position: relative;
        }

        .nav-link {
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
            font-size: 15px;
            font-weight: 500;
            padding: 8px 15px;
            border-radius: 8px;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .nav-link:hover, .nav-link.active {
            color: white;
            background: rgba(255, 255, 255, 0.1);
        }

        .nav-link.active::after {
            content: '';
            position: absolute;
            bottom: -8px;
            left: 50%;
            transform: translateX(-50%);
            width: 20px;
            height: 3px;
            background: var(--apple-blue);
            border-radius: 2px;
        }

        .nav-right {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .user-profile {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 8px 15px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .user-profile:hover {
            background: rgba(255, 255, 255, 0.15);
        }

        .user-avatar {
            width: 32px;
            height: 32px;
            background: linear-gradient(135deg, var(--apple-blue) 0%, var(--apple-purple) 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 14px;
        }

        .user-name {
            font-size: 14px;
            font-weight: 500;
        }

        .logout-btn {
            background: rgba(255, 59, 48, 0.2);
            color: var(--apple-red);
            border: none;
            padding: 8px 20px;
            border-radius: 20px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.3s ease;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .logout-btn:hover {
            background: rgba(255, 59, 48, 0.3);
            transform: translateY(-2px);
        }

        /* Main Content */
        .main-container {
            padding: 30px;
            animation: fadeIn 0.8s ease-out;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* Hero Welcome Section */
        .hero-welcome {
            background: linear-gradient(135deg, var(--apple-black) 0%, #2c2c2e 100%);
            border-radius: 20px;
            padding: 50px;
            color: white;
            margin-bottom: 40px;
            position: relative;
            overflow: hidden;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
        }

        .hero-welcome::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url("data:image/svg+xml,%3Csvg width='100' height='100' viewBox='0 0 100 100' xmlns='http://www.w3.org/2000/svg'%3E%3Cpath d='M11 18c3.866 0 7-3.134 7-7s-3.134-7-7-7-7 3.134-7 7 3.134 7 7 7zm48 25c3.866 0 7-3.134 7-7s-3.134-7-7-7-7 3.134-7 7 3.134 7 7 7zm-43-7c1.657 0 3-1.343 3-3s-1.343-3-3-3-3 1.343-3 3 1.343 3 3 3zm63 31c1.657 0 3-1.343 3-3s-1.343-3-3-3-3 1.343-3 3 1.343 3 3 3zM34 90c1.657 0 3-1.343 3-3s-1.343-3-3-3-3 1.343-3 3 1.343 3 3 3zm56-76c1.657 0 3-1.343 3-3s-1.343-3-3-3-3 1.343-3 3 1.343 3 3 3zM12 86c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm28-65c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm23-11c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5zm-6 60c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm29 22c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5zM32 63c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5zm57-13c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5zm-9-21c1.105 0 2-.895 2-2s-.895-2-2-2-2 .895-2 2 .895 2 2 2zM60 91c1.105 0 2-.895 2-2s-.895-2-2-2-2 .895-2 2 .895 2 2 2zM35 41c1.105 0 2-.895 2-2s-.895-2-2-2-2 .895-2 2 .895 2 2 2zM12 60c1.105 0 2-.895 2-2s-.895-2-2-2-2 .895-2 2 .895 2 2 2z' fill='%23007AFF' fill-opacity='0.1' fill-rule='evenodd'/%3E%3C/svg%3E");
            opacity: 0.3;
        }

        .welcome-header {
            position: relative;
            z-index: 1;
            text-align: center;
        }

        .welcome-icon {
            font-size: 64px;
            margin-bottom: 20px;
            color: var(--apple-blue);
            animation: bounce 2s infinite;
        }

        @keyframes bounce {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-10px); }
        }

        .welcome-title {
            font-size: 48px;
            font-weight: 700;
            margin-bottom: 15px;
            background: linear-gradient(135deg, #007AFF 0%, #34C759 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .welcome-subtitle {
            font-size: 20px;
            color: rgba(255, 255, 255, 0.8);
            max-width: 800px;
            margin: 0 auto 30px;
            line-height: 1.6;
        }

        .welcome-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-top: 40px;
        }

        .welcome-stat {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border-radius: 15px;
            padding: 25px;
            text-align: center;
            border: 1px solid rgba(255, 255, 255, 0.2);
            transition: all 0.3s ease;
        }

        .welcome-stat:hover {
            transform: translateY(-5px);
            background: rgba(255, 255, 255, 0.15);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        }

        .stat-value {
            font-size: 36px;
            font-weight: 700;
            margin-bottom: 10px;
        }

        .stat-label {
            font-size: 14px;
            color: rgba(255, 255, 255, 0.7);
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        /* Quick Stats Section */
        .quick-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }

        .stat-card {
            background: white;
            border-radius: 18px;
            padding: 30px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
            transition: all 0.3s ease;
            border: 1px solid #e5e5e7;
        }

        .stat-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.12);
        }

        .stat-card.blue { border-top: 5px solid var(--apple-blue); }
        .stat-card.green { border-top: 5px solid var(--apple-green); }
        .stat-card.orange { border-top: 5px solid var(--apple-orange); }
        .stat-card.purple { border-top: 5px solid var(--apple-purple); }

        .stat-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
        }

        .stat-icon.blue { background: rgba(0, 122, 255, 0.1); color: var(--apple-blue); }
        .stat-icon.green { background: rgba(52, 199, 89, 0.1); color: var(--apple-green); }
        .stat-icon.orange { background: rgba(255, 149, 0, 0.1); color: var(--apple-orange); }
        .stat-icon.purple { background: rgba(175, 82, 222, 0.1); color: var(--apple-purple); }

        .stat-change {
            font-size: 14px;
            font-weight: 600;
            padding: 6px 15px;
            border-radius: 20px;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .change-up { background: rgba(52, 199, 89, 0.1); color: var(--apple-green); }
        .change-down { background: rgba(255, 59, 48, 0.1); color: var(--apple-red); }

        .stat-title {
            font-size: 32px;
            font-weight: 700;
            margin-bottom: 10px;
        }

        .stat-description {
            color: var(--apple-gray);
            font-size: 16px;
            line-height: 1.5;
        }

        /* Time Cards */
        .time-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin: 40px 0;
        }

        .time-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            text-align: center;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
            cursor: pointer;
            border: 2px solid transparent;
        }

        .time-card:hover {
            transform: translateY(-5px);
            border-color: var(--apple-blue);
            box-shadow: 0 10px 30px rgba(0, 122, 255, 0.15);
        }

        .time-icon {
            font-size: 40px;
            margin-bottom: 15px;
            color: var(--apple-blue);
        }

        .time-value {
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 10px;
            color: var(--apple-black);
        }

        .time-label {
            color: var(--apple-gray);
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        /* Top Products */
        .top-products {
            background: white;
            border-radius: 18px;
            padding: 30px;
            margin-top: 40px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
            border: 1px solid #e5e5e7;
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }

        .section-title {
            font-size: 24px;
            font-weight: 700;
            color: var(--apple-black);
        }

        .section-subtitle {
            color: var(--apple-gray);
            font-size: 14px;
        }

        .view-all {
            background: var(--apple-blue);
            color: white;
            border: none;
            padding: 10px 25px;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
        }

        .view-all:hover {
            background: #0066CC;
            transform: translateY(-2px);
        }

        .products-mini {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
        }

        .product-mini {
            background: #f8f8f8;
            border-radius: 12px;
            padding: 20px;
            transition: all 0.3s ease;
        }

        .product-mini:hover {
            transform: translateY(-5px);
            background: white;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
        }

        .product-rank {
            font-size: 14px;
            color: var(--apple-gray);
            margin-bottom: 10px;
        }

        .product-name-mini {
            font-size: 16px;
            font-weight: 600;
            margin-bottom: 5px;
        }

        .product-value-mini {
            font-size: 20px;
            font-weight: 700;
            color: var(--apple-green);
        }

        /* Footer */
        .footer {
            text-align: center;
            padding: 40px 20px;
            color: var(--apple-gray);
            font-size: 14px;
            margin-top: 60px;
            border-top: 1px solid #e5e5e7;
        }

        .live-time {
            font-size: 18px;
            font-weight: 600;
            color: var(--apple-blue);
            margin-top: 10px;
            padding: 10px 20px;
            background: rgba(0, 122, 255, 0.1);
            border-radius: 10px;
            display: inline-block;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .navbar {
                padding: 0 15px;
                height: auto;
                flex-direction: column;
                gap: 15px;
                padding: 15px;
            }
            
            .nav-left, .nav-right {
                width: 100%;
                justify-content: space-between;
            }
            
            .nav-menu {
                overflow-x: auto;
                padding: 10px 0;
            }
            
            .main-container {
                padding: 15px;
            }
            
            .hero-welcome {
                padding: 30px 20px;
            }
            
            .welcome-title {
                font-size: 36px;
            }
            
            .welcome-subtitle {
                font-size: 16px;
            }
            
            .stat-title {
                font-size: 24px;
            }
        }

        /* Live Update Indicator */
        .live-update {
            position: fixed;
            bottom: 20px;
            right: 20px;
            background: var(--apple-green);
            color: white;
            padding: 10px 20px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
            box-shadow: 0 5px 15px rgba(52, 199, 89, 0.3);
            z-index: 1000;
            animation: pulse 2s infinite;
        }

        .live-dot {
            width: 8px;
            height: 8px;
            background: white;
            border-radius: 50%;
            animation: blink 1s infinite;
        }

        @keyframes blink {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.3; }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar">
        <div class="nav-left">
            <div class="logo">
                <i class="fas fa-apple-alt logo-icon"></i>
                <span>Apple Inventory Pro</span>
            </div>
            
            <ul class="nav-menu">
                <li class="nav-item">
                    <a href="index.php" class="nav-link active">
                        <i class="fas fa-home"></i>
                        Home
                    </a>
                </li>
                <li class="nav-item">
                    <a href="recent.php" class="nav-link">
                        <i class="fas fa-clock"></i>
                        Recent Products
                    </a>
                </li>
                <li class="nav-item">
                    <a href="table.php" class="nav-link">
                        <i class="fas fa-table"></i>
                        All Products
                    </a>
                </li>
                <li class="nav-item">
                    <a href="add.php" class="nav-link">
                        <i class="fas fa-plus-circle"></i>
                        Add Product
                    </a>
                </li>
                <li class="nav-item">
                    <a href="reports.php" class="nav-link">
                        <i class="fas fa-chart-bar"></i>
                        Reports
                    </a>
                </li>
            </ul>
        </div>
        
        <div class="nav-right">
            <div class="user-profile">
                <div class="user-avatar">
                    <?php echo strtoupper(substr($_SESSION['email'], 0, 1)); ?>
                </div>
                <div class="user-name">
                    <?php echo $_SESSION['email']; ?>
                </div>
            </div>
            <a href="logout.php" class="logout-btn">
                <i class="fas fa-sign-out-alt"></i>
                Logout
            </a>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="main-container">
        <!-- Hero Welcome Section -->
        <div class="hero-welcome">
            <div class="welcome-header">
                <div class="welcome-icon">
                    <i class="fas fa-box-open"></i>
                </div>
                <h1 class="welcome-title">Welcome AMINA SHOP MIS</h1>
                <p class="welcome-subtitle">
                    Professional entrepreneur with management system for tracking Apple products. 
                    Monitor stock levels, analyze performance, and make data-driven decisions.
                </p>
                
                <div class="welcome-stats">
                    <div class="welcome-stat">
                        <div class="stat-value"><?php echo number_format($stats['total_products']); ?></div>
                        <div class="stat-label">Total Products</div>
                    </div>
                    <div class="welcome-stat">
                        <div class="stat-value">$<?php echo number_format($stats['total_value'], 2); ?></div>
                        <div class="stat-label">Total Value</div>
                    </div>
                    <div class="welcome-stat">
                        <div class="stat-value"><?php echo number_format($stats['total_quantity']); ?></div>
                        <div class="stat-label">Items in Stock</div>
                    </div>
                    <div class="welcome-stat">
                        <div class="stat-value">$<?php echo number_format($stats['avg_price'], 2); ?></div>
                        <div class="stat-label">Avg Price</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Stats Section -->
        <div class="quick-stats">
            <div class="stat-card blue">
                <div class="stat-header">
                    <div class="stat-icon blue">
                        <i class="fas fa-calendar-day"></i>
                    </div>
                    <div class="stat-change change-up">
                        <i class="fas fa-arrow-up"></i>
                        Today
                    </div>
                </div>
                <div class="stat-title"><?php echo number_format($today_stats['count']); ?></div>
                <div class="stat-description">
                    Products added today. Monitor daily inventory changes.
                </div>
            </div>

            <div class="stat-card green">
                <div class="stat-header">
                    <div class="stat-icon green">
                        <i class="fas fa-calendar-week"></i>
                    </div>
                    <div class="stat-change change-up">
                        <i class="fas fa-arrow-up"></i>
                        This Month
                    </div>
                </div>
                <div class="stat-title"><?php echo number_format($month_stats['count']); ?></div>
                <div class="stat-description">
                    Products added this month. Track monthly growth.
                </div>
            </div>

            <div class="stat-card orange">
                <div class="stat-header">
                    <div class="stat-icon orange">
                        <i class="fas fa-calendar-alt"></i>
                    </div>
                    <div class="stat-change change-up">
                        <i class="fas fa-arrow-up"></i>
                        This Year
                    </div>
                </div>
                <div class="stat-title"><?php echo number_format($year_stats['count']); ?></div>
                <div class="stat-description">
                    Products added this year. Annual performance overview.
                </div>
            </div>

            <div class="stat-card purple">
                <div class="stat-header">
                    <div class="stat-icon purple">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <div class="stat-change change-up">
                        <i class="fas fa-arrow-up"></i>
                        All Time
                    </div>
                </div>
                <div class="stat-title">$<?php echo number_format($stats['total_value'] / 1000000, 2); ?>M</div>
                <div class="stat-description">
                    Total customer value. Track overall business worth.
                </div>
            </div>
        </div>

        <!-- Time Selection Cards -->
        <div class="section-header">
            <div>
                <div class="section-title">Recent Products Timeline</div>
                <div class="section-subtitle">View products added within specific time periods</div>
            </div>
        </div>

        <div class="time-cards">
            <a href="recent.php?period=today" class="time-card">
                <div class="time-icon">
                    <i class="fas fa-sun"></i>
                </div>
                <div class="time-value">Today</div>
                <div class="time-label">View today's additions</div>
            </a>

            <a href="recent.php?period=yesterday" class="time-card">
                <div class="time-icon">
                    <i class="fas fa-calendar-minus"></i>
                </div>
                <div class="time-value">Yesterday</div>
                <div class="time-label">View yesterday's records</div>
            </a>

            <a href="recent.php?period=week" class="time-card">
                <div class="time-icon">
                    <i class="fas fa-calendar-week"></i>
                </div>
                <div class="time-value">Last 7 Days</div>
                <div class="time-label">Weekly performance</div>
            </a>

            <a href="recent.php?period=month" class="time-card">
                <div class="time-icon">
                    <i class="fas fa-calendar"></i>
                </div>
                <div class="time-value">Last 30 Days</div>
                <div class="time-label">Monthly overview</div>
            </a>

            <a href="recent.php?period=year" class="time-card">
                <div class="time-icon">
                    <i class="fas fa-calendar-alt"></i>
                </div>
                <div class="time-value">Last 365 Days</div>
                <div class="time-label">Yearly analysis</div>
            </a>

            <a href="recent.php?period=all" class="time-card">
                <div class="time-icon">
                    <i class="fas fa-infinity"></i>
                </div>
                <div class="time-value">All Time</div>
                <div class="time-label">Complete history</div>
            </a>
        </div>

        <!-- Top Products Section -->
        <div class="top-products">
            <div class="section-header">
                <div>
                    <div class="section-title">Top 5 Products by Value</div>
                    <div class="section-subtitle">Highest value products in your inventory</div>
                </div>
                <a href="table.php" class="view-all">
                    View All Products
                </a>
            </div>

            <div class="products-mini">
                <?php if(mysqli_num_rows($top_products_result) > 0): ?>
                    <?php $rank = 1; while($row = mysqli_fetch_assoc($top_products_result)): ?>
                        <div class="product-mini">
                            <div class="product-rank">#<?php echo $rank++; ?></div>
                            <div class="product-name-mini"><?php echo htmlspecialchars($row['product_name']); ?></div>
                            <div class="product-value-mini">$<?php echo number_format($row['total_value'], 2); ?></div>
                            <div style="font-size: 12px; color: var(--apple-gray); margin-top: 5px;">
                                Stock: <?php echo number_format($row['quantity']); ?> units
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div style="text-align: center; padding: 40px; color: var(--apple-gray);">
                        <i class="fas fa-inbox" style="font-size: 48px; margin-bottom: 20px; opacity: 0.3;"></i>
                        <p>No products found</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Footer -->
        <div class="footer">
            <p>© 2024 Apple Inventory Pro | Professional Inventory Management System</p>
            <div class="live-time" id="liveTime">
                <!-- Live time will be updated by JavaScript -->
            </div>
            <p>System Status: <span style="color: var(--apple-green); font-weight: 600;">●</span> Online & Active</p>
        </div>
    </div>

    <!-- Live Update Indicator -->
    <div class="live-update">
        <div class="live-dot"></div>
        LIVE UPDATES
    </div>

    <script>
        // Update live time
        function updateLiveTime() {
            const now = new Date();
            const options = { 
                weekday: 'long', 
                year: 'numeric', 
                month: 'long', 
                day: 'numeric',
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit',
                hour12: true
            };
            const liveTimeElement = document.getElementById('liveTime');
            liveTimeElement.textContent = now.toLocaleDateString('en-US', options);
        }

        // Update immediately and every second
        updateLiveTime();
        setInterval(updateLiveTime, 1000);

        // Add hover effects to cards
        document.querySelectorAll('.time-card').forEach(card => {
            card.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-8px) scale(1.02)';
            });
            
            card.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0) scale(1)';
            });
        });

        // Auto-refresh stats every 30 seconds
        setInterval(() => {
            // Simulate live update
            const liveUpdate = document.querySelector('.live-update');
            liveUpdate.style.animation = 'none';
            setTimeout(() => {
                liveUpdate.style.animation = 'pulse 2s infinite';
            }, 10);
            
            // In a real application, you would make an AJAX request here
            // to update the statistics without refreshing the page
        }, 30000);

        // Add greeting based on time of day
        const hour = new Date().getHours();
        let greeting = "Good ";
        if (hour < 12) greeting += "Morning";
        else if (hour < 18) greeting += "Afternoon";
        else greeting += "Evening";

        // Update welcome message
        document.querySelector('.welcome-title').textContent = `${greeting}! Welcome to Apple Inventory Pro`;
    </script>
</body>
</html>