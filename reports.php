<?php
include 'config.php';

// Check if user is logged in
if (!isset($_SESSION['loggedin'])) {
    header("location: login.php");
    exit();
}

// Get date range from URL or default to last 30 days
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-d', strtotime('-30 days'));
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');

// Fetch report data
$report_query = "SELECT 
    DATE(created_at) as date,
    COUNT(*) as products_added,
    SUM(quantity) as total_quantity,
    SUM(price * quantity) as total_value
    FROM product 
    WHERE DATE(created_at) BETWEEN '$start_date' AND '$end_date'
    GROUP BY DATE(created_at)
    ORDER BY date DESC";

$report_result = mysqli_query($con, $report_query);

// Get summary stats
$summary_query = "SELECT 
    COUNT(*) as total_products,
    SUM(quantity) as total_quantity,
    SUM(price * quantity) as total_value,
    AVG(price) as avg_price
    FROM product 
    WHERE DATE(created_at) BETWEEN '$start_date' AND '$end_date'";

$summary_result = mysqli_query($con, $summary_query);
$summary = mysqli_fetch_assoc($summary_result);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - AMINA Inventory Pro</title>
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
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, sans-serif;
        }

        body {
            background: var(--apple-light-gray);
            color: var(--apple-black);
        }

        /* Navigation (Same as before) */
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
            box-shadow: 0 2px 20px rgba(0, 0, 0, 0.1);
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

        /* Main Content */
        .main-container {
            padding: 30px;
            animation: fadeIn 0.8s ease-out;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* Header */
        .header {
            margin-bottom: 40px;
        }

        .header h1 {
            font-size: 36px;
            font-weight: 700;
            margin-bottom: 10px;
            background: linear-gradient(135deg, var(--apple-black) 0%, var(--apple-gray) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        /* Date Range Picker */
        .date-range {
            background: white;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            border: 1px solid #e5e5e7;
        }

        .date-range form {
            display: flex;
            gap: 15px;
            align-items: center;
        }

        .date-input {
            padding: 12px 15px;
            border: 1px solid #e5e5e7;
            border-radius: 8px;
            font-size: 15px;
        }

        .date-btn {
            padding: 12px 25px;
            background: var(--apple-blue);
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 15px;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .date-btn:hover {
            background: #0066CC;
            transform: translateY(-2px);
        }

        /* Summary Cards */
        .summary-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .summary-card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            border: 1px solid #e5e5e7;
        }

        .summary-label {
            font-size: 14px;
            color: var(--apple-gray);
            margin-bottom: 10px;
        }

        .summary-value {
            font-size: 24px;
            font-weight: 700;
        }

        .summary-value.green {
            color: var(--apple-green);
        }

        .summary-value.blue {
            color: var(--apple-blue);
        }

        /* Charts Container */
        .charts-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }

        .chart-card {
            background: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            border: 1px solid #e5e5e7;
        }

        .chart-header {
            margin-bottom: 20px;
        }

        .chart-title {
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 5px;
        }

        .chart-subtitle {
            color: var(--apple-gray);
            font-size: 14px;
        }

        /* Report Table */
        .report-table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            border: 1px solid #e5e5e7;
        }

        .report-table th {
            padding: 15px 20px;
            text-align: left;
            font-weight: 600;
            color: var(--apple-black);
            font-size: 14px;
            background: #f5f5f7;
            border-bottom: 1px solid #e5e5e7;
        }

        .report-table td {
            padding: 15px 20px;
            font-size: 15px;
            border-bottom: 1px solid #e5e5e7;
        }

        .report-table tr:last-child td {
            border-bottom: none;
        }

        .report-table tr:hover {
            background: #f8f8f8;
        }

        .no-data {
            text-align: center;
            padding: 40px;
            color: var(--apple-gray);
        }

        /* Export Section */
        .export-section {
            background: white;
            border-radius: 12px;
            padding: 20px;
            margin-top: 30px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            border: 1px solid #e5e5e7;
        }

        .export-buttons {
            display: flex;
            gap: 15px;
        }

        .export-btn {
            padding: 12px 25px;
            border-radius: 8px;
            font-size: 15px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            border: none;
            display: flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
        }

        .export-btn.pdf {
            background: rgba(255, 59, 48, 0.1);
            color: var(--apple-red);
        }

        .export-btn.excel {
            background: rgba(52, 199, 89, 0.1);
            color: var(--apple-green);
        }

        .export-btn.print {
            background: rgba(0, 122, 255, 0.1);
            color: var(--apple-blue);
        }

        .export-btn:hover {
            transform: translateY(-2px);
        }

        /* Footer */
        .footer {
            text-align: center;
            padding: 30px;
            color: var(--apple-gray);
            font-size: 14px;
            margin-top: 40px;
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
            
            .date-range form {
                flex-direction: column;
                align-items: stretch;
            }
            
            .charts-container {
                grid-template-columns: 1fr;
            }
            
            .report-table {
                display: block;
                overflow-x: auto;
            }
            
            .export-buttons {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar">
        <div class="nav-left">
            <div class="logo">
                <i class="fas fa-apple-alt logo-icon"></i>
                <span>MIS OF AMINA</span> Amina</span>
            </div>
            
            <!-- In each file (table.php, add.php, edit.php, reports.php), replace the nav-menu section with this: -->

<ul class="nav-menu">
    <li class="nav-item">
        <a href="index.php" class="nav-link">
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
        <a href="table.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'table.php' ? 'active' : ''; ?>">
            <i class="fas fa-table"></i>
            All Products
        </a>
    </li>
    <li class="nav-item">
        <a href="add.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'add.php' ? 'active' : ''; ?>">
            <i class="fas fa-plus-circle"></i>
            Add Product
        </a>
    </li>
    <li class="nav-item">
        <a href="reports.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'reports.php' ? 'active' : ''; ?>">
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
        <!-- Header -->
        <div class="header">
            <h1>AMINA SHOP MIS</h1>
            <p>Comprehensive analytics and insights for your SHOP OF MIS</p>
        </div>

        <!-- Date Range Picker -->
        <div class="date-range">
            <form method="GET" action="">
                <div style="display: flex; gap: 15px; align-items: center; flex-wrap: wrap;">
                    <div>
                        <label style="display: block; margin-bottom: 5px; font-size: 14px; color: var(--apple-gray);">Start Date</label>
                        <input type="date" name="start_date" class="date-input" value="<?php echo $start_date; ?>">
                    </div>
                    <div>
                        <label style="display: block; margin-bottom: 5px; font-size: 14px; color: var(--apple-gray);">End Date</label>
                        <input type="date" name="end_date" class="date-input" value="<?php echo $end_date; ?>">
                    </div>
                    <button type="submit" class="date-btn">
                        <i class="fas fa-filter"></i>
                        Apply Filter
                    </button>
                    <a href="reports.php" class="date-btn" style="background: var(--apple-gray);">
                        <i class="fas fa-redo"></i>
                        Reset
                    </a>
                </div>
            </form>
        </div>

        <!-- Summary Cards -->
        <div class="summary-cards">
            <div class="summary-card">
                <div class="summary-label">Products Added</div>
                <div class="summary-value blue"><?php echo number_format($summary['total_products']); ?></div>
            </div>
            <div class="summary-card">
                <div class="summary-label">Total Quantity</div>
                <div class="summary-value blue"><?php echo number_format($summary['total_quantity']); ?></div>
            </div>
            <div class="summary-card">
                <div class="summary-label">Total Value</div>
                <div class="summary-value green">$<?php echo number_format($summary['total_value'], 2); ?></div>
            </div>
            <div class="summary-card">
                <div class="summary-label">Average Price</div>
                <div class="summary-value green">$<?php echo number_format($summary['avg_price'], 2); ?></div>
            </div>
        </div>

        <!-- Charts -->
        <div class="charts-container">
            <div class="chart-card">
                <div class="chart-header">
                    <div class="chart-title">Daily Inventory Value</div>
                    <div class="chart-subtitle">Trend from <?php echo $start_date; ?> to <?php echo $end_date; ?></div>
                </div>
                <canvas id="valueChart" height="250"></canvas>
            </div>
            
            <div class="chart-card">
                <div class="chart-header">
                    <div class="chart-title">Products Added Daily</div>
                    <div class="chart-subtitle">Daily product additions</div>
                </div>
                <canvas id="productsChart" height="250"></canvas>
            </div>
        </div>

        <!-- Report Table -->
        <div class="chart-card">
            <div class="chart-header">
                <div class="chart-title">Detailed Report</div>
                <div class="chart-subtitle">Daily breakdown of inventory activity</div>
            </div>
            
            <?php if(mysqli_num_rows($report_result) > 0): ?>
                <table class="report-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Products Added</th>
                            <th>Total Quantity</th>
                            <th>Total Value</th>
                            <th>Average Value per Product</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $chart_dates = [];
                        $chart_values = [];
                        $chart_products = [];
                        
                        mysqli_data_seek($report_result, 0);
                        while($row = mysqli_fetch_assoc($report_result)): 
                            $chart_dates[] = date('M d', strtotime($row['date']));
                            $chart_values[] = $row['total_value'];
                            $chart_products[] = $row['products_added'];
                        ?>
                            <tr>
                                <td><?php echo date('M d, Y', strtotime($row['date'])); ?></td>
                                <td><?php echo number_format($row['products_added']); ?></td>
                                <td><?php echo number_format($row['total_quantity']); ?></td>
                                <td>$<?php echo number_format($row['total_value'], 2); ?></td>
                                <td>$<?php echo $row['products_added'] > 0 ? number_format($row['total_value'] / $row['products_added'], 2) : '0.00'; ?></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="no-data">
                    <i class="fas fa-chart-line" style="font-size: 48px; margin-bottom: 20px; opacity: 0.3;"></i>
                    <h3>No data available for selected date range</h3>
                    <p>Try selecting a different date range</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Export Section -->
        <div class="export-section">
            <h3 style="margin-bottom: 20px;">Export Reports</h3>
            <div class="export-buttons">
                <button class="export-btn pdf" onclick="exportPDF()">
                    <i class="fas fa-file-pdf"></i>
                    Export as PDF
                </button>
                <button class="export-btn excel" onclick="exportExcel()">
                    <i class="fas fa-file-excel"></i>
                    Export as Excel
                </button>
                <button class="export-btn print" onclick="window.print()">
                    <i class="fas fa-print"></i>
                    Print Report
                </button>
            </div>
        </div>

        <!-- Footer -->
        <div class="footer">
            <p>© 2024 Apple Inventory Pro | Report Generated: <?php echo date('M d, Y H:i:s'); ?></p>
            <p>Date Range: <?php echo $start_date; ?> to <?php echo $end_date; ?></p>
        </div>
    </div>

    <script>
        // Prepare chart data
        const dates = <?php echo json_encode(array_reverse($chart_dates)); ?>;
        const values = <?php echo json_encode(array_reverse($chart_values)); ?>;
        const products = <?php echo json_encode(array_reverse($chart_products)); ?>;

        // Value Chart
        const valueCtx = document.getElementById('valueChart').getContext('2d');
        const valueChart = new Chart(valueCtx, {
            type: 'line',
            data: {
                labels: dates,
                datasets: [{
                    label: 'Inventory Value',
                    data: values,
                    borderColor: '#007AFF',
                    backgroundColor: 'rgba(0, 122, 255, 0.1)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4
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
                            callback: function(value) {
                                return '$' + value.toLocaleString();
                            }
                        }
                    },
                    x: {
                        grid: {
                            color: 'rgba(0, 0, 0, 0.05)'
                        }
                    }
                }
            }
        });

        // Products Chart
        const productsCtx = document.getElementById('productsChart').getContext('2d');
        const productsChart = new Chart(productsCtx, {
            type: 'bar',
            data: {
                labels: dates,
                datasets: [{
                    label: 'Products Added',
                    data: products,
                    backgroundColor: '#34C759',
                    borderColor: '#2CAE50',
                    borderWidth: 1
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
                            color: 'rgba(0, 0, 0, 0.05)'
                        }
                    }
                }
            }
        });

        // Export functions
        function exportPDF() {
            alert('PDF export feature would be implemented with a server-side library like TCPDF or mPDF');
            // In production, this would make an AJAX call to generate PDF
        }

        function exportExcel() {
            // Prepare CSV data
            let csv = ['Date,Products Added,Total Quantity,Total Value,Average Value'];
            
            const rows = document.querySelectorAll('.report-table tbody tr');
            rows.forEach(row => {
                const cells = row.querySelectorAll('td');
                if (cells.length > 0) {
                    const rowData = Array.from(cells).map(cell => {
                        let text = cell.textContent.trim();
                        // Remove $ and commas for clean CSV
                        text = text.replace('$', '').replace(/,/g, '');
                        // Wrap in quotes if contains comma
                        return text.includes(',') ? `"${text}"` : text;
                    });
                    csv.push(rowData.join(','));
                }
            });
            
            // Download CSV
            const csvContent = "data:text/csv;charset=utf-8," + csv.join('\n');
            const encodedUri = encodeURI(csvContent);
            const link = document.createElement("a");
            link.setAttribute("href", encodedUri);
            link.setAttribute("download", `inventory_report_${new Date().toISOString().split('T')[0]}.csv`);
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        }

        // Print styling
        window.addEventListener('beforeprint', () => {
            document.querySelectorAll('.chart-card canvas').forEach(canvas => {
                canvas.style.height = '300px';
            });
        });

        window.addEventListener('afterprint', () => {
            document.querySelectorAll('.chart-card canvas').forEach(canvas => {
                canvas.style.height = '250px';
            });
        });
    </script>
</body>
</html>