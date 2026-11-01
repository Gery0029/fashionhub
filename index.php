<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

// Get featured products
$featured_products = getAllProducts(6);

// Get categories
$stmt = $pdo->query("SELECT * FROM categories");
$categories = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo SITE_NAME; ?> - Premium Clothing Store</title>
    <link rel="stylesheet" href="css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar">
        <div class="container">
            <div class="nav-brand">
                <a href="index.php">👔👕👗 <?php echo SITE_NAME; ?></a>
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

    <!-- Hero Section -->
    <section class="hero">
        <div class="container">
            <div class="hero-content">
                <h1>Welcome to <?php echo SITE_NAME; ?></h1>
                <p>Discover the latest trends in fashion. Quality clothing at affordable prices.</p>
                <a href="shop.php" class="btn btn-primary">Shop Now</a>
            </div>
            <style>
                .hero {
    background:  #1a2a6c;  /* Change this to your desired color */
    color: white;
    padding: 80px 0;
    text-align: center;
}
         
            </style>
        </div>
    </section>

    <!-- Categories Section -->
    <section class="categories">
        <div class="container">
            <h2 class="section-title">Shop by Category</h2>
            <div class="categories-grid">
                <?php if($categories && count($categories) > 0): ?>
                    <?php foreach($categories as $category): ?>
                    <a href="shop.php?category=<?php echo $category['id']; ?>" class="category-card">
                        <div class="category-icon">
                            <i class="fas fa-tshirt"></i>
                        </div>
                        <h3><?php echo htmlspecialchars($category['name']); ?></h3>
                        <p><?php echo htmlspecialchars($category['description']); ?></p>
                    </a>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p>No categories found. Please add categories to database.</p>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Featured Products -->
    <section class="featured-products">
        <div class="container">
            <h2 class="section-title">Featured Products</h2>
            <div class="products-grid">
                <?php if($featured_products && count($featured_products) > 0): ?>
                    <?php foreach($featured_products as $product): ?>
                    <div class="product-card">
                        <div class="product-image">
                            <img src="<?php echo $product['image'] ?: 'uploads/products/placeholder.jpg'; ?>" 
                                 alt="<?php echo htmlspecialchars($product['name']); ?>">
                            <?php if($product['featured']): ?>
                                <span class="badge">Featured</span>
                            <?php endif; ?>
                        </div>
                        <div class="product-info">
                            <h3><?php echo htmlspecialchars($product['name']); ?></h3>
                            <p class="category"><?php echo htmlspecialchars($product['category_name']); ?></p>
                            <p class="price">$<?php echo number_format($product['price'], 2); ?></p>
                            <div class="product-actions">
                                <a href="product-details.php?id=<?php echo $product['id']; ?>" class="btn btn-small">View Details</a>
                                <?php if(isset($_SESSION['user_id'])): ?>
                                    <a href="add-to-cart.php?id=<?php echo $product['id']; ?>" class="btn btn-small btn-cart">Add to Cart</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p>No products found. Please add products to database.</p>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <footer>
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h3>About Us</h3>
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
                    <p><i class="fas fa-phone"></i> +263 78 9571230</p>
                
            </div>
            <div class="footer-bottom">
                <p>&copy; 2026 <?php echo SITE_NAME; ?>. All rights reserved Gery♠︎.</p>
            </div>
        </div>
    </footer>

    <script src="js/script.js"></script>
</body>
</html>