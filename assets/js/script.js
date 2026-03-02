// assets/js/script.js

// Cart array to store items (will be stored in session storage)
let cart = JSON.parse(sessionStorage.getItem('cart')) || [];

// Update cart count in header
function updateCartCount() {
    fetch('get-cart-count.php')
        .then(response => response.json())
        .then(data => {
            const cartCount = document.getElementById('cart-count');
            if (cartCount) {
                cartCount.textContent = data.count;
            }
        })
        .catch(error => console.error('Error:', error));
}

// Add to cart function
function addToCart(itemId) {
    fetch('add-to-cart.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'item_id=' + itemId
    })
    .then(response => response.json())
    .then(data => {
        if(data.success) {
            updateCartCount(); // Update the cart count
            // Show a small notification
            showNotification('Item added to cart!');
        }
    })
    .catch(error => console.error('Error:', error));
}

// Show notification function
function showNotification(message) {
    // Create notification element if it doesn't exist
    let notification = document.getElementById('notification');
    if(!notification) {
        notification = document.createElement('div');
        notification.id = 'notification';
        notification.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            background: #28a745;
            color: white;
            padding: 1rem;
            border-radius: 4px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);
            z-index: 1000;
            display: none;
        `;
        document.body.appendChild(notification);
    }
    
    notification.textContent = message;
    notification.style.display = 'block';
    
    // Hide after 3 seconds
    setTimeout(() => {
        notification.style.display = 'none';
    }, 3000);
}

// Remove from cart
function removeFromCart(itemId) {
    if(confirm('Remove this item from cart?')) {
        fetch('remove-from-cart.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'item_id=' + itemId
        })
        .then(response => response.json())
        .then(data => {
            if(data.success) {
                updateCartCount();
                // If on cart page, reload to show updated cart
                if(window.location.pathname.includes('cart.php')) {
                    location.reload();
                } else {
                    showNotification('Item removed from cart!');
                }
            }
        })
        .catch(error => console.error('Error:', error));
    }
}

// Update quantity
function updateQuantity(itemId, change) {
    fetch('update-cart-quantity.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'item_id=' + itemId + '&change=' + change
    })
    .then(response => response.json())
    .then(data => {
        if(data.success) {
            updateCartCount();
            if(window.location.pathname.includes('cart.php')) {
                location.reload();
            }
        }
    })
    .catch(error => console.error('Error:', error));
}

// Display cart items (for cart page)
function displayCart() {
    const cartContainer = document.getElementById('cart-items');
    const cartTotal = document.getElementById('cart-total');
    
    if (!cartContainer) return;
    
    if (cart.length === 0) {
        cartContainer.innerHTML = '<p>Your cart is empty. <a href="menu.php">Browse Menu</a></p>';
        if (cartTotal) cartTotal.textContent = '$0.00';
        return;
    }
    
    let total = 0;
    let html = '<table class="cart-table"><tr><th>Item</th><th>Price</th><th>Quantity</th><th>Total</th><th>Action</th></tr>';
    
    cart.forEach(item => {
        const itemTotal = item.price * item.quantity;
        total += itemTotal;
        
        html += `<tr>
            <td>${item.name}</td>
            <td>$${item.price.toFixed(2)}</td>
            <td>
                <button onclick="updateQuantity(${item.id}, -1)">-</button>
                ${item.quantity}
                <button onclick="updateQuantity(${item.id}, 1)">+</button>
            </td>
            <td>$${itemTotal.toFixed(2)}</td>
            <td><button onclick="removeFromCart(${item.id})" class="btn-remove">Remove</button></td>
        </tr>`;
    });
    
    html += '</table>';
    cartContainer.innerHTML = html;
    
    if (cartTotal) {
        cartTotal.textContent = `$${total.toFixed(2)}`;
    }
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    updateCartCount();
    displayCart();
});

// Clear cart after successful order (called from confirmation page)
function clearCart() {
    cart = [];
    sessionStorage.removeItem('cart');
    updateCartCount();
}

// Check if we're on confirmation page and clear cart
document.addEventListener('DOMContentLoaded', function() {
    updateCartCount();
    displayCart();
    
    // If on confirmation page, clear the session storage cart
    if(window.location.pathname.includes('order-confirmation.php')) {
        clearCart();
    }
});