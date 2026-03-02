<?php
// menu.php
require_once 'includes/config.php';
require_once 'includes/header.php';

// Get category filter if any
$category = isset($_GET['category']) ? $_GET['category'] : '';
?>

<h1>Our Menu</h1>

<!-- Category Filter -->
<div class="category-filter">
    <a href="menu.php" class="btn <?php echo $category == '' ? 'active' : ''; ?>">All</a>
    <?php
    // Get unique categories from database
    $stmt = $pdo->query("SELECT DISTINCT category FROM food_items WHERE available = 1");
    while($cat = $stmt->fetch()) {
        $active = ($category == $cat['category']) ? 'active' : '';
        echo '<a href="menu.php?category=' . urlencode($cat['category']) . '" class="btn ' . $active . '">' . htmlspecialchars($cat['category']) . '</a>';
    }
    ?>
</div>

<!-- Food Items Grid -->
<div class="food-grid">
    <?php
    // Build query based on category filter
    if($category) {
        $query = "SELECT * FROM food_items WHERE available = 1 AND category = ?";
        $stmt = $pdo->prepare($query);
        $stmt->execute([$category]);
    } else {
        $query = "SELECT * FROM food_items WHERE available = 1";
        $stmt = $pdo->query($query);
    }

    if($stmt->rowCount() > 0) {
        while($item = $stmt->fetch()) {
            ?>
            <div class="food-card">
                <img src="assets/images/<?php echo htmlspecialchars($item['image_path'] ?: 'placeholder.jpg'); ?>" 
                     alt="<?php echo htmlspecialchars($item['name']); ?>">
                <div class="food-info">
                    <h3><?php echo htmlspecialchars($item['name']); ?></h3>
                    <p><?php echo htmlspecialchars($item['description']); ?></p>
                    <p class="price">ETB <?php echo number_format($item['price'], 2); ?></p>
                    <button onclick="addToCart(<?php echo $item['id']; ?>)" class="btn">Add to Cart</button>
                </div>
            </div>
            <?php
        }
    } else {
        echo '<p>No items found in this category.</p>';
    }
    ?>
</div>

<?php require_once 'includes/footer.php'; ?>