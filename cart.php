<?php
require_once 'includes/config.php';

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$message = '';

// Handle remove from cart
if (isset($_GET['remove'])) {
    $cart_id = (int)$_GET['remove'];
    $stmt = $pdo->prepare("DELETE FROM cart WHERE id = ? AND user_id = ?");
    $stmt->execute([$cart_id, $user_id]);
    header('Location: cart.php');
    exit();
}

// Handle update quantities
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_cart'])) {
    foreach ($_POST['quantity'] as $cart_id => $quantity) {
        $quantity = max(1, (int)$quantity);
        $stmt = $pdo->prepare("UPDATE cart SET quantity = ? WHERE id = ? AND user_id = ?");
        $stmt->execute([$quantity, $cart_id, $user_id]);
    }
    $message = '<div class="alert-success">Cart updated successfully!</div>';
}

// Get cart items
$stmt = $pdo->prepare("SELECT c.id as cart_id, c.quantity, p.* 
                       FROM cart c 
                       JOIN products p ON c.product_id = p.id 
                       WHERE c.user_id = ?");
$stmt->execute([$user_id]);
$cart_items = $stmt->fetchAll();

// Calculate total
$total = 0;
foreach ($cart_items as $item) {
    $total += $item['price'] * $item['quantity'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shopping Cart - FashionHub</title>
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
        .cart-container {
            background: white;
            border-radius: 10px;
            padding: 30px;
            margin: 40px 0;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        h1 {
            margin-bottom: 20px;
            color: #2c3e50;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        th {
            background: #f8f9fa;
            color: #2c3e50;
        }
        .product-image {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 5px;
        }
        .quantity-input {
            width: 60px;
            padding: 5px;
            border: 1px solid #ddd;
            border-radius: 5px;
            text-align: center;
        }
        .btn {
            display: inline-block;
            padding: 8px 16px;
            background: #3498db;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            border: none;
            cursor: pointer;
        }
        .btn-danger {
            background: #e74c3c;
        }
        .btn-success {
            background: #27ae60;
        }
        .btn-primary {
            background: #3498db;
        }
        .cart-total {
            text-align: right;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 2px solid #ddd;
            font-size: 1.2rem;
        }
        .cart-actions {
            display: flex;
            justify-content: space-between;
            margin-top: 20px;
        }
        .alert-success {
            background: #d4edda;
            color: #155724;
            padding: 12px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .empty-cart {
            text-align: center;
            padding: 50px;
        }
        .empty-cart i {
            font-size: 4rem;
            color: #ddd;
            margin-bottom: 20px;
        }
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
        .footer-bottom {
            text-align: center;
            padding-top: 20px;
            border-top: 1px solid #34495e;
        }
        @media (max-width: 768px) {
            table, thead, tbody, th, td, tr {
                display: block;
            }
            thead {
                display: none;
            }
            tr {
                margin-bottom: 20px;
                border: 1px solid #ddd;
                border-radius: 5px;
                padding: 10px;
            }
            td {
                display: flex;
                justify-content: space-between;
                align-items: center;
                border: none;
            }
            td::before {
                content: attr(data-label);
                font-weight: bold;
                margin-right: 10px;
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
        /* Add this to your existing CSS in cart.php */

/* Cart Actions Buttons - Mobile Fix */
.cart-actions {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-top: 20px;
    gap: 15px;
    flex-wrap: wrap;
}

.cart-actions .btn {
    padding: 12px 20px;
    font-size: 14px;
    text-align: center;
}

/* Mobile Responsive */
@media (max-width: 768px) {
    .cart-actions {
        flex-direction: column;
        gap: 12px;
    }
    
    .cart-actions .btn {
        width: 100%;
        display: block;
        text-align: center;
        padding: 14px 20px;
        font-size: 16px;
    }
    
    .cart-actions div {
        width: 100%;
        display: flex;
        flex-direction: column;
        gap: 12px;
    }
    
    .cart-total {
        text-align: center;
        font-size: 1.2rem;
        margin-top: 20px;
    }
    
    table {
        display: block;
        overflow-x: auto;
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
                <?php if(isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                    <a href="controlpanel/dashboard.php" class="admin-link">Admin Panel</a>
                <?php endif; ?>
                <a href="logout.php">Logout (<?php echo htmlspecialchars($_SESSION['user_name']); ?>)</a>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="cart-container">
            <h1><i class="fas fa-shopping-cart"></i> Shopping Cart</h1>
            
            <?php echo $message; ?>
            
            <?php if(count($cart_items) > 0): ?>
                <form method="POST">
                    <table>
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Name</th>
                                <th>Price</th>
                                <th>Quantity</th>
                                <th>Subtotal</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($cart_items as $item): ?>
                            <tr>
                                <td data-label="Product">
                                    <img src="<?php echo $item['image'] ?: 'uploads/products/placeholder.jpg'; ?>" class="product-image">
                                </td>
                                <td data-label="Name"><?php echo htmlspecialchars($item['name']); ?></td>
                                <td data-label="Price">$<?php echo number_format($item['price'], 2); ?></td>
                                <td data-label="Quantity">
                                    <input type="number" name="quantity[<?php echo $item['cart_id']; ?>]" 
                                           value="<?php echo $item['quantity']; ?>" min="1" max="99" class="quantity-input">
                                </td>
                                <td data-label="Subtotal">$<?php echo number_format($item['price'] * $item['quantity'], 2); ?></td>
                                <td data-label="Action">
                                    <a href="?remove=<?php echo $item['cart_id']; ?>" class="btn btn-danger" onclick="return confirm('Remove item from cart?')">Remove</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    
                    <div class="cart-total">
                        <strong>Total: $<?php echo number_format($total, 2); ?></strong>
                    </div>
                    
                    <div class="cart-actions">
                        <a href="shop.php" class="btn">Continue Shopping</a>
                        <div>
                            <button type="submit" name="update_cart" class="btn">Update Cart</button>
                            <a href="checkout.php" class="btn btn-success">Proceed to Checkout</a>
                        </div>
                    </div>
                </form>
            <?php else: ?>
                <div class="empty-cart">
                    <i class="fas fa-shopping-cart"></i>
                    <h3>Your cart is empty</h3>
                    <p>Looks like you haven't added any items to your cart yet.</p>
                    <a href="shop.php" class="btn btn-primary" style="margin-top: 20px;">Start Shopping</a>
                </div>
            <?php endif; ?>
        </div>
    </div>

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
</body>
</html>