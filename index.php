<?php
// index.php
require_once 'includes/config.php';
require_once 'includes/header.php';
?>

<div class="hero">
    <h1>Welcome to FoodDelivery</h1>
    <p>Delicious food delivered to your doorstep</p>
    <a href="menu.php" class="btn">View Menu</a>
</div>

<div class="featured">
    <h2>Popular Items</h2>
    <div class="food-grid">
        <?php
        // Fetch some popular/featured items from database
        $stmt = $pdo->query("SELECT * FROM food_items WHERE available = 1 LIMIT 4");
        while($item = $stmt->fetch()) {
            echo '<div class="food-card">';
            echo '<img src="assets/images/' . htmlspecialchars($item['image_path']) . '" alt="' . htmlspecialchars($item['name']) . '">';
            echo '<div class="food-info">';
            echo '<h3>' . htmlspecialchars($item['name']) . '</h3>';
            echo '<p>' . htmlspecialchars(substr($item['description'], 0, 50)) . '...</p>';
            echo '<p class="price">ETB ' . number_format($item['price'], 2) . '</p>';
            echo '<a href="cart.php?addToCart=' . $item['id'] . '" class="btn">Add to Cart</a>';
            echo '</div>';
            echo '</div>';
        }
        ?>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>