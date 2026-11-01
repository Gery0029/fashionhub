<?php
require_once 'includes/config.php';

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Get cart items
$stmt = $pdo->prepare("SELECT c.*, p.name, p.price, p.stock 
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

if (count($cart_items) == 0) {
    header('Location: cart.php');
    exit();
}

// Process order
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $address = trim($_POST['address']);
    $payment_method = $_POST['payment_method'];
    $card_number = isset($_POST['card_number']) ? trim($_POST['card_number']) : '';
    $card_cvv = isset($_POST['card_cvv']) ? trim($_POST['card_cvv']) : '';
    $card_expiry = isset($_POST['card_expiry']) ? trim($_POST['card_expiry']) : '';
    
    // Validation
    if (empty($address)) {
        $error = 'Please enter shipping address';
    } elseif (empty($payment_method)) {
        $error = 'Please select payment method';
    } elseif ($payment_method === 'credit_card') {
        // Validate credit card
        if (empty($card_number)) {
            $error = 'Please enter card number';
        } elseif (strlen(preg_replace('/\D/', '', $card_number)) < 15) {
            $error = 'Invalid card number. Please enter 15-16 digits.';
        } elseif (empty($card_cvv) || strlen($card_cvv) < 3 || strlen($card_cvv) > 4) {
            $error = 'Invalid CVV. Please enter 3-4 digits.';
        } elseif (empty($card_expiry)) {
            $error = 'Please enter expiry date';
        } else {
            // Check if card is expired
            $expiry_parts = explode('/', $card_expiry);
            if (count($expiry_parts) == 2) {
                $exp_month = trim($expiry_parts[0]);
                $exp_year = '20' . trim($expiry_parts[1]);
                $exp_date = strtotime($exp_year . '-' . $exp_month . '-01');
                if ($exp_date < time()) {
                    $error = 'Your card has expired. Please use a valid card.';
                }
            }
        }
    } elseif ($payment_method === 'paypal') {
        // PayPal validation - minimal since PayPal handles payment
        if (empty($_POST['paypal_email'])) {
            $error = 'Please enter your PayPal email';
        } elseif (!filter_var($_POST['paypal_email'], FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid PayPal email address';
        }
    }
    
    // If no errors, process order
    if (empty($error)) {
        try {
            // Start transaction
            $pdo->beginTransaction();
            
            // Create order
            $stmt = $pdo->prepare("INSERT INTO orders (user_id, total, shipping_address, payment_method, status) 
                                   VALUES (?, ?, ?, ?, 'pending')");
            $stmt->execute([$user_id, $total, $address, $payment_method]);
            $order_id = $pdo->lastInsertId();
            
            // Create order items and update stock
            foreach ($cart_items as $item) {
                $stmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) 
                                       VALUES (?, ?, ?, ?)");
                $stmt->execute([$order_id, $item['product_id'], $item['quantity'], $item['price']]);
                
                // Update stock
                $stmt = $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");
                $stmt->execute([$item['quantity'], $item['product_id']]);
            }
            
            // Clear cart
            $stmt = $pdo->prepare("DELETE FROM cart WHERE user_id = ?");
            $stmt->execute([$user_id]);
            
            // Commit transaction
            $pdo->commit();
            
            $_SESSION['success'] = 'Order placed successfully! Order #' . $order_id;
            header('Location: orders.php');
            exit();
            
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = 'Order failed: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - FashionHub</title>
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
        .checkout-container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            margin: 40px 0;
        }
        .checkout-form, .order-summary {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        h2 {
            margin-bottom: 20px;
            color: #2c3e50;
            border-bottom: 2px solid #3498db;
            padding-bottom: 10px;
        }
        .form-group {
            margin-bottom: 20px;
        }
        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #555;
        }
        input, select, textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 1rem;
            transition: border-color 0.3s;
        }
        input:focus, select:focus, textarea:focus {
            outline: none;
            border-color: #3498db;
        }
        textarea {
            resize: vertical;
        }
        .btn {
            width: 100%;
            padding: 14px;
            background: #27ae60;
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 1rem;
            cursor: pointer;
            font-weight: bold;
            transition: background 0.3s;
        }
        .btn:hover {
            background: #219a52;
        }
        .alert {
            padding: 12px;
            background: #f8d7da;
            color: #721c24;
            border-radius: 5px;
            margin-bottom: 20px;
            border: 1px solid #f5c6cb;
        }
        .summary-item {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px solid #eee;
        }
        .summary-total {
            display: flex;
            justify-content: space-between;
            padding: 15px 0;
            font-size: 1.2rem;
            font-weight: bold;
            border-top: 2px solid #ddd;
            margin-top: 10px;
        }
        .payment-details {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 5px;
            margin-top: 15px;
            display: none;
        }
        .payment-details.active {
            display: block;
        }
        .card-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }
        .paypal-info {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 5px;
            margin-top: 15px;
        }
        .required {
            color: #e74c3c;
        }
        @media (max-width: 768px) {
            .checkout-container {
                grid-template-columns: 1fr;
            }
            .card-row {
                grid-template-columns: 1fr;
                gap: 10px;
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
                <a href="logout.php">Logout (<?php echo htmlspecialchars($_SESSION['user_name']); ?>)</a>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="checkout-container">
            <div class="checkout-form">
                <h2><i class="fas fa-truck"></i> Shipping Information</h2>
                
                <?php if($error): ?>
                    <div class="alert"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <form method="POST" id="checkoutForm" onsubmit="return validatePayment()">
                    <div class="form-group">
                        <label>Full Name</label>
                        <input type="text" value="<?php echo htmlspecialchars($_SESSION['user_name']); ?>" disabled>
                    </div>
                    
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" value="<?php echo htmlspecialchars($_SESSION['user_email']); ?>" disabled>
                    </div>
                    
                    <div class="form-group">
                        <label>Shipping Address <span class="required">*</span></label>
                        <textarea name="address" rows="3" required placeholder="Enter your full address (street, city, zip code)"></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label>Payment Method <span class="required">*</span></label>
                        <select name="payment_method" id="payment_method" required onchange="togglePaymentDetails()">
                            <option value="">Select Payment Method</option>
                            <option value="credit_card">💳 Credit / Debit Card</option>
                            <option value="paypal">🅿️ PayPal</option>
                            <option value="cash_on_delivery">💵 Cash on Delivery</option>
                        </select>
                    </div>
                    
                    <!-- Credit Card Details -->
                    <div id="credit_card_details" class="payment-details">
                        <h3 style="margin-bottom: 15px; font-size: 1.1rem;">💳 Card Details</h3>
                        <div class="form-group">
                            <label>Card Number <span class="required">*</span></label>
                            <input type="text" id="card_number" name="card_number" placeholder="1234 5678 9012 3456" maxlength="19" onkeyup="formatCardNumber(this)">
                            <small style="color: #7f8c8d;">Enter 15-16 digit card number</small>
                        </div>
                        
                        <div class="card-row">
                            <div class="form-group">
                                <label>Expiry Date <span class="required">*</span></label>
                                <input type="text" id="card_expiry" name="card_expiry" placeholder="MM/YY" maxlength="5" onkeyup="formatExpiry(this)">
                                <small style="color: #7f8c8d;">Format: MM/YY</small>
                            </div>
                            <div class="form-group">
                                <label>CVV <span class="required">*</span></label>
                                <input type="password" id="card_cvv" name="card_cvv" placeholder="123" maxlength="4" onkeyup="validateCVV(this)">
                                <small style="color: #7f8c8d;">3-4 digit security code</small>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label>Cardholder Name</label>
                            <input type="text" id="card_name" name="card_name" placeholder="Name on card">
                        </div>
                    </div>
                    
                    <!-- PayPal Details -->
                    <div id="paypal_details" class="payment-details">
                        <div class="paypal-info">
                            <i class="fab fa-paypal" style="font-size: 2rem; color: #003087;"></i>
                            <h3 style="margin: 10px 0;">PayPal Checkout</h3>
                            <p>You will be redirected to PayPal to complete your payment securely.</p>
                            <div class="form-group" style="margin-top: 15px;">
                                <label>PayPal Email <span class="required">*</span></label>
                                <input type="email" id="paypal_email" name="paypal_email" placeholder="your-email@paypal.com">
                            </div>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn">✅ Place Order</button>
                </form>
            </div>
            
            <div class="order-summary">
                <h2><i class="fas fa-shopping-bag"></i> Order Summary</h2>
                <?php foreach($cart_items as $item): ?>
                <div class="summary-item">
                    <span><?php echo htmlspecialchars($item['name']); ?> x <?php echo $item['quantity']; ?></span>
                    <span>$<?php echo number_format($item['price'] * $item['quantity'], 2); ?></span>
                </div>
                <?php endforeach; ?>
                
                <?php 
                $subtotal = $total;
                $shipping = 5.99;
                $tax = $total * 0.1;
                $grand_total = $total + $shipping + $tax;
                ?>
                
                <div class="summary-item">
                    <span>Subtotal</span>
                    <span>$<?php echo number_format($subtotal, 2); ?></span>
                </div>
                <div class="summary-item">
                    <span>Shipping</span>
                    <span>$<?php echo number_format($shipping, 2); ?></span>
                </div>
                <div class="summary-item">
                    <span>Tax (10%)</span>
                    <span>$<?php echo number_format($tax, 2); ?></span>
                </div>
                <div class="summary-total">
                    <span>Total</span>
                    <span>$<?php echo number_format($grand_total, 2); ?></span>
                </div>
                
                <div style="margin-top: 20px; padding: 15px; background: #f8f9fa; border-radius: 5px;">
                    <small><i class="fas fa-lock"></i> Secure payment guaranteed</small>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Toggle payment method details
        function togglePaymentDetails() {
            const method = document.getElementById('payment_method').value;
            
            document.getElementById('credit_card_details').classList.remove('active');
            document.getElementById('paypal_details').classList.remove('active');
            
            if (method === 'credit_card') {
                document.getElementById('credit_card_details').classList.add('active');
            } else if (method === 'paypal') {
                document.getElementById('paypal_details').classList.add('active');
            }
        }
        
        // Format card number with spaces
        function formatCardNumber(input) {
            let value = input.value.replace(/\D/g, '');
            if (value.length > 16) value = value.substr(0, 16);
            
            let formatted = '';
            for (let i = 0; i < value.length; i++) {
                if (i > 0 && i % 4 === 0) {
                    formatted += ' ';
                }
                formatted += value[i];
            }
            input.value = formatted;
        }
        
        // Format expiry date
        function formatExpiry(input) {
            let value = input.value.replace(/\D/g, '');
            if (value.length >= 2) {
                value = value.substr(0, 2) + '/' + value.substr(2, 2);
            }
            input.value = value;
        }
        
        // Validate CVV
        function validateCVV(input) {
            let value = input.value.replace(/\D/g, '');
            if (value.length > 4) value = value.substr(0, 4);
            input.value = value;
        }
        
        // Luhn Algorithm - Validate Credit Card Number
        function isValidCreditCard(cardNumber) {
            let num = cardNumber.replace(/\s/g, '');
            if (!/^\d+$/.test(num)) return false;
            
            let sum = 0;
            let alternate = false;
            for (let i = num.length - 1; i >= 0; i--) {
                let n = parseInt(num.charAt(i));
                if (alternate) {
                    n *= 2;
                    if (n > 9) n = (n % 10) + 1;
                }
                sum += n;
                alternate = !alternate;
            }
            return (sum % 10 === 0);
        }
        
        // Detect card type
        function getCardType(cardNumber) {
            const num = cardNumber.replace(/\s/g, '');
            if (/^4/.test(num)) return 'Visa';
            if (/^5[1-5]/.test(num)) return 'MasterCard';
            if (/^3[47]/.test(num)) return 'American Express';
            if (/^6(?:011|5)/.test(num)) return 'Discover';
            return 'Card';
        }
        
        // Main validation function
        function validatePayment() {
            const method = document.getElementById('payment_method').value;
            const address = document.querySelector('textarea[name="address"]');
            
            // Validate address
            if (address.value.trim() === '') {
                alert('Please enter your shipping address');
                address.focus();
                return false;
            }
            
            // Validate based on payment method
            if (method === 'credit_card') {
                const cardNumber = document.getElementById('card_number').value.replace(/\s/g, '');
                const expiry = document.getElementById('card_expiry').value;
                const cvv = document.getElementById('card_cvv').value;
                
                if (cardNumber === '') {
                    alert('Please enter your card number');
                    document.getElementById('card_number').focus();
                    return false;
                }
                
                if (cardNumber.length < 15 || cardNumber.length > 16) {
                    alert('Please enter a valid 15-16 digit card number');
                    document.getElementById('card_number').focus();
                    return false;
                }
                
                if (!isValidCreditCard(document.getElementById('card_number').value)) {
                    alert('Invalid card number. Please check and try again.');
                    document.getElementById('card_number').focus();
                    return false;
                }
                
                if (expiry === '') {
                    alert('Please enter expiry date');
                    document.getElementById('card_expiry').focus();
                    return false;
                }
                
                // Check expiry format
                const expiryParts = expiry.split('/');
                if (expiryParts.length !== 2) {
                    alert('Please enter expiry date in MM/YY format');
                    document.getElementById('card_expiry').focus();
                    return false;
                }
                
                const month = parseInt(expiryParts[0]);
                const year = parseInt('20' + expiryParts[1]);
                const currentDate = new Date();
                const currentYear = currentDate.getFullYear();
                const currentMonth = currentDate.getMonth() + 1;
                
                if (month < 1 || month > 12) {
                    alert('Please enter a valid month (01-12)');
                    document.getElementById('card_expiry').focus();
                    return false;
                }
                
                if (year < currentYear || (year === currentYear && month < currentMonth)) {
                    alert('Your card has expired. Please use a different card.');
                    document.getElementById('card_expiry').focus();
                    return false;
                }
                
                if (cvv === '') {
                    alert('Please enter CVV');
                    document.getElementById('card_cvv').focus();
                    return false;
                }
                
                if (cvv.length < 3 || cvv.length > 4) {
                    alert('CVV must be 3-4 digits');
                    document.getElementById('card_cvv').focus();
                    return false;
                }
                
                const cardType = getCardType(cardNumber);
                alert('✅ Card validated successfully!\nCard Type: ' + cardType + '\nProceeding with order...');
                
            } else if (method === 'paypal') {
                const paypalEmail = document.getElementById('paypal_email').value;
                if (paypalEmail === '') {
                    alert('Please enter your PayPal email address');
                    document.getElementById('paypal_email').focus();
                    return false;
                }
                
                const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                if (!emailRegex.test(paypalEmail)) {
                    alert('Please enter a valid email address');
                    document.getElementById('paypal_email').focus();
                    return false;
                }
                
                alert('✅ You will be redirected to PayPal to complete payment.\nEmail: ' + paypalEmail);
                
            } else if (method === 'cash_on_delivery') {
                alert('✅ Order placed! You will pay cash upon delivery.');
            } else {
                alert('Please select a payment method');
                return false;
            }
            
            return true;
        }
        
        // Initialize on page load
        document.addEventListener('DOMContentLoaded', function() {
            togglePaymentDetails();
        });
    </script>
</body>
</html>