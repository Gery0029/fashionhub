<?php
// Make sure config is loaded
require_once __DIR__ . '/config.php';

// Get all products
function getAllProducts($limit = null) {
    global $pdo;
    $sql = "SELECT p.*, c.name as category_name 
            FROM products p 
            LEFT JOIN categories c ON p.category_id = c.id 
            ORDER BY p.created_at DESC";
    
    if ($limit) {
        $sql .= " LIMIT $limit";
    }
    
    $stmt = $pdo->query($sql);
    return $stmt->fetchAll();
}

// Get product by ID
function getProduct($id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT p.*, c.name as category_name 
                           FROM products p 
                           LEFT JOIN categories c ON p.category_id = c.id 
                           WHERE p.id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

// Get products by category
function getProductsByCategory($category_id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM products WHERE category_id = ? ORDER BY created_at DESC");
    $stmt->execute([$category_id]);
    return $stmt->fetchAll();
}

// Get cart items
function getCartItems($user_id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT c.*, p.name, p.price, p.image 
                           FROM cart c 
                           JOIN products p ON c.product_id = p.id 
                           WHERE c.user_id = ?");
    $stmt->execute([$user_id]);
    return $stmt->fetchAll();
}

// Get cart total
function getCartTotal($user_id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT SUM(c.quantity * p.price) as total 
                           FROM cart c 
                           JOIN products p ON c.product_id = p.id 
                           WHERE c.user_id = ?");
    $stmt->execute([$user_id]);
    $result = $stmt->fetch();
    return $result['total'] ?? 0;
}

// Add to cart
function addToCart($user_id, $product_id, $quantity = 1) {
    global $pdo;
    
    // Check if already in cart
    $stmt = $pdo->prepare("SELECT * FROM cart WHERE user_id = ? AND product_id = ?");
    $stmt->execute([$user_id, $product_id]);
    
    if ($stmt->rowCount() > 0) {
        // Update quantity
        $stmt = $pdo->prepare("UPDATE cart SET quantity = quantity + ? WHERE user_id = ? AND product_id = ?");
        return $stmt->execute([$quantity, $user_id, $product_id]);
    } else {
        // Add new item
        $stmt = $pdo->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)");
        return $stmt->execute([$user_id, $product_id, $quantity]);
    }
}

// Get wishlist items
function getWishlistItems($user_id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT w.*, p.name, p.price, p.image 
                           FROM wishlist w 
                           JOIN products p ON w.product_id = p.id 
                           WHERE w.user_id = ?");
    $stmt->execute([$user_id]);
    return $stmt->fetchAll();
}

// Get product reviews
function getProductReviews($product_id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT r.*, u.name as user_name 
                           FROM reviews r 
                           JOIN users u ON r.user_id = u.id 
                           WHERE r.product_id = ? 
                           ORDER BY r.created_at DESC");
    $stmt->execute([$product_id]);
    return $stmt->fetchAll();
}

// Get average rating
function getAverageRating($product_id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT AVG(rating) as avg_rating, COUNT(*) as total 
                           FROM reviews 
                           WHERE product_id = ?");
    $stmt->execute([$product_id]);
    return $stmt->fetch();
}
?>