<?php
// admin/menu.php
require_once '../includes/config.php';

// Check if logged in
if(!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit();
}

// Handle Add/Edit/Delete operations
$message = '';
$error = '';

// Delete item
if(isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    try {
        // First check if item is in any orders
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM order_items WHERE food_item_id = ?");
        $stmt->execute([$id]);
        $count = $stmt->fetchColumn();
        
        if($count > 0) {
            // Item is in orders, just mark as unavailable instead of deleting
            $stmt = $pdo->prepare("UPDATE food_items SET available = 0 WHERE id = ?");
            $stmt->execute([$id]);
            $message = "Item has been marked as unavailable (it exists in order history)";
        } else {
            // Safe to delete
            $stmt = $pdo->prepare("DELETE FROM food_items WHERE id = ?");
            $stmt->execute([$id]);
            $message = "Item deleted successfully";
        }
    } catch(PDOException $e) {
        $error = "Error deleting item: " . $e->getMessage();
    }
}

// Handle Add/Edit form submission
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    if(isset($_POST['action'])) {
        $name = trim($_POST['name']);
        $description = trim($_POST['description']);
        $price = floatval($_POST['price']);
        $category = trim($_POST['category']);
        $available = isset($_POST['available']) ? 1 : 0;
        
        // Handle image upload
        $image_path = '';
        if(isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
            $allowed = ['jpg', 'jpeg', 'png', 'gif'];
            $filename = $_FILES['image']['name'];
            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            
            if(in_array($ext, $allowed)) {
                // Generate unique filename
                $new_filename = uniqid() . '.' . $ext;
                $upload_path = '../assets/images/' . $new_filename;
                
                if(move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
                    $image_path = $new_filename;
                }
            }
        }
        
        if($_POST['action'] == 'add') {
            // Insert new item
            $sql = "INSERT INTO food_items (name, description, price, category, image_path, available) 
                    VALUES (?, ?, ?, ?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            
            try {
                $stmt->execute([$name, $description, $price, $category, $image_path, $available]);
                $message = "Food item added successfully";
            } catch(PDOException $e) {
                $error = "Error adding item: " . $e->getMessage();
            }
            
        } elseif($_POST['action'] == 'edit') {
            $id = (int)$_POST['item_id'];
            
            if(!empty($image_path)) {
                // Update with new image
                $sql = "UPDATE food_items SET name=?, description=?, price=?, category=?, 
                        image_path=?, available=? WHERE id=?";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$name, $description, $price, $category, $image_path, $available, $id]);
            } else {
                // Update without changing image
                $sql = "UPDATE food_items SET name=?, description=?, price=?, category=?, 
                        available=? WHERE id=?";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$name, $description, $price, $category, $available, $id]);
            }
            
            $message = "Food item updated successfully";
        }
    }
}

// Get item for editing
$edit_item = null;
if(isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM food_items WHERE id = ?");
    $stmt->execute([$id]);
    $edit_item = $stmt->fetch();
}

// Get all food items
$stmt = $pdo->query("SELECT * FROM food_items ORDER BY category, name");
$items = $stmt->fetchAll();

// Get unique categories for filter
$stmt = $pdo->query("SELECT DISTINCT category FROM food_items ORDER BY category");
$categories = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Menu - Food Delivery Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .admin-container {
            display: flex;
            min-height: 100vh;
        }
        
        .sidebar {
            width: 250px;
            background: #333;
            color: white;
            padding: 1rem;
        }
        
        .sidebar h2 {
            text-align: center;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid #555;
        }
        
        .sidebar ul {
            list-style: none;
        }
        
        .sidebar ul li {
            margin-bottom: 1rem;
        }
        
        .sidebar ul li a {
            color: white;
            text-decoration: none;
            padding: 0.75rem 1rem;
            display: block;
            border-radius: 4px;
        }
        
        .sidebar ul li a:hover,
        .sidebar ul li a.active {
            background: #ff6b6b;
        }
        
        .main-content {
            flex: 1;
            background: #f4f4f4;
            padding: 2rem;
        }
        
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }
        
        .btn-add {
            background: #28a745;
            color: white;
            padding: 0.75rem 1.5rem;
            text-decoration: none;
            border-radius: 4px;
        }
        
        .btn-add:hover {
            background: #218838;
        }
        
        .message {
            padding: 1rem;
            border-radius: 4px;
            margin-bottom: 1rem;
        }
        
        .success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        /* Form Styles */
        .item-form {
            background: white;
            padding: 2rem;
            border-radius: 8px;
            margin-bottom: 2rem;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
        }
        
        .form-group {
            margin-bottom: 1rem;
        }
        
        .form-group.full-width {
            grid-column: span 2;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: bold;
        }
        
        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #ddd;
            border-radius: 4px;
        }
        
        .form-group input:focus,
        .form-group textarea:focus,
        .form-group select:focus {
            outline: none;
            border-color: #ff6b6b;
        }
        
        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .checkbox-group input {
            width: auto;
        }
        
        .form-actions {
            display: flex;
            gap: 1rem;
            justify-content: flex-end;
            margin-top: 1rem;
        }
        
        /* Table Styles */
        .items-table {
            width: 100%;
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .items-table th,
        .items-table td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        
        .items-table th {
            background: #f8f8f8;
            font-weight: bold;
        }
        
        .items-table tr:last-child td {
            border-bottom: none;
        }
        
        .item-image {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 4px;
        }
        
        .status-badge {
            padding: 0.25rem 0.5rem;
            border-radius: 3px;
            font-size: 0.85rem;
            font-weight: bold;
        }
        
        .status-available {
            background: #d4edda;
            color: #155724;
        }
        
        .status-unavailable {
            background: #f8d7da;
            color: #721c24;
        }
        
        .action-btns {
            display: flex;
            gap: 0.5rem;
        }
        
        .btn-edit {
            background: #ffc107;
            color: #333;
            padding: 0.4rem 0.8rem;
            text-decoration: none;
            border-radius: 4px;
            font-size: 0.85rem;
        }
        
        .btn-delete {
            background: #dc3545;
            color: white;
            padding: 0.4rem 0.8rem;
            text-decoration: none;
            border-radius: 4px;
            font-size: 0.85rem;
        }
        
        .btn-edit:hover {
            background: #e0a800;
        }
        
        .btn-delete:hover {
            background: #c82333;
        }
        
        .category-filter {
            margin-bottom: 1rem;
            padding: 1rem;
            background: white;
            border-radius: 8px;
        }
        
        @media (max-width: 768px) {
            .form-grid {
                grid-template-columns: 1fr;
            }
            
            .form-group.full-width {
                grid-column: span 1;
            }
            
            .items-table {
                font-size: 0.9rem;
            }
            
            .action-btns {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <!-- Sidebar -->
        <div class="sidebar">
            <h2>Food Delivery Admin</h2>
            <ul>
                <li><a href="dashboard.php">Dashboard</a></li>
                <li><a href="orders.php">Manage Orders</a></li>
                <li><a href="menu.php" class="active">Manage Menu</a></li>
                <li><a href="logout.php">Logout</a></li>
            </ul>
        </div>
        
        <!-- Main Content -->
        <div class="main-content">
            <div class="header">
                <h1>Manage Menu</h1>
                <a href="menu.php" class="btn-add">+ Add New Item</a>
            </div>
            
            <?php if($message): ?>
                <div class="message success"><?php echo $message; ?></div>
            <?php endif; ?>
            
            <?php if($error): ?>
                <div class="message error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <!-- Add/Edit Form -->
            <div class="item-form">
                <h2><?php echo $edit_item ? 'Edit Item' : 'Add New Item'; ?></h2>
                
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="<?php echo $edit_item ? 'edit' : 'add'; ?>">
                    <?php if($edit_item): ?>
                        <input type="hidden" name="item_id" value="<?php echo $edit_item['id']; ?>">
                    <?php endif; ?>
                    
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="name">Item Name *</label>
                            <input type="text" id="name" name="name" required 
                                   value="<?php echo $edit_item ? htmlspecialchars($edit_item['name']) : ''; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="category">Category *</label>
                            <select id="category" name="category" required>
                                <option value="">Select Category</option>
                                <option value="Pizza" <?php echo ($edit_item && $edit_item['category'] == 'Pizza') ? 'selected' : ''; ?>>Pizza</option>
                                <option value="Burgers" <?php echo ($edit_item && $edit_item['category'] == 'Burgers') ? 'selected' : ''; ?>>Burgers</option>
                                <option value="Sides" <?php echo ($edit_item && $edit_item['category'] == 'Sides') ? 'selected' : ''; ?>>Sides</option>
                                <option value="Salads" <?php echo ($edit_item && $edit_item['category'] == 'Salads') ? 'selected' : ''; ?>>Salads</option>
                                <option value="Beverages" <?php echo ($edit_item && $edit_item['category'] == 'Beverages') ? 'selected' : ''; ?>>Beverages</option>
                                <option value="Desserts" <?php echo ($edit_item && $edit_item['category'] == 'Desserts') ? 'selected' : ''; ?>>Desserts</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="price">Price (ETB) *</label>
                            <input type="number" id="price" name="price" step="0.01" min="0" required 
                                   value="<?php echo $edit_item ? $edit_item['price'] : ''; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="image">Image</label>
                            <input type="file" id="image" name="image" accept="image/*">
                            <?php if($edit_item && $edit_item['image_path']): ?>
                                <p>Current: <?php echo $edit_item['image_path']; ?></p>
                            <?php endif; ?>
                        </div>
                        
                        <div class="form-group full-width">
                            <label for="description">Description</label>
                            <textarea id="description" name="description" rows="3"><?php echo $edit_item ? htmlspecialchars($edit_item['description']) : ''; ?></textarea>
                        </div>
                        
                        <div class="form-group full-width">
                            <div class="checkbox-group">
                                <input type="checkbox" id="available" name="available" <?php echo (!$edit_item || $edit_item['available']) ? 'checked' : ''; ?>>
                                <label for="available">Available for ordering</label>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <?php if($edit_item): ?>
                            <a href="menu.php" class="btn">Cancel</a>
                        <?php endif; ?>
                        <button type="submit" class="btn" style="background: #ff6b6b; color: white;">
                            <?php echo $edit_item ? 'Update Item' : 'Add Item'; ?>
                        </button>
                    </div>
                </form>
            </div>
            
            <!-- Items List -->
            <h2>Menu Items</h2>
            
            <table class="items-table">
                <thead>
                    <tr>
                        <th>Image</th>
                        <th>Name</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($items as $item): ?>
                    <tr>
                        <td>
                            <?php if($item['image_path']): ?>
                                <img src="../assets/images/<?php echo htmlspecialchars($item['image_path']); ?>" 
                                     alt="<?php echo htmlspecialchars($item['name']); ?>" class="item-image">
                            <?php else: ?>
                                <div style="width: 60px; height: 60px; background: #ddd; border-radius: 4px; display: flex; align-items: center; justify-content: center; font-size: 0.8rem; color: #666;">
                                    No Image
                                </div>
                            <?php endif; ?>
                        </td>
                        <td><?php echo htmlspecialchars($item['name']); ?></td>
                        <td><?php echo htmlspecialchars($item['category']); ?></td>
                        <td>ETB <?php echo number_format($item['price'], 2); ?></td>
                        <td>
                            <span class="status-badge status-<?php echo $item['available'] ? 'available' : 'unavailable'; ?>">
                                <?php echo $item['available'] ? 'Available' : 'Unavailable'; ?>
                            </span>
                        </td>
                        <td>
                            <div class="action-btns">
                                <a href="menu.php?edit=<?php echo $item['id']; ?>" class="btn-edit">Edit</a>
                                <a href="menu.php?delete=<?php echo $item['id']; ?>" 
                                   class="btn-delete" 
                                   onclick="return confirm('Are you sure you want to delete this item?')">Delete</a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>