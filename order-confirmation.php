<?php
// order-confirmation.php
require_once 'includes/config.php';
require_once 'includes/header.php';

// Get order ID from URL
$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Fetch order details
$stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ?");
$stmt->execute([$order_id]);
$order = $stmt->fetch();

if(!$order) {
    header('Location: index.php');
    exit();
}

// Fetch order items
$stmt = $pdo->prepare("
    SELECT oi.*, fi.name 
    FROM order_items oi 
    JOIN food_items fi ON oi.food_item_id = fi.id 
    WHERE oi.order_id = ?
");
$stmt->execute([$order_id]);
$items = $stmt->fetchAll();
?>

<div class="confirmation-container">
    <div class="success-message">
        <h1>🎉 Order Placed Successfully!</h1>
        <p>Thank you for your order, <?php echo htmlspecialchars($order['customer_name']); ?>!</p>
    </div>
    
    <div class="order-details">
        <h2>Order Details</h2>
        <p><strong>Order ID:</strong> #<?php echo str_pad($order['id'], 5, '0', STR_PAD_LEFT); ?></p>
        <p><strong>Order Date:</strong> <?php echo date('F j, Y, g:i a', strtotime($order['order_date'])); ?></p>
        <p><strong>Status:</strong> <span class="status <?php echo $order['status']; ?>"><?php echo ucfirst($order['status']); ?></span></p>
    </div>
    
    <div class="delivery-details">
        <h2>Delivery Details</h2>
        <p><strong>Name:</strong> <?php echo htmlspecialchars($order['customer_name']); ?></p>
        <p><strong>Phone:</strong> <?php echo htmlspecialchars($order['customer_phone']); ?></p>
        <p><strong>Address:</strong> <?php echo htmlspecialchars($order['customer_address']); ?></p>
    </div>
    
    <div class="order-items">
        <h2>Order Items</h2>
        <table class="items-table">
            <thead>
                <tr>
                    <th>Item</th>
                    <th>Quantity</th>
                    <th>Price</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $subtotal = 0;
                foreach($items as $item): 
                    $item_total = $item['price_at_time'] * $item['quantity'];
                    $subtotal += $item_total;
                ?>
                <tr>
                    <td><?php echo htmlspecialchars($item['name']); ?></td>
                    <td><?php echo $item['quantity']; ?></td>
                    <td>ETB <?php echo number_format($item['price_at_time'], 2); ?></td>
                    <td>ETB <?php echo number_format($item_total, 2); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="3" style="text-align: right;"><strong>Total:</strong></td>
                    <td><strong>ETB <?php echo number_format($order['total_amount'], 2); ?></strong></td>
                </tr>
            </tfoot>
        </table>
    </div>
    
    <div class="confirmation-actions">
        <a href="index.php" class="btn">Return to Home</a>
        <a href="menu.php" class="btn btn-primary">Order More Food</a>
    </div>
</div>

<style>
.confirmation-container {
    max-width: 800px;
    margin: 0 auto;
    background: white;
    padding: 2rem;
    border-radius: 8px;
    box-shadow: 0 2px 5px rgba(0,0,0,0.1);
}

.success-message {
    text-align: center;
    margin-bottom: 2rem;
    padding: 2rem;
    background-color: #d4edda;
    border: 1px solid #c3e6cb;
    border-radius: 4px;
}

.success-message h1 {
    color: #155724;
    margin-bottom: 1rem;
}

.order-details, .delivery-details, .order-items {
    margin-bottom: 2rem;
    padding: 1rem;
    border: 1px solid #eee;
    border-radius: 4px;
}

.order-details h2, .delivery-details h2, .order-items h2 {
    margin-bottom: 1rem;
    color: #333;
}

.status {
    padding: 0.25rem 0.5rem;
    border-radius: 3px;
    font-size: 0.875rem;
    font-weight: bold;
}

.status.pending {
    background-color: #ffeeba;
    color: #856404;
}

.items-table {
    width: 100%;
    border-collapse: collapse;
}

.items-table th,
.items-table td {
    padding: 0.75rem;
    text-align: left;
    border-bottom: 1px solid #ddd;
}

.items-table th {
    background-color: #f8f8f8;
}

.items-table tfoot {
    font-weight: bold;
    background-color: #f8f8f8;
}

.confirmation-actions {
    display: flex;
    gap: 1rem;
    justify-content: center;
    margin-top: 2rem;
}

.btn-primary {
    background-color: #ff6b6b;
}

.btn-primary:hover {
    background-color: #ff5252;
}
</style>

<?php require_once 'includes/footer.php'; ?>