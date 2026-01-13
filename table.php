<?php
include 'config.php';

// Check if user is logged in
if (!isset($_SESSION['loggedin'])) {
    header("location: login.php");
    exit();
}

// Fetch all products
$products_query = "SELECT * FROM product ORDER BY created_at DESC";
$products_result = mysqli_query($con, $products_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All Products - Apple Inventory Pro</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --apple-black: #1d1d1f;
            --apple-gray: #86868b;
            --apple-light-gray: #f5f5f7;
            --apple-blue: #007AFF;
            --apple-green: #34C759;
            --apple-red: #FF3B30;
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

        /* Table Container */
        .table-container {
            background: white;
            border-radius: 18px;
            overflow: hidden;
            box-shadow: 0 4px 30px rgba(0, 0, 0, 0.05);
            border: 1px solid #e5e5e7;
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

        .table-controls {
            display: flex;
            gap: 15px;
            align-items: center;
        }

        .search-box {
            position: relative;
        }

        .search-input {
            padding: 12px 40px 12px 15px;
            border: 1px solid #e5e5e7;
            border-radius: 12px;
            font-size: 15px;
            width: 300px;
            transition: all 0.3s ease;
        }

        .search-input:focus {
            outline: none;
            border-color: var(--apple-blue);
            box-shadow: 0 0 0 3px rgba(0, 122, 255, 0.1);
        }

        .search-icon {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--apple-gray);
        }

        .export-btn, .add-btn {
            padding: 12px 25px;
            border-radius: 12px;
            font-size: 15px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
            border: none;
        }

        .export-btn {
            background: rgba(52, 199, 89, 0.1);
            color: var(--apple-green);
        }

        .export-btn:hover {
            background: rgba(52, 199, 89, 0.2);
            transform: translateY(-2px);
        }

        .add-btn {
            background: var(--apple-blue);
            color: white;
        }

        .add-btn:hover {
            background: #0066CC;
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(0, 122, 255, 0.3);
        }

        /* Products Table */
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
            cursor: pointer;
            user-select: none;
            transition: all 0.3s ease;
        }

        .products-table th:hover {
            background: rgba(0, 122, 255, 0.05);
        }

        .products-table th i {
            margin-left: 5px;
            font-size: 12px;
            opacity: 0.5;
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
            padding: 4px 12px;
            background: rgba(52, 199, 89, 0.1);
            color: var(--apple-green);
            border-radius: 20px;
            font-size: 14px;
            font-weight: 500;
        }

        .product-quantity.low {
            background: rgba(255, 149, 0, 0.1);
            color: var(--apple-orange);
        }

        .product-quantity.critical {
            background: rgba(255, 59, 48, 0.1);
            color: var(--apple-red);
        }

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
            display: flex;
            align-items: center;
            gap: 6px;
            border: none;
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

        /* Pagination */
        .pagination {
            padding: 25px;
            display: flex;
            justify-content: center;
            gap: 10px;
            border-top: 1px solid #e5e5e7;
        }

        .page-link {
            padding: 10px 18px;
            background: white;
            border: 1px solid #e5e5e7;
            border-radius: 8px;
            color: var(--apple-black);
            text-decoration: none;
            font-size: 15px;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .page-link:hover {
            border-color: var(--apple-blue);
            color: var(--apple-blue);
        }

        .page-link.active {
            background: var(--apple-blue);
            color: white;
            border-color: var(--apple-blue);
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
        @media (max-width: 1024px) {
            .table-controls {
                flex-direction: column;
                align-items: stretch;
            }
            
            .search-input {
                width: 100%;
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
            
            .products-table {
                display: block;
                overflow-x: auto;
            }
            
            .action-buttons {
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
                <span>Apple Inventory Pro</span>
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
            <h1>All Products</h1>
            <p>Complete inventory listing with advanced filtering options</p>
        </div>

        <!-- Table Container -->
        <div class="table-container">
            <div class="table-header">
                <div>
                    <div class="table-title">Product Inventory</div>
                    <div class="table-subtitle">Total: <?php echo mysqli_num_rows($products_result); ?> products</div>
                </div>
                
                <div class="table-controls">
                    <div class="search-box">
                        <input type="text" id="searchInput" class="search-input" placeholder="Search products...">
                        <i class="fas fa-search search-icon"></i>
                    </div>
                    
                    <button class="export-btn" onclick="exportTable()">
                        <i class="fas fa-download"></i>
                        Export
                    </button>
                    
                    <a href="add.php" class="add-btn">
                        <i class="fas fa-plus"></i>
                        Add Product
                    </a>
                </div>
            </div>

            <?php if(mysqli_num_rows($products_result) > 0): ?>
                <table class="products-table" id="productsTable">
                    <thead>
                        <tr>
                            <th onclick="sortTable(0)">ID <i class="fas fa-sort"></i></th>
                            <th onclick="sortTable(1)">Product Name <i class="fas fa-sort"></i></th>
                            <th onclick="sortTable(2)">Price <i class="fas fa-sort"></i></th>
                            <th onclick="sortTable(3)">Quantity <i class="fas fa-sort"></i></th>
                            <th onclick="sortTable(4)">Total Value <i class="fas fa-sort"></i></th>
                            <th onclick="sortTable(5)">Added Date <i class="fas fa-sort"></i></th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($row = mysqli_fetch_assoc($products_result)): 
                            $quantity_class = '';
                            if($row['quantity'] < 50) $quantity_class = 'critical';
                            elseif($row['quantity'] < 200) $quantity_class = 'low';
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
                                <td><?php echo date('M d, Y', strtotime($row['created_at'])); ?></td>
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

                <!-- Pagination -->
                <div class="pagination">
                    <a href="#" class="page-link active">1</a>
                    <a href="#" class="page-link">2</a>
                    <a href="#" class="page-link">3</a>
                    <a href="#" class="page-link">4</a>
                    <a href="#" class="page-link">5</a>
                </div>
            <?php else: ?>
                <div style="padding: 60px; text-align: center; color: var(--apple-gray);">
                    <i class="fas fa-inbox" style="font-size: 48px; margin-bottom: 20px; opacity: 0.3;"></i>
                    <h3>No products found</h3>
                    <p>Add some products to get started!</p>
                    <a href="add.php" class="add-btn" style="margin-top: 20px; display: inline-flex;">
                        <i class="fas fa-plus"></i>
                        Add Your First Product
                    </a>
                </div>
            <?php endif; ?>
        </div>

        <!-- Footer -->
        <div class="footer">
            <p>© 2024 Apple Inventory Pro | Professional Inventory Management System</p>
            <p>Total Products: <?php echo mysqli_num_rows($products_result); ?> | Last Updated: <?php echo date('M d, Y H:i:s'); ?></p>
        </div>
    </div>

    <script>
        // Search functionality
        document.getElementById('searchInput').addEventListener('keyup', function() {
            const searchTerm = this.value.toLowerCase();
            const rows = document.querySelectorAll('#productsTable tbody tr');
            
            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(searchTerm) ? '' : 'none';
            });
        });

        // Table sorting
        let sortDirection = true;
        
        function sortTable(columnIndex) {
            const table = document.getElementById('productsTable');
            const tbody = table.querySelector('tbody');
            const rows = Array.from(tbody.querySelectorAll('tr'));
            
            rows.sort((a, b) => {
                let aValue = a.cells[columnIndex].textContent;
                let bValue = b.cells[columnIndex].textContent;
                
                // Remove currency symbols and commas for numeric sorting
                if (columnIndex === 2 || columnIndex === 4) {
                    aValue = parseFloat(aValue.replace(/[^0-9.-]+/g, '')) || 0;
                    bValue = parseFloat(bValue.replace(/[^0-9.-]+/g, '')) || 0;
                } else if (columnIndex === 3) {
                    aValue = parseFloat(aValue.replace(/[^0-9.-]+/g, '')) || 0;
                    bValue = parseFloat(bValue.replace(/[^0-9.-]+/g, '')) || 0;
                } else if (columnIndex === 0) {
                    aValue = parseInt(aValue.replace('#', '')) || 0;
                    bValue = parseInt(bValue.replace('#', '')) || 0;
                }
                
                if (sortDirection) {
                    return aValue > bValue ? 1 : -1;
                } else {
                    return aValue < bValue ? 1 : -1;
                }
            });
            
            // Clear table
            while (tbody.firstChild) {
                tbody.removeChild(tbody.firstChild);
            }
            
            // Append sorted rows
            rows.forEach(row => tbody.appendChild(row));
            
            // Update sort direction
            sortDirection = !sortDirection;
            
            // Update sort icons
            const headers = table.querySelectorAll('th');
            headers.forEach((header, index) => {
                header.querySelector('i').className = 'fas fa-sort';
                if (index === columnIndex) {
                    header.querySelector('i').className = sortDirection ? 'fas fa-sort-up' : 'fas fa-sort-down';
                }
            });
        }

        // Export table data
        function exportTable() {
            const table = document.getElementById('productsTable');
            let csv = [];
            const rows = table.querySelectorAll('tr');
            
            for (let i = 0; i < rows.length; i++) {
                const row = [], cols = rows[i].querySelectorAll('td, th');
                
                for (let j = 0; j < cols.length - 1; j++) { // Skip actions column
                    row.push(cols[j].innerText);
                }
                
                csv.push(row.join(','));
            }
            
            // Download CSV file
            const csvContent = "data:text/csv;charset=utf-8," + csv.join('\n');
            const encodedUri = encodeURI(csvContent);
            const link = document.createElement("a");
            link.setAttribute("href", encodedUri);
            link.setAttribute("download", "apple_inventory_<?php echo date('Y-m-d'); ?>.csv");
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        }

        // Add hover effects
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
    </script>
</body>
</html>