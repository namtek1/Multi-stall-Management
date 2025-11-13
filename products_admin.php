<?php
session_start();

// ================== DATABASE CONNECTION ==================
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "retail_management";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$message = "";

// ================== ADD NEW PRODUCT ==================
if (isset($_POST['add_product'])) {
    $product_name = trim($_POST['product_name']);
    $sku = trim($_POST['sku']);
    $category = trim($_POST['category']);
    $price = floatval($_POST['price']);

    if ($product_name && $price >= 0) {
        $stmt = $conn->prepare("INSERT INTO products (product_name, sku, category, price) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("sssd", $product_name, $sku, $category, $price);
        if ($stmt->execute()) {
            $product_id = $stmt->insert_id;

            // Initialize stock for all locations
            $locations = $conn->query("SELECT location_id FROM locations");
            while ($loc = $locations->fetch_assoc()) {
                $stmt_stock = $conn->prepare("INSERT INTO stock (product_id, location_id, quantity) VALUES (?, ?, 0)");
                $stmt_stock->bind_param("ii", $product_id, $loc['location_id']);
                $stmt_stock->execute();
                $stmt_stock->close();
            }

            $message = "Product added successfully!";
        } else {
            $message = "Could not add product.";
        }
        $stmt->close();
    } else {
        $message = "Product name and price are required.";
    }
}

// ================== DELETE PRODUCT ==================
if (isset($_GET['delete'])) {
    $delete_id = intval($_GET['delete']);

    $conn->query("DELETE FROM sale_items WHERE product_id=$delete_id");
    $conn->query("DELETE FROM stock_transfers WHERE product_id=$delete_id");
    $conn->query("DELETE FROM stock WHERE product_id=$delete_id");
    $conn->query("DELETE FROM products WHERE product_id=$delete_id");

    $message = "Product deleted successfully!";
}

// ================== UPDATE INLINE ==================
if (isset($_POST['update'])) {
    foreach ($_POST['price'] as $product_id => $price) {
        $stmt = $conn->prepare("UPDATE products SET price=? WHERE product_id=?");
        $stmt->bind_param("di", $price, $product_id);
        $stmt->execute();
        $stmt->close();
    }
    foreach ($_POST['stock'] as $stock_id => $qty) {
        $stmt = $conn->prepare("UPDATE stock SET quantity=? WHERE stock_id=?");
        $stmt->bind_param("ii", $qty, $stock_id);
        $stmt->execute();
        $stmt->close();
    }
    $message = "Updates saved successfully!";
}

// ================== SEARCH ==================
$search_name = isset($_GET['search_name']) ? trim($_GET['search_name']) : "";
$search_category = isset($_GET['search_category']) ? trim($_GET['search_category']) : "";

// ================== LOCATIONS ==================
$locations = $conn->query("SELECT * FROM locations ORDER BY location_name ASC");
$location_tabs = [];
while ($row = $locations->fetch_assoc()) $location_tabs[] = $row;

$active_location_id = isset($_GET['location_id']) ? intval($_GET['location_id']) : ($location_tabs[0]['location_id'] ?? 0);

// ================== PRODUCTS FOR ACTIVE LOCATION ==================
$query = "
    SELECT p.*, s.stock_id, s.quantity, l.location_name 
    FROM products p
    LEFT JOIN stock s ON p.product_id = s.product_id
    LEFT JOIN locations l ON s.location_id = l.location_id
    WHERE s.location_id = $active_location_id
";

if ($search_name) $query .= " AND p.product_name LIKE '%" . $conn->real_escape_string($search_name) . "%'";
if ($search_category) $query .= " AND p.category LIKE '%" . $conn->real_escape_string($search_category) . "%'";
$query .= " ORDER BY p.product_id DESC";

$result = $conn->query($query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Products</title>
<style>
body { font-family:"Poppins",sans-serif; background:#0a0f2c; color:white; padding:30px; }
.container { background: rgba(255,255,255,0.1); padding:20px; border-radius:15px; max-width:1200px; margin:auto; }
h2 { color: orange; margin-bottom:15px; text-align: center;}
table { width:100%; border-collapse: collapse; margin-bottom:20px; }
th, td { padding:10px; text-align:left; border-bottom: 1px solid rgba(255,255,255,0.2); }
tr.low-stock { background-color: rgba(255,0,0,0.2); }
input[type="number"], input[type="text"] { padding:6px; border-radius:6px; border:none; width:100%; background: rgba(255,255,255,0.15); color:white; }
button { padding:6px 12px; border:none; border-radius:6px; cursor:pointer; font-weight:bold; transition:0.3s; }
button:hover { opacity:0.8; }
.add-btn { background:orange; color:#001f3f; text-align: center;}
.delete-btn { background:red; color:white; }
.update-btn { background:gold; color:#001f3f; text-align: center;}
.message { color: #00ff99; margin-bottom:15px; }
form { margin-bottom:20px; display:flex; gap:10px; flex-wrap:wrap; }
input.search { width:auto; flex:1; }

.tabs { display:flex; gap:10px; margin-bottom:20px; flex-wrap:wrap; }
.tab {
  padding:8px 16px;
  border-radius:8px;
  background: rgba(255,255,255,0.15);
  color:white;
  text-decoration:none;
  transition:0.3s;
}
.tab.active { background:orange; color:#001f3f; font-weight:bold; }
.tab:hover { background:rgba(255,255,255,0.3); }
.home-link {
  position: fixed;
  top: 20px;
  left: 20px;
  background: rgba(255,255,255,0.15);
  padding: 8px 14px;
  border-radius: 20px;
  color: white;
  text-decoration: none;
  font-weight: 600;
  transition: 0.3s;
}
.home-link:hover { background: rgba(255,255,255,0.3); transform: scale(1.05);}
@media(max-width:800px){table, th, td{font-size:0.85rem;}}
</style>
</head>
<body>

<a href="dashboard.html" class="home-link">← Dashboard</a>

<div class="container">
    <h2><b>Product Management</b></h2>
<?php if($message) echo "<div class='message'>".htmlspecialchars($message)."</div>"; ?>

<!-- Search / Filter -->
<form method="GET">
    <input type="hidden" name="location_id" value="<?php echo $active_location_id; ?>">
    <input type="text" name="search_name" class="search" placeholder="Search Name" value="<?php echo htmlspecialchars($search_name ?? ''); ?>">
    <input type="text" name="search_category" class="search" placeholder="Search Category" value="<?php echo htmlspecialchars($search_category ?? ''); ?>">
    <button type="submit" class="add-btn">Search</button>
</form>

<!-- Add Product -->
<form method="POST">
    <input type="text" name="product_name" placeholder="Product Name" required>
    <input type="text" name="sku" placeholder="SKU">
    <input type="text" name="category" placeholder="Category">
    <input type="number" step="0.01" name="price" placeholder="Price" required>
    <button type="submit" name="add_product" class="add-btn">Add Product</button>
</form>

 <br><br><br>   
    
<!-- Location Tabs -->
<div class="tabs">
<?php foreach($location_tabs as $loc): ?>
    <a href="?location_id=<?php echo $loc['location_id']; ?>" 
       class="tab <?php echo ($active_location_id == $loc['location_id']) ? 'active' : ''; ?>">
       <?php echo htmlspecialchars($loc['location_name']); ?>
    </a>
<?php endforeach; ?>
</div>

<form method="POST">
<table>
    <thead>
        <tr>
            <th>Product Name</th>
            <th>SKU</th>
            <th>Category</th>
            <th>Price</th>
            <th>Stock (<?php echo htmlspecialchars($location_tabs[array_search($active_location_id, array_column($location_tabs, 'location_id'))]['location_name']); ?>)</th>
            <th>Action</th>
        </tr>
    </thead>
    <tbody>
        <?php while($row = $result->fetch_assoc()): ?>
            <tr class="<?php echo ($row['quantity'] < 10) ? 'low-stock' : ''; ?>">
                <td><?php echo htmlspecialchars($row['product_name'] ?? ''); ?></td>
                <td><?php echo htmlspecialchars($row['sku'] ?? ''); ?></td>
                <td><?php echo htmlspecialchars($row['category'] ?? ''); ?></td>
                <td><input type="number" step="0.01" name="price[<?php echo $row['product_id']; ?>]" value="<?php echo $row['price'] ?? 0; ?>"></td>
                <td><input type="number" name="stock[<?php echo $row['stock_id'] ?? 0; ?>]" value="<?php echo $row['quantity'] ?? 0; ?>"></td>
                <td><a href="?delete=<?php echo $row['product_id']; ?>" class="delete-btn" onclick="return confirm('Delete product?')">Delete</a></td>
            </tr>
        <?php endwhile; ?>
    </tbody>
</table>
<button type="submit" name="update" class="update-btn">Save Changes</button>
</form>
</div>

</body>
</html>
<?php $conn->close(); ?>
