<?php
session_start();
require_once 'includes/config.php';

// Get category filter
$category_id = isset($_GET['category']) ? (int)$_GET['category'] : null;
$search = isset($_GET['search']) ? trim($_GET['search']) : null;

// Build query
$sql = "SELECT p.*, c.name as category_name 
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.id";

$params = [];

if ($category_id) {
    $sql .= " WHERE p.category_id = ?";
    $params[] = $category_id;
} elseif ($search) {
    $sql .= " WHERE p.name LIKE ? OR p.description LIKE ?";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$sql .= " ORDER BY p.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

// Get categories for sidebar
$categories = $pdo->query("SELECT * FROM categories")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shop - FashionHub</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f5f5;
            color: #333;
        }
        
        /* Navigation Bar */
        .navbar {
            background: #2c3e50;
            color: white;
            padding: 1rem 0;
            position: sticky;
            top: 0;
            z-index: 1000;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }
        .nav-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .nav-brand a {
            font-size: 1.5rem;
            font-weight: bold;
            color: white;
            text-decoration: none;
        }
        .nav-menu {
            display: flex;
            gap: 1.5rem;
            align-items: center;
        }
        .nav-menu a {
            color: white;
            text-decoration: none;
            padding: 8px 12px;
            border-radius: 5px;
            transition: all 0.3s;
        }
        .nav-menu a:hover {
            background: #34495e;
        }
        .admin-link {
            background: #e74c3c;
        }
        .admin-link:hover {
            background: #c0392b;
        }
        .menu-toggle {
            display: none;
            cursor: pointer;
            font-size: 1.5rem;
        }
        
        /* Shop Layout */
        .shop-layout {
            display: grid;
            grid-template-columns: 250px 1fr;
            gap: 30px;
            margin: 40px 0;
        }
        .sidebar {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .sidebar h3 {
            margin-bottom: 15px;
            color: #2c3e50;
        }
        .category-list {
            list-style: none;
        }
        .category-list li {
            margin-bottom: 10px;
        }
        .category-list a {
            color: #333;
            text-decoration: none;
            display: block;
            padding: 8px;
            border-radius: 5px;
            transition: background 0.3s;
        }
        .category-list a:hover {
            background: #f0f0f0;
        }
        
        /* Products Grid */
        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 30px;
        }
        .product-card {
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            transition: transform 0.3s;
        }
        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
        }
        .product-image {
            height: 250px;
            overflow: hidden;
            background: #f0f0f0;
        }
        .product-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .product-info {
            padding: 20px;
        }
        .product-info h3 {
            font-size: 1.1rem;
            margin-bottom: 10px;
        }
        .price {
            font-size: 1.3rem;
            color: #e74c3c;
            font-weight: bold;
            margin: 10px 0;
        }
        .stock {
            color: #7f8c8d;
            font-size: 0.9rem;
            margin-bottom: 15px;
        }
        .btn {
            display: inline-block;
            padding: 8px 16px;
            background: #3498db;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            font-size: 0.9rem;
            transition: background 0.3s;
        }
        .btn:hover {
            background: #2980b9;
        }
        
        /* Shop Header */
        .shop-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin: 30px 0 20px;
        }
        .shop-header h1 {
            font-size: 2rem;
            color: #2c3e50;
        }
        .search-form {
            display: flex;
            gap: 10px;
        }
        .search-form input {
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 1rem;
            width: 250px;
        }
        .search-form button {
            padding: 10px 20px;
            background: #3498db;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }
        
        /* Footer */
        footer {
            background: #2c3e50;
            color: white;
            padding: 40px 0 20px;
            margin-top: 60px;
        }
        .footer-content {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 30px;
            margin-bottom: 30px;
        }
        .footer-section h3 {
            margin-bottom: 15px;
        }
        .footer-section a {
            display: block;
            color: #ecf0f1;
            text-decoration: none;
            margin-bottom: 8px;
        }
        .footer-bottom {
            text-align: center;
            padding-top: 20px;
            border-top: 1px solid #34495e;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .nav-menu {
                display: none;
                flex-direction: column;
                width: 100%;
                position: absolute;
                top: 60px;
                left: 0;
                background: #2c3e50;
                padding: 20px;
            }
            .nav-menu.active {
                display: flex;
            }
            .menu-toggle {
                display: block;
            }
            .shop-layout {
                grid-template-columns: 1fr;
            }
            .shop-header {
                flex-direction: column;
                gap: 15px;
            }
            .search-form input {
                width: 100%;
            }
            .products-grid {
                grid-template-columns: 1fr;
            }
        }
        
        .no-products {
            text-align: center;
            padding: 50px;
            background: white;
            border-radius: 10px;
        }
    </style>
</head>
<body>
    <!-- Navigation Bar -->
    <nav class="navbar">
        <div class="container nav-container">
            <div class="nav-brand">
                <a href="index.php">👔👕👗 FashionHub</a>
            </div>
            <div class="nav-menu" id="navMenu">
                <a href="index.php">Home</a>
                <a href="shop.php">Shop</a>
                <?php if(isset($_SESSION['user_id'])): ?>
                    <a href="cart.php"><i class="fas fa-shopping-cart"></i> Cart</a>
                    <a href="orders.php">My Orders</a>
                    <a href="profile.php">Profile</a>
                    <?php if(isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                        <a href="controlpanel/dashboard.php" class="admin-link">Admin Panel</a>
                    <?php endif; ?>
                    <a href="logout.php">Logout (<?php echo htmlspecialchars($_SESSION['user_name']); ?>)</a>
                <?php else: ?>
                    <a href="login.php">Login</a>
                    <a href="register.php">Register</a>
                <?php endif; ?>
            </div>
            <div class="menu-toggle" onclick="toggleMenu()">
                <i class="fas fa-bars"></i>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="container">
        <div class="shop-header">
            <h1>Our Collection</h1>
            <form method="GET" class="search-form" onsubmit="return validateSearch(this)">
                <input type="text" name="search" placeholder="Search products..." value="<?php echo htmlspecialchars($search ?? ''); ?>">
                <button type="submit"><i class="fas fa-search"></i> Search</button>
            </form>
        </div>
        
        <div class="shop-layout">
            <!-- Sidebar with categories -->
            <aside class="sidebar">
                <h3>Categories</h3>
                <ul class="category-list">
                    <li><a href="shop.php">All Products</a></li>
                    <?php foreach($categories as $category): ?>
                    <li>
                        <a href="shop.php?category=<?php echo $category['id']; ?>">
                            <?php echo htmlspecialchars($category['name']); ?>
                        </a>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </aside>
            
            <!-- Products Grid -->
            <main class="shop-content">
                <div class="products-grid">
                    <?php if(count($products) > 0): ?>
                        <?php foreach($products as $product): ?>
                        <div class="product-card">
                            <div class="product-image">
                                <img src="<?php echo $product['image'] ?: 'uploads/products/placeholder.jpg'; ?>" 
                                     alt="<?php echo htmlspecialchars($product['name']); ?>">
                            </div>
                            <div class="product-info">
    <h3><?php echo htmlspecialchars($product['name']); ?></h3>
    <p class="price">$<?php echo number_format($product['price'], 2); ?></p>
    <p class="stock">Stock: <?php echo $product['stock']; ?> units</p>
    <div style="display: flex; gap: 10px; margin-top: 10px;">
        <a href="product-details.php?id=<?php echo $product['id']; ?>" class="btn">View Details</a>
        <?php if(isset($_SESSION['user_id'])): ?>
            <a href="add-to-cart.php?id=<?php echo $product['id']; ?>" class="btn" style="background: #27ae60;">Add to Cart</a>
        <?php else: ?>
            <a href="login.php" class="btn" style="background: #27ae60;">Login to Buy</a>
        <?php endif; ?>
    </div>
</div>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="no-products">
                            <p>No products found.</p>
                            <?php if(isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                                <a href="admin/add-product.php" class="btn">Add Your First Product</a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </main>
        </div>
    </div>

    <!-- Footer -->
    <footer>
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h3>About FashionHub</h3>
                    <p>Your one-stop destination for trendy and quality fashion.</p>
                </div>
                <div class="footer-section">
                    <h3>Quick Links</h3>
                    <a href="index.php">Home</a>
                    <a href="shop.php">Shop</a>
                   
                </div>
                <div class="footer-section">
                    <h3>Contact Info</h3>
                    <p><i class="fas fa-envelope"></i> info@fashionhub.com</p>
                    <p><i class="fas fa-phone"></i> +263 78 014 5787</p>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; 2026 FashionHub. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <script>
        // Mobile menu toggle
        function toggleMenu() {
            const menu = document.getElementById('navMenu');
            menu.classList.toggle('active');
        }
        
        // Search validation
        function validateSearch(form) {
            const searchInput = form.querySelector('input[name="search"]');
            if (searchInput && searchInput.value.trim() === '') {
                alert('Please enter a search keyword');
                searchInput.focus();
                return false;
            }
            return true;
        }
    </script>
</body>
</html>