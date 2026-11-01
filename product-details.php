<?php
require_once 'includes/config.php';

// Get product ID from URL
$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Get product details
$stmt = $pdo->prepare("SELECT p.*, c.name as category_name 
                       FROM products p 
                       LEFT JOIN categories c ON p.category_id = c.id 
                       WHERE p.id = ?");
$stmt->execute([$product_id]);
$product = $stmt->fetch();

// If product not found, redirect to shop
if (!$product) {
    header('Location: shop.php');
    exit();
}

// Get product reviews
$stmt = $pdo->prepare("SELECT r.*, u.name as user_name 
                       FROM reviews r 
                       JOIN users u ON r.user_id = u.id 
                       WHERE r.product_id = ? 
                       ORDER BY r.created_at DESC");
$stmt->execute([$product_id]);
$reviews = $stmt->fetchAll();

// Get average rating
$stmt = $pdo->prepare("SELECT AVG(rating) as avg_rating, COUNT(*) as total 
                       FROM reviews 
                       WHERE product_id = ?");
$stmt->execute([$product_id]);
$rating_data = $stmt->fetch();
$avg_rating = round($rating_data['avg_rating'] ?? 0, 1);
$total_reviews = $rating_data['total'] ?? 0;

// Handle review submission
$review_message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    if (!isset($_SESSION['user_id'])) {
        $review_message = '<div class="alert-error">Please login to leave a review.</div>';
    } else {
        $rating = (int)$_POST['rating'];
        $comment = trim($_POST['comment']);
        
        if ($rating < 1 || $rating > 5) {
            $review_message = '<div class="alert-error">Please select a rating.</div>';
        } elseif (empty($comment)) {
            $review_message = '<div class="alert-error">Please enter your review comment.</div>';
        } else {
            $stmt = $pdo->prepare("INSERT INTO reviews (user_id, product_id, rating, comment) VALUES (?, ?, ?, ?)");
            if ($stmt->execute([$_SESSION['user_id'], $product_id, $rating, $comment])) {
                $review_message = '<div class="alert-success">Review submitted successfully!</div>';
                // Refresh page to show new review
                header("Refresh:0");
            } else {
                $review_message = '<div class="alert-error">Failed to submit review.</div>';
            }
        }
    }
}

// Get related products (same category)
$stmt = $pdo->prepare("SELECT * FROM products WHERE category_id = ? AND id != ? LIMIT 4");
$stmt->execute([$product['category_id'], $product_id]);
$related_products = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($product['name']); ?> - FashionHub</title>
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
        
        /* Product Detail */
        .product-detail {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 40px;
            background: white;
            border-radius: 10px;
            padding: 30px;
            margin: 40px 0;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .product-image img {
            width: 100%;
            border-radius: 10px;
        }
        .product-info h1 {
            font-size: 2rem;
            margin-bottom: 10px;
            color: #2c3e50;
        }
        .category {
            color: #7f8c8d;
            margin-bottom: 15px;
        }
        .price {
            font-size: 2rem;
            color: #e74c3c;
            font-weight: bold;
            margin: 20px 0;
        }
        .description {
            color: #555;
            line-height: 1.6;
            margin: 20px 0;
        }
        .stock {
            padding: 10px;
            border-radius: 5px;
            margin: 15px 0;
        }
        .in-stock {
            background: #d4edda;
            color: #155724;
        }
        .out-of-stock {
            background: #f8d7da;
            color: #721c24;
        }
        .quantity-selector {
            display: flex;
            align-items: center;
            gap: 15px;
            margin: 20px 0;
        }
        .quantity-selector input {
            width: 80px;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            text-align: center;
        }
        .btn {
            padding: 12px 30px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 1rem;
            text-decoration: none;
            display: inline-block;
        }
        .btn-primary {
            background: #3498db;
            color: white;
        }
        .btn-cart {
            background: #27ae60;
            color: white;
        }
        .btn-wishlist {
            background: #e74c3c;
            color: white;
        }
        
        /* Ratings */
        .ratings {
            margin: 20px 0;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 5px;
        }
        .stars {
            color: #f39c12;
            font-size: 1.2rem;
        }
        
        /* Reviews Section */
        .reviews-section {
            background: white;
            border-radius: 10px;
            padding: 30px;
            margin: 40px 0;
        }
        .review-card {
            border-bottom: 1px solid #eee;
            padding: 15px 0;
        }
        .review-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
        }
        .review-form {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin-top: 20px;
        }
        .review-form select, .review-form textarea {
            width: 100%;
            padding: 10px;
            margin: 10px 0;
            border: 1px solid #ddd;
            border-radius: 5px;
        }
        
        /* Related Products */
        .related-products {
            margin: 40px 0;
        }
        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 30px;
            margin-top: 20px;
        }
        .product-card {
            background: white;
            border-radius: 10px;
            overflow: hidden;
            padding: 15px;
            text-align: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .product-card img {
            width: 100%;
            height: 200px;
            object-fit: cover;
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
            .product-detail {
                grid-template-columns: 1fr;
            }
            .products-grid {
                grid-template-columns: 1fr;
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
     /* Mobile Button Spacing Fix */
@media (max-width: 768px) {
    .product-actions {
        display: flex;
        flex-direction: column;
        gap: 20px;  /* This adds space between buttons */
        margin-top: 20px;
    }
    
    .btn-cart, .btn-wishlist {
        width: 100%;
        padding: 15px;
        text-align: center;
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
                <?php if(isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                    <a href="controlpanel/dashboard.php" class="admin-link">Admin Panel</a>
                <?php endif; ?>
                <?php if(isset($_SESSION['user_id'])): ?>
                    <a href="logout.php">Logout (<?php echo htmlspecialchars($_SESSION['user_name']); ?>)</a>
                <?php else: ?>
                    <a href="login.php">Login</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <div class="container">
        <!-- Product Detail -->
        <div class="product-detail">
            <div class="product-image">
                <img src="<?php echo $product['image'] ?: 'uploads/products/placeholder.jpg'; ?>" 
                     alt="<?php echo htmlspecialchars($product['name']); ?>">
            </div>
            <div class="product-info">
                <h1><?php echo htmlspecialchars($product['name']); ?></h1>
                <p class="category">
                    <i class="fas fa-tag"></i> <?php echo htmlspecialchars($product['category_name'] ?? 'Uncategorized'); ?>
                </p>
                
                <div class="ratings">
                    <span class="stars">
                        <?php 
                        $full_stars = floor($avg_rating);
                        $half_star = ($avg_rating - $full_stars) >= 0.5;
                        for($i = 1; $i <= 5; $i++):
                            if($i <= $full_stars):
                                echo '<i class="fas fa-star"></i>';
                            elseif($half_star && $i == $full_stars + 1):
                                echo '<i class="fas fa-star-half-alt"></i>';
                            else:
                                echo '<i class="far fa-star"></i>';
                            endif;
                        endfor;
                        ?>
                    </span>
                    <span> (<?php echo $total_reviews; ?> reviews)</span>
                </div>
                
                <p class="price">$<?php echo number_format($product['price'], 2); ?></p>
                
                <div class="stock <?php echo $product['stock'] > 0 ? 'in-stock' : 'out-of-stock'; ?>">
                    <i class="fas fa-box"></i> 
                    <?php if($product['stock'] > 0): ?>
                        In Stock - <?php echo $product['stock']; ?> units available
                    <?php else: ?>
                        Out of Stock
                    <?php endif; ?>
                </div>
                
                <p class="description"><?php echo nl2br(htmlspecialchars($product['description'])); ?></p>
                
                <?php if($product['size']): ?>
                    <p><strong>Size:</strong> <?php echo htmlspecialchars($product['size']); ?></p>
                <?php endif; ?>
                
                <?php if($product['color']): ?>
                    <p><strong>Color:</strong> <?php echo htmlspecialchars($product['color']); ?></p>
                <?php endif; ?>
                
                <?php if($product['stock'] > 0): ?>
                    <?php if(isset($_SESSION['user_id'])): ?>
                        <form method="POST" action="add-to-cart.php" style="margin-top: 20px;">
                            <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                            <div class="quantity-selector">
                                <label>Quantity:</label>
                                <input type="number" name="quantity" value="1" min="1" max="<?php echo $product['stock']; ?>">
                            </div>
                            <button type="submit" class="btn btn-cart">🛒 Add to Cart</button>
                            <a href="add-to-wishlist.php?id=<?php echo $product['id']; ?>" class="btn btn-wishlist">❤️ Add to Wishlist</a>
                        </form>
                    <?php else: ?>
                        <a href="login.php" class="btn btn-cart">Login to Purchase</a>
                    <?php endif; ?>
                <?php else: ?>
                    <p style="color: red; margin-top: 20px;">This product is currently out of stock.</p>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Reviews Section -->
        <div class="reviews-section">
            <h2><i class="fas fa-comments"></i> Customer Reviews</h2>
            
            <?php echo $review_message; ?>
            
            <?php if(count($reviews) > 0): ?>
                <?php foreach($reviews as $review): ?>
                <div class="review-card">
                    <div class="review-header">
                        <strong><?php echo htmlspecialchars($review['user_name']); ?></strong>
                        <span>
                            <?php for($i = 1; $i <= 5; $i++): ?>
                                <?php echo $i <= $review['rating'] ? '⭐' : '☆'; ?>
                            <?php endfor; ?>
                        </span>
                    </div>
                    <p><?php echo htmlspecialchars($review['comment']); ?></p>
                    <small><?php echo date('F j, Y', strtotime($review['created_at'])); ?></small>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p>No reviews yet. Be the first to review this product!</p>
            <?php endif; ?>
            
            <!-- Write Review Form -->
            <?php if(isset($_SESSION['user_id'])): ?>
            <div class="review-form">
                <h3>Write a Review</h3>
                <form method="POST">
                    <label>Rating:</label>
                    <select name="rating" required>
                        <option value="">Select Rating</option>
                        <option value="5">★★★★★ (5/5) - Excellent</option>
                        <option value="4">★★★★☆ (4/5) - Very Good</option>
                        <option value="3">★★★☆☆ (3/5) - Good</option>
                        <option value="2">★★☆☆☆ (2/5) - Fair</option>
                        <option value="1">★☆☆☆☆ (1/5) - Poor</option>
                    </select>
                    
                    <label>Your Review:</label>
                    <textarea name="comment" rows="4" required placeholder="Share your experience with this product..."></textarea>
                    
                    <button type="submit" name="submit_review" class="btn btn-primary">Submit Review</button>
                </form>
            </div>
            <?php else: ?>
            <div class="review-form">
                <p><a href="login.php">Login</a> to write a review.</p>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Related Products -->
        <?php if(count($related_products) > 0): ?>
        <div class="related-products">
            <h2><i class="fas fa-link"></i> You May Also Like</h2>
            <div class="products-grid">
                <?php foreach($related_products as $related): ?>
                <div class="product-card">
                    <img src="<?php echo $related['image'] ?: 'uploads/products/placeholder.jpg'; ?>" 
                         alt="<?php echo htmlspecialchars($related['name']); ?>">
                    <h3><?php echo htmlspecialchars($related['name']); ?></h3>
                    <p class="price">$<?php echo number_format($related['price'], 2); ?></p>
                    <a href="product-details.php?id=<?php echo $related['id']; ?>" class="btn btn-primary">View Details</a>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</body>
</html>