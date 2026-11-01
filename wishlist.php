<?php
require_once 'includes/config.php';

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$message = '';
$error = '';

// Handle remove from wishlist
if (isset($_GET['remove'])) {
    $product_id = (int)$_GET['remove'];
    $stmt = $pdo->prepare("DELETE FROM wishlist WHERE user_id = ? AND product_id = ?");
    if ($stmt->execute([$user_id, $product_id])) {
        $message = 'Product removed from wishlist!';
    } else {
        $error = 'Failed to remove product';
    }
}

// Handle clear wishlist
if (isset($_GET['clear'])) {
    $stmt = $pdo->prepare("DELETE FROM wishlist WHERE user_id = ?");
    if ($stmt->execute([$user_id])) {
        $message = 'Wishlist cleared successfully!';
    }
}

// Get wishlist items with product details
$stmt = $pdo->prepare("SELECT w.*, p.name, p.price, p.image, p.stock, p.description 
                       FROM wishlist w 
                       JOIN products p ON w.product_id = p.id 
                       WHERE w.user_id = ? 
                       ORDER BY w.created_at DESC");
$stmt->execute([$user_id]);
$wishlist_items = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Wishlist - FashionHub</title>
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
        }
        .navbar {
            background: #2c3e50;
            color: white;
            padding: 1rem 0;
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
        }
        .nav-menu a:hover {
            background: #34495e;
        }
        .admin-link {
            background: #e74c3c;
        }
        .wishlist-container {
            background: white;
            border-radius: 10px;
            padding: 30px;
            margin: 40px 0;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .wishlist-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            flex-wrap: wrap;
            gap: 15px;
        }
        h1 {
            color: #2c3e50;
        }
        h1 i {
            color: #e74c3c;
        }
        .clear-btn {
            padding: 10px 20px;
            background: #e74c3c;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }
        .clear-btn:hover {
            background: #c0392b;
        }
        .wishlist-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 30px;
        }
        .wishlist-card {
            border: 1px solid #eee;
            border-radius: 10px;
            overflow: hidden;
            transition: transform 0.3s, box-shadow 0.3s;
            background: white;
        }
        .wishlist-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
        }
        .product-image {
            height: 250px;
            overflow: hidden;
            background: #f8f9fa;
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
            color: #2c3e50;
        }
        .price {
            font-size: 1.3rem;
            color: #e74c3c;
            font-weight: bold;
            margin: 10px 0;
        }
        .stock {
            font-size: 0.85rem;
            margin: 5px 0;
        }
        .in-stock {
            color: #27ae60;
        }
        .out-of-stock {
            color: #e74c3c;
        }
        .product-actions {
            display: flex;
            gap: 10px;
            margin-top: 15px;
            flex-wrap: wrap;
        }
        .btn {
            padding: 8px 16px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            font-size: 0.9rem;
            text-align: center;
            flex: 1;
        }
        .btn-view {
            background: #3498db;
            color: white;
        }
        .btn-cart {
            background: #27ae60;
            color: white;
        }
        .btn-remove {
            background: #e74c3c;
            color: white;
        }
        .btn-view:hover {
            background: #2980b9;
        }
        .btn-cart:hover {
            background: #219a52;
        }
        .btn-remove:hover {
            background: #c0392b;
        }
        .empty-wishlist {
            text-align: center;
            padding: 60px 20px;
        }
        .empty-wishlist i {
            font-size: 5rem;
            color: #ddd;
            margin-bottom: 20px;
        }
        .empty-wishlist h3 {
            margin-bottom: 10px;
            color: #2c3e50;
        }
        .empty-wishlist p {
            color: #7f8c8d;
            margin-bottom: 20px;
        }
        .shop-btn {
            display: inline-block;
            padding: 12px 30px;
            background: #3498db;
            color: white;
            text-decoration: none;
            border-radius: 5px;
        }
        .alert-success {
            background: #d4edda;
            color: #155724;
            padding: 12px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            padding: 12px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        @media (max-width: 768px) {
            .wishlist-header {
                flex-direction: column;
                text-align: center;
            }
            .wishlist-grid {
                grid-template-columns: 1fr;
            }
            .product-actions {
                flex-direction: column;
            }
        }
        /* Mobile Navigation Fix */
@media (max-width: 768px) {
    .nav-container {
        flex-direction: column;
        gap: 15px;
    }
    
    .nav-menu {
        display: flex;
        flex-wrap: wrap;
        justify-content: center;
        gap: 10px;
    }
    
    .nav-menu a {
        padding: 8px 12px;
        font-size: 14px;
        white-space: nowrap;
    }
    
    /* Make admin panel button more visible */
    .admin-link {
        background: #e74c3c;
    }
}
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="container nav-container">
            <div class="nav-brand">
                <a href="index.php">👔👕👗 FashionHub</a>
            </div>
            <div class="nav-menu">
                <a href="index.php">Home</a>
                <a href="shop.php">Shop</a>
                <a href="cart.php">Cart</a>
                <a href="orders.php">My Orders</a>
                <a href="profile.php">Profile</a>
                <a href="wishlist.php">Wishlist</a>
                <?php if(isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                    <a href="admin/dashboard.php" class="admin-link">Admin Panel</a>
                <?php endif; ?>
                <a href="logout.php">Logout (<?php echo htmlspecialchars($_SESSION['user_name']); ?>)</a>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="wishlist-container">
            <div class="wishlist-header">
                <h1><i class="fas fa-heart"></i> My Wishlist</h1>
                <?php if(count($wishlist_items) > 0): ?>
                    <a href="?clear=1" class="clear-btn" onclick="return confirm('Clear entire wishlist?')">
                        <i class="fas fa-trash"></i> Clear All
                    </a>
                <?php endif; ?>
            </div>
            
            <?php if($message): ?>
                <div class="alert-success"><?php echo $message; ?></div>
            <?php endif; ?>
            
            <?php if($error): ?>
                <div class="alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if(count($wishlist_items) > 0): ?>
                <div class="wishlist-grid">
                    <?php foreach($wishlist_items as $item): ?>
                    <div class="wishlist-card">
                        <div class="product-image">
                            <img src="<?php echo $item['image'] ?: 'uploads/products/placeholder.jpg'; ?>" 
                                 alt="<?php echo htmlspecialchars($item['name']); ?>">
                        </div>
                        <div class="product-info">
                            <h3><?php echo htmlspecialchars($item['name']); ?></h3>
                            <p class="price">$<?php echo number_format($item['price'], 2); ?></p>
                            <p class="stock <?php echo $item['stock'] > 0 ? 'in-stock' : 'out-of-stock'; ?>">
                                <i class="fas fa-box"></i> 
                                <?php echo $item['stock'] > 0 ? 'In Stock (' . $item['stock'] . ' units)' : 'Out of Stock'; ?>
                            </p>
                            <div class="product-actions">
                                <a href="product-details.php?id=<?php echo $item['product_id']; ?>" class="btn btn-view">
                                    <i class="fas fa-eye"></i> View Details
                                </a>
                                <?php if($item['stock'] > 0): ?>
                                    <a href="add-to-cart.php?id=<?php echo $item['product_id']; ?>" class="btn btn-cart">
                                        <i class="fas fa-shopping-cart"></i> Add to Cart
                                    </a>
                                <?php endif; ?>
                                <a href="?remove=<?php echo $item['product_id']; ?>" class="btn btn-remove" 
                                   onclick="return confirm('Remove this item from wishlist?')">
                                    <i class="fas fa-trash"></i> Remove
                                </a>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-wishlist">
                    <i class="fas fa-heart"></i>
                    <h3>Your wishlist is empty</h3>
                    <p>Save your favorite items here to buy them later!</p>
                    <a href="shop.php" class="shop-btn"><i class="fas fa-shopping-bag"></i> Start Shopping</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>