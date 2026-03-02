<?php
// get-cart-count.php
require_once 'includes/config.php';

header('Content-Type: application/json');

$count = 0;
if(isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    foreach($_SESSION['cart'] as $item) {
        $count += $item['quantity'];
    }
}

echo json_encode(['count' => $count]);
?>