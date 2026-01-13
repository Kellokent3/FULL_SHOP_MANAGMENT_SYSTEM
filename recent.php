<?php
include 'config.php';

// Check if user is logged in
if (!isset($_SESSION['loggedin'])) {
    header("location: login.php");
    exit();
}

// Get time period from URL (default: today)
$period = isset($_GET['period']) ? $_GET['period'] : 'today';

// Prepare date conditions based on period
$dateCondition = "";
$periodText = "";
$periodIcon = "";

switch ($period) {
    case 'today':
        $dateCondition = " WHERE DATE(created_at) = CURDATE()";
        $periodText = "Today";
        $periodIcon = "fas fa-sun";
        break;
        
    case 'yesterday':
        $dateCondition = " WHERE DATE(created_at) = DATE_SUB(CURDATE(), INTERVAL 1 DAY)";
        $periodText = "Yesterday";
        $periodIcon = "fas fa-calendar-minus";
        break;
        
    case 'week':
        $dateCondition = " WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)";
        $periodText = "Last 7 Days";
        $periodIcon = "fas fa-calendar-week";
        break;
        
    case 'month':
        $dateCondition = " WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)";
        $periodText = "Last 30 Days";
        $periodIcon = "fas fa-calendar";
        break;
        
    case 'year':
        $dateCondition = " WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 365 DAY)";
        $periodText = "Last 365 Days";
        $periodIcon = "fas fa-calendar-alt";
        break;
        
    case 'all':
        $dateCondition = "";
        $periodText = "All Time";
        $periodIcon = "fas fa-infinity";
        break;
        
    default:
        $dateCondition = " WHERE DATE(created_at) = CURDATE()";
        $periodText = "Today";
        $periodIcon = "fas fa-sun";
}

// Fetch products with time filter
$products_query = "SELECT * FROM product" . $dateCondition . " ORDER BY created_at DESC";
$products_result = mysqli_query($con, $products_query);
$total_products = mysqli_num_rows($products_result);

// Get statistics for the period
$stats_query = "SELECT 
    COUNT(*) as total_products,
    SUM(quantity) as total_quantity,
    SUM(price * quantity) as total_value,
    AVG(price) as avg_price,
    MIN(created_at) as first_date,
    MAX(created_at) as last_date
    FROM product" . $dateCondition;

$stats_result = mysqli_query($con, $stats_query);
$stats = mysqli_fetch_assoc($stats_result);

// Get daily breakdown for chart
$daily_query = "SELECT 
    DATE(created_at) as date,
    COUNT(*) as count,
    SUM(price * quantity) as value
    FROM product" . $dateCondition . "
    GROUP BY DATE(created_at)
    ORDER BY date DESC
    LIMIT 30";

$daily_result = mysqli_query($con, $daily_query);
$daily_data = [];
while($row = mysqli_fetch_assoc($daily_result)) {
    $daily_data[] = $row;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recent Products - Apple Inventory Pro</title>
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

        /* Navigation (Same as index.php) */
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

        /* Main Container */
        .main-container {
            padding: 30px;
            animation: fadeIn 0.8s ease-out;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* Period Header */
        .period-header {
            background: white;
            border-radius: 18px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
            border: 1px solid #e5e5e7;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .period-info {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .period-icon {
            width: 70px;
            height: 70px;
            background: linear-gradient(135deg, var(--apple-blue) 0%, #0056CC 100%);
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 32px;
            color: white;
        }

        .period-details h1 {
            font-size: 32px;
            font-weight: 700;
            margin-bottom: 5px;
            background: linear-gradient(135deg, var(--apple-black) 0%, var(--apple-gray) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .period-details p {
            color: var(--apple-gray);
            font-size: 16px;
        }

        .period-stats {
            display: flex;
            gap: 30px;
        }

        .period-stat {
            text-align: center;
        }

        .stat-number {
            font-size: 28px;
            font-weight: 700;
            color: var(--apple-blue);
        }

        .stat-label {
            font-size: 14px;
            color: var(--apple-gray);
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        /* Time Filter Tabs */
        .time-filter {
            background: white;
            border-radius: 18px;
            padding: 20px;
            margin-bottom: 30px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.05);
            border: 1px solid #e5e5e7;
        }

        .filter-tabs {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .filter-tab {
            padding: 12px 25px;
            border-radius: 12px;
            text-decoration: none;
            font-size: 15px;
            font-weight: 500;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
            border: 2px solid transparent;
        }

        .filter-tab:hover {
            background: #f8f8f8;
            transform: translateY(-2px);
        }

        .filter-tab.active {
            background: var(--apple-blue);
            color: white;
            border-color: var(--apple-blue);
        }

        .filter-tab.inactive {
            background: white;
            color: var(--apple-gray);
            border: 2px solid #e5e5e7;
        }

        /* Products Table */
        .products-table-container {
            background: white;
            border-radius: 18px;
            overflow: hidden;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
            border: 1px solid #e5e5e7;
            margin-bottom: 40px;
        }

        .table-header {
            padding: 25px;
            border-bottom: 1px solid #e5e5e7;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .table-title {
            font-size: 22px;
            font-weight: 600;
        }

        .table-subtitle {
            color: var(--apple-gray);
            font-size: 14px;
        }

        .table-actions {
            display: flex;
            gap: 15px;
        }

        .action-btn {
            padding: 10px 20px;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            border: none;
            display: flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
        }

        .action-btn.primary {
            background: var(--apple-blue);
            color: white;
        }

        .action-btn.primary:hover {
            background: #0066CC;
            transform: translateY(-2px);
        }

        .action-btn.secondary {
            background: rgba(0, 0, 0, 0.05);
            color: var(--apple-black);
        }

        .action-btn.secondary:hover {
            background: rgba(0, 0, 0, 0.1);
            transform: translateY(-2px);
        }

        .products-table {
            width: 100%;
            border-collapse: collapse;
        }

        .products-table thead {
            background: #f5f5f7;
        }

        .products-table th {
            padding: 18px 25px;
            text-align: left;
            font-weight: 600;
            color: var(--apple-black);
            font-size: 14px;
            border-bottom: 1px solid #e5e5e7;
        }

        .products-table tbody tr {
            border-bottom: 1px solid #e5e5e7;
            transition: all 0.3s ease;
        }

        .products-table tbody tr:hover {
            background: #f8f8f8;
            transform: translateY(-2px);
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
        }

        .products-table td {
            padding: 18px 25px;
            font-size: 15px;
        }

        .product-name {
            font-weight: 500;
        }

        .product-price {
            color: var(--apple-green);
            font-weight: 600;
        }

        .product-quantity {
            display: inline-block;
            padding: 6px 15px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 500;
        }

        .quantity-normal { background: rgba(52, 199, 89, 0.1); color: var(--apple-green); }
        .quantity-low { background: rgba(255, 149, 0, 0.1); color: var(--apple-orange); }
        .quantity-critical { background: rgba(255, 59, 48, 0.1); color: var(--apple-red); }

        .action-buttons {
            display: flex;
            gap: 10px;
        }

        .btn-edit, .btn-delete {
            padding: 8px 16px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            border: none;
            display: flex;
            align-items: center;
            gap: 6px;
            text-decoration: none;
        }

        .btn-edit {
            background: rgba(0, 122, 255, 0.1);
            color: var(--apple-blue);
        }

        .btn-edit:hover {
            background: rgba(0, 122, 255, 0.2);
            transform: translateY(-2px);
        }

        .btn-delete {
            background: rgba(255, 59, 48, 0.1);
            color: var(--apple-red);
        }

        .btn-delete:hover {
            background: rgba(255, 59, 48, 0.2);
            transform: translateY(-2px);
        }

        /* No Products Message */
        .no-products {
            padding: 60px;
            text-align: center;
            color: var(--apple-gray);
        }

        .no-products-icon {
            font-size: 48px;
            margin-bottom: 20px;
            opacity: 0.3;
        }

        /* Chart Container */
        .chart-container {
            background: white;
            border-radius: 18px;
            padding: 30px;
            margin-bottom: 40px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
            border: 1px solid #e5e5e7;
        }

        .chart-header {
            margin-bottom: 30px;
        }

        .chart-title {
            font-size: 20px;
            font-weight: 600;
            margin-bottom: 5px;
        }

        .chart-subtitle {
            color: var(--apple-gray);
            font-size: 14px;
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

        /* Responsive */
        @media (max-width: 1024px) {
            .period-header {
                flex-direction: column;
                gap: 20px;
                text-align: center;
            }
            
            .period-info {
                flex-direction: column;
                text-align: center;
            }
            
            .period-stats {
                justify-content: center;
            }
        }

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
            
            .filter-tabs {
                overflow-x: auto;
                padding: 10px 0;
            }
            
            .table-header {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }
            
            .products-table {
                display: block;
                overflow-x: auto;
            }
            
            .action-buttons {
                flex-direction: column;
            }
        }

        /* Time Period Badge */
        .time-badge {
            display: inline-block;
            padding: 6px 15px;
            background: var(--apple-blue);
            color: white;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 500;
            margin-left: 10px;
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.7; }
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
                    <a href="index.php" class="nav-link">
                        <i class="fas fa-home"></i>
                        Home
                    </a>
                </li>
                <li class="nav-item">
                    <a href="recent.php" class="nav-link active">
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
        <!-- Period Header -->
        <div class="period-header">
            <div class="period-info">
                <div class="period-icon">
                    <i class="<?php echo $periodIcon; ?>"></i>
                </div>
                <div class="period-details">
                    <h1>Recent Products <span class="time-badge"><?php echo $periodText; ?></span></h1>
                    <p>
                        <?php if($period == 'all'): ?>
                            Complete history of all products in the inventory
                        <?php elseif($period == 'today'): ?>
                            Products added today (<?php echo date('F j, Y'); ?>)
                        <?php elseif($period == 'yesterday'): ?>
                            Products added yesterday (<?php echo date('F j, Y', strtotime('-1 day')); ?>)
                        <?php elseif($period == 'week'): ?>
                            Products added in the last 7 days
                        <?php elseif($period == 'month'): ?>
                            Products added in the last 30 days
                        <?php elseif($period == 'year'): ?>
                            Products added in the last 365 days
                        <?php endif; ?>
                    </p>
                </div>
            </div>
            
            <div class="period-stats">
                <div class="period-stat">
                    <div class="stat-number"><?php echo number_format($stats['total_products']); ?></div>
                    <div class="stat-label">Products</div>
                </div>
                <div class="period-stat">
                    <div class="stat-number"><?php echo number_format($stats['total_quantity']); ?></div>
                    <div class="stat-label">Quantity</div>
                </div>
                <div class="period-stat">
                    <div class="stat-number">$<?php echo number_format($stats['total_value'], 2); ?></div>
                    <div class="stat-label">Total Value</div>
                </div>
            </div>
        </div>

        <!-- Time Filter Tabs -->
        <div class="time-filter">
            <div class="filter-tabs">
                <a href="recent.php?period=today" class="filter-tab <?php echo $period == 'today' ? 'active' : 'inactive'; ?>">
                    <i class="fas fa-sun"></i>
                    Today
                </a>
                <a href="recent.php?period=yesterday" class="filter-tab <?php echo $period == 'yesterday' ? 'active' : 'inactive'; ?>">
                    <i class="fas fa-calendar-minus"></i>
                    Yesterday
                </a>
                <a href="recent.php?period=week" class="filter-tab <?php echo $period == 'week' ? 'active' : 'inactive'; ?>">
                    <i class="fas fa-calendar-week"></i>
                    Last 7 Days
                </a>
                <a href="recent.php?period=month" class="filter-tab <?php echo $period == 'month' ? 'active' : 'inactive'; ?>">
                    <i class="fas fa-calendar"></i>
                    Last 30 Days
                </a>
                <a href="recent.php?period=year" class="filter-tab <?php echo $period == 'year' ? 'active' : 'inactive'; ?>">
                    <i class="fas fa-calendar-alt"></i>
                    Last 365 Days
                </a>
                <a href="recent.php?period=all" class="filter-tab <?php echo $period == 'all' ? 'active' : 'inactive'; ?>">
                    <i class="fas fa-infinity"></i>
                    All Time
                </a>
            </div>
        </div>

        <!-- Chart Container -->
        <div class="chart-container">
            <div class="chart-header">
                <div class="chart-title">Daily Product Additions</div>
                <div class="chart-subtitle">Number of products added per day</div>
            </div>
            <canvas id="dailyChart" height="100"></canvas>
        </div>

        <!-- Products Table -->
        <div class="products-table-container">
            <div class="table-header">
                <div>
                    <div class="table-title">Products Added in <?php echo $periodText; ?></div>
                    <div class="table-subtitle">Total: <?php echo number_format($total_products); ?> products found</div>
                </div>
                
                <div class="table-actions">
                    <a href="add.php" class="action-btn primary">
                        <i class="fas fa-plus"></i>
                        Add New Product
                    </a>
                    <button class="action-btn secondary" onclick="exportData()">
                        <i class="fas fa-download"></i>
                        Export Data
                    </button>
                </div>
            </div>

            <?php if($total_products > 0): ?>
                <table class="products-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Product Name</th>
                            <th>Price</th>
                            <th>Quantity</th>
                            <th>Total Value</th>
                            <th>Added Date</th>
                            <th>Added Time</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($row = mysqli_fetch_assoc($products_result)): 
                            // Determine quantity status
                            $quantity_class = 'quantity-normal';
                            if($row['quantity'] < 50) $quantity_class = 'quantity-critical';
                            elseif($row['quantity'] < 200) $quantity_class = 'quantity-low';
                            
                            // Format date and time
                            $added_date = date('M d, Y', strtotime($row['created_at']));
                            $added_time = date('h:i A', strtotime($row['created_at']));
                            
                            // Calculate time ago
                            $now = new DateTime();
                            $added = new DateTime($row['created_at']);
                            $interval = $now->diff($added);
                            $time_ago = '';
                            
                            if($interval->y > 0) $time_ago = $interval->y . ' year' . ($interval->y > 1 ? 's' : '') . ' ago';
                            elseif($interval->m > 0) $time_ago = $interval->m . ' month' . ($interval->m > 1 ? 's' : '') . ' ago';
                            elseif($interval->d > 0) $time_ago = $interval->d . ' day' . ($interval->d > 1 ? 's' : '') . ' ago';
                            elseif($interval->h > 0) $time_ago = $interval->h . ' hour' . ($interval->h > 1 ? 's' : '') . ' ago';
                            elseif($interval->i > 0) $time_ago = $interval->i . ' minute' . ($interval->i > 1 ? 's' : '') . ' ago';
                            else $time_ago = 'Just now';
                        ?>
                            <tr>
                                <td>#<?php echo $row['product_id']; ?></td>
                                <td class="product-name"><?php echo htmlspecialchars($row['product_name']); ?></td>
                                <td class="product-price">$<?php echo number_format($row['price'], 2); ?></td>
                                <td>
                                    <span class="product-quantity <?php echo $quantity_class; ?>">
                                        <?php echo number_format($row['quantity']); ?>
                                    </span>
                                </td>
                                <td class="product-price">$<?php echo number_format($row['price'] * $row['quantity'], 2); ?></td>
                                <td><?php echo $added_date; ?></td>
                                <td><?php echo $added_time; ?><br><small style="color: var(--apple-gray); font-size: 12px;"><?php echo $time_ago; ?></small></td>
                                <td>
                                    <?php if($time_ago == 'Just now' || strpos($time_ago, 'minute') !== false): ?>
                                        <span style="color: var(--apple-green); font-weight: 600;">●</span> New
                                    <?php elseif(strpos($time_ago, 'hour') !== false): ?>
                                        <span style="color: var(--apple-blue); font-weight: 600;">●</span> Recent
                                    <?php else: ?>
                                        <span style="color: var(--apple-gray); font-weight: 600;">●</span> Added
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="edit.php?id=<?php echo $row['product_id']; ?>" class="btn-edit">
                                            <i class="fas fa-edit"></i>
                                            Edit
                                        </a>
                                        <form method="POST" action="delete.php" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this product?');">
                                            <input type="hidden" name="id" value="<?php echo $row['product_id']; ?>">
                                            <button type="submit" class="btn-delete">
                                                <i class="fas fa-trash"></i>
                                                Delete
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="no-products">
                    <div class="no-products-icon">
                        <i class="fas fa-inbox"></i>
                    </div>
                    <h3>No products found for <?php echo $periodText; ?></h3>
                    <p>No products were added during this time period.</p>
                    <a href="add.php" class="action-btn primary" style="margin-top: 20px; display: inline-flex;">
                        <i class="fas fa-plus"></i>
                        Add Your First Product
                    </a>
                </div>
            <?php endif; ?>
        </div>

        <!-- Footer -->
        <div class="footer">
            <p>© 2024 Apple Inventory Pro | Time Period: <?php echo $periodText; ?></p>
            <p>Showing <?php echo number_format($total_products); ?> products | 
                <?php if($stats['first_date']): ?>
                    From <?php echo date('M d, Y', strtotime($stats['first_date'])); ?> to <?php echo date('M d, Y', strtotime($stats['last_date'])); ?>
                <?php else: ?>
                    No products in selected period
                <?php endif; ?>
            </p>
        </div>
    </div>

    <script>
        // Prepare chart data
        const dailyData = <?php echo json_encode(array_reverse($daily_data)); ?>;
        const dates = dailyData.map(item => {
            const date = new Date(item.date);
            return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
        });
        const counts = dailyData.map(item => item.count);
        const values = dailyData.map(item => item.value);

        // Daily Chart
        const dailyCtx = document.getElementById('dailyChart').getContext('2d');
        const dailyChart = new Chart(dailyCtx, {
            type: 'bar',
            data: {
                labels: dates,
                datasets: [{
                    label: 'Products Added',
                    data: counts,
                    backgroundColor: '#007AFF',
                    borderColor: '#0056CC',
                    borderWidth: 1,
                    borderRadius: 6,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: 'rgba(0, 0, 0, 0.05)'
                        },
                        ticks: {
                            precision: 0
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        }
                    }
                }
            }
        });

        // Export data function
        function exportData() {
            let csv = 'Product ID,Product Name,Price,Quantity,Total Value,Added Date,Added Time\n';
            
            const rows = document.querySelectorAll('.products-table tbody tr');
            rows.forEach(row => {
                const cells = row.querySelectorAll('td');
                if (cells.length > 0) {
                    const rowData = [
                        cells[0].textContent.replace('#', ''),
                        cells[1].textContent,
                        cells[2].textContent.replace('$', '').replace(',', ''),
                        cells[3].querySelector('.product-quantity').textContent.replace(',', ''),
                        cells[4].textContent.replace('$', '').replace(',', ''),
                        cells[5].textContent,
                        cells[6].textContent.split('\n')[0]
                    ];
                    csv += rowData.join(',') + '\n';
                }
            });
            
            // Download CSV
            const csvContent = "data:text/csv;charset=utf-8," + csv;
            const encodedUri = encodeURI(csvContent);
            const link = document.createElement("a");
            link.setAttribute("href", encodedUri);
            link.setAttribute("download", `recent_products_<?php echo $period; ?>_<?php echo date('Y-m-d'); ?>.csv`);
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        }

        // Add hover effects to table rows
        document.querySelectorAll('.products-table tbody tr').forEach(row => {
            row.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-2px)';
                this.style.boxShadow = '0 4px 20px rgba(0, 0, 0, 0.08)';
            });
            
            row.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0)';
                this.style.boxShadow = 'none';
            });
        });

        // Auto-refresh for today view
        <?php if($period == 'today'): ?>
        setInterval(() => {
            // Check if we need to refresh
            const currentTime = new Date();
            const currentHour = currentTime.getHours();
            const currentMinute = currentTime.getMinutes();
            
            // Refresh every 5 minutes
            if (currentMinute % 5 === 0) {
                location.reload();
            }
        }, 60000); // Check every minute
        <?php endif; ?>

        // Update page title with live time
        function updatePageTitle() {
            const now = new Date();
            const timeString = now.toLocaleTimeString('en-US', { hour12: true, hour: '2-digit', minute: '2-digit' });
            document.title = `Recent Products (${timeString}) - Apple Inventory Pro`;
        }

        // Update every minute
        updatePageTitle();
        setInterval(updatePageTitle, 60000);
    </script>
</body>
</html>