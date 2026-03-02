<?php
// includes/header.php
// Calculate cart count from session
$cart_count = 0;
if(isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    foreach($_SESSION['cart'] as $item) {
        $cart_count += $item['quantity'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Food Delivery System</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css">
</head>
<body>
    <header>
        <nav>
            <div class="logo">
                <a href="<?php echo BASE_URL; ?>">FoodDelivery</a>
            </div>
            <ul class="nav-links">
                <li><a href="<?php echo BASE_URL; ?>">Home</a></li>
                <li><a href="<?php echo BASE_URL; ?>menu.php">Menu</a></li>
                <li><a href="<?php echo BASE_URL; ?>cart.php">Cart (<span id="cart-count"><?php echo $cart_count; ?></span>)</a></li>
                <?php if(isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true): ?>
                    <li><a href="<?php echo BASE_URL; ?>admin/dashboard.php">Admin</a></li>
                <?php else: ?>
                    <li><a href="<?php echo BASE_URL; ?>admin/login.php">Admin</a></li>
                <?php endif; ?>
            </ul>
        </nav>
    </header>
    <main>