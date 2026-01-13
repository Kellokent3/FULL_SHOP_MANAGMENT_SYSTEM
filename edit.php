<?php
include 'config.php';

// Check if user is logged in
if (!isset($_SESSION['loggedin'])) {
    header("location: login.php");
    exit();
}

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Fetch product data
$product = null;
if ($id > 0) {
    $result = mysqli_query($con, "SELECT * FROM product WHERE product_id = $id");
    $product = mysqli_fetch_assoc($result);
}

if (!$product) {
    header("location: index.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $product_name = mysqli_real_escape_string($con, $_POST['product_name']);
    $price = mysqli_real_escape_string($con, $_POST['price']);
    $quantity = mysqli_real_escape_string($con, $_POST['quantity']);
    
    $sql = "UPDATE product SET product_name = '$product_name', price = '$price', quantity = '$quantity' WHERE product_id = $id";
    
    if (mysqli_query($con, $sql)) {
        $success = "Product updated successfully!";
        // Refresh product data
        $result = mysqli_query($con, "SELECT * FROM product WHERE product_id = $id");
        $product = mysqli_fetch_assoc($result);
    } else {
        $error = "Error updating product: " . mysqli_error($con);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Product - Apple Inventory Pro</title>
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
            min-height: 100vh;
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

        /* Form Container */
        .form-container {
            max-width: 600px;
            margin: 40px auto;
            padding: 0 20px;
            animation: fadeIn 0.8s ease-out;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .form-card {
            background: white;
            border-radius: 18px;
            padding: 40px;
            box-shadow: 0 4px 30px rgba(0, 0, 0, 0.05);
            border: 1px solid #e5e5e7;
        }

        .form-header {
            text-align: center;
            margin-bottom: 40px;
        }

        .form-icon {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, var(--apple-orange) 0%, #FF6B00 100%);
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            font-size: 32px;
            color: white;
        }

        .form-title {
            font-size: 32px;
            font-weight: 700;
            margin-bottom: 10px;
            background: linear-gradient(135deg, var(--apple-black) 0%, var(--apple-gray) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .form-subtitle {
            color: var(--apple-gray);
            font-size: 16px;
        }

        /* Form Styles */
        .form-group {
            margin-bottom: 25px;
        }

        .form-label {
            display: block;
            color: var(--apple-black);
            font-size: 15px;
            font-weight: 500;
            margin-bottom: 8px;
        }

        .form-label span {
            color: var(--apple-red);
        }

        .form-input {
            width: 100%;
            padding: 15px 20px;
            border: 1px solid #e5e5e7;
            border-radius: 12px;
            font-size: 16px;
            color: var(--apple-black);
            background: white;
            transition: all 0.3s ease;
            outline: none;
        }

        .form-input:focus {
            border-color: var(--apple-blue);
            box-shadow: 0 0 0 3px rgba(0, 122, 255, 0.1);
        }

        /* Messages */
        .alert {
            padding: 15px 20px;
            border-radius: 12px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 12px;
            animation: slideDown 0.5s ease-out;
        }

        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .alert-success {
            background: rgba(52, 199, 89, 0.1);
            border: 1px solid rgba(52, 199, 89, 0.2);
            color: var(--apple-green);
        }

        .alert-error {
            background: rgba(255, 59, 48, 0.1);
            border: 1px solid rgba(255, 59, 48, 0.2);
            color: var(--apple-red);
        }

        /* Product Info */
        .product-info {
            background: #f8f8f8;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 30px;
            border: 1px solid #e5e5e7;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
        }

        .info-item {
            background: white;
            padding: 15px;
            border-radius: 8px;
            border: 1px solid #e5e5e7;
        }

        .info-label {
            font-size: 12px;
            color: var(--apple-gray);
            margin-bottom: 5px;
        }

        .info-value {
            font-size: 16px;
            font-weight: 500;
        }

        .info-value.total-value {
            color: var(--apple-green);
        }

        /* Form Actions */
        .form-actions {
            display: flex;
            gap: 15px;
            margin-top: 40px;
        }

        .btn-update, .btn-cancel, .btn-delete {
            flex: 1;
            padding: 16px;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            border: none;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            text-decoration: none;
        }

        .btn-update {
            background: var(--apple-blue);
            color: white;
        }

        .btn-update:hover {
            background: #0066CC;
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(0, 122, 255, 0.3);
        }

        .btn-cancel {
            background: rgba(0, 0, 0, 0.05);
            color: var(--apple-black);
        }

        .btn-cancel:hover {
            background: rgba(0, 0, 0, 0.1);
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
            
            .form-container {
                padding: 15px;
            }
            
            .form-card {
                padding: 25px;
            }
            
            .info-grid {
                grid-template-columns: 1fr;
            }
            
            .form-actions {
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

    <!-- Form Container -->
    <div class="form-container">
        <div class="form-card">
            <div class="form-header">
                <div class="form-icon">
                    <i class="fas fa-edit"></i>
                </div>
                <h1 class="form-title">Edit Product</h1>
                <p class="form-subtitle">Update product information</p>
            </div>

            <?php if(isset($success)): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo $success; ?>
                </div>
            <?php endif; ?>

            <?php if(isset($error)): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <!-- Product Info -->
            <div class="product-info">
                <div class="info-grid">
                    <div class="info-item">
                        <div class="info-label">Product ID</div>
                        <div class="info-value">#<?php echo $product['product_id']; ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Current Total Value</div>
                        <div class="info-value total-value">$<?php echo number_format($product['price'] * $product['quantity'], 2); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Added Date</div>
                        <div class="info-value"><?php echo date('M d, Y', strtotime($product['created_at'])); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Last Updated</div>
                        <div class="info-value"><?php echo date('M d, Y H:i:s'); ?></div>
                    </div>
                </div>
            </div>

            <form method="POST" action="">
                <div class="form-group">
                    <label class="form-label">Product Name <span>*</span></label>
                    <input type="text" name="product_name" class="form-input" 
                           value="<?php echo htmlspecialchars($product['product_name']); ?>" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Price ($) <span>*</span></label>
                    <input type="number" name="price" class="form-input" 
                           value="<?php echo $product['price']; ?>" step="0.01" min="0" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Quantity <span>*</span></label>
                    <input type="number" name="quantity" class="form-input" 
                           value="<?php echo $product['quantity']; ?>" min="0" required>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn-update">
                        <i class="fas fa-save"></i>
                        Update Product
                    </button>
                    <a href="table.php" class="btn-cancel">
                        <i class="fas fa-times"></i>
                        Cancel
                    </a>
                    <a href="delete.php?id=<?php echo $product['product_id']; ?>" 
                       class="btn-delete" 
                       onclick="return confirm('Are you sure you want to delete this product?');">
                        <i class="fas fa-trash"></i>
                        Delete
                    </a>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Update total value in real-time
        const priceInput = document.querySelector('input[name="price"]');
        const quantityInput = document.querySelector('input[name="quantity"]');
        const totalValueElement = document.querySelector('.total-value');
        
        function updateTotalValue() {
            const price = parseFloat(priceInput.value) || 0;
            const quantity = parseInt(quantityInput.value) || 0;
            const total = price * quantity;
            
            totalValueElement.textContent = '$' + total.toLocaleString('en-US', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
        }
        
        priceInput.addEventListener('input', updateTotalValue);
        quantityInput.addEventListener('input', updateTotalValue);
        
        // Initial calculation
        updateTotalValue();
        
        // Form validation
        document.querySelector('form').addEventListener('submit', function(e) {
            const price = parseFloat(priceInput.value);
            const quantity = parseInt(quantityInput.value);
            
            if (price < 0) {
                alert('Price cannot be negative');
                e.preventDefault();
                return;
            }
            
            if (quantity < 0) {
                alert('Quantity cannot be negative');
                e.preventDefault();
                return;
            }
        });
    </script>
</body>
</html>