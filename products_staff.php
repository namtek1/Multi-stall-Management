<?php
session_start();

// ================== STAFF CHECK ==================
if (!isset($_SESSION['staff_id'])) {
    header("Location: staff_login.php");
    exit;
}

$user_id = $_SESSION['staff_id']; // Use staff_id


// ================== DATABASE CONNECTION ==================
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "retail_management";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$user_id = $_SESSION['staff_id'];


// ================== GET STAFF LOCATION ==================
$stmt = $conn->prepare("SELECT location_id, username, role FROM users WHERE user_id=?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($location_id, $username, $role);
$stmt->fetch();
$stmt->close();

// Ensure the user is a staff
if ($role !== 'staff') {
    die("Access denied: Only staff can access this page.");
}

// ================== PROCESS SALE ==================
$message = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['sell_product'])) {
    $stock_id = intval($_POST['stock_id']);
    $quantity = intval($_POST['quantity']);

    if ($quantity > 0) {
        // Get product info
        $stmt = $conn->prepare("SELECT product_id, quantity FROM stock WHERE stock_id=? AND location_id=?");
        $stmt->bind_param("ii", $stock_id, $location_id);
        $stmt->execute();
        $stmt->bind_result($product_id, $current_qty);
        $stmt->fetch();
        $stmt->close();

        if ($quantity <= $current_qty) {
            // Deduct stock
            $stmt = $conn->prepare("UPDATE stock SET quantity = quantity - ? WHERE stock_id=?");
            $stmt->bind_param("ii", $quantity, $stock_id);
            $stmt->execute();
            $stmt->close();

            // Get product price
            $stmt = $conn->prepare("SELECT price FROM products WHERE product_id=?");
            $stmt->bind_param("i", $product_id);
            $stmt->execute();
            $stmt->bind_result($price);
            $stmt->fetch();
            $stmt->close();

            $total_amount = $price * $quantity;

            // Insert into sales
            $stmt = $conn->prepare("INSERT INTO sales (location_id, user_id, total_amount) VALUES (?, ?, ?)");
            $stmt->bind_param("iid", $location_id, $user_id, $total_amount);
            $stmt->execute();
            $sale_id = $stmt->insert_id;
            $stmt->close();

            // Insert into sale_items
            $stmt = $conn->prepare("INSERT INTO sale_items (sale_id, product_id, quantity, unit_price) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("iiid", $sale_id, $product_id, $quantity, $price);
            $stmt->execute();
            $stmt->close();

            $message = "Sale recorded successfully!";
        } else {
            $message = "Not enough stock available!";
        }
    } else {
        $message = "Quantity must be greater than zero!";
    }
}

// ================== SEARCH / FILTER ==================
$search_name = isset($_GET['search_name']) ? trim($_GET['search_name']) : "";
$search_category = isset($_GET['search_category']) ? trim($_GET['search_category']) : "";

// Fetch products for staff location
$query = "SELECT s.stock_id, p.product_id, p.product_name, p.sku, p.category, p.price, s.quantity
          FROM stock s 
          JOIN products p ON s.product_id=p.product_id
          WHERE s.location_id=?";
$params = [$location_id];
$types = "i";

if ($search_name) {
    $query .= " AND p.product_name LIKE ?";
    $search_name_wild = "%$search_name%";
    $params[] = $search_name_wild;
    $types .= "s";
}

if ($search_category) {
    $query .= " AND p.category LIKE ?";
    $search_category_wild = "%$search_category%";
    $params[] = $search_category_wild;
    $types .= "s";
}

$query .= " ORDER BY p.product_name ASC";

$stmt = $conn->prepare($query);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Staff Products</title>
<style>
body { font-family:"Poppins",sans-serif; background:#0a0f2c; color:white; padding:30px; }
.container { background: rgba(255,255,255,0.1); padding:20px; border-radius:15px; max-width:1000px; margin:auto; }
h2 { color: orange; margin-bottom:15px; text-align: center;}
table { width:100%; border-collapse: collapse; margin-bottom:20px; }
th, td { padding:10px; text-align:left; border-bottom: 1px solid rgba(255,255,255,0.2); }
input[type="number"] { padding:6px; border-radius:6px; border:none; width:70px; background: rgba(255,255,255,0.15); color:white; }
button { padding:6px 12px; border:none; border-radius:6px; cursor:pointer; font-weight:bold; transition:0.3s; }
button:hover { opacity:0.8; }
.message { color: #00ff99; margin-bottom:15px; }
form.search-form { margin-bottom:20px; display:flex; gap:10px; flex-wrap:wrap; }
input.search { width:auto; flex:1; padding:6px; border-radius:6px; border:none; background: rgba(255,255,255,0.15); color:white; }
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
</style>
</head>
<body>

<a href="staff_dashboard.php" class="home-link">← Dashboard</a>

<div class="container">
<h2>Welcome, <?php echo htmlspecialchars($username); ?> - Products at Your Location</h2>

<?php if($message) echo "<div class='message'>".$message."</div>"; ?>

<!-- Search / Filter -->
<form method="GET" class="search-form">
    <input type="text" name="search_name" class="search" placeholder="Search Name" value="<?php echo htmlspecialchars($search_name); ?>">
    <input type="text" name="search_category" class="search" placeholder="Search Category" value="<?php echo htmlspecialchars($search_category); ?>">
    <button type="submit">Search</button>
</form>

<table>
    <thead>
        <tr>
            <th>Product Name</th>
            <th>SKU</th>
            <th>Category</th>
            <th>Price</th>
            <th>Available Stock</th>
            <th>Sell Quantity</th>
            <th>Action</th>
        </tr>
    </thead>
    <tbody>
    <?php while($row = $result->fetch_assoc()): ?>
        <tr>
            <td><?php echo htmlspecialchars($row['product_name']); ?></td>
            <td><?php echo htmlspecialchars($row['sku']); ?></td>
            <td><?php echo htmlspecialchars($row['category']); ?></td>
            <td><?php echo number_format($row['price'],2); ?></td>
            <td><?php echo $row['quantity']; ?></td>
            <td>
                <form method="POST" style="display:flex; gap:5px;">
                    <input type="hidden" name="stock_id" value="<?php echo $row['stock_id']; ?>">
                    <input type="number" name="quantity" min="1" max="<?php echo $row['quantity']; ?>" value="1">
                    <button type="submit" name="sell_product">Sell</button>
                </form>
            </td>
        </tr>
    <?php endwhile; ?>
    </tbody>
</table>
</div>

</body>
</html>
<?php $conn->close(); ?>
