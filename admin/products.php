<?php
require_once '../config/db_connect.php';
require_once 'includes/auth.php';
// Allow Admin, Manager, Staff (case-insensitive)
enforce_roles(['admin','manager','staff']);

// Handle product actions (add, edit, delete)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add_product':
                $name = mysqli_real_escape_string($conn, $_POST['name']);
                $description = mysqli_real_escape_string($conn, $_POST['description']);
                $price = floatval($_POST['price']);
                $stock = intval($_POST['stock']);
                $category = mysqli_real_escape_string($conn, $_POST['category']);
                
                // Handle image upload
                $image_path = null;
                if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                    $upload_dir = '../uploads/images/';
                    $file_extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
                    $new_filename = 'product_' . time() . '.' . $file_extension;
                    $upload_path = $upload_dir . $new_filename;
                    
                    if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
                        $image_path = 'uploads/images/' . $new_filename;
                    }
                }
                
                $sql = "INSERT INTO products (product_name, description, price, stock_level, product_category, image_path, created_at) 
                        VALUES (?, ?, ?, ?, ?, ?, NOW())";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, "ssdiss", $name, $description, $price, $stock, $category, $image_path);
                
                if (mysqli_stmt_execute($stmt)) {
                    $success_message = "Product added successfully!";
                } else {
                    $error_message = "Error adding product: " . mysqli_error($conn);
                }
                break;
                
            case 'edit_product':
                $product_id = intval($_POST['product_id']);
                $name = mysqli_real_escape_string($conn, $_POST['name']);
                $description = mysqli_real_escape_string($conn, $_POST['description']);
                $price = floatval($_POST['price']);
                $stock = intval($_POST['stock']);
                $category = mysqli_real_escape_string($conn, $_POST['category']);
                
                // Handle image upload
                $image_update = "";
                $image_param = "";
                if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                    $upload_dir = '../uploads/images/';
                    $file_extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
                    $new_filename = 'product_' . time() . '.' . $file_extension;
                    $upload_path = $upload_dir . $new_filename;
                    
                    if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
                        $image_update = ", image_path = ?";
                        $image_param = 'uploads/images/' . $new_filename;
                    }
                }
                
                $sql = "UPDATE products SET product_name = ?, description = ?, price = ?, stock_level = ?, product_category = ?, updated_at = NOW() $image_update WHERE product_id = ?";
                $stmt = mysqli_prepare($conn, $sql);
                
                if ($image_param) {
                    mysqli_stmt_bind_param($stmt, "ssdissi", $name, $description, $price, $stock, $category, $image_param, $product_id);
                } else {
                    mysqli_stmt_bind_param($stmt, "ssdisi", $name, $description, $price, $stock, $category, $product_id);
                }
                
                if (mysqli_stmt_execute($stmt)) {
                    $success_message = "Product updated successfully!";
                } else {
                    $error_message = "Error updating product: " . mysqli_error($conn);
                }
                break;
                
            case 'delete_product':
                $product_id = intval($_POST['product_id']);
                
                // Get the image path before deletion to remove the file
                $sql = "SELECT image_path FROM products WHERE product_id = ?";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, "i", $product_id);
                mysqli_stmt_execute($stmt);
                $result = mysqli_stmt_get_result($stmt);
                $product = mysqli_fetch_assoc($result);
                
                // Delete the product
                $sql = "DELETE FROM products WHERE product_id = ?";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, "i", $product_id);
                
                if (mysqli_stmt_execute($stmt)) {
                    // Remove image file if exists
                    if ($product['image_path'] && file_exists('../' . $product['image_path'])) {
                        unlink('../' . $product['image_path']);
                    }
                    $success_message = "Product deleted successfully!";
                } else {
                    $error_message = "Error deleting product: " . mysqli_error($conn);
                }
                break;
        }
    }
}

// Get all products
$sql = "SELECT * FROM products ORDER BY created_at DESC";
$products_result = mysqli_query($conn, $sql);

// Get categories for filter
$categories_sql = "SELECT DISTINCT product_category FROM products WHERE product_category IS NOT NULL AND product_category != ''";
$categories_result = mysqli_query($conn, $categories_sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Products Management - Bethel Garments Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="../assets/css/admin.css">
    <link rel="stylesheet" href="../assets/css/admin-products.css">
</head>
<body>
    <div class="admin-wrapper">
        <?php include 'includes/sidebar.php'; ?>
        
        <div class="admin-content">
            <?php include 'includes/header.php'; ?>
            
            <div class="content-wrapper">
                <div class="page-header">
                    <h1>Products Management</h1>
                    <button class="btn btn-primary" onclick="showModal('addProductModal')">Add New Product</button>
                </div>
                
                <?php if (isset($success_message)): ?>
                    <div class="alert alert-success"><?php echo $success_message; ?></div>
                <?php endif; ?>
                
                <?php if (isset($error_message)): ?>
                    <div class="alert alert-error"><?php echo $error_message; ?></div>
                <?php endif; ?>
                
                <!-- Filters -->
                <div class="filters">
                    <input type="text" id="searchProducts" placeholder="Search products..." onkeyup="filterTable('productsTable', this.value, 1)">
                    
                    <select id="categoryFilter" onchange="filterByCategory()">
                        <option value="">All Categories</option>
                        <?php while ($category = mysqli_fetch_assoc($categories_result)): ?>
                            <option value="<?php echo htmlspecialchars($category['product_category']); ?>">
                                <?php echo htmlspecialchars($category['product_category']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <!-- Products Table -->
                <div class="table-container">
                    <table class="data-table" id="productsTable">
                        <thead>
                            <tr>
                                <th>Image</th>
                                <th>Product Name</th>
                                <th>Category</th>
                                <th>Price</th>
                                <th>Stock</th>
                                <th>Date Added</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($product = mysqli_fetch_assoc($products_result)): ?>
                                <tr>
                                    <td>
                                        <?php if ($product['image_path']): ?>
                                            <img src="../<?php echo htmlspecialchars($product['image_path']); ?>" 
                                                 alt="Product Image" class="product-image">
                                        <?php else: ?>
                                            <div class="product-image product-image--placeholder">No Image</div>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($product['product_name']); ?></td>
                                    <td><?php echo htmlspecialchars($product['product_category'] ?? 'Uncategorized'); ?></td>
                                    <td>₦<?php echo number_format($product['price'], 2); ?></td>
                                    <td>
                                        <span class="stock-level <?php echo $product['stock_level'] < 10 ? 'low' : 'normal'; ?>">
                                            <?php echo $product['stock_level']; ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('M j, Y', strtotime($product['created_at'])); ?></td>
                                    <td>
                                        <button class="btn btn-sm btn-secondary" onclick="editProduct(<?php echo $product['product_id']; ?>)">Edit</button>
                                        <form method="POST" class="inline confirm-delete-form">
                                            <input type="hidden" name="action" value="delete_product">
                                            <input type="hidden" name="product_id" value="<?php echo $product['product_id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Add Product Modal -->
    <div id="addProductModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Add New Product</h2>
                <span class="close" onclick="closeModal('addProductModal')">&times;</span>
            </div>
            <form method="POST" enctype="multipart/form-data" class="product-form">
                <input type="hidden" name="action" value="add_product">
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="name">Product Name *</label>
                        <input type="text" id="name" name="name" required>
                    </div>
                    <div class="form-group">
                        <label for="category">Category</label>
                        <input type="text" id="category" name="category" placeholder="e.g., Bed Sheets, Pillowcases">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea id="description" name="description" rows="3"></textarea>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="price">Price *</label>
                        <input type="number" id="price" name="price" step="0.01" min="0" required>
                    </div>
                    <div class="form-group">
                        <label for="stock">Stock Quantity *</label>
                        <input type="number" id="stock" name="stock" min="0" required>
                    </div>
                    <div class="form-group">
                        <label for="status">Status</label>
                        <select id="status" name="status">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="image">Product Image</label>
                    <div class="file-upload">
                        <input type="file" id="image" name="image" accept="image/*" onchange="previewImage(this, 'addImagePreview')">
                        <label for="image" class="file-upload-btn">Choose Image</label>
                    </div>
                    <img id="addImagePreview" class="image-preview hidden">
                </div>
                
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('addProductModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add Product</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Edit Product Modal -->
    <div id="editProductModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Edit Product</h2>
                <span class="close" onclick="closeModal('editProductModal')">&times;</span>
            </div>
            <form method="POST" enctype="multipart/form-data" class="product-form" id="editProductForm">
                <input type="hidden" name="action" value="edit_product">
                <input type="hidden" name="product_id" id="editProductId">
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="editName">Product Name *</label>
                        <input type="text" id="editName" name="name" required>
                    </div>
                    <div class="form-group">
                        <label for="editCategory">Category</label>
                        <input type="text" id="editCategory" name="category">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="editDescription">Description</label>
                    <textarea id="editDescription" name="description" rows="3"></textarea>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="editPrice">Price *</label>
                        <input type="number" id="editPrice" name="price" step="0.01" min="0" required>
                    </div>
                    <div class="form-group">
                        <label for="editStock">Stock Quantity *</label>
                        <input type="number" id="editStock" name="stock" min="0" required>
                    </div>
                    <div class="form-group">
                        <label for="editStatus">Status</label>
                        <select id="editStatus" name="status">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                            <option value="out_of_stock">Out of Stock</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="editImage">Product Image</label>
                    <div class="file-upload">
                        <input type="file" id="editImage" name="image" accept="image/*" onchange="previewImage(this, 'editImagePreview')">
                        <label for="editImage" class="file-upload-btn">Choose New Image</label>
                    </div>
                    <img id="editImagePreview" class="image-preview hidden">
                    <div id="currentImage"></div>
                </div>
                
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('editProductModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Product</button>
                </div>
            </form>
        </div>
    </div>
    
    <script src="../assets/js/admin.js"></script>
    <script src="../assets/js/products-page.js"></script>
    
    
</body>
</html>
