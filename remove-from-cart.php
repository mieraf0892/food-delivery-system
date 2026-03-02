<?php
// remove-from-cart.php
require_once 'includes/config.php';

header('Content-Type: application/json');

if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['item_id'])) {
    $item_id = (int)$_POST['item_id'];
    
    if(isset($_SESSION['cart'])) {
        $_SESSION['cart'] = array_filter($_SESSION['cart'], function($item) use ($item_id) {
            return $item['id'] != $item_id;
        });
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