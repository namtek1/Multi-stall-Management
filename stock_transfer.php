<?php
// ================== DATABASE CONNECTION ==================
$servername = "localhost";
$username = "root"; // change if different
$password = "";     // change if different
$dbname = "retail_management";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$message = "";

// ================== FETCH PRODUCTS & LOCATIONS ==================
$products = $conn->query("SELECT * FROM products ORDER BY product_name ASC");
$locations = $conn->query("SELECT * FROM locations ORDER BY location_name ASC");

// ================== FORM SUBMISSION ==================
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $product_id = intval($_POST['product_id']);
    $from_location = intval($_POST['from_location']);
    $to_location = intval($_POST['to_location']);
    $quantity = intval($_POST['quantity']);
    $admin_id = 1; // Replace with $_SESSION['user_id'] in production

    if ($from_location === $to_location) {
        $message = "<p class='error'>From and To locations cannot be the same.</p>";
    } elseif ($quantity <= 0) {
        $message = "<p class='error'>Quantity must be greater than 0.</p>";
    } else {
        // Check available stock at source location
        $stmt = $conn->prepare("SELECT quantity FROM stock WHERE product_id=? AND location_id=?");
        $stmt->bind_param("ii", $product_id, $from_location);
        $stmt->execute();
        $stmt->bind_result($available_qty);
        $stmt->fetch();
        $stmt->close();

        if ($available_qty === null) {
            $message = "<p class='error'>No stock found for this product at the source location.</p>";
        } elseif ($available_qty < $quantity) {
            $message = "<p class='error'>Not enough stock in source location. Available: $available_qty</p>";
        } else {
            $conn->begin_transaction();
            try {
                // Deduct from source
                $stmt = $conn->prepare("UPDATE stock SET quantity = quantity - ? WHERE product_id=? AND location_id=?");
                $stmt->bind_param("iii", $quantity, $product_id, $from_location);
                $stmt->execute();
                $stmt->close();

                // Add to destination (if row exists, increment; else create new row)
                $stmt = $conn->prepare("
                    INSERT INTO stock (product_id, location_id, quantity) 
                    VALUES (?, ?, ?) 
                    ON DUPLICATE KEY UPDATE quantity = quantity + VALUES(quantity)
                ");
                $stmt->bind_param("iii", $product_id, $to_location, $quantity);
                $stmt->execute();
                $stmt->close();

                // Log transfer
                $stmt = $conn->prepare("
                    INSERT INTO stock_transfers (product_id, from_location_id, to_location_id, quantity, transferred_by) 
                    VALUES (?, ?, ?, ?, ?)
                ");
                $stmt->bind_param("iiiii", $product_id, $from_location, $to_location, $quantity, $admin_id);
                $stmt->execute();
                $stmt->close();

                $conn->commit();
                $message = "<p class='success'>Stock transferred successfully! ($quantity units)</p>";
            } catch (Exception $e) {
                $conn->rollback();
                $message = "<p class='error'>Transfer failed: " . htmlspecialchars($e->getMessage()) . "</p>";
            }
        }
    }
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Stock Transfer</title>
<style>
  * { margin:0; padding:0; box-sizing:border-box; font-family:"Poppins",sans-serif; }
  body {
    min-height: 100vh; display:flex; flex-direction:column; align-items:center; justify-content:center;
    background:#0a0f2c; overflow:hidden; color:white; position:relative; padding:70px 20px;
  }

  .bubble { position:absolute; bottom:-100px; background: rgba(255,165,0,0.4); border-radius:50%; animation:rise 10s infinite ease-in; }
  @keyframes rise { 0%{transform:translateY(0) scale(1);opacity:0.8}100%{transform:translateY(-110vh) scale(1.5);opacity:0} }
  .bubble:nth-child(1){left:10%;width:30px;height:30px;animation-delay:0s;}
  .bubble:nth-child(2){left:25%;width:50px;height:50px;animation-delay:2s;}
  .bubble:nth-child(3){left:40%;width:25px;height:25px;animation-delay:4s;}
  .bubble:nth-child(4){left:55%;width:60px;height:60px;animation-delay:1s;}
  .bubble:nth-child(5){left:70%;width:40px;height:40px;animation-delay:3s;}
  .bubble:nth-child(6){left:85%;width:20px;height:20px;animation-delay:5s;}

  .home-link{position:absolute;top:20px;right:20px;background:rgba(255,255,255,0.15);padding:8px 14px;border-radius:20px;color:white;text-decoration:none;font-weight:600;transition:0.3s;}
  .home-link:hover{background:rgba(255,255,255,0.3);transform:scale(1.05);}

  .container{
    z-index:10; background:rgba(255,255,255,0.1); padding:30px; border-radius:20px;
    box-shadow:0 4px 12px rgba(255,165,0,0.3); width:100%; max-width:500px; text-align:center;
  }

  h2{margin-bottom:20px; color:orange;}
  form{display:flex; flex-direction:column; gap:15px;}
  select,input[type="number"]{padding:10px; border:none; border-radius:8px; font-size:1rem; outline:none;}
  button{background-color:orange;color:#001f3f;font-weight:600;padding:10px;border:none;border-radius:8px;cursor:pointer;transition:all 0.3s;}
  button:hover{background-color:#ffb84d; transform:translateY(-3px);}
  .success{color:#00ff99; margin-top:10px;}
  .error{color:#ff6666; margin-top:10px;}
  footer{position:absolute;bottom:10px;width:100%;text-align:center;color:white;font-size:0.9rem;opacity:0.8;}
</style>
</head>
<body>
  <!-- Bubbles -->
  <div class="bubble"></div><div class="bubble"></div><div class="bubble"></div>
  <div class="bubble"></div><div class="bubble"></div><div class="bubble"></div>

  <a href="dashboard_admin.php" class="home-link">← Dashboard</a>

  <div class="container">
    <h2>Stock Transfer</h2>
    <?php echo $message; ?>
    <form method="POST">
      <select name="product_id" required>
        <option value="">Select Product</option>
        <?php while($p = $products->fetch_assoc()): ?>
          <option value="<?php echo $p['product_id']; ?>"><?php echo htmlspecialchars($p['product_name']); ?></option>
        <?php endwhile; ?>
      </select>
      <select name="from_location" required>
        <option value="">From Location</option>
        <?php while($l = $locations->fetch_assoc()): ?>
          <option value="<?php echo $l['location_id']; ?>"><?php echo htmlspecialchars($l['location_name']); ?></option>
        <?php endwhile; ?>
      </select>
      <?php
        $conn2 = new mysqli($servername,$username,$password,$dbname);
        $locations2 = $conn2->query("SELECT * FROM locations ORDER BY location_name ASC");
      ?>
      <select name="to_location" required>
        <option value="">To Location</option>
        <?php while($l2 = $locations2->fetch_assoc()): ?>
          <option value="<?php echo $l2['location_id']; ?>"><?php echo htmlspecialchars($l2['location_name']); ?></option>
        <?php endwhile; ?>
      </select>
      <input type="number" name="quantity" placeholder="Quantity" min="1" required />
      <button type="submit">Transfer Stock</button>
    </form>
  </div>

  <footer>© <span id="year"></span> Powered By Antek Technologies </footer>
  <script>document.getElementById("year").textContent = new Date().getFullYear();</script>
</body>
</html>
