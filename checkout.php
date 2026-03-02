<?php
// checkout.php
require_once 'includes/config.php';
require_once 'includes/header.php';

// Redirect if cart is empty
if(empty($_SESSION['cart'])) {
    header('Location: cart.php');
    exit();
}

// Calculate total
$total = 0;
foreach($_SESSION['cart'] as $item) {
    $total += $item['price'] * $item['quantity'];
}

// Process order form submission
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name']);
    $address = trim($_POST['address']);
    $phone = trim($_POST['phone']);
    
    // Basic validation
    $errors = [];
    if(empty($name)) $errors[] = "Name is required";
    if(empty($address)) $errors[] = "Address is required";
    if(empty($phone)) $errors[] = "Phone number is required";
    
    if(empty($errors)) {
        try {
            // Start transaction
            $pdo->beginTransaction();
            
            // Insert order
            $stmt = $pdo->prepare("INSERT INTO orders (customer_name, customer_address, customer_phone, total_amount) VALUES (?, ?, ?, ?)");
            $stmt->execute([$name, $address, $phone, $total]);
            $order_id = $pdo->lastInsertId();
            
            // Insert order items
            $stmt = $pdo->prepare("INSERT INTO order_items (order_id, food_item_id, quantity, price_at_time) VALUES (?, ?, ?, ?)");
            foreach($_SESSION['cart'] as $item) {
                $stmt->execute([$order_id, $item['id'], $item['quantity'], $item['price']]);
            }
            
            // Commit transaction
            $pdo->commit();
            
            // Clear cart
            $_SESSION['cart'] = [];
            
            // Redirect to confirmation page
            header("Location: order-confirmation.php?id=" . $order_id);
            exit();
            
        } catch(Exception $e) {
            $pdo->rollBack();
            $error = "Something went wrong. Please try again.";
        }
    }
}
?>

<h1>Checkout</h1>

<div class="checkout-container">
    <div class="order-summary">
        <h2>Order Summary</h2>
        <table class="summary-table">
            <?php foreach($_SESSION['cart'] as $item): ?>
            <tr>
                <td><?php echo htmlspecialchars($item['name']); ?> x <?php echo $item['quantity']; ?></td>
                <td>ETB <?php echo number_format($item['price'] * $item['quantity'], 2); ?></td>
            </tr>
            <?php endforeach; ?>
            <tr class="total-row">
                <td><strong>Total:</strong></td>
                <td><strong>ETB <?php echo number_format($total, 2); ?></strong></td>
            </tr>
        </table>
    </div>
    
    <div class="checkout-form">
        <h2>Delivery Details</h2>
        
        <?php if(!empty($errors)): ?>
            <div class="error-messages">
                <?php foreach($errors as $error): ?>
                    <p class="error"><?php echo $error; ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        
        <?php if(isset($error)): ?>
            <p class="error"><?php echo $error; ?></p>
        <?php endif; ?>
        
        <form method="POST" action="checkout.php" onsubmit="return validateCheckoutForm()">
            <div class="form-group">
                <label for="name">Full Name *</label>
                <input type="text" id="name" name="name" value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>" required>
            </div>
            
            <div class="form-group">
                <label for="phone">Phone Number *</label>
                <input type="tel" id="phone" name="phone" value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>" required>
            </div>
            
            <div class="form-group">
                <label for="address">Delivery Address *</label>
                <textarea id="address" name="address" rows="3" required><?php echo isset($_POST['address']) ? htmlspecialchars($_POST['address']) : ''; ?></textarea>
            </div>
            
            <div class="form-actions">
                <a href="cart.php" class="btn btn-secondary">Back to Cart</a>
                <button type="submit" class="btn btn-primary">Place Order</button>
            </div>
        </form>
    </div>
</div>

<style>
.checkout-container {
    display: grid;
    grid-template-columns: 1fr 2fr;
    gap: 2rem;
    margin-top: 2rem;
}

.order-summary, .checkout-form {
    background: white;
    padding: 2rem;
    border-radius: 8px;
    box-shadow: 0 2px 5px rgba(0,0,0,0.1);
}

.summary-table {
    width: 100%;
    margin-top: 1rem;
}

.summary-table td {
    padding: 0.5rem 0;
    border-bottom: 1px solid #eee;
}

.summary-table .total-row {
    font-size: 1.2rem;
    border-top: 2px solid #333;
}

.form-group {
    margin-bottom: 1.5rem;
}

.form-group label {
    display: block;
    margin-bottom: 0.5rem;
    font-weight: bold;
}

.form-group input,
.form-group textarea {
    width: 100%;
    padding: 0.75rem;
    border: 1px solid #ddd;
    border-radius: 4px;
    font-size: 1rem;
}

.form-group input:focus,
.form-group textarea:focus {
    outline: none;
    border-color: #ff6b6b;
}

.form-actions {
    display: flex;
    gap: 1rem;
    justify-content: flex-end;
    margin-top: 2rem;
}

.btn-secondary {
    background-color: #6c757d;
}

.btn-secondary:hover {
    background-color: #5a6268;
}

.error-messages {
    background-color: #f8d7da;
    border: 1px solid #f5c6cb;
    color: #721c24;
    padding: 1rem;
    border-radius: 4px;
    margin-bottom: 1rem;
}

.error {
    color: #dc3545;
    margin-bottom: 0.5rem;
}

@media (max-width: 768px) {
    .checkout-container {
        grid-template-columns: 1fr;
    }
}
</style>

<script>
function validateCheckoutForm() {
    const name = document.getElementById('name').value.trim();
    const phone = document.getElementById('phone').value.trim();
    const address = document.getElementById('address').value.trim();
    
    if(!name || !phone || !address) {
        alert('Please fill in all fields');
        return false;
    }
    
    // Simple phone validation (at least 10 digits)
    const phoneDigits = phone.replace(/\D/g, '');
    if(phoneDigits.length < 10) {
        alert('Please enter a valid phone number (at least 10 digits)');
        return false;
    }
    
    return true;
}
</script>

<?php require_once 'includes/footer.php'; ?>