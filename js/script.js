// Mobile menu toggle
function toggleMenu() {
    const menu = document.querySelector('.nav-menu');
    menu.classList.toggle('active');
}

// Registration form validation
function validateRegistration() {
    const name = document.getElementById('name');
    const email = document.getElementById('email');
    const password = document.getElementById('password');
    const confirm = document.getElementById('confirm_password');
    
    if (!name || !email || !password || !confirm) {
        return true; // Let HTML5 validation handle
    }
    
    if (name.value.trim() === '') {
        alert('Please enter your full name');
        name.focus();
        return false;
    }
    
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!emailRegex.test(email.value)) {
        alert('Please enter a valid email address');
        email.focus();
        return false;
    }
    
    if (password.value.length < 6) {
        alert('Password must be at least 6 characters');
        password.focus();
        return false;
    }
    
    if (password.value !== confirm.value) {
        alert('Passwords do not match');
        confirm.focus();
        return false;
    }
    
    return true;
}

// Login form validation
function validateLogin() {
    const email = document.getElementById('email');
    const password = document.getElementById('password');
    
    if (email && email.value.trim() === '') {
        alert('Please enter your email');
        email.focus();
        return false;
    }
    
    if (password && password.value.trim() === '') {
        alert('Please enter your password');
        password.focus();
        return false;
    }
    
    return true;
}

// Product form validation
function validateProductForm() {
    const name = document.querySelector('input[name="name"]');
    const price = document.querySelector('input[name="price"]');
    const stock = document.querySelector('input[name="stock"]');
    
    if (name && name.value.trim() === '') {
        alert('Please enter product name');
        name.focus();
        return false;
    }
    
    if (price && parseFloat(price.value) <= 0) {
        alert('Price must be greater than 0');
        price.focus();
        return false;
    }
    
    if (stock && parseInt(stock.value) < 0) {
        alert('Stock cannot be negative');
        stock.focus();
        return false;
    }
    
    return true;
}

// Quantity validation for cart
function updateQuantity(input) {
    let quantity = parseInt(input.value);
    if (isNaN(quantity) || quantity < 1) {
        quantity = 1;
        input.value = 1;
    }
    if (quantity > 99) {
        quantity = 99;
        input.value = 99;
    }
}

// Confirm delete
function confirmDelete(message) {
    return confirm(message || 'Are you sure you want to delete this item?');
}

// Add to cart animation
function addToCartAnimation(button) {
    button.innerHTML = 'Added!';
    button.style.background = '#27ae60';
    setTimeout(() => {
        button.innerHTML = 'Add to Cart';
        button.style.background = '#27ae60';
    }, 1000);
}

// Search form validation
function validateSearch(form) {
    const searchInput = form.querySelector('input[name="search"]');
    if (searchInput && searchInput.value.trim() === '') {
        alert('Please enter search keyword');
        searchInput.focus();
        return false;
    }
    return true;
}

// Checkout form validation
function validateCheckout() {
    const address = document.querySelector('textarea[name="address"]');
    const payment = document.querySelector('select[name="payment_method"]');
    
    if (address && address.value.trim() === '') {
        alert('Please enter shipping address');
        address.focus();
        return false;
    }
    
    if (payment && payment.value === '') {
        alert('Please select payment method');
        payment.focus();
        return false;
    }
    
    return true;
}

// Load event listeners
document.addEventListener('DOMContentLoaded', function() {
    // Add active class to current nav link
    const currentPage = window.location.pathname.split('/').pop();
    const navLinks = document.querySelectorAll('.nav-menu a');
    
    navLinks.forEach(link => {
        if (link.getAttribute('href') === currentPage) {
            link.classList.add('active');
        }
    });
    
    // Auto-hide flash messages after 3 seconds
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 300);
        }, 3000);
    });
});

// Image preview for product uploads
function previewImage(input, previewId) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const preview = document.getElementById(previewId);
            if (preview) {
                preview.src = e.target.result;
                preview.style.display = 'block';
            }
        };
        reader.readAsDataURL(input.files[0]);
    }
}

// Price formatting
function formatPrice(price) {
    return '$' + parseFloat(price).toFixed(2);
}

// Shopping cart functions
function updateCartItem(productId, quantity) {
    fetch('update-cart.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ id: productId, quantity: quantity })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            location.reload();
        }
    });
}

function removeFromCart(productId) {
    if (confirm('Remove this item from cart?')) {
        fetch('remove-from-cart.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ id: productId })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            }
        });
    }
}