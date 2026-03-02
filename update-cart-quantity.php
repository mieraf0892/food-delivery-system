<?php
// update-cart-quantity.php
require_once 'includes/config.php';

header('Content-Type: application/json');

if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['item_id']) && isset($_POST['change'])) {
    $item_id = (int)$_POST['item_id'];
    $change = (int)$_POST['change'];
    
    if(isset($_SESSION['cart'])) {
        foreach($_SESSION['cart'] as &$item) {
            if($item['id'] == $item_id) {
                $item['quantity'] += $change;
                if($item['quantity'] <= 0) {
                    // Remove item if quantity becomes 0 or negative
                    $_SESSION['cart'] = array_filter($_SESSION['cart'], function($cart_item) use ($item_id) {
                        return $cart_item['id'] != $item_id;
                    });
                }
                break;
            }
        }
        $_SESSION['cart'] = array_values($_SESSION['cart']); // Reindex
        
        // Calculate new total count
        $total_count = 0;
        foreach($_SESSION['cart'] as $item) {
            $total_count += $item['quantity'];
        }
        
        echo json_encode(['success' => true, 'count' => $total_count]);
        exit;
    }
}

echo json_encode(['success' => false]);
?>