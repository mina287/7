<?php
// 1. الاتصال الآمن بقاعدة البيانات باستخدام PDO
$host = 'localhost';
$dbname = 'retailpro_inventory';
$username = 'root';
$password = ''; 

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

$message = '';
$msg_class = '';

// 2. معالجة إضافة منتج جديد (Create) مع التحقق من البيانات (Validation)
if (isset($_POST['add_product'])) {
    $name = trim($_POST['product_name']);
    $category = trim($_POST['category']);
    $price = trim($_POST['price']);
    $stock = trim($_POST['stock_quantity']);
    $supplier = trim($_POST['supplier']);

    if (empty($name) || empty($category) || $price === '' || $stock === '' || empty($supplier)) {
        $message = "All fields are required!";
        $msg_class = "alert-danger";
    } elseif (!is_numeric($price) || $price < 0 || !is_numeric($stock) || $stock < 0) {
        $message = "Price and Stock Quantity must be valid positive numbers.";
        $msg_class = "alert-danger";
    } else {
        $sql = "INSERT INTO products (product_name, category, price, stock_quantity, supplier) 
                VALUES (:name, :category, :price, :stock, :supplier)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            'name' => $name,
            'category' => $category,
            'price' => $price,
            'stock' => $stock,
            'supplier' => $supplier
        ]);
        $message = "Product added successfully!";
        $msg_class = "alert-success";
    }
}

// 3. معالجة عملية الحذف (Delete) مع التأكيد
if (isset($_GET['delete_id'])) {
    $id = $_GET['delete_id'];
    $sql = "DELETE FROM products WHERE product_id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['id' => $id]);
    $message = "Product discontinued and removed from inventory.";
    $msg_class = "alert-success";
}

// 4. ميزة الفلترة حسب الفئة (Category Filtering) واستعلام العرض (Read)
$selected_category = isset($_GET['filter_category']) ? trim($_GET['filter_category']) : '';

if ($selected_category != '') {
    $sql = "SELECT * FROM products WHERE category = :category ORDER BY product_id DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['category' => $selected_category]);
} else {
    $sql = "SELECT * FROM products ORDER BY product_id DESC";
    $stmt = $pdo->query($sql);
}
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// جلب الفئات الفريدة الموجودة في المخزن لتغذية قائمة الفلترة ديناميكيًا
$categories_stmt = $pdo->query("SELECT DISTINCT category FROM products");
$categories = $categories_stmt->fetchAll(PDO::FETCH_COLUMN);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RetailPro Store - Inventory Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light py-5">

    <div class="container-fluid px-4">
        <h2 class="text-center text-dark fw-bold mb-4">🏬 RetailPro Inventory Management</h2>

        <?php if ($message != ''): ?>
            <div class="alert <?php echo $msg_class; ?> text-center shadow-sm" role="alert">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <div class="row g-4">
            <div class="col-xl-4 col-lg-5">
                <div class="card shadow-sm p-4 border-0 rounded-3 bg-white">
                    <h4 class="text-primary border-bottom pb-2 mb-3">Add Product Details</h4>
                    <form method="POST" action="index.php">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Product Name</label>
                            <input type="text" name="product_name" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Category</label>
                            <input type="text" name="category" class="form-control" placeholder="e.g., Electronics, Furniture" required>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold">Price ($)</label>
                                <input type="number" step="0.01" name="price" class="form-control" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold">Stock Quantity</label>
                                <input type="number" name="stock_quantity" class="form-control" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Supplier Name</label>
                            <input type="text" name="supplier" class="form-control" required>
                        </div>
                        <button type="submit" name="add_product" class="btn btn-primary w-100 py-2 fw-bold">Add to Inventory</button>
                    </form>
                </div>
            </div>

            <div class="col-xl-8 col-lg-7">
                <div class="card shadow-sm p-4 border-0 rounded-3 bg-white">
                    
                    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center border-bottom pb-2 mb-3 gap-3">
                        <h4 class="text-secondary mb-0">Product Catalog</h4>
                        
                        <form method="GET" action="index.php" class="d-flex gap-2">
                            <select name="filter_category" class="form-select form-select-sm" style="min-width: 160px;">
                                <option value="">All Categories</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo htmlspecialchars($cat); ?>" <?php if($selected_category == $cat) echo 'selected'; ?>>
                                        <?php echo htmlspecialchars($cat); ?>
                                    </option>
                                <?php endforeach; ?> </select>
                            <button type="submit" class="btn btn-secondary btn-sm">Filter</button>
                        </form>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-dark">
                                <tr>
                                    <th>ID</th>
                                    <th>Product Name</th>
                                    <th>Category</th>
                                    <th>Price</th>
                                    <th>Stock</th>
                                    <th>Supplier</th>
                                    <th class="text-center">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($products) > 0): ?>
                                    <?php foreach ($products as $product): 
                                        $is_low_stock = $product['stock_quantity'] < 5;
                                        $stock_badge = $is_low_stock ? 'bg-danger' : 'bg-success';
                                    ?>
                                        <tr style="<?php if($is_low_stock) echo 'background-color: #fff3cd;'; ?>">
                                            <td>#<?php echo htmlspecialchars($product['product_id']); ?></td>
                                            <td class="fw-bold"><?php echo htmlspecialchars($product['product_name']); ?></td>
                                            <td><span class="badge bg-secondary"><?php echo htmlspecialchars($product['category']); ?></span></td>
                                            <td class="fw-semibold">$<?php echo number_format($product['price'], 2); ?></td>
                                            <td>
                                                <span class="badge <?php echo $stock_badge; ?> px-2 py-1.5">
                                                    <?php echo htmlspecialchars($product['stock_quantity']); ?>
                                                </span>
                                                <?php if($is_low_stock): ?>
                                                    <small class="text-danger d-block fw-bold" style="font-size: 11px;">Low Stock!</small>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo htmlspecialchars($product['supplier']); ?></td>
                                            <td class="text-center">
                                                <a href="index.php?delete_id=<?php echo $product['product_id']; ?>" 
                                                   class="btn btn-outline-danger btn-sm"
                                                   onclick="return confirm('Are you sure this product is discontinued?');">
                                                   Remove
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="7" class="text-center text-muted py-4">No products found in the inventory.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                </div>
            </div>
        </div>
    </div>

</body>
</html>