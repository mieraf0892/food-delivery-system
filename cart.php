<?php
// cart.php
require_once 'includes/config.php';
require_once 'includes/header.php';

// Handle adding items to cart
if(isset($_GET['add'])) {
    $item_id = (int)$_GET['add'];
    
    // Fetch item details from database
    $stmt = $pdo->prepare("SELECT * FROM food_items WHERE id = ? AND available = 1");
    $stmt->execute([$item_id]);
    $item = $stmt->fetch();
    
    if($item) {
        // Store in session for PHP side (we'll use both JS and PHP for flexibility)
        if(!isset($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }
        
        // Add to PHP session
        $found = false;
        foreach($_SESSION['cart'] as &$cart_item) {
            if($cart_item['id'] == $item_id) {
                $cart_item['quantity']++;
                $found = true;
                break;
            }
        }
        
        if(!$found) {
            $_SESSION['cart'][] = [
                'id' => $item['id'],
                'name' => $item['name'],
                'price' => $item['price'],
                'quantity' => 1
            ];
        }
        
        // Redirect to remove the 'add' parameter from URL
        header('Location: cart.php');
        exit();
    }
}

// Handle remove from cart
if(isset($_GET['remove'])) {
    $item_id = (int)$_GET['remove'];
    if(isset($_SESSION['cart'])) {
        $_SESSION['cart'] = array_filter($_SESSION['cart'], function($item) use ($item_id) {
            return $item['id'] != $item_id;
        });
        $_SESSION['cart'] = array_values($_SESSION['cart']); // Reindex array
    }
    header('Location: cart.php');
    exit();
}

// Handle update quantity
if(isset($_POST['update_cart'])) {
    foreach($_POST['quantity'] as $item_id => $quantity) {
        foreach($_SESSION['cart'] as &$item) {
            if($item['id'] == $item_id) {
                if($quantity > 0) {
                    $item['quantity'] = (int)$quantity;
                } else {
                    // Remove if quantity is 0
                    $_SESSION['cart'] = array_filter($_SESSION['cart'], function($cart_item) use ($item_id) {
                        return $cart_item['id'] != $item_id;
                    });
                }
                break;
            }
        }
    }
    $_SESSION['cart'] = array_values($_SESSION['cart']); // Reindex
    header('Location: cart.php');
    exit();
}
?>

<h1>Shopping Cart</h1>

<div class="cart-container">
    <?php if(empty($_SESSION['cart'])): ?>
        <p>Your cart is empty. <a href="menu.php">Browse our menu</a></p>
    <?php else: ?>
        <form method="POST" action="cart.php">
            <table class="cart-table">
                <thead>
                    <tr>
                        <th>Item</th>
                        <th>Price</th>
                        <th>Quantity</th>
                        <th>Total</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $total = 0;
                    foreach($_SESSION['cart'] as $item): 
                        $item_total = $item['price'] * $item['quantity'];
                        $total += $item_total;
                    ?>
                        <tr>
                            <td><?php echo htmlspecialchars($item['name']); ?></td>
                            <td>ETB <?php echo number_format($item['price'], 2); ?></td>
                            <td>
                                <input type="number" name="quantity[<?php echo $item['id']; ?>]" 
                                       value="<?php echo $item['quantity']; ?>" min="0" max="10" style="width: 60px;">
                            </td>
                            <td>ETB <?php echo number_format($item_total, 2); ?></td>
                            <td>
                                <a href="cart.php?remove=<?php echo $item['id']; ?>" class="btn-remove" 
                                   onclick="return confirm('Remove this item?')">Remove</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="3" style="text-align: right;"><strong>Total:</strong></td>
                        <td colspan="2"><strong>ETB <?php echo number_format($total, 2); ?></strong></td>
                    </tr>
                </tfoot>
            </table>
            
            <div class="cart-actions">
                <button type="submit" name="update_cart" class="btn">Update Cart</button>
                <a href="checkout.php" class="btn">Proceed to Checkout</a>
            </div>
        </form>
    <?php endif; ?>
</div>

<style>
.cart-table {
    width: 100%;
    border-collapse: collapse;
    margin: 20px 0;
    background: white;
    box-shadow: 0 1px 3px rgba(0,0,0,0.1);
}

.cart-table th,
.cart-table td {
    padding: 12px;
    text-align: left;
    border-bottom: 1px solid #ddd;
}

.cart-table th {
    background-color: #f8f8f8;
    font-weight: bold;
}

.cart-table tfoot {
    font-weight: bold;
    background-color: #f8f8f8;
}

.btn-remove {
    background-color: #ff4444;
    color: white;
    padding: 5px 10px;
    text-decoration: none;
    border-radius: 3px;
    border: none;
    cursor: pointer;
}

.btn-remove:hover {
    background-color: #cc0000;
}

.cart-actions {
    display: flex;
    gap: 10px;
    justify-content: flex-end;
    margin-top: 20px;
}
</style>

<?php require_once 'includes/footer.php'; ?>