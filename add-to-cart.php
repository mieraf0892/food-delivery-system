<?php
// add-to-cart.php
require_once 'includes/config.php';

header('Content-Type: application/json');

if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['item_id'])) {
    $item_id = (int)$_POST['item_id'];
    
    // Fetch item details from database
    $stmt = $pdo->prepare("SELECT * FROM food_items WHERE id = ? AND available = 1");
    $stmt->execute([$item_id]);
    $item = $stmt->fetch();
    
    if($item) {
        // Initialize cart if not exists
        if(!isset($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }
        
        // Add to cart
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
        
        // Calculate new total count
        $total_count = 0;
        foreach($_SESSION['cart'] as $item) {
            $total_count += $item['quantity'];
        }
        
        echo json_encode(['success' => true, 'count' => $total_count]);
        exit;
    }
}

echo json_encode(['success' => false, 'message' => 'Invalid request']);
?>